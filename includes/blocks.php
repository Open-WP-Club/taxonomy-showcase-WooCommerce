<?php
/**
 * Registers the two blocks and renders them.
 *
 * The block render.php files only call the functions here, so the markup can
 * be tested and every attribute that reaches HTML or CSS is checked in one place.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * The orders a block can use: get_terms() ones, "include" (the picked order),
 * "menu_order" (WooCommerce's custom order) and "random".
 */
const TSWC_ORDERBY = array( 'name', 'count', 'id', 'slug', 'menu_order', 'include', 'random' );

/**
 * How many terms random order picks from.
 */
const TSWC_RANDOM_POOL = 100;

/**
 * Stands for the unique id of a grid in its markup, so cached markup can be
 * used twice on a page; tswc_fill_uid() replaces it.
 */
const TSWC_UID_TOKEN = '{{tswc-uid}}';

/**
 * Register the blocks from build/. build/ is made by `pnpm run build` and ships
 * in the release zip; a copy of the repository without it registers nothing
 * and shows a notice to administrators instead.
 */
function tswc_register_blocks(): void {
	foreach ( array( 'taxonomy-grid', 'taxonomy-showcase' ) as $block ) {
		if ( ! file_exists( TSWC_DIR . 'build/' . $block . '/block.json' ) ) {
			continue;
		}
		$type = register_block_type( TSWC_DIR . 'build/' . $block );
		// block.json looks for the editor translations only in wp-content/languages;
		// the plugin ships its own in languages/.
		if ( $type instanceof WP_Block_Type ) {
			foreach ( $type->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'taxonomy-showcase-woocommerce', TSWC_DIR . 'languages' );
			}
		}
	}
}

/**
 * Tell administrators when the blocks were not built, which otherwise leaves
 * them missing from the editor without a word.
 */
function tswc_missing_build_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) || file_exists( TSWC_DIR . 'build/taxonomy-grid/block.json' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Taxonomy Showcase for WooCommerce: the blocks are not built. Install the plugin from its release zip, or run "pnpm install && pnpm run build" in the plugin folder.', 'taxonomy-showcase-woocommerce' )
	);
}

/**
 * A CSS color value from the color pickers: hex, rgb(a), hsl(a) or a color
 * name. Anything else, such as a value that would close the declaration, gives
 * the default.
 *
 * @param mixed  $value   The attribute value.
 * @param string $fallback The block's default color.
 */
function tswc_sanitize_css_color( $value, string $fallback ): string {
	if ( is_string( $value ) && preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([0-9\s.,%\/]+\)|[a-z]+)$/i', trim( $value ) ) ) {
		return trim( $value );
	}
	return $fallback;
}

/**
 * One of the allowed values, or the default.
 *
 * @param mixed    $value   The attribute value.
 * @param string[] $allowed Allowed values.
 * @param string   $fallback Default value.
 */
function tswc_sanitize_choice( $value, array $allowed, string $fallback ): string {
	return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
}

/**
 * A list of positive term IDs.
 *
 * @param mixed $value The attribute value.
 * @return int[]
 */
function tswc_sanitize_ids( $value ): array {
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'absint', $value ) ) );
}

/**
 * How many terms a block shows: the "Number of terms", or 0 for all of them
 * ("Show all terms" stores 0).
 *
 * @param array<string, mixed> $attributes Block attributes.
 * @param int                  $fallback   The block's default number.
 */
function tswc_term_limit( array $attributes, int $fallback ): int {
	$limit = $attributes['limit'] ?? $fallback;
	return is_numeric( $limit ) ? max( 0, (int) $limit ) : $fallback;
}

/**
 * The get_terms() arguments shared by both blocks.
 *
 * @param array<string, mixed> $attributes Block attributes.
 * @param array<string, mixed> $defaults   The block's defaults for limit, orderby and order.
 * @return array<string, mixed>
 */
function tswc_term_query_args( array $attributes, array $defaults ): array {
	$args = array(
		'taxonomy'   => (string) ( $attributes['taxonomy'] ?? 'product_cat' ),
		'hide_empty' => (bool) ( $attributes['hideEmpty'] ?? true ),
		'number'     => tswc_term_limit( $attributes, $defaults['limit'] ),
		'orderby'    => tswc_sanitize_choice( $attributes['orderby'] ?? null, TSWC_ORDERBY, $defaults['orderby'] ),
		'order'      => tswc_sanitize_choice( strtoupper( (string) ( $attributes['order'] ?? '' ) ), array( 'ASC', 'DESC' ), $defaults['order'] ),
	);

	// Picked terms are all shown, whatever the number of terms says.
	$include = tswc_sanitize_ids( $attributes['termIds'] ?? array() );
	if ( $include ) {
		$args['include'] = $include;
		$args['number']  = 0;
	}

	$exclude = tswc_sanitize_ids( $attributes['excludeTermIds'] ?? array() );
	if ( $exclude ) {
		$args['exclude'] = $exclude;
	}

	// "Picked order" keeps the order of the chosen terms; without any it
	// falls back to the block's default order.
	if ( 'include' === $args['orderby'] && ! $include ) {
		$args['orderby'] = $defaults['orderby'];
	}

	// WooCommerce sorts by the order set on its term screens with
	// orderby=menu_order, on product_cat and the attribute taxonomies.
	if ( 'menu_order' === $args['orderby'] ) {
		$args['order'] = 'ASC';
	}

	// Random: fetch up to TSWC_RANDOM_POOL terms (all of them when the block
	// shows all) and pick from them after the query.
	if ( 'random' === $args['orderby'] ) {
		$args['orderby'] = 'name';
		if ( $args['number'] > 0 ) {
			$args['number'] = max( $args['number'], TSWC_RANDOM_POOL );
		}
	}

	return $args;
}

/**
 * Run the term query: get_terms(), then the random pick when the block asks
 * for random order.
 *
 * @param array<string, mixed> $query_args get_terms() arguments, after the filter.
 * @param array<string, mixed> $attributes Block attributes.
 * @param int                  $fallback   The block's default number of terms.
 * @return WP_Term[]
 */
function tswc_get_block_terms( array $query_args, array $attributes, int $fallback ): array {
	$terms = get_terms( $query_args );
	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return array();
	}
	if ( 'random' === ( $attributes['orderby'] ?? '' ) ) {
		shuffle( $terms );
		$limit = empty( $query_args['include'] ) ? tswc_term_limit( $attributes, $fallback ) : 0;
		if ( $limit > 0 ) {
			$terms = array_slice( $terms, 0, $limit );
		}
	}
	return array_values( $terms );
}

/**
 * The product count line, "3 products".
 *
 * @param WP_Term $term The term.
 */
function tswc_count_label( WP_Term $term ): string {
	return sprintf(
		/* translators: %d: number of products in the term */
		_n( '%d product', '%d products', $term->count, 'taxonomy-showcase-woocommerce' ),
		$term->count
	);
}

/**
 * The letter a term is listed under in the alphabet index: its first letter
 * in capitals, in any alphabet (Б for "Брандове"), with Latin accents dropped
 * (A for "Ăpple"). Digits and symbols go under "#".
 *
 * @param string $name Term name.
 */
function tswc_term_letter( string $name ): string {
	$first = mb_substr( trim( $name ), 0, 1, 'UTF-8' );
	if ( '' === $first || ! preg_match( '/^\p{L}$/u', $first ) ) {
		return '#';
	}
	$latin = strtoupper( remove_accents( $first ) );
	if ( preg_match( '/^[A-Z]$/', $latin ) ) {
		return $latin;
	}
	return mb_strtoupper( $first, 'UTF-8' );
}

/**
 * The id suffix of a letter group: the letter itself for A to Z, "other" for
 * "#", and the code point for other alphabets ("u411" for Б), so the ids and
 * links stay plain ASCII.
 *
 * @param string $letter A letter from tswc_term_letter().
 */
function tswc_letter_anchor( string $letter ): string {
	if ( '#' === $letter ) {
		return 'other';
	}
	if ( preg_match( '/^[A-Z]$/', $letter ) ) {
		return $letter;
	}
	return 'u' . dechex( (int) mb_ord( $letter, 'UTF-8' ) );
}

/**
 * Render one grid card.
 *
 * @param WP_Term $term             The term.
 * @param string  $term_link        Term URL.
 * @param string  $image_url        Image URL, or '' for the placeholder.
 * @param string  $srcset           Image srcset.
 * @param bool    $show_count       Show the product count.
 * @param bool    $show_description Show the description.
 * @param int     $columns          Column count, for the sizes attribute.
 */
function tswc_render_grid_card( WP_Term $term, string $term_link, string $image_url, string $srcset, bool $show_count, bool $show_description, int $columns, bool $show_name = true, bool $show_image = true, string $title_position = 'below' ): string {
	$has_body = $show_name || $show_count || ( $show_description && $term->description );

	ob_start();
	if ( $show_image ) :
		?>
		<div class="wtb-card__image-wrap">
			<?php if ( $image_url ) : ?>
				<img
					src="<?php echo esc_url( $image_url ); ?>"
					<?php if ( $srcset ) : ?>
						srcset="<?php echo esc_attr( $srcset ); ?>"
						sizes="(max-width: 600px) 100vw, <?php echo esc_attr( (string) round( 100 / $columns ) ); ?>vw"
					<?php endif; ?>
					alt="<?php echo esc_attr( $term->name ); ?>"
					loading="lazy"
				/>
			<?php else : ?>
				<div class="wtb-card__placeholder" aria-hidden="true"></div>
			<?php endif; ?>
		</div>
		<?php
	endif;
	$image = (string) ob_get_clean();

	ob_start();
	if ( $has_body ) :
		?>
		<div class="wtb-card__body">
			<?php if ( $show_name ) : ?>
				<span class="wtb-card__name"><?php echo esc_html( $term->name ); ?></span>
			<?php endif; ?>
			<?php if ( $show_count ) : ?>
				<span class="wtb-card__count"><?php echo esc_html( tswc_count_label( $term ) ); ?></span>
			<?php endif; ?>
			<?php if ( $show_description && $term->description ) : ?>
				<p class="wtb-card__description"><?php echo esc_html( wp_trim_words( $term->description, 12 ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	endif;
	$body = (string) ob_get_clean();

	return sprintf(
		'<a class="wtb-card" href="%s"%s>%s</a>',
		esc_url( $term_link ),
		$show_name ? '' : ' aria-label="' . esc_attr( $term->name ) . '"',
		'above' === $title_position ? $body . $image : $image . $body
	);
}

/**
 * The Taxonomy Grid block, through the cache.
 *
 * @param array<string, mixed> $attributes Block attributes.
 */
function tswc_render_taxonomy_grid( array $attributes ): string {
	return tswc_cached_render( 'grid', $attributes, 'tswc_build_taxonomy_grid' );
}

/**
 * Render the Taxonomy Grid block. The ids of the alphabet index hold
 * TSWC_UID_TOKEN, which tswc_fill_uid() replaces.
 *
 * @param array<string, mixed> $attributes Block attributes.
 */
function tswc_build_taxonomy_grid( array $attributes ): string {
	$query_args = tswc_term_query_args(
		$attributes,
		array(
			'limit'   => 6,
			'orderby' => 'name',
			'order'   => 'ASC',
		)
	);

	if ( ! taxonomy_exists( $query_args['taxonomy'] ) ) {
		return '';
	}

	$columns            = max( 1, min( 6, (int) ( $attributes['columns'] ?? 3 ) ) );
	$aspect_ratio       = tswc_sanitize_choice( $attributes['aspectRatio'] ?? null, array( '1/1', '4/3', '3/2', '16/9' ), '4/3' );
	$image_size         = sanitize_key( (string) ( $attributes['imageSize'] ?? 'medium' ) );
	$show_name          = (bool) ( $attributes['showName'] ?? true );
	$show_image         = (bool) ( $attributes['showImage'] ?? true );
	$image_fit          = tswc_sanitize_choice( $attributes['imageFit'] ?? null, array( 'cover', 'contain' ), 'cover' );
	$title_position     = tswc_sanitize_choice( $attributes['titlePosition'] ?? null, array( 'below', 'above', 'overlay' ), 'below' );
	$card_style         = tswc_sanitize_choice( $attributes['cardStyle'] ?? null, array( 'card', 'plain' ), 'card' );
	$text_align         = tswc_sanitize_choice( $attributes['textAlign'] ?? null, array( 'left', 'center', 'right' ), 'left' );
	$show_count         = (bool) ( $attributes['showCount'] ?? true );
	$show_description   = (bool) ( $attributes['showDescription'] ?? false );
	$border_radius      = max( 0, (int) ( $attributes['cardBorderRadius'] ?? 8 ) );
	$card_shadow        = (bool) ( $attributes['cardShadow'] ?? true );
	$hover_effect       = tswc_sanitize_choice( $attributes['hoverEffect'] ?? null, array( 'none', 'lift', 'zoom', 'glow' ), 'lift' );
	$placeholder_id     = absint( $attributes['placeholderImageId'] ?? 0 );
	$placeholder_color  = tswc_sanitize_css_color( $attributes['placeholderColor'] ?? null, '#f0f0f0' );
	$show_alphabet      = (bool) ( $attributes['showAlphabetFilter'] ?? false );
	$show_search        = (bool) ( $attributes['showSearch'] ?? false );
	$search_placeholder = (string) ( $attributes['searchPlaceholder'] ?? '' );

	// The alphabet index needs alphabetical order to make sense.
	if ( $show_alphabet ) {
		$query_args['orderby'] = 'name';
		$query_args['order']   = 'ASC';
	}

	/**
	 * Filters the get_terms() arguments of the Taxonomy Grid block.
	 *
	 * @param array $query_args get_terms() arguments.
	 * @param array $attributes Block attributes.
	 */
	$query_args = apply_filters( 'woo_taxonomy_blocks_grid_query_args', $query_args, $attributes );

	$terms = tswc_get_block_terms( $query_args, $attributes, 6 );
	if ( ! $terms ) {
		return '';
	}

	$items = array();
	foreach ( $terms as $term ) {
		/**
		 * Filters each term of the Taxonomy Grid block before it is rendered.
		 *
		 * @param WP_Term $term       The term.
		 * @param array   $attributes Block attributes.
		 */
		$term = apply_filters( 'woo_taxonomy_blocks_grid_term', $term, $attributes );
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		$term_link = get_term_link( $term );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}
		$items[] = array(
			'term' => $term,
			'html' => tswc_render_grid_card(
				$term,
				$term_link,
				$show_image ? TSWC_Term_Image::get_url( $term, $image_size, $placeholder_id ) : '',
				$show_image ? TSWC_Term_Image::get_srcset( $term, $image_size, $placeholder_id ) : '',
				$show_count,
				$show_description,
				$columns,
				$show_name,
				$show_image,
				$title_position
			),
		);
	}

	$wrapper = array(
		'class' => implode(
			' ',
			array_filter(
				array(
					'wtb-taxonomy-grid',
					'wtb-columns-' . $columns,
					'wtb-hover-' . $hover_effect,
					$card_shadow && 'plain' !== $card_style ? 'wtb-has-shadow' : '',
					'plain' === $card_style ? 'wtb-style-plain' : '',
					'below' !== $title_position && $show_image ? 'wtb-title-' . $title_position : '',
					'left' !== $text_align ? 'wtb-align-' . $text_align : '',
					$show_alphabet ? 'wtb-has-alphabet' : '',
					'contain' === $image_fit ? 'wtb-fit-contain' : '',
				)
			)
		),
		'style' => implode(
			';',
			array(
				'--wtb-columns:' . $columns,
				'--wtb-aspect-ratio:' . $aspect_ratio,
				'--wtb-border-radius:' . $border_radius . 'px',
				'--wtb-placeholder-color:' . $placeholder_color,
			)
		),
	);
	if ( $show_alphabet ) {
		$wrapper['data-alpha'] = '1';
	}
	if ( $show_search ) {
		$wrapper['data-search'] = '1';
	}

	$html = '<div ' . get_block_wrapper_attributes( $wrapper ) . '>';

	if ( $show_search ) {
		$html .= sprintf(
			'<div class="wtb-search"><input class="wtb-search__input" type="search" placeholder="%s" aria-label="%s" /></div>',
			esc_attr( '' !== $search_placeholder ? $search_placeholder : __( 'Search…', 'taxonomy-showcase-woocommerce' ) ),
			esc_attr__( 'Filter terms', 'taxonomy-showcase-woocommerce' )
		);
	}

	if ( ! $show_alphabet ) {
		$html .= implode( '', array_column( $items, 'html' ) );
		return $html . '</div>';
	}

	// Group the cards by first letter: A to Z, then other alphabets in
	// alphabetical order, then "#" for digits and symbols.
	$grouped = array();
	foreach ( $items as $item ) {
		$grouped[ tswc_term_letter( $item['term']->name ) ][] = $item['html'];
	}
	uksort(
		$grouped,
		static function ( $a, $b ): int {
			$a = (string) $a;
			$b = (string) $b;
			if ( '#' === $a || '#' === $b ) {
				return ( '#' === $a ) <=> ( '#' === $b );
			}
			return mb_ord( $a, 'UTF-8' ) <=> mb_ord( $b, 'UTF-8' );
		}
	);

	$uid   = TSWC_UID_TOKEN;
	$link  = static fn( string $letter ): string => sprintf(
		'<a class="wtb-alpha-nav__btn" href="#%s" data-letter="%s">%s</a>',
		esc_attr( $uid . '-' . tswc_letter_anchor( $letter ) ),
		esc_attr( $letter ),
		esc_html( $letter )
	);
	$html .= '<nav class="wtb-alpha-nav" aria-label="' . esc_attr__( 'Browse by letter', 'taxonomy-showcase-woocommerce' ) . '">';

	// The whole A to Z row when any term starts with a Latin letter, so the
	// empty ones show as dimmed; other alphabets list only the letters in use.
	$latin = array_filter( array_keys( $grouped ), static fn( $letter ) => (bool) preg_match( '/^[A-Z]$/', (string) $letter ) );
	if ( $latin ) {
		foreach ( range( 'A', 'Z' ) as $letter ) {
			$html .= isset( $grouped[ $letter ] ) ? $link( $letter ) : sprintf( '<span class="wtb-alpha-nav__btn is-empty">%s</span>', esc_html( $letter ) );
		}
	}
	foreach ( array_keys( $grouped ) as $letter ) {
		if ( ! in_array( $letter, $latin, true ) ) {
			$html .= $link( (string) $letter );
		}
	}
	$html .= '</nav>';

	foreach ( $grouped as $letter => $cards ) {
		$html .= sprintf(
			'<div class="wtb-letter-group" id="%s" data-letter="%s"><h3 class="wtb-letter-group__heading">%s</h3><div class="wtb-letter-group__grid">%s</div></div>',
			esc_attr( $uid . '-' . tswc_letter_anchor( (string) $letter ) ),
			esc_attr( (string) $letter ),
			esc_html( (string) $letter ),
			implode( '', $cards )
		);
	}

	return $html . '</div>';
}

/**
 * Render the product strip under a showcase panel.
 *
 * @param WP_Term $term  The term.
 * @param int     $count Products to show.
 */
function tswc_render_showcase_products( WP_Term $term, int $count ): string {
	$products = get_posts(
		array(
			'post_type'      => 'product',
			'posts_per_page' => $count,
			'post_status'    => 'publish',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- a few products of one term.
				array(
					'taxonomy' => $term->taxonomy,
					'terms'    => $term->term_id,
				),
			),
		)
	);
	if ( ! $products ) {
		return '';
	}

	ob_start();
	?>
	<div class="wtb-showcase-products" style="--wtb-product-columns:<?php echo (int) $count; ?>">
		<?php foreach ( $products as $product_post ) : ?>
			<?php
			$product_thumb = get_the_post_thumbnail_url( $product_post->ID, 'woocommerce_thumbnail' );
			$product_title = get_the_title( $product_post->ID );
			?>
			<a class="wtb-product-card" href="<?php echo esc_url( (string) get_permalink( $product_post->ID ) ); ?>">
				<?php if ( $product_thumb ) : ?>
					<img src="<?php echo esc_url( $product_thumb ); ?>" alt="<?php echo esc_attr( $product_title ); ?>" loading="lazy" />
				<?php endif; ?>
				<span class="wtb-product-card__title"><?php echo esc_html( $product_title ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * The Taxonomy Showcase block, through the cache.
 *
 * @param array<string, mixed> $attributes Block attributes.
 */
function tswc_render_taxonomy_showcase( array $attributes ): string {
	return tswc_cached_render( 'showcase', $attributes, 'tswc_build_taxonomy_showcase' );
}

/**
 * Render the Taxonomy Showcase block.
 *
 * @param array<string, mixed> $attributes Block attributes.
 */
function tswc_build_taxonomy_showcase( array $attributes ): string {
	$query_args = tswc_term_query_args(
		$attributes,
		array(
			'limit'   => 3,
			'orderby' => 'count',
			'order'   => 'DESC',
		)
	);

	if ( ! taxonomy_exists( $query_args['taxonomy'] ) ) {
		return '';
	}

	$image_size       = sanitize_key( (string) ( $attributes['imageSize'] ?? 'large' ) );
	$min_height       = max( 100, (int) ( $attributes['minHeight'] ?? 400 ) );
	$border_radius    = max( 0, (int) ( $attributes['borderRadius'] ?? 12 ) );
	$overlay_color    = tswc_sanitize_css_color( $attributes['overlayColor'] ?? null, '#000000' );
	$overlay_opacity  = max( 0, min( 100, (int) ( $attributes['overlayOpacity'] ?? 40 ) ) );
	$text_color       = tswc_sanitize_css_color( $attributes['textColor'] ?? null, '#ffffff' );
	$show_name        = (bool) ( $attributes['showName'] ?? true );
	$show_count       = (bool) ( $attributes['showCount'] ?? true );
	$show_description = (bool) ( $attributes['showDescription'] ?? true );
	$show_button      = (bool) ( $attributes['showButton'] ?? true );
	$button_text      = $show_button ? (string) ( $attributes['buttonText'] ?? 'Shop Now' ) : '';
	// The block.json default is English: translate it while it is unchanged.
	if ( 'Shop Now' === $button_text ) {
		$button_text = __( 'Shop Now', 'taxonomy-showcase-woocommerce' );
	}
	$button_style      = tswc_sanitize_choice( $attributes['buttonStyle'] ?? null, array( 'outline', 'filled', 'text' ), 'outline' );
	$hover_effect      = tswc_sanitize_choice( $attributes['hoverEffect'] ?? null, array( 'zoom', 'none' ), 'zoom' );
	$show_products     = (bool) ( $attributes['showProducts'] ?? false );
	$products_per_term = max( 1, (int) ( $attributes['productsPerTerm'] ?? 4 ) );
	$placeholder_id    = absint( $attributes['placeholderImageId'] ?? 0 );
	$placeholder_color = tswc_sanitize_css_color( $attributes['placeholderColor'] ?? null, '#cccccc' );

	/**
	 * Filters the get_terms() arguments of the Taxonomy Showcase block.
	 *
	 * @param array $query_args get_terms() arguments.
	 * @param array $attributes Block attributes.
	 */
	$query_args = apply_filters( 'woo_taxonomy_blocks_showcase_query_args', $query_args, $attributes );

	$terms = tswc_get_block_terms( $query_args, $attributes, 3 );
	if ( ! $terms ) {
		return '';
	}

	$wrapper = get_block_wrapper_attributes(
		array(
			'class' => implode(
				' ',
				array_filter(
					array(
						'wtb-taxonomy-showcase',
						'wtb-btn-' . $button_style,
						'none' === $hover_effect ? 'wtb-hover-none' : '',
						$show_products ? 'wtb-has-products' : '',
					)
				)
			),
			'style' => implode(
				';',
				array(
					'--wtb-overlay-color:' . $overlay_color,
					'--wtb-overlay-opacity:' . round( $overlay_opacity / 100, 2 ),
					'--wtb-text-color:' . $text_color,
					'--wtb-border-radius:' . $border_radius . 'px',
					'--wtb-min-height:' . $min_height . 'px',
					'--wtb-placeholder-color:' . $placeholder_color,
				)
			),
		)
	);

	ob_start();
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes(). ?>>
		<?php foreach ( $terms as $term ) : ?>
			<?php
			/**
			 * Filters each term of the Taxonomy Showcase block before it is rendered.
			 *
			 * @param WP_Term $term       The term.
			 * @param array   $attributes Block attributes.
			 */
			$term = apply_filters( 'woo_taxonomy_blocks_showcase_term', $term, $attributes );
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$term_link = get_term_link( $term );
			if ( is_wp_error( $term_link ) ) {
				continue;
			}
			$image_url = TSWC_Term_Image::get_url( $term, $image_size, $placeholder_id );
			$srcset    = TSWC_Term_Image::get_srcset( $term, $image_size, $placeholder_id );
			// Nothing but the image: the link then covers the whole panel.
			$bare = ! $show_name && ! $show_count && ! ( $show_description && $term->description ) && '' === $button_text;
			?>
			<div class="wtb-showcase-item<?php echo $bare ? ' wtb-showcase-item--bare' : ''; ?>">
				<?php if ( $image_url ) : ?>
					<div class="wtb-showcase-item__image" aria-hidden="true">
						<img
							src="<?php echo esc_url( $image_url ); ?>"
							<?php if ( $srcset ) : ?>
								srcset="<?php echo esc_attr( $srcset ); ?>"
								sizes="100vw"
							<?php endif; ?>
							alt=""
							loading="lazy"
						/>
					</div>
				<?php else : ?>
					<div class="wtb-showcase-item__image wtb-showcase-item__placeholder" aria-hidden="true"></div>
				<?php endif; ?>

				<div class="wtb-showcase-item__overlay" aria-hidden="true"></div>

				<div class="wtb-showcase-item__content">
					<a href="<?php echo esc_url( $term_link ); ?>" class="wtb-showcase-item__link"<?php echo $show_name ? '' : ' aria-label="' . esc_attr( $term->name ) . '"'; ?>>
						<?php if ( $show_name ) : ?>
							<span class="wtb-showcase-item__name"><?php echo esc_html( $term->name ); ?></span>
						<?php endif; ?>
						<?php if ( $show_count ) : ?>
							<span class="wtb-showcase-item__count"><?php echo esc_html( tswc_count_label( $term ) ); ?></span>
						<?php endif; ?>
						<?php if ( $show_description && $term->description ) : ?>
							<p class="wtb-showcase-item__description"><?php echo esc_html( wp_trim_words( $term->description, 20 ) ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $button_text ) : ?>
							<span class="wtb-showcase-item__button"><?php echo esc_html( $button_text ); ?></span>
						<?php endif; ?>
					</a>
				</div>

				<?php
				if ( $show_products ) {
					echo tswc_render_showcase_products( $term, $products_per_term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the strip escapes every value.
				}
				?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
