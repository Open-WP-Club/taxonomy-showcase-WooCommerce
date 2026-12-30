<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its
 * settings and data, unless "Keep data when the plugin is deleted" is ticked
 * in its settings. On multisite every site is cleaned up.
 *
 * The images chosen for categories, tags and attributes are removed; the media files stay in the library.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function tswc_uninstall_site() {
	global $wpdb;

	if ( 'yes' === get_option( 'wtb_keep_data' ) ) {
		return;
	}

	delete_metadata( 'term', 0, 'wtb_image_id', '', true );

	delete_option( 'wtb_keep_data' );
	delete_option( 'wtb_cache' );
	delete_option( 'tswc_cache_version' );

	// The cached block HTML.
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_tswc\\_html\\_%' OR option_name LIKE '\\_transient\\_timeout\\_tswc\\_html\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- removing the plugin's own transients by prefix; the query has no input.
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $tswc_site_id ) {
		switch_to_blog( $tswc_site_id );
		tswc_uninstall_site();
		restore_current_blog();
	}
} else {
	tswc_uninstall_site();
}
