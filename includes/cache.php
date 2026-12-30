<?php
/**
 * Caches the HTML of the blocks.
 *
 * A block's markup takes a term query, an image lookup per term (with a
 * product query for terms without an image) and, in the showcase, a product
 * query per term. The finished HTML is kept in a transient (in the object
 * cache when the site has a persistent one) keyed by the block's attributes,
 * the language and a cache version. Any change to products, product terms,
 * term images or attachments moves the version on, so no stale markup is
 * shown and the old entries expire on their own.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * The option that holds the cache version.
 */
const TSWC_CACHE_VERSION_OPTION = 'tswc_cache_version';

/**
 * Prefix of the transients.
 */
const TSWC_CACHE_PREFIX = 'tswc_html_';

/**
 * Whether a block's HTML can be cached: the setting is on, the order is not
 * random (each page load must differ), and the filter agrees.
 *
 * @param string               $block      'grid' or 'showcase'.
 * @param array<string, mixed> $attributes Block attributes.
 */
function tswc_cache_enabled( string $block, array $attributes ): bool {
	$enabled = 'no' !== get_option( 'wtb_cache', 'yes' ) && 'random' !== ( $attributes['orderby'] ?? '' );

	/**
	 * Filters whether the HTML of a block is cached. Turn it off when a
	 * woo_taxonomy_blocks_* filter makes the markup differ per visitor.
	 *
	 * @param bool   $enabled    Whether to cache.
	 * @param string $block      'grid' or 'showcase'.
	 * @param array  $attributes Block attributes.
	 */
	return (bool) apply_filters( 'woo_taxonomy_blocks_cache_enabled', $enabled, $block, $attributes );
}

/**
 * The current cache version.
 */
function tswc_cache_version(): string {
	$version = get_option( TSWC_CACHE_VERSION_OPTION );
	if ( ! is_string( $version ) || '' === $version ) {
		$version = tswc_bump_cache_version();
	}
	return $version;
}

/**
 * Move the cache version on, so every block renders afresh.
 *
 * @return string The new version.
 */
function tswc_bump_cache_version(): string {
	static $bumped = null;
	// Once per request is enough, however many products a bulk edit saves.
	if ( null !== $bumped ) {
		return $bumped;
	}
	$bumped = str_replace( '.', '', uniqid( '', true ) );
	update_option( TSWC_CACHE_VERSION_OPTION, $bumped, true );
	return $bumped;
}

/**
 * The transient name of a block.
 *
 * @param string               $block      'grid' or 'showcase'.
 * @param array<string, mixed> $attributes Block attributes.
 */
function tswc_cache_key( string $block, array $attributes ): string {
	ksort( $attributes );
	return TSWC_CACHE_PREFIX . md5( (string) wp_json_encode( array( $block, $attributes, determine_locale(), tswc_cache_version(), TSWC_VERSION ) ) );
}

/**
 * Render a block through the cache.
 *
 * The alphabet index needs ids that are unique on the page, so the cached
 * markup holds a token in their place, filled in on every render.
 *
 * @param string               $block      'grid' or 'showcase'.
 * @param array<string, mixed> $attributes Block attributes.
 * @param callable             $render     Renders the block: fn( array $attributes ): string.
 */
function tswc_cached_render( string $block, array $attributes, callable $render ): string {
	if ( ! tswc_cache_enabled( $block, $attributes ) ) {
		return tswc_fill_uid( (string) $render( $attributes ) );
	}

	$key  = tswc_cache_key( $block, $attributes );
	$html = get_transient( $key );
	if ( ! is_string( $html ) ) {
		$html = (string) $render( $attributes );

		/**
		 * Filters how long a block's HTML is cached, in seconds. Changes to
		 * products and terms clear it sooner.
		 *
		 * @param int    $seconds    Default one day.
		 * @param string $block      'grid' or 'showcase'.
		 * @param array  $attributes Block attributes.
		 */
		$expiration = (int) apply_filters( 'woo_taxonomy_blocks_cache_expiration', DAY_IN_SECONDS, $block, $attributes );
		set_transient( $key, $html, max( 60, $expiration ) );
	}

	return tswc_fill_uid( $html );
}

/**
 * Replace the uid token of cached markup with an id unique on this page.
 *
 * @param string $html Block markup.
 */
function tswc_fill_uid( string $html ): string {
	if ( ! str_contains( $html, TSWC_UID_TOKEN ) ) {
		return $html;
	}
	return str_replace( TSWC_UID_TOKEN, wp_unique_id( 'wtb-grid-' ), $html );
}

/**
 * A product, a product term or an attachment changed.
 *
 * @param int|string $id Post or term ID (unused).
 */
function tswc_flush_on_change( $id = 0 ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- the hooks pass it.
	tswc_bump_cache_version();
}

/**
 * A post was deleted, trashed or restored: flush when it is a product or an
 * attachment.
 *
 * @param int $post_id The post.
 */
function tswc_flush_on_post_change( $post_id ): void {
	if ( in_array( get_post_type( (int) $post_id ), array( 'product', 'product_variation', 'attachment' ), true ) ) {
		tswc_bump_cache_version();
	}
}

/**
 * A term or its meta changed: flush when the taxonomy is a product one.
 *
 * @param int    $term_id  The term.
 * @param int    $tt_id    Term taxonomy ID (unused).
 * @param string $taxonomy The taxonomy.
 */
function tswc_flush_on_term_change( $term_id, $tt_id = 0, $taxonomy = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassAfterLastUsed -- the hooks pass it.
	if ( '' === $taxonomy ) {
		$term     = get_term( (int) $term_id );
		$taxonomy = $term instanceof WP_Term ? $term->taxonomy : '';
	}
	if ( is_string( $taxonomy ) && in_array( $taxonomy, get_object_taxonomies( 'product', 'names' ), true ) ) {
		tswc_bump_cache_version();
	}
}

/**
 * A term count changed (a product was published or removed).
 *
 * @param int    $tt_id    Term taxonomy ID (unused).
 * @param string $taxonomy The taxonomy.
 */
function tswc_flush_on_term_count( $tt_id, $taxonomy = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- the hook passes it.
	if ( is_string( $taxonomy ) && in_array( $taxonomy, get_object_taxonomies( 'product', 'names' ), true ) ) {
		tswc_bump_cache_version();
	}
}

/**
 * Term meta changed (images, WooCommerce's order): flush for product terms.
 *
 * @param int $meta_id Meta ID (unused).
 * @param int $term_id The term.
 */
function tswc_flush_on_term_meta_change( $meta_id, $term_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- the hooks pass it.
	tswc_flush_on_term_change( $term_id );
}

/**
 * Remove every cached block from the options table. The object cache entries
 * are left to expire: the version moves on, so they are never read again.
 */
function tswc_delete_cached_html(): void {
	global $wpdb;
	$like    = $wpdb->esc_like( '_transient_' . TSWC_CACHE_PREFIX ) . '%';
	$timeout = $wpdb->esc_like( '_transient_timeout_' . TSWC_CACHE_PREFIX ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $timeout ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- removing the plugin's own transients by prefix.
	tswc_bump_cache_version();
}
