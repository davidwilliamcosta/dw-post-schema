<?php
/**
 * Caixa "Dados estruturados (Schema)" no editor de posts.
 *
 * @package DW_Post_Schema
 */

defined( 'ABSPATH' ) || exit;

class DWPS_Metabox {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function register( $post_type ) {
		if ( ! in_array( $post_type, (array) DWPS_Data::settings()['post_types'], true ) ) {
			return;
		}

		add_meta_box(
			'dwps-schema',
			__( 'Dados estruturados (Schema)', 'dw-post-schema' ),
			array( $this, 'render' ),
			$post_type,
			'normal',
			'default'
		);
	}

	public function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, (array) DWPS_Data::settings()['post_types'], true ) ) {
			return;
		}

		wp_enqueue_style( 'dwps-admin', DWPS_URL . 'assets/admin.css', array(), DWPS_VERSION );
		wp_enqueue_script( 'dwps-admin', DWPS_URL . 'assets/admin.js', array(), DWPS_VERSION, true );

		wp_localize_script(
			'dwps-admin',
			'dwpsI18n',
			array(
				'empty'          => __( 'Nenhuma pergunta cadastrada.', 'dw-post-schema' ),
				'question'       => __( 'Pergunta', 'dw-post-schema' ),
				'answer'         => __( 'Resposta (aceita parágrafos, listas, links e negrito)', 'dw-post-schema' ),
				'up'             => __( 'Subir', 'dw-post-schema' ),
				'down'           => __( 'Descer', 'dw-post-schema' ),
				'remove'         => __( 'Remover', 'dw-post-schema' ),
				'confirmRemove'  => __( 'Remover esta pergunta?', 'dw-post-schema' ),
				'pasteEmpty'     => __( 'Cole o JSON-LD antes de importar.', 'dw-post-schema' ),
				'pasteInvalid'   => __( 'O conteúdo colado não é um JSON válido:', 'dw-post-schema' ),
				'pasteNothing'   => __( 'Nenhum dado aproveitável foi encontrado no JSON-LD.', 'dw-post-schema' ),
				'importedFaq'    => __( '%d pergunta(s) importada(s).', 'dw-post-schema' ),
				'duplicatedFaq'  => __( '%d pergunta(s) já existiam e foram ignoradas.', 'dw-post-schema' ),
				'importedExtra'  => __( '%d schema(s) de outro tipo foram para o Schema adicional.', 'dw-post-schema' ),
				'ignoredAuto'    => __( '%d schema(s) ignorado(s) porque já são gerados automaticamente (artigo, página, site, organização ou breadcrumb).', 'dw-post-schema' ),
				'extraLocked'    => __( 'Schemas de outro tipo foram ignorados: só administradores podem editar o Schema adicional.', 'dw-post-schema' ),
				'jsonOk'         => __( 'JSON válido.', 'dw-post-schema' ),
				'jsonError'      => __( 'JSON inválido, não será publicado:', 'dw-post-schema' ),
			)
		);
	}

	public function render( $post ) {
		$meta       = DWPS_Data::get( $post->ID );
		$rank_math  = DWPS_Data::rank_math_active();
		$can_extra  = current_user_can( 'unfiltered_html' );
		$default    = 'organization' === DWPS_Data::settings()['default_author']
			? __( 'Organização', 'dw-post-schema' )
			: __( 'Autor do post', 'dw-post-schema' );

		wp_nonce_field( 'dwps_save', 'dwps_nonce' );
		?>
		<div id="dwps-box" class="dwps" data-can-extra="<?php echo $can_extra ? '1' : '0'; ?>">

			<div class="dwps-section">
				<label class="dwps-check">
					<input type="checkbox" name="dwps[blogposting]" value="1" data-dwps="blogposting" <?php checked( $meta['blogposting'] ); ?>>
					<span class="dwps-check__text">
						<strong>BlogPosting</strong>
						<span class="dwps-muted">
							<?php
							if ( $rank_math ) {
								esc_html_e( 'O Rank Math já gera o BlogPosting deste post. Com a opção marcada, o plugin aplica o autor escolhido abaixo e só cria um BlogPosting próprio se o Rank Math não gerar.', 'dw-post-schema' );
							} else {
								esc_html_e( 'Gerado a partir do post: título, meta description, imagem destacada, datas, categoria e tags. Atualiza sozinho a cada edição.', 'dw-post-schema' );
							}
							?>
						</span>
					</span>
				</label>

				<div class="dwps-sub" data-dwps="blogposting-options" <?php echo $meta['blogposting'] ? '' : 'hidden'; ?>>
					<label class="dwps-label" for="dwps-author"><?php esc_html_e( 'Autor no schema', 'dw-post-schema' ); ?></label>
					<select id="dwps-author" name="dwps[author]" class="dwps-select">
						<option value="" <?php selected( $meta['author'], '' ); ?>>
							<?php
							/* translators: %s: autor padrão definido nas configurações */
							echo esc_html( sprintf( __( 'Padrão (%s)', 'dw-post-schema' ), $default ) );
							?>
						</option>
						<option value="organization" <?php selected( $meta['author'], 'organization' ); ?>><?php esc_html_e( 'Loja ou empresa (Organização)', 'dw-post-schema' ); ?></option>
						<option value="person" <?php selected( $meta['author'], 'person' ); ?>><?php esc_html_e( 'Autor do post (Pessoa)', 'dw-post-schema' ); ?></option>
					</select>
				</div>
			</div>

			<hr class="dwps-sep">

			<div class="dwps-section">
				<h4 class="dwps-title"><?php esc_html_e( 'Perguntas frequentes (FAQPage)', 'dw-post-schema' ); ?></h4>
				<p class="dwps-muted">
					<?php esc_html_e( 'Só vai para o JSON-LD. O Google considera o FAQ apenas se as mesmas perguntas estiverem visíveis no texto do post. Para exibir as perguntas no post, basta usar o shortcode [dwps_faq].', 'dw-post-schema' ); ?>
				</p>

				<input type="hidden" name="dwps[faq]" data-dwps="faq-store" value="<?php echo esc_attr( wp_json_encode( $meta['faq'] ) ); ?>">

				<div class="dwps-faq-list" data-dwps="faq-list">
					<?php if ( empty( $meta['faq'] ) ) : ?>
						<div class="dwps-empty"><?php esc_html_e( 'Nenhuma pergunta cadastrada.', 'dw-post-schema' ); ?></div>
					<?php endif; ?>
				</div>

				<div class="dwps-actions">
					<button type="button" class="dwps-btn dwps-btn--primary" data-dwps="add">
						<span aria-hidden="true">+</span> <?php esc_html_e( 'Adicionar pergunta', 'dw-post-schema' ); ?>
					</button>
					<button type="button" class="dwps-btn" data-dwps="paste-toggle">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span> <?php esc_html_e( 'Colar JSON-LD', 'dw-post-schema' ); ?>
					</button>
				</div>

				<div class="dwps-paste" data-dwps="paste-panel" hidden>
					<label class="dwps-label" for="dwps-paste-input"><?php esc_html_e( 'Cole o JSON-LD (com ou sem a tag script). As perguntas de um FAQPage entram na lista acima.', 'dw-post-schema' ); ?></label>
					<textarea id="dwps-paste-input" class="dwps-textarea dwps-code" rows="8" data-dwps="paste-input" spellcheck="false"></textarea>
					<div class="dwps-actions">
						<button type="button" class="dwps-btn dwps-btn--primary" data-dwps="paste-import"><?php esc_html_e( 'Importar', 'dw-post-schema' ); ?></button>
						<button type="button" class="dwps-btn" data-dwps="paste-cancel"><?php esc_html_e( 'Cancelar', 'dw-post-schema' ); ?></button>
					</div>
				</div>
				<div class="dwps-msg" data-dwps="paste-msg" role="status" hidden></div>
			</div>

			<details class="dwps-more" <?php echo '' !== $meta['extra'] ? 'open' : ''; ?>>
				<summary><?php esc_html_e( 'Schema adicional (JSON-LD)', 'dw-post-schema' ); ?></summary>
				<p class="dwps-muted">
					<?php esc_html_e( 'Outros tipos de schema para este post, como HowTo, Recipe ou Event. Aceita um objeto, uma lista de objetos ou um @graph.', 'dw-post-schema' ); ?>
				</p>
				<textarea name="dwps[extra]" class="dwps-textarea dwps-code" rows="8" data-dwps="extra" spellcheck="false" <?php echo $can_extra ? '' : 'readonly'; ?>><?php echo esc_textarea( $meta['extra'] ); ?></textarea>
				<?php if ( ! $can_extra ) : ?>
					<p class="dwps-muted"><?php esc_html_e( 'Somente administradores podem editar este campo.', 'dw-post-schema' ); ?></p>
				<?php endif; ?>
				<div class="dwps-msg" data-dwps="extra-status" role="status" hidden></div>
			</details>
		</div>
		<?php
	}

	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['dwps_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['dwps_nonce'] ) ), 'dwps_save' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) || ! DWPS_Data::enabled_for( $post ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cada campo é sanitizado abaixo.
		$input = isset( $_POST['dwps'] ) && is_array( $_POST['dwps'] ) ? wp_unslash( $_POST['dwps'] ) : array();
		$old   = DWPS_Data::get( $post_id );

		$faq = json_decode( isset( $input['faq'] ) ? (string) $input['faq'] : '[]', true );

		$author = isset( $input['author'] ) ? (string) $input['author'] : '';

		$data = array(
			'blogposting' => ! empty( $input['blogposting'] ),
			'author'      => in_array( $author, array( 'organization', 'person' ), true ) ? $author : '',
			'faq'         => DWPS_Data::sanitize_faq( is_array( $faq ) ? $faq : array() ),
			'extra'       => $old['extra'],
		);

		// JSON-LD livre só para quem já pode publicar HTML sem filtro.
		if ( current_user_can( 'unfiltered_html' ) && isset( $input['extra'] ) ) {
			$data['extra'] = DWPS_Data::normalize_extra( (string) $input['extra'] );
		}

		update_post_meta( $post_id, DWPS_Data::META, $data );
	}
}
