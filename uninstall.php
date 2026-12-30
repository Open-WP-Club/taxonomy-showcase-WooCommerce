<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its
 * settings and data, unless "Keep data when the plugin is deleted" is ticked
 * in its settings. On multisite every site is cleaned up.
 *
 * The images chosen for categories, tags and attributes are removed; the media files stay in the library.
 *
 * @package Woo_Taxonomy_Blocks
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function wtb_uninstall_site() {
	global $wpdb;

	if ( 'yes' === get_option( 'wtb_keep_data' ) ) {
		return;
	}

	delete_metadata( 'term', 0, 'wtb_image_id', '', true );

	delete_option( 'wtb_keep_data' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $wtb_site_id ) {
		switch_to_blog( $wtb_site_id );
		wtb_uninstall_site();
		restore_current_blog();
	}
} else {
	wtb_uninstall_site();
}
