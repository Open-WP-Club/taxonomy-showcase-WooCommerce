<?php
/**
 * The plugin header, the hooks and the Plugins screen links.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

class PluginTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubEscapeFunctions();
		Functions\stubTranslationFunctions();
		Functions\when( 'plugin_basename' )->justReturn( 'taxonomy-showcase-woocommerce/taxonomy-showcase-woocommerce.php' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function header( string $name ): string {
		$source = (string) file_get_contents( TSWC_FILE );
		preg_match( '/^ \* ' . preg_quote( $name, '/' ) . ':\s*(.+)$/m', $source, $m );
		return trim( $m[1] ?? '' );
	}

	public function test_header(): void {
		$this->assertSame( 'Open WP Club', $this->header( 'Author' ) );
		$this->assertSame( 'https://openwpclub.com/', $this->header( 'Author URI' ) );
		$this->assertSame( 'taxonomy-showcase-woocommerce', $this->header( 'Text Domain' ) );
		$this->assertSame( '/languages', $this->header( 'Domain Path' ) );
		$this->assertSame( '8.2', $this->header( 'Requires PHP' ) );
		$this->assertSame( 'GPL v2 or later', $this->header( 'License' ) );
		$this->assertSame( 'https://github.com/Open-WP-Club/taxonomy-showcase-WooCommerce', $this->header( 'Plugin URI' ) );
	}

	public function test_version_constant_and_package_json_match_the_header(): void {
		$version = $this->header( 'Version' );
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $version );
		$this->assertStringContainsString( "define( 'TSWC_VERSION', '" . $version . "' );", (string) file_get_contents( TSWC_FILE ) );
		$package = json_decode( (string) file_get_contents( TSWC_DIR . 'package.json' ), true );
		$this->assertSame( $version, $package['version'] );
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_main_file_registers_every_hook(): void {
		Functions\when( 'plugin_dir_path' )->justReturn( TSWC_DIR );
		Functions\when( 'plugin_dir_url' )->justReturn( TSWC_URL );

		// The constants are already defined by the bootstrap; define() only warns.
		set_error_handler( static fn() => true, E_WARNING );
		require TSWC_FILE;
		restore_error_handler();

		$this->assertSame( 10, has_action( 'init', 'tswc_load_textdomain' ) );
		$this->assertSame( 10, has_action( 'init', 'tswc_register_blocks' ) );
		$this->assertSame( 20, has_action( 'init', 'tswc_register_term_image_fields' ) );
		$this->assertNotFalse( has_action( 'admin_enqueue_scripts', 'tswc_enqueue_term_image_assets' ) );
		$this->assertNotFalse( has_action( 'admin_notices', 'tswc_missing_build_notice' ) );
		$this->assertNotFalse( has_action( 'rest_api_init', 'tswc_register_rest_routes' ) );
		$this->assertNotFalse( has_action( 'before_woocommerce_init', 'tswc_declare_wc_compatibility' ) );
		$this->assertNotFalse( has_filter( 'woocommerce_get_settings_products', 'tswc_add_settings' ) );
		$this->assertNotFalse( has_filter( 'plugin_action_links_taxonomy-showcase-woocommerce/taxonomy-showcase-woocommerce.php', 'tswc_plugin_action_links' ) );
		$this->assertNotFalse( has_filter( 'plugin_row_meta', 'tswc_plugin_row_meta' ) );
	}

	public function test_settings_link_comes_first(): void {
		Functions\when( 'admin_url' )->alias( static fn( $path ) => 'https://shop.test/wp-admin/' . $path );

		$links = tswc_plugin_action_links( array( 'deactivate' => '<a>Deactivate</a>' ) );

		$this->assertStringContainsString( 'page=wc-settings&tab=products', $links[0] );
		$this->assertStringContainsString( '>Settings<', $links[0] );
		$this->assertCount( 2, $links );
	}

	public function test_row_meta_only_on_this_plugin(): void {
		$this->assertSame( array( 'x' ), tswc_plugin_row_meta( array( 'x' ), 'other/other.php' ) );

		$links = tswc_plugin_row_meta( array(), 'taxonomy-showcase-woocommerce/taxonomy-showcase-woocommerce.php' );
		$this->assertCount( 2, $links );
		$this->assertStringContainsString( '#readme', $links[0] );
		$this->assertStringContainsString( '/issues', $links[1] );
	}

	public function test_keep_data_setting_is_added_to_the_general_section_only(): void {
		$this->assertSame( array(), tswc_add_settings( array(), 'inventory' ) );

		$settings = tswc_add_settings( array(), '' );
		$ids      = array_column( $settings, 'id' );
		$this->assertContains( 'wtb_keep_data', $ids );
		$this->assertContains( 'wtb_cache', $ids );
		$this->assertSame( 'no', $settings[1]['default'] );
		$this->assertSame( 'yes', $settings[2]['default'] );
		$this->assertSame( 'sectionend', $settings[3]['type'] );
	}

	public function test_rest_route_needs_edit_posts(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'edit_posts' )->andReturn( false );

		$this->assertFalse( tswc_rest_can_list_taxonomies() );
	}

	public function test_rest_route_is_registered(): void {
		Functions\expect( 'register_rest_route' )
			->once()
			->with( 'woo-taxonomy-blocks/v1', '/taxonomies', \Mockery::on( static fn( $args ) => 'GET' === $args['methods'] && 'tswc_rest_can_list_taxonomies' === $args['permission_callback'] ) );

		tswc_register_rest_routes();
		$this->addToAssertionCount( 1 );
	}

	public function test_uninstall_stops_outside_wordpress_uninstall(): void {
		$source = (string) file_get_contents( TSWC_DIR . 'uninstall.php' );
		$this->assertStringContainsString( "defined( 'WP_UNINSTALL_PLUGIN' )", $source );
		$this->assertStringContainsString( "delete_option( 'wtb_keep_data' )", $source );
		$this->assertStringContainsString( "delete_option( 'wtb_cache' )", $source );
		$this->assertStringContainsString( "delete_option( 'tswc_cache_version' )", $source );
		$this->assertStringContainsString( 'tswc\\\\_html', $source );
		$this->assertStringContainsString( "'wtb_image_id'", $source );
	}
}
