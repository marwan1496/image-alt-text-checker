<?php
/**
 * Admin screen: report, bulk fixing, media library column.
 *
 * @package Image_Alt_Text_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin functionality.
 */
class IATC_Admin {

	const SLUG = 'image-alt-text-checker';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_iatc_save', array( $this, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'manage_media_columns', array( $this, 'media_column' ) );
		add_action( 'manage_media_custom_column', array( $this, 'media_column_content' ), 10, 2 );
		add_filter( 'set_screen_option_iatc_per_page', array( $this, 'save_screen_option' ), 10, 3 );
		add_filter( 'plugin_action_links_' . plugin_basename( IATC_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Report URL.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function page_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'upload.php?page=' . self::SLUG ) );
	}

	/**
	 * Plugins screen link.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Check images', 'image-alt-text-checker' ) . '</a>' );
		return $links;
	}

	/**
	 * Add the Media submenu.
	 *
	 * @return void
	 */
	public function add_menu() {
		$hook = add_media_page(
			__( 'Alt Text Checker', 'image-alt-text-checker' ),
			__( 'Alt Text Checker', 'image-alt-text-checker' ),
			'upload_files',
			self::SLUG,
			array( $this, 'render_page' )
		);
		add_action( 'load-' . $hook, array( $this, 'screen_options' ) );
	}

	/**
	 * Per-page screen option.
	 *
	 * @return void
	 */
	public function screen_options() {
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Images per page', 'image-alt-text-checker' ),
				'default' => 20,
				'option'  => 'iatc_per_page',
			)
		);
	}

	/**
	 * Persist the screen option.
	 *
	 * @param mixed  $keep   Existing value.
	 * @param string $option Option name.
	 * @param mixed  $value  Submitted value.
	 * @return int
	 */
	public function save_screen_option( $keep, $option, $value ) {
		return min( max( absint( $value ), 1 ), 200 );
	}

	/**
	 * Styles for the report and the media column.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( 'media_page_' . self::SLUG === $hook || 'upload.php' === $hook ) {
			wp_enqueue_style( 'iatc-admin', IATC_URL . 'assets/css/admin.css', array(), IATC_VERSION );
		}
	}

	/**
	 * Alt status for an attachment.
	 *
	 * @param int $id Attachment ID.
	 * @return string missing|ok|decorative
	 */
	private function status_of( $id ) {
		if ( get_post_meta( $id, IATC_Scanner::DECORATIVE_KEY, true ) ) {
			return 'decorative';
		}
		return '' === trim( (string) get_post_meta( $id, IATC_Scanner::ALT_KEY, true ) ) ? 'missing' : 'ok';
	}

	/**
	 * Label markup for a status (text plus icon, never colour alone).
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function badge( $status ) {
		$labels = array(
			'missing'    => array( __( 'Missing', 'image-alt-text-checker' ), 'warning' ),
			'ok'         => array( __( 'Has alt text', 'image-alt-text-checker' ), 'yes-alt' ),
			'decorative' => array( __( 'Decorative', 'image-alt-text-checker' ), 'hidden' ),
		);
		$label  = $labels[ $status ];
		return '<span class="iatc-badge iatc-' . esc_attr( $status ) . '"><span class="dashicons dashicons-' . esc_attr( $label[1] ) . '" aria-hidden="true"></span>' . esc_html( $label[0] ) . '</span>';
	}

	/**
	 * Add a column in the media library list view.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function media_column( $columns ) {
		$columns['iatc_alt'] = __( 'Alt text', 'image-alt-text-checker' );
		return $columns;
	}

	/**
	 * Column output.
	 *
	 * @param string $column Column key.
	 * @param int    $id     Attachment ID.
	 * @return void
	 */
	public function media_column_content( $column, $id ) {
		if ( 'iatc_alt' !== $column ) {
			return;
		}
		if ( ! wp_attachment_is_image( $id ) ) {
			echo '&mdash;';
			return;
		}
		echo wp_kses_post( self::badge( $this->status_of( $id ) ) );
	}

	/**
	 * Save alt text submitted from the report.
	 *
	 * @return void
	 */
	public function handle_save() {
		check_admin_referer( 'iatc_save' );
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'image-alt-text-checker' ), 403 );
		}

		$alts = array();
		if ( isset( $_POST['iatc_alt'] ) && is_array( $_POST['iatc_alt'] ) ) {
			$alts = map_deep( wp_unslash( $_POST['iatc_alt'] ), 'sanitize_text_field' );
		}
		$decorative = array();
		if ( isset( $_POST['iatc_decorative'] ) && is_array( $_POST['iatc_decorative'] ) ) {
			$decorative = array_map( 'absint', array_keys( wp_unslash( $_POST['iatc_decorative'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only the keys are used, each cast to int.
		}

		$saved = 0;
		foreach ( $alts as $id => $alt ) {
			$id = absint( $id );
			if ( ! $id || ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( in_array( $id, $decorative, true ) ) {
				update_post_meta( $id, IATC_Scanner::DECORATIVE_KEY, 1 );
				update_post_meta( $id, IATC_Scanner::ALT_KEY, '' );
				++$saved;
			} elseif ( '' !== $alt ) {
				delete_post_meta( $id, IATC_Scanner::DECORATIVE_KEY );
				update_post_meta( $id, IATC_Scanner::ALT_KEY, $alt );
				++$saved;
			} elseif ( get_post_meta( $id, IATC_Scanner::DECORATIVE_KEY, true ) ) {
				// Unticked and left empty: no longer decorative.
				delete_post_meta( $id, IATC_Scanner::DECORATIVE_KEY );
				++$saved;
			}
		}

		$status = isset( $_POST['iatc_status'] ) ? sanitize_key( wp_unslash( $_POST['iatc_status'] ) ) : 'missing';
		$paged  = isset( $_POST['iatc_paged'] ) ? max( 1, absint( $_POST['iatc_paged'] ) ) : 1;
		wp_safe_redirect(
			self::page_url(
				array(
					'status'    => in_array( $status, IATC_Scanner::statuses(), true ) ? $status : 'missing',
					'paged'     => $paged,
					'iatc_done' => $saved,
				)
			)
		);
		exit;
	}

	/**
	 * Render the report.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		require_once IATC_DIR . 'includes/class-iatc-list-table.php';

		$counts  = IATC_Scanner::counts();
		$total   = $counts['all'];
		$covered = $total - $counts['missing'];
		$percent = $total ? (int) round( ( $covered / $total ) * 100 ) : 100;
		$table   = new IATC_List_Table();
		$table->prepare_items();
		// Display-only flag after redirect.
		$done = isset( $_GET['iatc_done'] ) ? absint( $_GET['iatc_done'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap iatc-wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Alt Text Checker', 'image-alt-text-checker' ); ?></h1>
			<hr class="wp-header-end">

			<?php if ( null !== $done ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					/* translators: %d: number of images updated. */
					echo esc_html( sprintf( _n( '%d image updated.', '%d images updated.', $done, 'image-alt-text-checker' ), $done ) );
					?>
				</p></div>
			<?php endif; ?>

			<div class="iatc-stats">
				<div class="iatc-stat">
					<span class="iatc-num"><?php echo esc_html( number_format_i18n( $total ) ); ?></span>
					<span class="iatc-label"><?php esc_html_e( 'Images scanned', 'image-alt-text-checker' ); ?></span>
				</div>
				<div class="iatc-stat <?php echo $counts['missing'] ? 'is-warn' : 'is-good'; ?>">
					<span class="iatc-num"><?php echo esc_html( number_format_i18n( $counts['missing'] ) ); ?></span>
					<span class="iatc-label"><?php esc_html_e( 'Missing alt text', 'image-alt-text-checker' ); ?></span>
				</div>
				<div class="iatc-stat">
					<span class="iatc-num"><?php echo esc_html( number_format_i18n( $counts['decorative'] ) ); ?></span>
					<span class="iatc-label"><?php esc_html_e( 'Marked decorative', 'image-alt-text-checker' ); ?></span>
				</div>
				<div class="iatc-stat iatc-coverage">
					<span class="iatc-num"><?php echo esc_html( $percent ); ?>%</span>
					<span class="iatc-label"><?php esc_html_e( 'Coverage', 'image-alt-text-checker' ); ?></span>
					<span class="iatc-meter" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: percent. */ __( '%d percent of images covered', 'image-alt-text-checker' ), $percent ) ); ?>"><span style="width:<?php echo esc_attr( $percent ); ?>%"></span></span>
				</div>
			</div>

			<?php $table->views(); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="iatc_save">
				<input type="hidden" name="iatc_status" value="<?php echo esc_attr( $table->current_status() ); ?>">
				<input type="hidden" name="iatc_paged" value="<?php echo esc_attr( (string) $table->get_pagenum() ); ?>">
				<?php wp_nonce_field( 'iatc_save' ); ?>
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}
}
