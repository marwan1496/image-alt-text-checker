<?php
/**
 * Media library scanner.
 *
 * @package Image_Alt_Text_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds queries for image attachments by alt-text status.
 */
class IATC_Scanner {

	const ALT_KEY        = '_wp_attachment_image_alt';
	const DECORATIVE_KEY = '_iatc_decorative';

	/**
	 * Available statuses.
	 *
	 * @return string[]
	 */
	public static function statuses() {
		return array( 'missing', 'ok', 'decorative', 'all' );
	}

	/**
	 * Meta query for a status.
	 *
	 * @param string $status Status slug.
	 * @return array
	 */
	private static function meta_query( $status ) {
		$no_decorative = array(
			'key'     => self::DECORATIVE_KEY,
			'compare' => 'NOT EXISTS',
		);
		switch ( $status ) {
			case 'missing':
				return array(
					'relation' => 'AND',
					array(
						'relation' => 'OR',
						array(
							'key'     => self::ALT_KEY,
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => self::ALT_KEY,
							'value'   => '',
							'compare' => '=',
						),
					),
					$no_decorative,
				);
			case 'ok':
				return array(
					array(
						'key'     => self::ALT_KEY,
						'value'   => '',
						'compare' => '!=',
					),
				);
			case 'decorative':
				return array(
					array(
						'key'   => self::DECORATIVE_KEY,
						'value' => '1',
					),
				);
		}
		return array();
	}

	/**
	 * Query arguments for a status.
	 *
	 * @param string $status   Status slug.
	 * @param array  $override Extra WP_Query args.
	 * @return array
	 */
	public static function query_args( $status, $override = array() ) {
		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$meta = self::meta_query( $status );
		if ( $meta ) {
			$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to find images by alt text; admin-only screen.
		}
		return array_merge( $args, $override );
	}

	/**
	 * Number of images with a status.
	 *
	 * @param string $status Status slug.
	 * @return int
	 */
	public static function count( $status ) {
		$query = new WP_Query(
			self::query_args(
				$status,
				array(
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Counts for every status.
	 *
	 * @return int[]
	 */
	public static function counts() {
		$counts = array();
		foreach ( self::statuses() as $status ) {
			$counts[ $status ] = self::count( $status );
		}
		return $counts;
	}
}
