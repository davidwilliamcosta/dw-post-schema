<?php
/**
 * Leitura, gravação e sanitização dos dados do plugin.
 *
 * @package DW_Post_Schema
 */

defined( 'ABSPATH' ) || exit;

class DWPS_Data {

	const META   = '_dwps_schema';
	const OPTION = 'dwps_settings';

	/**
	 * Configurações gerais com valores padrão.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'org_name'       => '',
			'org_logo'       => '',
			'post_types'     => array( 'post' ),
			'default_author' => 'person',
		);

		$saved = get_option( self::OPTION, array() );

		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	public static function org_name() {
		$settings = self::settings();

		return '' !== $settings['org_name'] ? $settings['org_name'] : wp_strip_all_tags( get_bloginfo( 'name' ) );
	}

	/**
	 * Logo da organização: configuração, depois logo do tema, depois ícone do site.
	 */
	public static function org_logo() {
		$settings = self::settings();

		if ( '' !== $settings['org_logo'] ) {
			return $settings['org_logo'];
		}

		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$src = wp_get_attachment_image_url( $logo_id, 'full' );
			if ( $src ) {
				return $src;
			}
		}

		$icon = get_site_icon_url( 512 );

		return $icon ? $icon : '';
	}

	public static function rank_math_active() {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	public static function yoast_active() {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * @param WP_Post|int $post
	 */
	public static function enabled_for( $post ) {
		$post = get_post( $post );

		return $post && in_array( $post->post_type, (array) self::settings()['post_types'], true );
	}

	/**
	 * Dados do post com valores padrão.
	 *
	 * @param int $post_id
	 * @return array
	 */
	public static function get( $post_id ) {
		$raw = get_post_meta( $post_id, self::META, true );

		$data = wp_parse_args(
			is_array( $raw ) ? $raw : array(),
			array(
				'blogposting' => true,
				'author'      => '',
				'faq'         => array(),
				'extra'       => '',
			)
		);

		$data['faq'] = is_array( $data['faq'] ) ? $data['faq'] : array();

		return $data;
	}

	/**
	 * Modo de autor efetivo do post: o escolhido no post ou o padrão das configurações.
	 */
	public static function author_mode( array $data ) {
		if ( in_array( $data['author'], array( 'organization', 'person' ), true ) ) {
			return $data['author'];
		}

		return 'organization' === self::settings()['default_author'] ? 'organization' : 'person';
	}

	/**
	 * Tags aceitas pelo Google no texto da resposta do FAQ.
	 */
	public static function allowed_answer_html() {
		return array(
			'h1'     => array(),
			'h2'     => array(),
			'h3'     => array(),
			'h4'     => array(),
			'h5'     => array(),
			'h6'     => array(),
			'br'     => array(),
			'ol'     => array(),
			'ul'     => array(),
			'li'     => array(),
			'p'      => array(),
			'div'    => array(),
			'b'      => array(),
			'strong' => array(),
			'i'      => array(),
			'em'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * @param array $items Lista de { q, a }.
	 * @return array
	 */
	public static function sanitize_faq( $items ) {
		$out = array();

		if ( ! is_array( $items ) ) {
			return $out;
		}

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$question = sanitize_text_field( isset( $item['q'] ) ? (string) $item['q'] : '' );
			$answer   = wp_kses( trim( isset( $item['a'] ) ? (string) $item['a'] : '' ), self::allowed_answer_html() );

			if ( '' === $question || '' === trim( wp_strip_all_tags( $answer ) ) ) {
				continue;
			}

			$out[] = array(
				'q' => $question,
				'a' => $answer,
			);
		}

		return $out;
	}

	/**
	 * Remove tags <script> que venham coladas junto do JSON.
	 */
	public static function strip_script_tags( $raw ) {
		return trim( (string) preg_replace( '#</?script[^>]*>#i', '', (string) $raw ) );
	}

	/**
	 * Normaliza o JSON-LD adicional para gravação. JSON inválido é mantido como texto
	 * para que nada se perca, mas não é publicado.
	 */
	public static function normalize_extra( $raw ) {
		$raw = self::strip_script_tags( $raw );

		if ( '' === $raw ) {
			return '';
		}

		$decoded = json_decode( $raw, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			return $raw;
		}

		return (string) wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	/**
	 * Nós do JSON-LD adicional, prontos para entrar no @graph.
	 *
	 * @return array
	 */
	public static function extra_nodes( $raw ) {
		$raw = self::strip_script_tags( $raw );

		if ( '' === $raw ) {
			return array();
		}

		$decoded = json_decode( $raw, true );

		if ( JSON_ERROR_NONE !== json_last_error() ) {
			return array();
		}

		return self::flatten_nodes( $decoded );
	}

	/**
	 * Aceita objeto único, lista de objetos ou objeto com @graph.
	 */
	public static function flatten_nodes( $decoded ) {
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		if ( isset( $decoded['@graph'] ) && is_array( $decoded['@graph'] ) ) {
			return self::flatten_nodes( array_values( $decoded['@graph'] ) );
		}

		if ( wp_is_numeric_array( $decoded ) ) {
			$nodes = array();
			foreach ( $decoded as $item ) {
				$nodes = array_merge( $nodes, self::flatten_nodes( $item ) );
			}
			return $nodes;
		}

		if ( empty( $decoded['@type'] ) ) {
			return array();
		}

		unset( $decoded['@context'] );

		return array( $decoded );
	}
}
