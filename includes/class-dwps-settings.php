<?php
/**
 * Página Configurações > Schema dos posts.
 *
 * @package DW_Post_Schema
 */

defined( 'ABSPATH' ) || exit;

class DWPS_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DWPS_FILE ), array( $this, 'action_link' ) );
	}

	public function menu() {
		add_options_page(
			__( 'Schema dos posts', 'dw-post-schema' ),
			__( 'Schema dos posts', 'dw-post-schema' ),
			'manage_options',
			'dwps',
			array( $this, 'render' )
		);
	}

	public function action_link( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=dwps' ) ) . '">' . esc_html__( 'Configurações', 'dw-post-schema' ) . '</a>'
		);

		return $links;
	}

	public function register() {
		register_setting(
			'dwps',
			DWPS_Data::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	private function post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );

		return $types;
	}

	public function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$allowed = array_keys( $this->post_types() );
		$chosen  = isset( $input['post_types'] ) ? array_map( 'sanitize_key', (array) $input['post_types'] ) : array();
		$author  = isset( $input['default_author'] ) ? (string) $input['default_author'] : '';

		$post_types = array_values( array_intersect( $allowed, $chosen ) );

		// Sem tipo marcado o plugin some do admin e do front; mantém post como fallback.
		if ( empty( $post_types ) && in_array( 'post', $allowed, true ) ) {
			$post_types = array( 'post' );
		}

		return array(
			'org_name'       => sanitize_text_field( isset( $input['org_name'] ) ? $input['org_name'] : '' ),
			'org_logo'       => esc_url_raw( isset( $input['org_logo'] ) ? $input['org_logo'] : '' ),
			'post_types'     => $post_types,
			'default_author' => 'organization' === $author ? 'organization' : 'person',
		);
	}

	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = DWPS_Data::settings();
		$name     = DWPS_Data::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Schema dos posts', 'dw-post-schema' ); ?></h1>

			<div class="notice notice-info inline">
				<p>
					<?php
					if ( DWPS_Data::rank_math_active() ) {
						esc_html_e( 'Rank Math detectado. O BlogPosting continua com o Rank Math e este plugin acrescenta FAQPage, autor como Organização e schemas adicionais ao mesmo grafo, sem duplicar nada.', 'dw-post-schema' );
					} elseif ( DWPS_Data::yoast_active() ) {
						esc_html_e( 'Yoast SEO detectado. O artigo continua com o Yoast e este plugin publica apenas FAQPage e schemas adicionais.', 'dw-post-schema' );
					} else {
						esc_html_e( 'Nenhum plugin de SEO com schema foi detectado. Este plugin publica o BlogPosting, o FAQPage e os schemas adicionais sozinho.', 'dw-post-schema' );
					}
					?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'dwps' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dwps-org-name"><?php esc_html_e( 'Nome da organização', 'dw-post-schema' ); ?></label></th>
						<td>
							<input type="text" id="dwps-org-name" class="regular-text" name="<?php echo esc_attr( $name ); ?>[org_name]" value="<?php echo esc_attr( $settings['org_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Em branco, usa o título do site.', 'dw-post-schema' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dwps-org-logo"><?php esc_html_e( 'URL do logo', 'dw-post-schema' ); ?></label></th>
						<td>
							<input type="url" id="dwps-org-logo" class="regular-text" name="<?php echo esc_attr( $name ); ?>[org_logo]" value="<?php echo esc_attr( $settings['org_logo'] ); ?>" placeholder="<?php echo esc_attr( DWPS_Data::org_logo() ); ?>">
							<p class="description"><?php esc_html_e( 'Em branco, usa o logo do tema ou o ícone do site. Usado quando o plugin publica sozinho.', 'dw-post-schema' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Tipos de conteúdo', 'dw-post-schema' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( $this->post_types() as $type ) : ?>
									<label style="display:block;margin-bottom:4px">
										<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $settings['post_types'], true ) ); ?>>
										<?php echo esc_html( $type->labels->name ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dwps-default-author"><?php esc_html_e( 'Autor padrão no schema', 'dw-post-schema' ); ?></label></th>
						<td>
							<select id="dwps-default-author" name="<?php echo esc_attr( $name ); ?>[default_author]">
								<option value="person" <?php selected( $settings['default_author'], 'person' ); ?>><?php esc_html_e( 'Autor do post (Pessoa)', 'dw-post-schema' ); ?></option>
								<option value="organization" <?php selected( $settings['default_author'], 'organization' ); ?>><?php esc_html_e( 'Loja ou empresa (Organização)', 'dw-post-schema' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Cada post pode trocar o autor na própria caixa de schema.', 'dw-post-schema' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
