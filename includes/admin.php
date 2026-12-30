<?php
/**
 * Translations, WooCommerce compatibility, the setting and the Plugins screen links.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the translations from languages/.
 */
function tswc_load_textdomain(): void {
	load_plugin_textdomain( 'taxonomy-showcase-woocommerce', false, dirname( plugin_basename( TSWC_FILE ) ) . '/languages' );
}

/**
 * The plugin never reads or writes orders, so it works with High-Performance Order Storage.
 */
function tswc_declare_wc_compatibility(): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TSWC_FILE, true );
	}
}

/**
 * "Keep data when the plugin is deleted", under WooCommerce > Settings > Products.
 *
 * @param array<int, array<string, mixed>> $settings The Products settings.
 * @param string                           $section  The current section, '' for General.
 * @return array<int, array<string, mixed>>
 */
function tswc_add_settings( $settings, $section = '' ) {
	if ( '' !== $section || ! is_array( $settings ) ) {
		return $settings;
	}
	$settings[] = array(
		'title' => __( 'Taxonomy Showcase', 'taxonomy-showcase-woocommerce' ),
		'type'  => 'title',
		'id'    => 'wtb_keep_data_section',
	);
	$settings[] = array(
		'title'    => __( 'Uninstall', 'taxonomy-showcase-woocommerce' ),
		'desc'     => __( 'Keep data when the plugin is deleted', 'taxonomy-showcase-woocommerce' ),
		'desc_tip' => __( 'When unticked, deleting the plugin from the Plugins screen also removes its settings and data.', 'taxonomy-showcase-woocommerce' ),
		'id'       => 'wtb_keep_data',
		'type'     => 'checkbox',
		'default'  => 'no',
	);
	$settings[] = array(
		'title'    => __( 'Cache', 'taxonomy-showcase-woocommerce' ),
		'desc'     => __( 'Cache the HTML of the blocks', 'taxonomy-showcase-woocommerce' ),
		'desc_tip' => __( 'Faster pages. The cache is renewed by itself when products, categories, tags or their images change. Blocks in random order are never cached.', 'taxonomy-showcase-woocommerce' ),
		'id'       => 'wtb_cache',
		'type'     => 'checkbox',
		'default'  => 'yes',
	);
	$settings[] = array(
		'type' => 'sectionend',
		'id'   => 'wtb_keep_data_section',
	);
	return $settings;
}

/**
 * A Settings link on the Plugins screen.
 *
 * @param string[] $links The plugin's action links.
 * @return string[]
 */
function tswc_plugin_action_links( $links ) {
	$links    = (array) $links;
	$url      = admin_url( 'admin.php?page=wc-settings&tab=products' );
	$settings = sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'taxonomy-showcase-woocommerce' ) );
	array_unshift( $links, $settings );
	return $links;
}

/**
 * Documentation and Report issues links under the plugin's description.
 *
 * @param string[] $links The row meta links.
 * @param string   $file  The plugin file the row is for.
 * @return string[]
 */
function tswc_plugin_row_meta( $links, $file ) {
	if ( plugin_basename( TSWC_FILE ) !== $file ) {
		return $links;
	}
	$repo    = 'https://github.com/Open-WP-Club/taxonomy-showcase-WooCommerce';
	$links   = (array) $links;
	$links[] = sprintf( '<a href="%s">%s</a>', esc_url( $repo . '#readme' ), esc_html__( 'Documentation', 'taxonomy-showcase-woocommerce' ) );
	$links[] = sprintf( '<a href="%s">%s</a>', esc_url( $repo . '/issues' ), esc_html__( 'Report issues', 'taxonomy-showcase-woocommerce' ) );
	return $links;
}
