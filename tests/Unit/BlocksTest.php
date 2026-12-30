<?php
/**
 * The attribute helpers and block registration.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BlocksTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/** @return array<string, array{mixed, string}> */
	public static function colors(): array {
		return array(
			'short hex'       => array( '#fff', '#fff' ),
			'long hex'        => array( '#A1b2C3', '#A1b2C3' ),
			'hex with alpha'  => array( '#00000080', '#00000080' ),
			'rgba'            => array( 'rgba(0, 0, 0, 0.5)', 'rgba(0, 0, 0, 0.5)' ),
			'hsl'             => array( 'hsl(120, 50%, 50%)', 'hsl(120, 50%, 50%)' ),
			'name'            => array( 'transparent', 'transparent' ),
			'padded'          => array( ' #fff ', '#fff' ),
			'declaration end' => array( '#fff;color:red', 'DEFAULT' ),
			'url'             => array( 'url(https://evil.test)', 'DEFAULT' ),
			'css var'         => array( 'var(--x)', 'DEFAULT' ),
			'empty'           => array( '', 'DEFAULT' ),
			'not a string'    => array( array( '#fff' ), 'DEFAULT' ),
			'null'            => array( null, 'DEFAULT' ),
		);
	}

	#[DataProvider( 'colors' )]
	public function test_sanitize_css_color( mixed $value, string $expected ): void {
		$this->assertSame( $expected, tswc_sanitize_css_color( $value, 'DEFAULT' ) );
	}

	public function test_sanitize_choice(): void {
		$this->assertSame( 'b', tswc_sanitize_choice( 'b', array( 'a', 'b' ), 'a' ) );
		$this->assertSame( 'a', tswc_sanitize_choice( 'B', array( 'a', 'b' ), 'a' ) );
		$this->assertSame( 'a', tswc_sanitize_choice( 1, array( 'a', '1' ), 'a' ) );
		$this->assertSame( 'a', tswc_sanitize_choice( null, array( 'a', 'b' ), 'a' ) );
	}

	public function test_sanitize_ids(): void {
		Functions\when( 'absint' )->alias( static fn( $v ) => abs( (int) $v ) );

		$this->assertSame( array( 3, 4, 8 ), tswc_sanitize_ids( array( 3, '4', 0, 'x', -8 ) ) );
		$this->assertSame( array(), tswc_sanitize_ids( '3,4' ) );
		$this->assertSame( array(), tswc_sanitize_ids( null ) );
	}

	/** @return array<string, array{string, string}> */
	public static function letters(): array {
		return array(
			'upper'             => array( 'Shoes', 'S' ),
			'lower'             => array( 'shoes', 'S' ),
			'leading space'     => array( '  bags', 'B' ),
			'digit'             => array( '9 Lives', '#' ),
			'symbol'            => array( '&Co', '#' ),
			'empty'             => array( '', '#' ),
			'latin accent'      => array( 'Élan', 'E' ),
			'latin breve'       => array( 'ăpple', 'A' ),
			'german umlaut'     => array( 'Ärger', 'A' ),
			'bulgarian'         => array( 'Обувки', 'О' ),
			'bulgarian lower'   => array( 'чанти', 'Ч' ),
			'bulgarian ъ'       => array( 'ъгъл', 'Ъ' ),
			'greek'             => array( 'ωμέγα', 'Ω' ),
		);
	}

	public function test_letter_anchor_is_ascii(): void {
		$this->assertSame( 'A', tswc_letter_anchor( 'A' ) );
		$this->assertSame( 'other', tswc_letter_anchor( '#' ) );
		$this->assertSame( 'u411', tswc_letter_anchor( 'Б' ) );
		$this->assertSame( 'u42f', tswc_letter_anchor( 'Я' ) );
	}

	#[DataProvider( 'letters' )]
	public function test_term_letter( string $name, string $letter ): void {
		$this->assertSame( $letter, tswc_term_letter( $name ) );
	}

	public function test_register_blocks_registers_both_built_blocks_with_their_translations(): void {
		$built = is_file( TSWC_DIR . 'build/taxonomy-grid/block.json' ) && is_file( TSWC_DIR . 'build/taxonomy-showcase/block.json' );
		if ( ! $built ) {
			Functions\expect( 'register_block_type' )->never();
			Functions\expect( 'wp_set_script_translations' )->never();
		} else {
			Functions\expect( 'register_block_type' )
				->twice()
				->with( \Mockery::pattern( '#build/taxonomy-(grid|showcase)$#' ) )
				->andReturnUsing(
					static function ( $path ) {
						$type                        = new WP_Block_Type();
						$type->editor_script_handles = array( basename( $path ) . '-editor-script' );
						return $type;
					}
				);
			Functions\expect( 'wp_set_script_translations' )->once()->with( 'taxonomy-grid-editor-script', 'taxonomy-showcase-woocommerce', TSWC_DIR . 'languages' );
			Functions\expect( 'wp_set_script_translations' )->once()->with( 'taxonomy-showcase-editor-script', 'taxonomy-showcase-woocommerce', TSWC_DIR . 'languages' );
		}

		tswc_register_blocks();
		$this->addToAssertionCount( 1 );
	}

	public function test_bulgarian_translation_is_complete_and_built(): void {
		$dir = TSWC_DIR . 'languages/';
		$po  = (string) file_get_contents( $dir . 'taxonomy-showcase-woocommerce-bg_BG.po' );
		$pot = (string) file_get_contents( $dir . 'taxonomy-showcase-woocommerce.pot' );

		// Every string of the template is in the .po, and none is left empty.
		$this->assertSame( substr_count( $pot, "\nmsgid " ), substr_count( $po, "\nmsgid " ) );
		$this->assertDoesNotMatchRegularExpression( '/^msgstr(\[\d\])? ""\n\n/m', substr( $po, strpos( $po, "\n\n" ) + 2 ) . "\n" );
		$this->assertFileExists( $dir . 'taxonomy-showcase-woocommerce-bg_BG.mo' );

		$l10n = require $dir . 'taxonomy-showcase-woocommerce-bg_BG.l10n.php';
		$this->assertSame( 'taxonomy-showcase-woocommerce', $l10n['domain'] );
		$this->assertSame( 'Брой продукти', $l10n['messages']['Product count'] );
		$this->assertSame( "%d продукт\0%d продукта", $l10n['messages']['%d product'] );
		$this->assertSame( 'Решетка с таксономии', $l10n['messages']["block title\4Taxonomy Grid"] );

		// One JSON per editor script, named the way load_script_textdomain() looks for it.
		foreach ( array( 'taxonomy-grid', 'taxonomy-showcase' ) as $block ) {
			$file = $dir . 'taxonomy-showcase-woocommerce-bg_BG-' . md5( 'build/' . $block . '/index.js' ) . '.json';
			$this->assertFileExists( $file );
			$json = json_decode( (string) file_get_contents( $file ), true );
			$this->assertSame( array( 'Показвай всички термини' ), $json['locale_data']['messages']['Show all terms'] );
		}
	}

	public function test_missing_build_notice_is_for_administrators_only(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		ob_start();
		tswc_missing_build_notice();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_block_json_matches_the_render_defaults(): void {
		$grid     = json_decode( (string) file_get_contents( TSWC_DIR . 'src/taxonomy-grid/block.json' ), true );
		$showcase = json_decode( (string) file_get_contents( TSWC_DIR . 'src/taxonomy-showcase/block.json' ), true );

		foreach ( array( $grid, $showcase ) as $block ) {
			$this->assertSame( 'taxonomy-showcase-woocommerce', $block['textdomain'] );
			$this->assertSame( 'file:./render.php', $block['render'] );
			$this->assertSame( 'file:./style-index.css', $block['style'] );
			$this->assertStringStartsWith( 'woo-taxonomy-blocks/', $block['name'] );
		}

		$this->assertSame( 6, $grid['attributes']['limit']['default'] );
		$this->assertSame( 'name', $grid['attributes']['orderby']['default'] );
		$this->assertSame( '4/3', $grid['attributes']['aspectRatio']['default'] );
		$this->assertSame( 3, $showcase['attributes']['limit']['default'] );
		$this->assertSame( 'count', $showcase['attributes']['orderby']['default'] );
		$this->assertSame( 'outline', $showcase['attributes']['buttonStyle']['default'] );
	}

	public function test_block_scripts_import_their_styles(): void {
		// Without the import, wp-scripts builds no style-index.css and the
		// blocks show unstyled in the editor and on the site.
		foreach ( array( 'taxonomy-grid', 'taxonomy-showcase' ) as $block ) {
			$this->assertStringContainsString( "import './style.scss';", (string) file_get_contents( TSWC_DIR . 'src/' . $block . '/index.js' ) );
		}
	}

	public function test_editor_previews_are_not_interactive(): void {
		// A click on a link in the preview loads that page inside the editor
		// canvas; when the page may not be framed, the canvas turns
		// cross-origin and the editor crashes with a SecurityError.
		foreach ( array( 'taxonomy-grid', 'taxonomy-showcase' ) as $block ) {
			$source = (string) file_get_contents( TSWC_DIR . 'src/' . $block . '/edit.js' );
			$this->assertMatchesRegularExpression( '#<Disabled>\s*<ServerSideRender[^>]*?/>\s*</Disabled>#s', $source, $block );
			$this->assertSame( 1, substr_count( $source, '<ServerSideRender' ), $block );
		}
	}

	public function test_search_box_spans_the_whole_grid(): void {
		// The source, not the build: CI tests a checkout without build/.
		$scss = (string) file_get_contents( TSWC_DIR . 'src/taxonomy-grid/style.scss' );
		$this->assertMatchesRegularExpression( '#^\.wtb-search \{[^}]*?grid-column: 1 / -1;#m', $scss );
	}

	public function test_the_build_is_not_older_than_src(): void {
		// A build/ left from before a change calls functions that are gone
		// and breaks both blocks with a fatal error.
		foreach ( array( 'taxonomy-grid', 'taxonomy-showcase' ) as $block ) {
			$built = TSWC_DIR . 'build/' . $block;
			if ( ! is_dir( $built ) ) {
				$this->addToAssertionCount( 1 );
				continue;
			}
			$this->assertFileEquals( TSWC_DIR . 'src/' . $block . '/render.php', $built . '/render.php', "build/$block/render.php is out of date: run pnpm run build." );
			$this->assertSame(
				json_decode( (string) file_get_contents( TSWC_DIR . 'src/' . $block . '/block.json' ), true ),
				json_decode( (string) file_get_contents( $built . '/block.json' ), true ),
				"build/$block/block.json is out of date: run pnpm run build."
			);
		}
	}
}
