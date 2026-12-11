<?php
/**
 * Report table.
 *
 * @package Image_Alt_Text_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists images with an editable alt field.
 */
class IATC_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'image',
				'plural'   => 'images',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Selected status view.
	 *
	 * @return string
	 */
	public function current_status() {
		// Read-only view filter.
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'missing'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $status, IATC_Scanner::statuses(), true ) ? $status : 'missing';
	}

	/**
	 * Status links.
	 *
	 * @return array
	 */
	protected function get_views() {
		$counts = IATC_Scanner::counts();
		$labels = array(
			'missing'    => __( 'Missing', 'image-alt-text-checker' ),
			'ok'         => __( 'Has alt text', 'image-alt-text-checker' ),
			'decorative' => __( 'Decorative', 'image-alt-text-checker' ),
			'all'        => __( 'All images', 'image-alt-text-checker' ),
		);
		$views  = array();
		foreach ( $labels as $status => $label ) {
			$views[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( IATC_Admin::page_url( array( 'status' => $status ) ) ),
				$this->current_status() === $status ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $counts[ $status ] ) )
			);
		}
		return $views;
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'thumb'      => __( 'Image', 'image-alt-text-checker' ),
			'file'       => __( 'File', 'image-alt-text-checker' ),
			'alt'        => __( 'Alt text', 'image-alt-text-checker' ),
			'decorative' => __( 'Decorative', 'image-alt-text-checker' ),
		);
	}

	/**
	 * Load items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$per_page = max( 1, (int) $this->get_items_per_page( 'iatc_per_page', 20 ) );
		$query    = new WP_Query(
			IATC_Scanner::query_args(
				$this->current_status(),
				array(
					'posts_per_page' => $per_page,
					'paged'          => $this->get_pagenum(),
				)
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->items           = $query->posts;
		$this->set_pagination_args(
			array(
				'total_items' => (int) $query->found_posts,
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Above/below table controls.
	 *
	 * @param string $which top|bottom.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( ! $this->items ) {
			return;
		}
		echo '<div class="alignleft actions">';
		submit_button( __( 'Save changes', 'image-alt-text-checker' ), 'primary', 'iatc_submit_' . $which, false );
		echo '</div>';
	}

	/**
	 * Empty state.
	 *
	 * @return void
	 */
	public function no_items() {
		if ( 'missing' === $this->current_status() ) {
			esc_html_e( 'Great news — no images are missing alt text.', 'image-alt-text-checker' );
		} else {
			esc_html_e( 'No images found.', 'image-alt-text-checker' );
		}
	}

	/**
	 * Thumbnail column.
	 *
	 * @param WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_thumb( $item ) {
		$img = wp_get_attachment_image( $item->ID, array( 64, 64 ), true, array( 'alt' => '' ) );
		return '<a href="' . esc_url( get_edit_post_link( $item->ID ) ) . '">' . $img . '</a>';
	}

	/**
	 * File column.
	 *
	 * @param WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_file( $item ) {
		$title = get_the_title( $item );
		$out   = '<strong><a href="' . esc_url( get_edit_post_link( $item->ID ) ) . '">' . esc_html( '' !== $title ? $title : __( '(no title)', 'image-alt-text-checker' ) ) . '</a></strong>';
		$out  .= '<br><span class="iatc-meta">' . esc_html( wp_basename( (string) get_attached_file( $item->ID ) ) ) . '</span>';
		$out  .= '<br><span class="iatc-meta">' . esc_html( get_the_date( '', $item ) ) . '</span>';
		return $out;
	}

	/**
	 * Alt text column.
	 *
	 * @param WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_alt( $item ) {
		$alt = (string) get_post_meta( $item->ID, IATC_Scanner::ALT_KEY, true );
		$id  = 'iatc-alt-' . $item->ID;
		return '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Alt text', 'image-alt-text-checker' ) . '</label>'
			. '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="iatc_alt[' . esc_attr( (string) $item->ID ) . ']" value="' . esc_attr( $alt ) . '" maxlength="500">';
	}

	/**
	 * Decorative column.
	 *
	 * @param WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_decorative( $item ) {
		$id = 'iatc-deco-' . $item->ID;
		return '<label for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="iatc_decorative[' . esc_attr( (string) $item->ID ) . ']" value="1"' . checked( (bool) get_post_meta( $item->ID, IATC_Scanner::DECORATIVE_KEY, true ), true, false ) . '> '
			. esc_html__( 'No alt needed', 'image-alt-text-checker' ) . '</label>';
	}
}
