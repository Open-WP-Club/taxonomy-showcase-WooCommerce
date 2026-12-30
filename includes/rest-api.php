<?php
/**
 * REST route that lists the product taxonomies for the block editors.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register GET woo-taxonomy-blocks/v1/taxonomies.
 */
function tswc_register_rest_routes(): void {
	register_rest_route(
		'woo-taxonomy-blocks/v1',
		'/taxonomies',
		array(
			'methods'             => 'GET',
			'callback'            => 'tswc_rest_get_taxonomies',
			'permission_callback' => 'tswc_rest_can_list_taxonomies',
		)
	);
	register_rest_route(
		'woo-taxonomy-blocks/v1',
		'/terms',
		array(
			'methods'             => 'GET',
			'callback'            => 'tswc_rest_get_terms',
			'permission_callback' => 'tswc_rest_can_list_taxonomies',
			'args'                => array(
				'taxonomy' => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_key',
				),
				'search'   => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'include'  => array(
					'type'    => 'array',
					'items'   => array( 'type' => 'integer' ),
					'default' => array(),
				),
			),
		)
	);
}

/**
 * Only people who can edit posts use the block editors.
 */
function tswc_rest_can_list_taxonomies(): bool {
	return current_user_can( 'edit_posts' );
}

/**
 * The public product taxonomies, as select options.
 *
 * @return array<int, array{value: string, label: string}>
 */
function tswc_rest_get_taxonomies(): array {
	$result = array();
	foreach ( get_object_taxonomies( 'product', 'objects' ) as $taxonomy ) {
		if ( ! $taxonomy->publicly_queryable ) {
			continue;
		}
		$result[] = array(
			'value' => $taxonomy->name,
			'label' => $taxonomy->label,
		);
	}
	return $result;
}

/**
 * Terms of a product taxonomy for the term picker: the ones searched for, or
 * the ones already picked (include), as id and name.
 *
 * @param WP_REST_Request $request The request.
 * @return array<int, array{id: int, name: string}>|WP_Error
 */
function tswc_rest_get_terms( $request ) {
	$taxonomy = (string) $request->get_param( 'taxonomy' );
	if ( ! in_array( $taxonomy, get_object_taxonomies( 'product', 'names' ), true ) ) {
		return new WP_Error( 'tswc_invalid_taxonomy', __( 'That is not a product taxonomy.', 'taxonomy-showcase-woocommerce' ), array( 'status' => 400 ) );
	}

	$args    = array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'number'     => 50,
		'orderby'    => 'name',
	);
	$include = tswc_sanitize_ids( $request->get_param( 'include' ) );
	if ( $include ) {
		$args['include'] = $include;
		$args['number']  = count( $include );
		$args['orderby'] = 'include';
	} else {
		$search = (string) $request->get_param( 'search' );
		if ( '' !== $search ) {
			$args['search'] = $search;
		}
	}

	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$result = array();
	foreach ( $terms as $term ) {
		$result[] = array(
			'id'   => (int) $term->term_id,
			'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
		);
	}
	return $result;
}
