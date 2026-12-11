<?php
/**
 * Removes plugin data on uninstall.
 *
 * @package Image_Alt_Text_Checker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_post_meta_by_key( '_iatc_decorative' );
delete_metadata( 'user', 0, 'iatc_per_page', '', true );
