<?php
/**
 * Monta os nós de schema.org.
 *
 * @package DW_Post_Schema
 */

defined( 'ABSPATH' ) || exit;

class DWPS_Builder {

	public static function organization_id() {
		return home_url( '/#organization' );
	}

	public static function organization() {
		$node = array(
			'@type' => 'Organization',
			'@id'   => self::organization_id(),
			'name'  => DWPS_Data::org_name(),
			'url'   => home_url( '/' ),
		);

		$logo = DWPS_Data::org_logo();
		if ( $logo ) {
			$node['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo,
			);
		}

		return apply_filters( 'dwps_organization', $node );
	}

	public static function person( WP_Post $post ) {
		$author_id = (int) $post->post_author;

		return array(
			'@type' => 'Person',
			'name'  => get_the_author_meta( 'display_name', $author_id ),
			'url'   => get_author_posts_url( $author_id ),
		);
	}

	/**
	 * @param array|null $organization_ref Referência ao nó da organização já presente no grafo.
	 */
	public static function author( WP_Post $post, array $meta, $organization_ref = null ) {
		if ( 'organization' === DWPS_Data::author_mode( $meta ) ) {
			return $organization_ref ? $organization_ref : self::organization();
		}

		return self::person( $post );
	}

	public static function description( WP_Post $post ) {
		$description = '';

		if ( DWPS_Data::rank_math_active() ) {
			$description = (string) get_post_meta( $post->ID, 'rank_math_description', true );
			if ( '' !== $description && class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
				$description = \RankMath\Helper::replace_vars( $description, $post );
			}
		}

		if ( '' === $description && DWPS_Data::yoast_active() ) {
			$description = (string) get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
			if ( '' !== $description && function_exists( 'wpseo_replace_vars' ) ) {
				$description = wpseo_replace_vars( $description, $post );
			}
		}

		if ( '' === $description ) {
			$description = '' !== $post->post_excerpt
				? $post->post_excerpt
				: wp_trim_words( strip_shortcodes( $post->post_content ), 30, '…' );
		}

		$description = html_entity_decode( wp_strip_all_tags( $description ), ENT_QUOTES, 'UTF-8' );

		return trim( preg_replace( '/\s+/', ' ', $description ) );
	}

	public static function blogposting( WP_Post $post, array $meta, $organization_ref = null ) {
		$url = get_permalink( $post );

		$node = array(
			'@type'            => 'BlogPosting',
			'@id'              => $url . '#blogposting',
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $url,
			),
			'url'              => $url,
			'headline'         => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
			'datePublished'    => get_post_time( 'c', true, $post ),
			'dateModified'     => get_post_modified_time( 'c', true, $post ),
			'author'           => self::author( $post, $meta, $organization_ref ),
			'publisher'        => $organization_ref ? $organization_ref : self::organization(),
			'inLanguage'       => get_bloginfo( 'language' ),
		);

		$description = self::description( $post );
		if ( '' !== $description ) {
			$node['description'] = $description;
		}

		$thumb_id = get_post_thumbnail_id( $post );
		if ( $thumb_id ) {
			$image = wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( $image ) {
				$node['image'] = array(
					'@type'  => 'ImageObject',
					'url'    => $image[0],
					'width'  => (int) $image[1],
					'height' => (int) $image[2],
				);
			}
		}

		$categories = get_the_category( $post->ID );
		if ( $categories ) {
			// Schema.org espera Text; várias categorias vão separadas por vírgula.
			$node['articleSection'] = implode( ', ', wp_list_pluck( $categories, 'name' ) );
		}

		$tags = get_the_tags( $post->ID );
		if ( $tags && ! is_wp_error( $tags ) ) {
			$node['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
		}

		return apply_filters( 'dwps_blogposting', $node, $post, $meta );
	}

	public static function questions( array $faq ) {
		$questions = array();

		foreach ( $faq as $item ) {
			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $item['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $item['a'],
				),
			);
		}

		return $questions;
	}

	public static function faqpage( WP_Post $post, array $faq ) {
		$url = get_permalink( $post );

		$node = array(
			'@type'      => 'FAQPage',
			'@id'        => $url . '#faq',
			'url'        => $url,
			'mainEntity' => self::questions( $faq ),
		);

		return apply_filters( 'dwps_faqpage', $node, $post, $faq );
	}

	/**
	 * Grafo completo para quando o plugin publica sozinho.
	 *
	 * @param bool $with_article Falso quando outro plugin de SEO já gera o artigo.
	 */
	public static function graph( WP_Post $post, array $meta, $with_article = true ) {
		$graph = array();

		if ( $with_article && $meta['blogposting'] ) {
			$graph[] = self::organization();
			$graph[] = self::blogposting( $post, $meta, array( '@id' => self::organization_id() ) );
		}

		if ( ! empty( $meta['faq'] ) ) {
			$graph[] = self::faqpage( $post, $meta['faq'] );
		}

		foreach ( DWPS_Data::extra_nodes( $meta['extra'] ) as $node ) {
			$graph[] = $node;
		}

		return apply_filters( 'dwps_graph', $graph, $post, $meta );
	}

	/**
	 * Impede que algum texto feche a tag <script> do JSON-LD.
	 */
	public static function scrub( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'scrub' ), $value );
		}

		if ( is_string( $value ) ) {
			return str_ireplace( '</script', '<\/script', $value );
		}

		return $value;
	}

	public static function encode( array $data ) {
		return (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
	}
}
