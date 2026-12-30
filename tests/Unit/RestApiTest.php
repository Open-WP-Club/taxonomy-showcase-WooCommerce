<?php

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class RestApiTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function makeTaxonomy( string $name, string $label, bool $public ): object {
        $tax                    = new stdClass();
        $tax->name              = $name;
        $tax->label             = $label;
        $tax->publicly_queryable = $public;
        return $tax;
    }

    // ── tswc_rest_get_taxonomies() ─────────────────────────────────────────────

    public function test_returns_only_publicly_queryable_taxonomies(): void {
        Functions\expect( 'get_object_taxonomies' )
            ->once()
            ->with( 'product', 'objects' )
            ->andReturn( [
                'product_cat'        => $this->makeTaxonomy( 'product_cat', 'Categories', true ),
                'product_visibility' => $this->makeTaxonomy( 'product_visibility', 'Visibility', false ),
                'product_tag'        => $this->makeTaxonomy( 'product_tag', 'Tags', true ),
            ] );

        $result = tswc_rest_get_taxonomies();

        $this->assertCount( 2, $result );
        $this->assertSame( 'product_cat', $result[0]['value'] );
        $this->assertSame( 'Categories',  $result[0]['label'] );
        $this->assertSame( 'product_tag', $result[1]['value'] );
        $this->assertSame( 'Tags',        $result[1]['label'] );
    }

    public function test_returns_empty_array_when_no_public_taxonomies(): void {
        Functions\expect( 'get_object_taxonomies' )
            ->once()
            ->with( 'product', 'objects' )
            ->andReturn( [
                'internal' => $this->makeTaxonomy( 'internal', 'Internal', false ),
            ] );

        $this->assertSame( [], tswc_rest_get_taxonomies() );
    }

    public function test_returns_empty_array_when_product_has_no_taxonomies(): void {
        Functions\expect( 'get_object_taxonomies' )
            ->once()
            ->with( 'product', 'objects' )
            ->andReturn( [] );

        $this->assertSame( [], tswc_rest_get_taxonomies() );
    }

    public function test_result_entries_contain_only_value_and_label_keys(): void {
        Functions\expect( 'get_object_taxonomies' )
            ->once()
            ->andReturn( [
                'product_cat' => $this->makeTaxonomy( 'product_cat', 'Categories', true ),
            ] );

        $result = tswc_rest_get_taxonomies();

        $this->assertArrayHasKey( 'value', $result[0] );
        $this->assertArrayHasKey( 'label', $result[0] );
        $this->assertCount( 2, $result[0] );
    }

    // ── tswc_rest_get_terms() ──────────────────────────────────────────────────

    private function request( array $params ): object {
        return new class( $params ) {
            public function __construct( private array $params ) {}
            public function get_param( string $key ) {
                return $this->params[ $key ] ?? null;
            }
        };
    }

    private function term( int $id, string $name ): WP_Term {
        $t          = new WP_Term();
        $t->term_id = $id;
        $t->name    = $name;
        return $t;
    }

    public function test_terms_refuses_a_taxonomy_that_is_not_for_products(): void {
        Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_cat' ] );
        Functions\when( '__' )->returnArg();
        Functions\expect( 'get_terms' )->never();

        $this->assertInstanceOf( WP_Error::class, tswc_rest_get_terms( $this->request( [ 'taxonomy' => 'category' ] ) ) );
    }

    public function test_terms_searches_by_name(): void {
        Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_cat' ] );
        Functions\when( 'absint' )->alias( static fn( $v ) => abs( (int) $v ) );
        Functions\when( 'is_wp_error' )->justReturn( false );
        Functions\expect( 'get_terms' )
            ->once()
            ->with( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 50, 'orderby' => 'name', 'search' => 'sho' ] )
            ->andReturn( [ $this->term( 4, 'Shoes &amp; Boots' ) ] );

        $result = tswc_rest_get_terms( $this->request( [ 'taxonomy' => 'product_cat', 'search' => 'sho', 'include' => [] ] ) );

        $this->assertSame( [ [ 'id' => 4, 'name' => 'Shoes & Boots' ] ], $result );
    }

    public function test_terms_returns_picked_terms_in_their_order(): void {
        Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_tag' ] );
        Functions\when( 'absint' )->alias( static fn( $v ) => abs( (int) $v ) );
        Functions\when( 'is_wp_error' )->justReturn( false );
        Functions\expect( 'get_terms' )
            ->once()
            ->with( [ 'taxonomy' => 'product_tag', 'hide_empty' => false, 'number' => 2, 'orderby' => 'include', 'include' => [ 8, 2 ] ] )
            ->andReturn( [ $this->term( 8, 'B' ), $this->term( 2, 'A' ) ] );

        $result = tswc_rest_get_terms( $this->request( [ 'taxonomy' => 'product_tag', 'search' => 'ignored', 'include' => [ '8', 2 ] ] ) );

        $this->assertSame( [ 8, 2 ], array_column( $result, 'id' ) );
    }
}
