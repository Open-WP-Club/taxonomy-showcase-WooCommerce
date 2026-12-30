<?php
/**
 * Finds the image to show for a term.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Term image lookup with a fallback chain.
 */
class TSWC_Term_Image {

	/**
	 * Image IDs found in this request, by taxonomy and term ID.
	 *
	 * @var array<string, int>
	 */
	private static array $cache = array();

	/**
	 * Forget the images found so far.
	 */
	public static function reset_cache(): void {
		self::$cache = array();
	}

	/**
	 * Returns the attachment ID for a term's image using a fallback chain:
	 * 1. WooCommerce native thumbnail (product_cat)
	 * 2. Custom term meta (wtb_image_id) — set via our admin field
	 * 3. Featured image of the first product in the term
	 */
	public static function get_id( WP_Term $term ): int {
		$key = $term->taxonomy . '_' . $term->term_id;
		if ( array_key_exists( $key, self::$cache ) ) {
			return self::$cache[ $key ];
		}

		$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( ! $id ) {
			$id = (int) get_term_meta( $term->term_id, 'wtb_image_id', true );
		}

		if ( ! $id ) {
			$products = get_posts(
				array(
					'post_type'      => 'product',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product ID, cached per term.
						array(
							'taxonomy' => $term->taxonomy,
							'terms'    => $term->term_id,
						),
					),
					'post_status'    => 'publish',
				)
			);

			if ( $products ) {
				$id = (int) get_post_thumbnail_id( $products[0] );
			}
		}

		self::$cache[ $key ] = $id;
		return $id;
	}

	public static function get_url( WP_Term $term, string $size = 'medium', int $placeholder_id = 0 ): string {
		$id = self::get_id( $term );

		if ( ! $id && $placeholder_id ) {
			$id = $placeholder_id;
		}

		if ( $id ) {
			$src = wp_get_attachment_image_url( $id, $size );
			if ( $src ) {
				return $src;
			}
		}

		return '';
	}

	public static function get_srcset( WP_Term $term, string $size = 'medium', int $placeholder_id = 0 ): string {
		$id = self::get_id( $term );

		if ( ! $id && $placeholder_id ) {
			$id = $placeholder_id;
		}

		if ( $id ) {
			$srcset = wp_get_attachment_image_srcset( $id, $size );
			if ( $srcset ) {
				return $srcset;
			}
		}

		return '';
	}
}
