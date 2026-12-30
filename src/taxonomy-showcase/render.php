<?php
/**
 * Server render of the Taxonomy Showcase block. WordPress includes this file inside
 * an output buffer and keeps what it prints; the markup comes from
 * includes/blocks.php.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

echo tswc_render_taxonomy_showcase( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the render function escapes every value.
