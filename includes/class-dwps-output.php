<?php
/**
 * Publicação do JSON-LD no front-end.
 *
 * Com o Rank Math ativo, os nós entram no mesmo @graph dele (filtro rank_math/json_ld),
 * sem duplicar o BlogPosting. Sem ele, o plugin imprime o próprio bloco no wp_head.
 *
 * @package DW_Post_Schema
 */

defined( 'ABSPATH' ) || exit;

class DWPS_Output {

	const ARTICLE_TYPES      = array( 'Article', 'BlogPosting', 'NewsArticle', 'TechArticle' );
	const ORGANIZATION_TYPES = array( 'Organization', 'Corporation', 'LocalBusiness', 'OnlineStore', 'Store', 'NewsMediaOrganization' );

	/**
	 * Verdadeiro quando o Rank Math já recebeu os nós nesta requisição.
	 *
	 * @var bool
	 */
	private $handled = false;

	public function __construct() {
		add_filter( 'rank_math/json_ld', array( $this, 'rank_math' ), 999, 1 );
		add_action( 'wp_head', array( $this, 'standalone' ), 99 );
		add_shortcode( 'dwps_faq', array( $this, 'shortcode' ) );
	}

	/**
	 * Post atual, quando o schema se aplica a ele.
	 *
	 * @return WP_Post|null
	 */
	private function current_post() {
		if ( ! is_singular() ) {
			return null;
		}

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return null;
		}

		return DWPS_Data::enabled_for( $post ) ? $post : null;
	}

	private static function types_of( $node ) {
		return is_array( $node ) && isset( $node['@type'] ) ? (array) $node['@type'] : array();
	}

	private static function find_key( array $data, array $types ) {
		foreach ( $data as $key => $node ) {
			if ( array_intersect( self::types_of( $node ), $types ) ) {
				return $key;
			}
		}

		return null;
	}

	/**
	 * Referência à organização que o Rank Math já publica, quando existe.
	 */
	private static function organization_ref( array $data ) {
		$key = self::find_key( $data, self::ORGANIZATION_TYPES );

		if ( null !== $key && ! empty( $data[ $key ]['@id'] ) ) {
			return array( '@id' => $data[ $key ]['@id'] );
		}

		return null;
	}

	/**
	 * @param array $data Entidades do grafo do Rank Math.
	 * @return array
	 */
	public function rank_math( $data ) {
		$post = $this->current_post();

		if ( ! $post || ! is_array( $data ) ) {
			return $data;
		}

		$this->handled = true;

		$meta    = DWPS_Data::get( $post->ID );
		$org_ref = self::organization_ref( $data );

		if ( $meta['blogposting'] ) {
			$article_key = self::find_key( $data, self::ARTICLE_TYPES );

			if ( null === $article_key ) {
				// O Rank Math não gerou artigo neste post: o plugin cria o BlogPosting.
				$data['dwpsBlogPosting'] = DWPS_Builder::blogposting( $post, $meta, $org_ref );
			} elseif ( 'organization' === DWPS_Data::author_mode( $meta ) ) {
				// Mantém o artigo do Rank Math e só troca o autor.
				$data[ $article_key ]['author'] = DWPS_Builder::author( $post, $meta, $org_ref );
			}
		}

		if ( ! empty( $meta['faq'] ) ) {
			$faq_key = self::find_key( $data, array( 'FAQPage' ) );

			if ( null === $faq_key ) {
				$data['dwpsFAQPage'] = DWPS_Builder::scrub( DWPS_Builder::faqpage( $post, $meta['faq'] ) );
			} else {
				// Já existe um FAQPage (bloco de FAQ do Rank Math): junta as perguntas sem repetir.
				$data[ $faq_key ]['mainEntity'] = $this->merge_questions(
					isset( $data[ $faq_key ]['mainEntity'] ) ? $data[ $faq_key ]['mainEntity'] : array(),
					DWPS_Builder::scrub( DWPS_Builder::questions( $meta['faq'] ) )
				);
			}
		}

		foreach ( DWPS_Data::extra_nodes( $meta['extra'] ) as $index => $node ) {
			$data[ 'dwpsExtra' . $index ] = DWPS_Builder::scrub( $node );
		}

		return $data;
	}

	/**
	 * Normaliza o nome da pergunta para comparação (sem HTML, minúsculas).
	 */
	private static function normalize_name( $name ) {
		$name = trim( wp_strip_all_tags( (string) $name ) );

		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $name, 'UTF-8' );
		}

		return strtolower( $name );
	}

	private function merge_questions( $existing, array $new ) {
		$existing = wp_is_numeric_array( $existing ) ? $existing : ( $existing ? array( $existing ) : array() );
		$names    = array();

		foreach ( $existing as $question ) {
			if ( isset( $question['name'] ) ) {
				$names[] = self::normalize_name( $question['name'] );
			}
		}

		foreach ( $new as $question ) {
			if ( ! in_array( self::normalize_name( $question['name'] ), $names, true ) ) {
				$existing[] = $question;
			}
		}

		return $existing;
	}

	/**
	 * Publicação própria, quando o Rank Math não está ativo ou não imprimiu JSON-LD.
	 */
	public function standalone() {
		if ( $this->handled ) {
			return;
		}

		$post = $this->current_post();
		if ( ! $post ) {
			return;
		}

		$meta = DWPS_Data::get( $post->ID );

		// O Yoast já publica um Article: nesse caso o plugin entra só com FAQ e extras.
		$graph = DWPS_Builder::graph( $post, $meta, ! DWPS_Data::yoast_active() );

		if ( empty( $graph ) ) {
			return;
		}

		$json = DWPS_Builder::encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => array_values( $graph ),
			)
		);

		echo '<script type="application/ld+json" class="dwps-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON codificado com JSON_HEX_TAG.
	}

	/**
	 * [dwps_faq titulo="Perguntas frequentes"] exibe o FAQ do post no conteúdo.
	 */
	public function shortcode( $atts ) {
		$post = get_post();
		if ( ! $post ) {
			return '';
		}

		$faq = DWPS_Data::get( $post->ID )['faq'];
		if ( empty( $faq ) ) {
			return '';
		}

		$atts = shortcode_atts( array( 'titulo' => '' ), $atts, 'dwps_faq' );

		$html = '<section class="dwps-faq">';

		if ( '' !== $atts['titulo'] ) {
			$html .= '<h2 class="dwps-faq__title">' . esc_html( $atts['titulo'] ) . '</h2>';
		}

		foreach ( $faq as $item ) {
			$html .= '<details class="dwps-faq__item">';
			$html .= '<summary class="dwps-faq__question">' . esc_html( $item['q'] ) . '</summary>';
			$html .= '<div class="dwps-faq__answer">' . wp_kses( wpautop( $item['a'] ), DWPS_Data::allowed_answer_html() ) . '</div>';
			$html .= '</details>';
		}

		return $html . '</section>';
	}
}
