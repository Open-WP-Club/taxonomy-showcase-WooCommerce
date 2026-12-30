<?php
/**
 * Plugin Name:       Taxonomy Showcase for WooCommerce
 * Plugin URI:        https://github.com/Open-WP-Club/taxonomy-showcase-WooCommerce
 * Description:       Block editor blocks that show WooCommerce categories, tags, brands and attributes as a card grid or as hero-style showcase panels.
 * Version:           1.4.1
 * Author:            Open WP Club
 * Author URI:        https://openwpclub.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       taxonomy-showcase-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.8
 * Tested up to:      7.1.4
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * WC tested up to:   11.2.2
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'TSWC_VERSION', '1.4.1' );
define( 'TSWC_FILE', __FILE__ );
define( 'TSWC_DIR', plugin_dir_path( __FILE__ ) );
define( 'TSWC_URL', plugin_dir_url( __FILE__ ) );

require_once TSWC_DIR . 'includes/class-tswc-term-image.php';
require_once TSWC_DIR . 'includes/term-image-fields.php';
require_once TSWC_DIR . 'includes/rest-api.php';
require_once TSWC_DIR . 'includes/blocks.php';
require_once TSWC_DIR . 'includes/cache.php';
require_once TSWC_DIR . 'includes/admin.php';

add_action( 'init', 'tswc_load_textdomain' );
add_action( 'init', 'tswc_register_blocks' );
add_action( 'init', 'tswc_register_term_image_fields', 20 );
add_action( 'admin_enqueue_scripts', 'tswc_enqueue_term_image_assets' );
add_action( 'admin_notices', 'tswc_missing_build_notice' );
add_action( 'rest_api_init', 'tswc_register_rest_routes' );
add_action( 'before_woocommerce_init', 'tswc_declare_wc_compatibility' );
add_filter( 'woocommerce_get_settings_products', 'tswc_add_settings', 10, 2 );
add_filter( 'plugin_action_links_' . plugin_basename( TSWC_FILE ), 'tswc_plugin_action_links' );
add_filter( 'plugin_row_meta', 'tswc_plugin_row_meta', 10, 2 );

// The cached block HTML is renewed when products, their terms or images change.
add_action( 'save_post_product', 'tswc_flush_on_change' );
add_action( 'woocommerce_update_product', 'tswc_flush_on_change' );
add_action( 'woocommerce_new_product', 'tswc_flush_on_change' );
add_action( 'edit_attachment', 'tswc_flush_on_change' );
add_action( 'before_delete_post', 'tswc_flush_on_post_change' );
add_action( 'wp_trash_post', 'tswc_flush_on_post_change' );
add_action( 'untrashed_post', 'tswc_flush_on_post_change' );
add_action( 'created_term', 'tswc_flush_on_term_change', 10, 3 );
add_action( 'edited_term', 'tswc_flush_on_term_change', 10, 3 );
add_action( 'delete_term', 'tswc_flush_on_term_change', 10, 3 );
add_action( 'edited_term_taxonomy', 'tswc_flush_on_term_count', 10, 2 );
add_action( 'added_term_meta', 'tswc_flush_on_term_meta_change', 10, 2 );
add_action( 'updated_term_meta', 'tswc_flush_on_term_meta_change', 10, 2 );
add_action( 'deleted_term_meta', 'tswc_flush_on_term_meta_change', 10, 2 );
add_action( 'update_option_wtb_cache', 'tswc_delete_cached_html' );
