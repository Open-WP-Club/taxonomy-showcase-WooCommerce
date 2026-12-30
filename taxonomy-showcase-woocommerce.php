<?php
/**
 * Plugin Name:       WooCommerce Taxonomy Blocks
 * WC tested up to: 11.2.2
 * Tested up to: 7.1.4
 * Description:       Gutenberg blocks for displaying WooCommerce taxonomy terms as Grid and Showcase layouts.
 * Version:           1.3.0
 * Author:            OpenWpClub
 * Author URI:        https://openwpclub.com
 * License:           GPL-2.0-or-later
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * Text Domain:       woo-taxonomy-blocks
 * Plugin URI: https://github.com/Open-WP-Club/taxonomy-showcase-WooCommerce
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'WTB_VERSION', '1.3.0' );
define( 'WTB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WTB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WTB_PLUGIN_DIR . 'includes/class-term-image.php';
require_once WTB_PLUGIN_DIR . 'includes/term-image-fields.php';
require_once WTB_PLUGIN_DIR . 'includes/rest-api.php';

add_action(
	'init',
	function () {
		// build/ is produced by npm run build and ships in the release zip. A copy
		// of the repository without it would register the path as a block name.
		foreach ( array( 'taxonomy-grid', 'taxonomy-showcase' ) as $wtb_block ) {
			if ( file_exists( WTB_PLUGIN_DIR . 'build/' . $wtb_block . '/block.json' ) ) {
				register_block_type( WTB_PLUGIN_DIR . 'build/' . $wtb_block );
			}
		}
	}
);

// The plugin never reads or writes orders, so it works with High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * "Keep data when the plugin is deleted", under WooCommerce > Settings > Products.
 */
add_filter(
	'woocommerce_get_settings_products',
	static function ( $settings, $section = '' ) {
		if ( '' !== $section ) {
			return $settings;
		}
		$settings[] = array(
			'title' => __( 'Taxonomy Showcase', 'woo-taxonomy-blocks' ),
			'type'  => 'title',
			'id'    => 'wtb_keep_data_section',
		);
		$settings[] = array(
			'title'    => __( 'Uninstall', 'woo-taxonomy-blocks' ),
			'desc'     => __( 'Keep data when the plugin is deleted', 'woo-taxonomy-blocks' ),
			'desc_tip' => __( 'When unticked, deleting the plugin from the Plugins screen also removes its settings and data.', 'woo-taxonomy-blocks' ),
			'id'       => 'wtb_keep_data',
			'type'     => 'checkbox',
			'default'  => 'no',
		);
		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'wtb_keep_data_section',
		);
		return $settings;
	},
	10,
	2
);
