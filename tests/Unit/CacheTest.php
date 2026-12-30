<?php
/**
 * The block HTML cache.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

class CacheTest extends TestCase {

	/** @var array<string, string> Transients set in the test. */
	private array $store = array();

	/** @var array<string, int> Expiration of each transient. */
	private array $expires = array();

	/** @var string The wtb_cache setting. */
	private string $setting = 'yes';

	/** @var string The locale. */
	private string $locale = 'bg_BG';

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'get_option' )->alias(
			fn( $name, $default = false ) => match ( $name ) {
				'wtb_cache'          => $this->setting,
				'tswc_cache_version' => 'v1',
				default              => $default,
			}
		);
		Functions\when( 'get_transient' )->alias( fn( $key ) => $this->store[ $key ] ?? false );
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value, $expiration ) {
				$this->store[ $key ]   = $value;
				$this->expires[ $key ] = $expiration;
				return true;
			}
		);
		Functions\when( 'determine_locale' )->alias( fn() => $this->locale );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		$uid = 0;
		Functions\when( 'wp_unique_id' )->alias(
			static function ( $prefix = '' ) use ( &$uid ) {
				return $prefix . ++$uid;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/** A render callback that counts its calls. */
	private function renderer( int &$calls, string $html = '<div>cards</div>' ): callable {
		return static function () use ( &$calls, $html ) {
			++$calls;
			return $html;
		};
	}

	public function test_second_render_comes_from_the_cache(): void {
		$calls  = 0;
		$render = $this->renderer( $calls );

		$this->assertSame( '<div>cards</div>', tswc_cached_render( 'grid', array( 'limit' => 4 ), $render ) );
		$this->assertSame( '<div>cards</div>', tswc_cached_render( 'grid', array( 'limit' => 4 ), $render ) );

		$this->assertSame( 1, $calls );
		$this->assertCount( 1, $this->store );
		$this->assertStringStartsWith( 'tswc_html_', array_key_first( $this->store ) );
		$this->assertSame( DAY_IN_SECONDS, $this->expires[ array_key_first( $this->store ) ] );
	}

	public function test_different_attributes_are_cached_apart(): void {
		$calls  = 0;
		$render = $this->renderer( $calls );

		tswc_cached_render( 'grid', array( 'limit' => 4 ), $render );
		tswc_cached_render( 'grid', array( 'limit' => 5 ), $render );
		tswc_cached_render( 'showcase', array( 'limit' => 4 ), $render );

		$this->assertSame( 3, $calls );
	}

	public function test_attribute_order_does_not_matter(): void {
		$this->assertSame(
			tswc_cache_key( 'grid', array( 'a' => 1, 'b' => 2 ) ),
			tswc_cache_key( 'grid', array( 'b' => 2, 'a' => 1 ) )
		);
	}

	public function test_each_language_has_its_own_cache(): void {
		$bg           = tswc_cache_key( 'grid', array() );
		$this->locale = 'en_US';
		$this->assertNotSame( $bg, tswc_cache_key( 'grid', array() ) );
	}

	public function test_a_new_cache_version_renders_afresh(): void {
		$before = tswc_cache_key( 'grid', array() );
		Functions\when( 'get_option' )->justReturn( 'v2' );

		$this->assertNotSame( $before, tswc_cache_key( 'grid', array() ) );
	}

	public function test_random_order_is_never_cached(): void {
		$calls  = 0;
		$render = $this->renderer( $calls );
		Functions\expect( 'set_transient' )->never();

		tswc_cached_render( 'grid', array( 'orderby' => 'random' ), $render );
		tswc_cached_render( 'grid', array( 'orderby' => 'random' ), $render );

		$this->assertSame( 2, $calls );
	}

	public function test_the_setting_turns_the_cache_off(): void {
		$this->setting = 'no';
		$calls         = 0;
		$render        = $this->renderer( $calls );

		tswc_cached_render( 'grid', array(), $render );
		tswc_cached_render( 'grid', array(), $render );

		$this->assertSame( 2, $calls );
		$this->assertSame( array(), $this->store );
	}

	public function test_a_filter_can_turn_the_cache_off(): void {
		Filters\expectApplied( 'woo_taxonomy_blocks_cache_enabled' )->twice()->with( true, 'showcase', array() )->andReturn( false );
		$calls  = 0;
		$render = $this->renderer( $calls );

		tswc_cached_render( 'showcase', array(), $render );
		tswc_cached_render( 'showcase', array(), $render );

		$this->assertSame( 2, $calls );
	}

	public function test_expiration_filter_has_a_floor(): void {
		Filters\expectApplied( 'woo_taxonomy_blocks_cache_expiration' )->once()->andReturn( 5 );
		$calls = 0;

		tswc_cached_render( 'grid', array(), $this->renderer( $calls ) );

		$this->assertSame( 60, $this->expires[ array_key_first( $this->store ) ] );
	}

	public function test_cached_markup_gets_new_ids_on_every_render(): void {
		$calls  = 0;
		$markup = '<nav><a href="#' . TSWC_UID_TOKEN . '-A">A</a></nav><div id="' . TSWC_UID_TOKEN . '-A"></div>';
		$render = $this->renderer( $calls, $markup );

		$first  = tswc_cached_render( 'grid', array( 'showAlphabetFilter' => true ), $render );
		$second = tswc_cached_render( 'grid', array( 'showAlphabetFilter' => true ), $render );

		$this->assertSame( 1, $calls );
		$this->assertSame( '<nav><a href="#wtb-grid-1-A">A</a></nav><div id="wtb-grid-1-A"></div>', $first );
		$this->assertSame( '<nav><a href="#wtb-grid-2-A">A</a></nav><div id="wtb-grid-2-A"></div>', $second );
		$this->assertStringContainsString( TSWC_UID_TOKEN, (string) reset( $this->store ) );
	}

	// ── Flushing ──────────────────────────────────────────────────────────────

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_bump_writes_a_new_version_once_per_request(): void {
		Functions\expect( 'update_option' )->once()->with( 'tswc_cache_version', \Mockery::type( 'string' ), true );

		$first = tswc_bump_cache_version();
		$this->assertSame( $first, tswc_bump_cache_version() );
	}

	/**
	 * Calls that change the cache version, and calls that do not.
	 *
	 * @return array<string, array{string, array<int, int|string>, bool}>
	 */
	public static function changes(): array {
		return array(
			'product saved'          => array( 'tswc_flush_on_change', array( 1 ), true ),
			'product deleted'        => array( 'tswc_flush_on_post_change', array( 1 ), true ),
			'variation deleted'      => array( 'tswc_flush_on_post_change', array( 4 ), true ),
			'attachment deleted'     => array( 'tswc_flush_on_post_change', array( 2 ), true ),
			'page deleted'           => array( 'tswc_flush_on_post_change', array( 3 ), false ),
			'category edited'        => array( 'tswc_flush_on_term_change', array( 5, 6, 'product_cat' ), true ),
			'post category edited'   => array( 'tswc_flush_on_term_change', array( 5, 6, 'category' ), false ),
			'tag count changed'      => array( 'tswc_flush_on_term_count', array( 6, 'product_tag' ), true ),
			'post tag count changed' => array( 'tswc_flush_on_term_count', array( 6, 'post_tag' ), false ),
			'category image changed' => array( 'tswc_flush_on_term_meta_change', array( 1, 7 ), true ),
			'post term meta changed' => array( 'tswc_flush_on_term_meta_change', array( 1, 8 ), false ),
		);
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	#[DataProvider( 'changes' )]
	public function test_changes_to_shop_data_renew_the_cache( string $change, array $args, bool $flushes ): void {
		$cat           = new WP_Term();
		$cat->taxonomy = 'product_cat';
		$tag           = new WP_Term();
		$tag->taxonomy = 'post_tag';
		Functions\when( 'get_post_type' )->alias( static fn( $id ) => array( 1 => 'product', 2 => 'attachment', 3 => 'page', 4 => 'product_variation' )[ $id ] ?? false );
		Functions\when( 'get_term' )->alias( static fn( $id ) => 7 === $id ? $cat : $tag );
		Functions\when( 'get_object_taxonomies' )->justReturn( array( 'product_cat', 'product_tag', 'product_brand' ) );
		Functions\expect( 'update_option' )->times( $flushes ? 1 : 0 )->with( 'tswc_cache_version', \Mockery::type( 'string' ), true );

		$change( ...$args );
		$this->addToAssertionCount( 1 );
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_turning_the_setting_off_or_on_deletes_the_cached_html(): void {
		global $wpdb;
		$wpdb = new class() {
			public string $options = 'wp_options';
			public array $queries  = array();
			public function esc_like( string $text ): string {
				return addcslashes( $text, '_%\\' );
			}
			public function prepare( string $query, ...$args ): string {
				return vsprintf( str_replace( '%s', "'%s'", $query ), $args );
			}
			public function query( string $query ): int {
				$this->queries[] = $query;
				return 1;
			}
		};
		Functions\expect( 'update_option' )->once();

		tswc_delete_cached_html();

		$this->assertCount( 1, $wpdb->queries );
		$this->assertStringContainsString( "LIKE '\\_transient\\_tswc\\_html\\_%'", $wpdb->queries[0] );
		$this->assertStringContainsString( "LIKE '\\_transient\\_timeout\\_tswc\\_html\\_%'", $wpdb->queries[0] );
	}

	public function test_a_missing_version_is_created(): void {
		Functions\when( 'get_option' )->justReturn( false );
		Functions\expect( 'update_option' )->once();

		$this->assertNotSame( '', tswc_cache_version() );
	}
}
