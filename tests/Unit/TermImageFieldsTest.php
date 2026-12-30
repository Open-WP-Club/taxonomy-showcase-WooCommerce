<?php
/**
 * The term image field, its taxonomies and the Image column.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class TermImageFieldsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'get_object_taxonomies' )->justReturn( array( 'product_type', 'product_cat', 'product_tag', 'product_brand', 'pa_color' ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_tags_and_attributes_get_the_field_categories_and_brands_do_not(): void {
		$taxonomies = tswc_get_image_field_taxonomies();

		$this->assertContains( 'product_tag', $taxonomies );
		$this->assertContains( 'pa_color', $taxonomies );
		// WooCommerce has its own thumbnail field for these: no second one.
		$this->assertNotContains( 'product_cat', $taxonomies );
		$this->assertNotContains( 'product_brand', $taxonomies );
	}

	public function test_tags_get_the_field_the_column_and_the_meta(): void {
		$actions = array();
		$filters = array();
		$meta    = array();
		Functions\when( 'add_action' )->alias(
			static function ( $hook, $callback ) use ( &$actions ) {
				$actions[ $hook ] = $callback;
			}
		);
		Functions\when( 'add_filter' )->alias(
			static function ( $hook, $callback ) use ( &$filters ) {
				$filters[ $hook ] = $callback;
			}
		);
		Functions\when( 'register_term_meta' )->alias(
			static function ( $taxonomy, $key ) use ( &$meta ) {
				$meta[] = $taxonomy . ':' . $key;
			}
		);

		tswc_register_term_image_fields();

		$this->assertContains( 'product_tag:wtb_image_id', $meta );
		$this->assertNotContains( 'product_brand:wtb_image_id', $meta );
		$this->assertSame( 'tswc_render_add_image_field', $actions['product_tag_add_form_fields'] );
		$this->assertSame( 'tswc_render_edit_image_field', $actions['product_tag_edit_form_fields'] );
		$this->assertSame( 'tswc_save_image_field', $actions['created_product_tag'] );
		$this->assertSame( 'tswc_save_image_field', $actions['edited_product_tag'] );
		$this->assertSame( 'tswc_add_image_column', $filters['manage_edit-product_tag_columns'] );
		$this->assertSame( 'tswc_render_image_column', $filters['manage_product_tag_custom_column'] );
		$this->assertArrayNotHasKey( 'manage_edit-product_brand_columns', $filters );
	}

	public function test_image_column_comes_after_the_checkbox(): void {
		$columns = tswc_add_image_column(
			array(
				'cb'   => '<input type="checkbox" />',
				'name' => 'Name',
				'slug' => 'Slug',
			)
		);

		$this->assertSame( array( 'cb', 'wtb_image', 'name', 'slug' ), array_keys( $columns ) );
		$this->assertSame( 'Image', $columns['wtb_image'] );
	}

	public function test_image_column_is_first_without_a_checkbox(): void {
		$this->assertSame( array( 'wtb_image', 'name' ), array_keys( tswc_add_image_column( array( 'name' => 'Name' ) ) ) );
	}

	public function test_image_column_shows_the_term_image(): void {
		Functions\expect( 'get_term_meta' )->once()->with( 7, 'wtb_image_id', true )->andReturn( '35' );
		Functions\expect( 'wp_get_attachment_image' )->once()->with( 35, array( 48, 48 ), false, array( 'class' => 'wtb-term-thumb' ) )->andReturn( '<img src="t.jpg" />' );

		$this->assertSame( '<img src="t.jpg" />', tswc_render_image_column( '', 'wtb_image', 7 ) );
	}

	public function test_image_column_without_an_image_shows_a_dash(): void {
		Functions\when( 'get_term_meta' )->justReturn( '' );
		Functions\expect( 'wp_get_attachment_image' )->never();

		$html = tswc_render_image_column( '', 'wtb_image', 7 );

		$this->assertStringContainsString( '–', $html );
		$this->assertStringContainsString( 'No image', $html );
	}

	public function test_image_column_leaves_other_columns_alone(): void {
		Functions\expect( 'get_term_meta' )->never();

		$this->assertSame( 'other', tswc_render_image_column( 'other', 'slug', 7 ) );
	}
}
