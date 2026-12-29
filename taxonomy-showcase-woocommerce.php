<?php
/**
 * Plugin Name:       WooCommerce Taxonomy Blocks
 * WC tested up to: 11.2.2
 * Tested up to: 7.1.4
 * Description:       Gutenberg blocks for displaying WooCommerce taxonomy terms as Grid and Showcase layouts.
 * Version:           1.2.4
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

define( 'WTB_VERSION', '1.2.4' );
define( 'WTB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WTB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WTB_PLUGIN_DIR . 'includes/class-term-image.php';
require_once WTB_PLUGIN_DIR . 'includes/term-image-fields.php';
require_once WTB_PLUGIN_DIR . 'includes/rest-api.php';

add_action( 'init', function () {
	register_block_type( WTB_PLUGIN_DIR . 'build/taxonomy-grid' );
	register_block_type( WTB_PLUGIN_DIR . 'build/taxonomy-showcase' );
} );

// The plugin never reads or writes orders, so it works with High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
