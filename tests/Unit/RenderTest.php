<?php
/**
 * The two blocks' markup.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

declare( strict_types=1 );

use Brain\Monkey;
use Brain\Monkey\Functions;
use Brain\Monkey\Filters;
use PHPUnit\Framework\TestCase;

class RenderTest extends TestCase {

	/** @var array<string, mixed> The last get_terms() arguments. */
	private array $query = array();

	/** @var array<string, string> What get_block_wrapper_attributes() was given. */
	private array $wrapper = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		TSWC_Term_Image::reset_cache();
		Functions\stubEscapeFunctions();
		Functions\stubTranslationFunctions();
		Functions\stubs(
			array(
				'taxonomy_exists'              => static fn( $taxonomy ) => in_array( $taxonomy, array( 'product_cat', 'product_tag', 'product_brand' ), true ),
				'get_block_wrapper_attributes' => function ( array $extra ) {
					$this->wrapper = $extra;
					$out           = array();
					foreach ( $extra as $key => $value ) {
						$out[] = $key . '="' . $value . '"';
					}
					return implode( ' ', $out );
				},
				'get_term_link'                => static fn( $term ) => 'https://shop.test/t/' . $term->slug . '/',
				'get_term_meta'                => 0,
				// The cache has its own tests: render afresh here.
				'get_option'                   => 'no',
				'get_posts'                    => array(),
				'wp_get_attachment_image_url'  => false,
				'wp_get_attachment_image_srcset' => false,
				'wp_trim_words'                => static fn( $text ) => $text,
				'wp_unique_id'                 => static fn( $prefix = '' ) => $prefix . '1',
				'sanitize_key'                 => static fn( $key ) => strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $key ) ),
				'absint'                       => static fn( $v ) => abs( (int) $v ),
				'is_wp_error'                  => static fn( $thing ) => $thing instanceof WP_Error,
			)
		);
		$this->terms( array( 'Shoes' => 3 ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Make get_terms() return these terms, name => product count.
	 *
	 * @param array<string, int> $terms Terms.
	 */
	private function terms( array $terms ): void {
		$list = array();
		$id   = 100;
		foreach ( $terms as $name => $count ) {
			$t              = new WP_Term();
			$t->term_id     = ++$id;
			$t->taxonomy    = 'product_cat';
			$t->name        = (string) $name;
			$t->slug        = strtolower( (string) $name );
			$t->count       = $count;
			$t->description = $name . ' description';
			$list[]         = $t;
		}
		Functions\when( 'get_terms' )->alias(
			function ( array $args ) use ( $list ) {
				$this->query = $args;
				return $list;
			}
		);
	}

	/** Include a render file the way WordPress does: in an output buffer. */
	private function render_file( string $block, array $attributes ): string {
		$file = TSWC_DIR . 'src/' . $block . '/render.php';
		return ( static function () use ( $file, $attributes ) {
			ob_start();
			require $file;
			return (string) ob_get_clean();
		} )();
	}

	// ── Render files ──────────────────────────────────────────────────────────

	public function test_grid_render_file_prints_the_markup(): void {
		$html = $this->render_file( 'taxonomy-grid', array( 'taxonomy' => 'product_cat' ) );

		$this->assertStringContainsString( 'class="wtb-card" href="https://shop.test/t/shoes/"', $html );
		$this->assertStringContainsString( '<span class="wtb-card__name">Shoes</span>', $html );
		$this->assertStringContainsString( '3 products', $html );
	}

	public function test_showcase_render_file_prints_the_markup(): void {
		$html = $this->render_file( 'taxonomy-showcase', array( 'taxonomy' => 'product_cat' ) );

		$this->assertStringContainsString( '<span class="wtb-showcase-item__name">Shoes</span>', $html );
		$this->assertStringContainsString( 'https://shop.test/t/shoes/', $html );
		$this->assertStringContainsString( 'Shoes description', $html );
	}

	public function test_render_files_print_nothing_without_terms(): void {
		$this->terms( array() );

		$this->assertSame( '', trim( $this->render_file( 'taxonomy-grid', array() ) ) );
		$this->assertSame( '', trim( $this->render_file( 'taxonomy-showcase', array() ) ) );
	}

	public function test_nothing_is_rendered_for_a_missing_taxonomy(): void {
		Functions\expect( 'get_terms' )->never();

		$this->assertSame( '', tswc_render_taxonomy_grid( array( 'taxonomy' => 'pa_gone' ) ) );
		$this->assertSame( '', tswc_render_taxonomy_showcase( array( 'taxonomy' => 'pa_gone' ) ) );
	}

	public function test_nothing_is_rendered_when_get_terms_fails(): void {
		Functions\when( 'get_terms' )->justReturn( new WP_Error( 'db' ) );

		$this->assertSame( '', tswc_render_taxonomy_grid( array() ) );
		$this->assertSame( '', tswc_render_taxonomy_showcase( array() ) );
	}

	// ── Grid ──────────────────────────────────────────────────────────────────

	public function test_grid_defaults_match_block_json(): void {
		tswc_render_taxonomy_grid( array() );

		$this->assertSame(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'number'     => 6,
				'orderby'    => 'name',
				'order'      => 'ASC',
			),
			$this->query
		);
		$this->assertSame( 'wtb-taxonomy-grid wtb-columns-3 wtb-hover-lift wtb-has-shadow', $this->wrapper['class'] );
		$this->assertSame( '--wtb-columns:3;--wtb-aspect-ratio:4/3;--wtb-border-radius:8px;--wtb-placeholder-color:#f0f0f0', $this->wrapper['style'] );
	}

	public function test_grid_passes_term_ids_and_exclusions_to_get_terms(): void {
		tswc_render_taxonomy_grid(
			array(
				'termIds'        => array( 5, '7', 0, -2 ),
				'excludeTermIds' => array( 9 ),
				'limit'          => 12,
				'orderby'        => 'count',
				'order'          => 'desc',
			)
		);

		$this->assertSame( array( 5, 7, 2 ), $this->query['include'] );
		$this->assertSame( array( 9 ), $this->query['exclude'] );
		$this->assertSame( 0, $this->query['number'], 'every picked term is shown' );
		$this->assertSame( 'count', $this->query['orderby'] );
		$this->assertSame( 'DESC', $this->query['order'] );
	}

	public function test_grid_rejects_unknown_order_values(): void {
		tswc_render_taxonomy_grid(
			array(
				'orderby' => 'meta_value; DROP',
				'order'   => 'sideways',
				'limit'   => -5,
			)
		);

		$this->assertSame( 'name', $this->query['orderby'] );
		$this->assertSame( 'ASC', $this->query['order'] );
		$this->assertSame( 0, $this->query['number'] );
	}

	public function test_grid_keeps_css_injection_out_of_the_style_attribute(): void {
		tswc_render_taxonomy_grid(
			array(
				'aspectRatio'      => '1/1;background:url(https://evil.test/x)',
				'placeholderColor' => 'red;position:fixed',
				'hoverEffect'      => 'lift" onmouseover="x',
				'columns'          => 99,
			)
		);

		$this->assertSame( '--wtb-columns:6;--wtb-aspect-ratio:4/3;--wtb-border-radius:8px;--wtb-placeholder-color:#f0f0f0', $this->wrapper['style'] );
		$this->assertStringContainsString( 'wtb-hover-lift', $this->wrapper['class'] );
		$this->assertStringNotContainsString( 'onmouseover', $this->wrapper['class'] );
	}

	public function test_grid_card_escapes_the_term_name(): void {
		$this->terms( array( '<script>alert(1)</script>' => 1 ) );

		$html = tswc_render_taxonomy_grid( array() );

		$this->assertStringContainsString( '<span class="wtb-card__name">&lt;script&gt;alert(1)&lt;/script&gt;</span>', $html );
	}

	public function test_grid_uses_the_singular_count_label(): void {
		$this->terms( array( 'Hats' => 1 ) );

		$this->assertStringContainsString( '1 product<', tswc_render_taxonomy_grid( array() ) );
	}

	public function test_grid_can_hide_the_count_and_show_the_description(): void {
		$html = tswc_render_taxonomy_grid(
			array(
				'showCount'       => false,
				'showDescription' => true,
			)
		);

		$this->assertStringNotContainsString( 'wtb-card__count', $html );
		$this->assertStringContainsString( '<p class="wtb-card__description">Shoes description</p>', $html );
	}

	public function test_grid_card_shows_the_image_with_srcset(): void {
		Functions\when( 'get_term_meta' )->justReturn( 55 );
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://shop.test/shoes.jpg' );
		Functions\when( 'wp_get_attachment_image_srcset' )->justReturn( 'https://shop.test/shoes.jpg 300w' );
		$this->terms( array( 'Sandals' => 2 ) );

		$html = tswc_render_taxonomy_grid( array( 'columns' => 4 ) );

		$this->assertStringContainsString( 'src="https://shop.test/shoes.jpg"', $html );
		$this->assertStringContainsString( 'srcset="https://shop.test/shoes.jpg 300w"', $html );
		$this->assertStringContainsString( 'sizes="(max-width: 600px) 100vw, 25vw"', $html );
		$this->assertStringContainsString( 'alt="Sandals"', $html );
		$this->assertStringNotContainsString( 'wtb-card__placeholder', $html );
	}

	public function test_grid_card_without_an_image_shows_the_placeholder(): void {
		$this->assertStringContainsString( 'wtb-card__placeholder', tswc_render_taxonomy_grid( array() ) );
	}

	public function test_grid_search_box(): void {
		$html = tswc_render_taxonomy_grid(
			array(
				'showSearch'        => true,
				'searchPlaceholder' => 'Find a brand',
			)
		);

		$this->assertSame( '1', $this->wrapper['data-search'] );
		$this->assertStringContainsString( 'placeholder="Find a brand"', $html );
		$this->assertStringContainsString( 'aria-label="Filter terms"', $html );
	}

	public function test_grid_search_box_has_a_default_placeholder(): void {
		$this->assertStringContainsString( 'placeholder="Search…"', tswc_render_taxonomy_grid( array( 'showSearch' => true ) ) );
	}

	public function test_grid_alphabet_index_groups_terms_by_letter(): void {
		$this->terms(
			array(
				'Bags'    => 1,
				'apples'  => 1,
				'Boots'   => 1,
				'9 Lives' => 1,
				'&Co'     => 1,
			)
		);

		$html = tswc_render_taxonomy_grid(
			array(
				'showAlphabetFilter' => true,
				'orderby'            => 'count',
			)
		);

		$this->assertSame( 'name', $this->query['orderby'] );
		$this->assertSame( 'ASC', $this->query['order'] );
		$this->assertSame( '1', $this->wrapper['data-alpha'] );
		$this->assertStringContainsString( '<a class="wtb-alpha-nav__btn" href="#wtb-grid-1-A" data-letter="A">A</a>', $html );
		$this->assertStringContainsString( '<span class="wtb-alpha-nav__btn is-empty">C</span>', $html );
		$this->assertStringContainsString( 'href="#wtb-grid-1-other" data-letter="#"', $html );
		$this->assertSame( 3, substr_count( $html, 'class="wtb-letter-group"' ) );

		// The groups are A, B, then the "#" group last.
		$a     = strpos( $html, 'id="wtb-grid-1-A"' );
		$b     = strpos( $html, 'id="wtb-grid-1-B"' );
		$other = strpos( $html, 'id="wtb-grid-1-other"' );
		$this->assertTrue( $a < $b && $b < $other );
		$this->assertSame( 2, substr_count( substr( $html, $b, $other - $b ), 'class="wtb-card"' ) );
		$this->assertSame( 2, substr_count( substr( $html, $other ), 'class="wtb-card"' ) );
	}

	public function test_grid_filters_change_the_query_and_the_terms(): void {
		Filters\expectApplied( 'woo_taxonomy_blocks_grid_query_args' )
			->once()
			->andReturnUsing(
				static function ( array $args ) {
					$args['number'] = 2;
					return $args;
				}
			);
		Filters\expectApplied( 'woo_taxonomy_blocks_grid_term' )
			->once()
			->andReturnUsing(
				static function ( WP_Term $term ) {
					$term->name = 'Renamed';
					return $term;
				}
			);

		$html = tswc_render_taxonomy_grid( array() );

		$this->assertSame( 2, $this->query['number'] );
		$this->assertStringContainsString( 'Renamed', $html );
	}

	public function test_grid_skips_terms_without_a_link(): void {
		Functions\when( 'get_term_link' )->justReturn( new WP_Error( 'no link' ) );

		$this->assertStringNotContainsString( 'wtb-card"', tswc_render_taxonomy_grid( array() ) );
	}

	// ── Showcase ──────────────────────────────────────────────────────────────

	public function test_showcase_defaults_match_block_json(): void {
		$html = tswc_render_taxonomy_showcase( array() );

		$this->assertSame( 3, $this->query['number'] );
		$this->assertSame( 'count', $this->query['orderby'] );
		$this->assertSame( 'DESC', $this->query['order'] );
		$this->assertSame( 'wtb-taxonomy-showcase wtb-btn-outline', $this->wrapper['class'] );
		$this->assertSame(
			'--wtb-overlay-color:#000000;--wtb-overlay-opacity:0.4;--wtb-text-color:#ffffff;--wtb-border-radius:12px;--wtb-min-height:400px;--wtb-placeholder-color:#cccccc',
			$this->wrapper['style']
		);
		$this->assertStringContainsString( '<span class="wtb-showcase-item__button">Shop Now</span>', $html );
		$this->assertStringContainsString( 'wtb-showcase-item__placeholder', $html );
	}

	public function test_showcase_keeps_css_injection_out_of_the_style_attribute(): void {
		tswc_render_taxonomy_showcase(
			array(
				'overlayColor'   => '#123456;}body{display:none',
				'textColor'      => 'rgba(255, 255, 255, 0.8)',
				'overlayOpacity' => 250,
				'minHeight'      => 10,
				'buttonStyle'    => 'filled"><script>',
			)
		);

		$this->assertStringContainsString( '--wtb-overlay-color:#000000;', $this->wrapper['style'] );
		$this->assertStringContainsString( '--wtb-text-color:rgba(255, 255, 255, 0.8);', $this->wrapper['style'] );
		$this->assertStringContainsString( '--wtb-overlay-opacity:1;', $this->wrapper['style'] );
		$this->assertStringContainsString( '--wtb-min-height:100px;', $this->wrapper['style'] );
		$this->assertSame( 'wtb-taxonomy-showcase wtb-btn-outline', $this->wrapper['class'] );
	}

	public function test_showcase_without_button_text_has_no_button(): void {
		$this->assertStringNotContainsString( 'wtb-showcase-item__button', tswc_render_taxonomy_showcase( array( 'buttonText' => '' ) ) );
	}

	public function test_showcase_product_strip(): void {
		Functions\when( 'get_term_meta' )->justReturn( 55 );
		$product     = new WP_Post();
		$product->ID = 77;
		$seen = array();
		Functions\when( 'get_posts' )->alias(
			static function ( $args ) use ( $product, &$seen ) {
				$seen = $args;
				return array( $product );
			}
		);
		Functions\when( 'get_permalink' )->justReturn( 'https://shop.test/p/boot/' );
		Functions\when( 'get_the_post_thumbnail_url' )->justReturn( 'https://shop.test/boot.jpg' );
		Functions\when( 'get_the_title' )->justReturn( 'Boot & Co' );

		$html = tswc_render_taxonomy_showcase(
			array(
				'showProducts'    => true,
				'productsPerTerm' => 2,
			)
		);

		$this->assertStringContainsString( 'wtb-has-products', $this->wrapper['class'] );
		$this->assertStringContainsString( 'style="--wtb-product-columns:2"', $html );
		$this->assertStringContainsString( 'href="https://shop.test/p/boot/"', $html );
		$this->assertStringContainsString( 'alt="Boot &amp; Co"', $html );
		$this->assertSame( 2, $seen['posts_per_page'] );
		$this->assertSame( 'publish', $seen['post_status'] );
		$this->assertSame( 101, $seen['tax_query'][0]['terms'] );
	}

	public function test_showcase_filters_are_applied(): void {
		Filters\expectApplied( 'woo_taxonomy_blocks_showcase_query_args' )->once()->andReturnFirstArg();
		Filters\expectApplied( 'woo_taxonomy_blocks_showcase_term' )->once()->andReturnFirstArg();

		$this->assertStringContainsString( 'Shoes', tswc_render_taxonomy_showcase( array() ) );
	}

	// ── Order ─────────────────────────────────────────────────────────────────

	public function test_picked_order_keeps_the_order_of_the_picked_terms(): void {
		tswc_render_taxonomy_grid(
			array(
				'termIds' => array( 9, 3, 5 ),
				'orderby' => 'include',
			)
		);

		$this->assertSame( 'include', $this->query['orderby'] );
		$this->assertSame( array( 9, 3, 5 ), $this->query['include'] );
	}

	public function test_picked_order_without_picked_terms_uses_the_default_order(): void {
		tswc_render_taxonomy_grid( array( 'orderby' => 'include' ) );
		$this->assertSame( 'name', $this->query['orderby'] );

		tswc_render_taxonomy_showcase( array( 'orderby' => 'include' ) );
		$this->assertSame( 'count', $this->query['orderby'] );
	}

	public function test_custom_order_uses_woocommerce_menu_order_ascending(): void {
		tswc_render_taxonomy_showcase(
			array(
				'orderby' => 'menu_order',
				'order'   => 'DESC',
			)
		);

		$this->assertSame( 'menu_order', $this->query['orderby'] );
		$this->assertSame( 'ASC', $this->query['order'] );
	}

	public function test_random_order_picks_the_limit_from_a_larger_pool(): void {
		$this->terms(
			array(
				'A' => 1,
				'B' => 1,
				'C' => 1,
				'D' => 1,
				'E' => 1,
			)
		);

		$html = tswc_render_taxonomy_grid(
			array(
				'orderby' => 'random',
				'limit'   => 2,
			)
		);

		$this->assertSame( TSWC_RANDOM_POOL, $this->query['number'] );
		$this->assertSame( 'name', $this->query['orderby'] );
		$this->assertSame( 2, substr_count( $html, 'class="wtb-card"' ) );
	}

	// ── Show and hide ─────────────────────────────────────────────────────────

	public function test_grid_can_show_only_the_images(): void {
		$html = tswc_render_taxonomy_grid(
			array(
				'showName'  => false,
				'showCount' => false,
			)
		);

		$this->assertStringNotContainsString( 'wtb-card__body', $html );
		$this->assertStringNotContainsString( 'wtb-card__name', $html );
		$this->assertStringContainsString( 'wtb-card__image-wrap', $html );
		// The link still has a name for screen readers.
		$this->assertStringContainsString( 'class="wtb-card" href="https://shop.test/t/shoes/" aria-label="Shoes"', $html );
	}

	public function test_grid_without_the_name_still_shows_the_count(): void {
		$html = tswc_render_taxonomy_grid( array( 'showName' => false ) );

		$this->assertStringNotContainsString( 'wtb-card__name', $html );
		$this->assertStringContainsString( '<span class="wtb-card__count">3 products</span>', $html );
	}

	public function test_grid_can_hide_the_images(): void {
		Functions\expect( 'wp_get_attachment_image_url' )->never();

		$html = tswc_render_taxonomy_grid( array( 'showImage' => false ) );

		$this->assertStringNotContainsString( 'wtb-card__image-wrap', $html );
		$this->assertStringNotContainsString( 'aria-label', $html );
		$this->assertStringContainsString( 'wtb-card__name', $html );
	}

	public function test_grid_image_fit(): void {
		tswc_render_taxonomy_grid( array( 'imageFit' => 'contain' ) );
		$this->assertStringContainsString( 'wtb-fit-contain', $this->wrapper['class'] );

		tswc_render_taxonomy_grid( array( 'imageFit' => 'stretch' ) );
		$this->assertStringNotContainsString( 'wtb-fit-', $this->wrapper['class'] );
	}

	public function test_grid_title_is_below_the_image_by_default(): void {
		$html = tswc_render_taxonomy_grid( array() );

		$this->assertLessThan( strpos( $html, 'wtb-card__body' ), strpos( $html, 'wtb-card__image-wrap' ) );
		$this->assertStringNotContainsString( 'wtb-title-', $this->wrapper['class'] );
	}

	public function test_grid_title_can_go_above_the_image(): void {
		$html = tswc_render_taxonomy_grid( array( 'titlePosition' => 'above' ) );

		$this->assertLessThan( strpos( $html, 'wtb-card__image-wrap' ), strpos( $html, 'wtb-card__body' ) );
		$this->assertStringContainsString( 'wtb-title-above', $this->wrapper['class'] );
	}

	public function test_grid_title_can_go_over_the_image(): void {
		$html = tswc_render_taxonomy_grid( array( 'titlePosition' => 'overlay' ) );

		// The markup keeps the image first; CSS lays the title over it.
		$this->assertLessThan( strpos( $html, 'wtb-card__body' ), strpos( $html, 'wtb-card__image-wrap' ) );
		$this->assertStringContainsString( 'wtb-title-overlay', $this->wrapper['class'] );
	}

	public function test_grid_title_position_needs_an_image_and_a_known_value(): void {
		tswc_render_taxonomy_grid(
			array(
				'titlePosition' => 'overlay',
				'showImage'     => false,
			)
		);
		$this->assertStringNotContainsString( 'wtb-title-', $this->wrapper['class'] );

		tswc_render_taxonomy_grid( array( 'titlePosition' => '" onmouseover="x' ) );
		$this->assertStringNotContainsString( 'wtb-title-', $this->wrapper['class'] );
	}

	public function test_grid_plain_style_has_no_frame_or_shadow(): void {
		tswc_render_taxonomy_grid(
			array(
				'cardStyle'  => 'plain',
				'cardShadow' => true,
			)
		);

		$this->assertStringContainsString( 'wtb-style-plain', $this->wrapper['class'] );
		$this->assertStringNotContainsString( 'wtb-has-shadow', $this->wrapper['class'] );

		tswc_render_taxonomy_grid( array( 'cardStyle' => 'fancy' ) );
		$this->assertStringNotContainsString( 'wtb-style-', $this->wrapper['class'] );
		$this->assertStringContainsString( 'wtb-has-shadow', $this->wrapper['class'] );
	}

	public function test_grid_text_alignment(): void {
		tswc_render_taxonomy_grid( array( 'textAlign' => 'center' ) );
		$this->assertStringContainsString( 'wtb-align-center', $this->wrapper['class'] );

		tswc_render_taxonomy_grid( array( 'textAlign' => 'left' ) );
		$this->assertStringNotContainsString( 'wtb-align-', $this->wrapper['class'] );

		tswc_render_taxonomy_grid( array( 'textAlign' => 'justify' ) );
		$this->assertStringNotContainsString( 'wtb-align-', $this->wrapper['class'] );
	}

	public function test_grid_hover_effect_can_be_turned_off(): void {
		tswc_render_taxonomy_grid( array( 'hoverEffect' => 'none' ) );
		$this->assertStringContainsString( 'wtb-hover-none', $this->wrapper['class'] );
	}

	public function test_showcase_hover_effect_can_be_turned_off(): void {
		tswc_render_taxonomy_showcase( array( 'hoverEffect' => 'none' ) );
		$this->assertStringContainsString( 'wtb-hover-none', $this->wrapper['class'] );

		tswc_render_taxonomy_showcase( array( 'hoverEffect' => 'spin' ) );
		$this->assertStringNotContainsString( 'wtb-hover-', $this->wrapper['class'] );
	}

	public function test_grid_ids_are_unique_when_the_cache_is_off(): void {
		$html = tswc_render_taxonomy_grid( array( 'showAlphabetFilter' => true ) );

		$this->assertStringNotContainsString( TSWC_UID_TOKEN, $html );
	}

	public function test_showcase_can_show_only_the_images(): void {
		$html = tswc_render_taxonomy_showcase(
			array(
				'showName'        => false,
				'showCount'       => false,
				'showDescription' => false,
				'showButton'      => false,
			)
		);

		$this->assertStringContainsString( 'class="wtb-showcase-item wtb-showcase-item--bare"', $html );
		$this->assertStringNotContainsString( 'wtb-showcase-item__name', $html );
		$this->assertStringNotContainsString( 'wtb-showcase-item__button', $html );
		$this->assertStringContainsString( 'aria-label="Shoes"', $html );
	}

	public function test_showcase_hides_the_button_but_keeps_the_text(): void {
		$html = tswc_render_taxonomy_showcase(
			array(
				'showButton' => false,
				'buttonText' => 'Browse',
			)
		);

		$this->assertStringNotContainsString( 'Browse', $html );
		$this->assertStringContainsString( 'wtb-showcase-item__name', $html );
		$this->assertStringNotContainsString( '--bare', $html );
	}

	public function test_grid_alphabet_index_with_cyrillic_and_accents(): void {
		$this->terms(
			array(
				'Чанти'  => 1,
				'Обувки' => 1,
				'Ăpple'  => 1,
				'Бижута' => 1,
				'Аксесоари' => 1,
				'2 за 1' => 1,
				'обеци'  => 1,
			)
		);

		$html = tswc_render_taxonomy_grid( array( 'showAlphabetFilter' => true ) );

		// Ăpple is under the Latin A, with the whole A to Z row.
		$this->assertStringContainsString( 'href="#wtb-grid-1-A" data-letter="A">A</a>', $html );
		$this->assertStringContainsString( '<span class="wtb-alpha-nav__btn is-empty">Z</span>', $html );
		// Cyrillic letters get their own links, in alphabetical order, after Z.
		$nav = substr( $html, strpos( $html, '<nav' ), strpos( $html, '</nav>' ) - strpos( $html, '<nav' ) );
		preg_match_all( '/data-letter="([^"]+)"/u', $nav, $m );
		$this->assertSame( array( 'A', 'А', 'Б', 'О', 'Ч', '#' ), $m[1] );
		$this->assertStringContainsString( 'href="#wtb-grid-1-u411" data-letter="Б">Б</a>', $html );
		$this->assertStringContainsString( '<div class="wtb-letter-group" id="wtb-grid-1-u411" data-letter="Б"><h3 class="wtb-letter-group__heading">Б</h3>', $html );
		// "Обувки" and "обеци" share О.
		$o     = strpos( $html, 'id="wtb-grid-1-u41e"' );
		$after = strpos( $html, 'class="wtb-letter-group"', $o + 1 );
		$this->assertSame( 2, substr_count( substr( $html, $o, $after - $o ), 'class="wtb-card"' ) );
		$this->assertStringContainsString( '<span class="wtb-card__name">Чанти</span>', $html );
	}

	public function test_grid_alphabet_index_of_only_cyrillic_terms_has_no_latin_row(): void {
		$this->terms(
			array(
				'Шапки' => 1,
				'Ябълки' => 1,
			)
		);

		$html = tswc_render_taxonomy_grid( array( 'showAlphabetFilter' => true ) );

		$this->assertStringNotContainsString( '>A<', $html );
		$this->assertStringContainsString( 'data-letter="Ш">Ш</a>', $html );
		$this->assertStringContainsString( 'data-letter="Я">Я</a>', $html );
	}

	public function test_grid_cyrillic_count_and_description_are_kept_whole(): void {
		$this->terms( array( 'Обувки' => 21 ) );

		$html = tswc_render_taxonomy_grid( array( 'showDescription' => true ) );

		$this->assertStringContainsString( '<p class="wtb-card__description">Обувки description</p>', $html );
		$this->assertStringContainsString( '<span class="wtb-card__name">Обувки</span>', $html );
	}

	// ── Number of terms ───────────────────────────────────────────────────────

	public function test_limit_zero_shows_every_term(): void {
		tswc_render_taxonomy_grid( array( 'limit' => 0 ) );
		$this->assertSame( 0, $this->query['number'] );

		tswc_render_taxonomy_showcase( array( 'limit' => 0 ) );
		$this->assertSame( 0, $this->query['number'] );
	}

	public function test_limit_has_no_upper_bound(): void {
		tswc_render_taxonomy_grid( array( 'limit' => 500 ) );
		$this->assertSame( 500, $this->query['number'] );
	}

	public function test_a_broken_limit_uses_the_default(): void {
		tswc_render_taxonomy_grid( array( 'limit' => 'lots' ) );
		$this->assertSame( 6, $this->query['number'] );

		tswc_render_taxonomy_showcase( array( 'limit' => null ) );
		$this->assertSame( 3, $this->query['number'] );
	}

	public function test_random_order_of_all_terms_keeps_them_all(): void {
		$this->terms(
			array(
				'A' => 1,
				'B' => 1,
				'C' => 1,
				'D' => 1,
			)
		);

		$html = tswc_render_taxonomy_grid(
			array(
				'orderby' => 'random',
				'limit'   => 0,
			)
		);

		$this->assertSame( 0, $this->query['number'] );
		$this->assertSame( 4, substr_count( $html, 'class="wtb-card"' ) );
	}

	public function test_random_order_of_picked_terms_keeps_them_all(): void {
		$this->terms(
			array(
				'A' => 1,
				'B' => 1,
				'C' => 1,
			)
		);

		$html = tswc_render_taxonomy_showcase(
			array(
				'orderby' => 'random',
				'termIds' => array( 101, 102, 103 ),
				'limit'   => 1,
			)
		);

		$this->assertSame( 3, substr_count( $html, 'class="wtb-showcase-item"' ) );
	}

	public function test_showcase_translates_the_default_button_text_only(): void {
		Functions\when( '__' )->alias( static fn( $text ) => 'Shop Now' === $text ? 'Към магазина' : $text );

		$this->assertStringContainsString( '>Към магазина</span>', tswc_render_taxonomy_showcase( array( 'buttonText' => 'Shop Now' ) ) );
		$this->assertStringContainsString( '>Купи сега</span>', tswc_render_taxonomy_showcase( array( 'buttonText' => 'Купи сега' ) ) );
	}
}
