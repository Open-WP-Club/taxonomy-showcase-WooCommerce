<?php

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * The block render files are included the way WordPress includes them:
 * inside an output buffer, keeping only what they print. A render file that
 * returned its markup instead rendered an empty block.
 */
class RenderTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();
        Functions\stubEscapeFunctions();
        Functions\stubTranslationFunctions();
        Functions\stubs( [
            'taxonomy_exists'              => true,
            'get_block_wrapper_attributes' => 'class="wp-block"',
            'get_term_link'                => 'https://shop.test/category/shoes/',
            'get_term_meta'                => 0,
            'get_posts'                    => [],
            'wp_trim_words'                => static fn( $text ) => $text,
            'wp_unique_id'                 => static fn( $prefix = '' ) => $prefix . '1',
            'sanitize_html_class'          => static fn( $class ) => $class,
            'is_wp_error'                  => static fn( $thing ) => $thing instanceof WP_Error,
        ] );
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function term(): WP_Term {
        $t           = new WP_Term();
        $t->term_id  = 9001;
        $t->taxonomy = 'product_cat';
        $t->name     = 'Shoes';
        $t->count    = 3;
        return $t;
    }

    /** Include a render file as WordPress core does. */
    private function render( string $block, array $attributes ): string {
        $file = __DIR__ . '/../../src/' . $block . '/render.php';
        return ( static function () use ( $file, $attributes ) {
            $content = '';
            $block   = null;
            ob_start();
            require $file;
            return (string) ob_get_clean();
        } )();
    }

    public function test_grid_prints_its_cards(): void {
        Functions\when( 'get_terms' )->justReturn( [ $this->term() ] );

        $html = $this->render( 'taxonomy-grid', [ 'taxonomy' => 'product_cat' ] );

        $this->assertStringContainsString( 'wtb-card', $html );
        $this->assertStringContainsString( 'Shoes', $html );
    }

    public function test_showcase_prints_its_terms(): void {
        Functions\when( 'get_terms' )->justReturn( [ $this->term() ] );

        $html = $this->render( 'taxonomy-showcase', [ 'taxonomy' => 'product_cat' ] );

        $this->assertStringContainsString( 'Shoes', $html );
        $this->assertStringContainsString( 'https://shop.test/category/shoes/', $html );
    }

    public function test_grid_prints_nothing_without_terms(): void {
        Functions\when( 'get_terms' )->justReturn( [] );

        $this->assertSame( '', trim( $this->render( 'taxonomy-grid', [ 'taxonomy' => 'product_cat' ] ) ) );
    }
}
