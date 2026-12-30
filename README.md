# Taxonomy Showcase for WooCommerce

**English** · [Български](README.bg.md)

Two blocks for the block editor that show WooCommerce taxonomy terms (categories, tags, brands, attributes) as a responsive card grid or as hero-style showcase panels.

## Blocks

### Taxonomy Grid
Terms as a card grid with image, name and product count. Columns, aspect ratio, image fit, hover effect, card shadow and radius are configurable, with an optional live search box and an A–Z index.

### Taxonomy Showcase
Hero-style panels: a large image with the name, count, description and a call-to-action button over it. It can show a strip of the term's products under each panel. Suits brands and collections.

Both blocks come with variations for categories, tags and brands.

## Order

**Order by** offers:

| Option | What it does |
| --- | --- |
| Name, Product count, ID, Slug | The usual sorting, ascending or descending. |
| Custom order (WooCommerce) | The order you set by dragging terms on the **Products → Categories** (or attribute terms) screen. |
| Picked order | The terms picked in **Show only these terms**, in the order shown there. Use the arrows to move them. |
| Random | A different selection and order on each page load. |

**Number of terms** goes up to 100; turn on **Show all terms** to show every term with no limit. **Show only these terms** limits a block to the terms you pick (all of them are shown), whatever the order. **Exclude term IDs** leaves terms out.

## Show and hide

Each part of a card or panel has its own toggle:

- **Grid**: image, name, product count, description. Turn off the name and the count to show only the images (a logo wall). **Image fit → Fit the whole image** keeps logos uncropped.
- **Showcase**: name, product count, description, button. Turn them all off and set the overlay opacity to 0 to show only the images; the whole panel is then the link.

A card or panel without a visible name keeps the term name as its accessible label.

## Card layout

- **Card style**: *Card* (frame, background, optional shadow) or *Plain* (no frame, shadow or background: just the image with the text under it).
- **Title position**: below the image, above it, or over it on a dark gradient.
- **Text alignment**: left, center or right.
- **Hover effect**: lift, zoom, glow or *None*, which turns off every change on hover. The Showcase has *Zoom image* or *None* too.

## Cache

The finished HTML of each block is cached (in the object cache when the site has one, in a transient otherwise) for a day, per language. Saving or deleting a product, editing a category, tag or brand, changing a term image or the WooCommerce order of terms renews it at once. Blocks in random order are never cached. Turn it off under **WooCommerce → Settings → Products → Cache the HTML of the blocks**, or per block with a filter (for example when one of the filters below shows different terms to different visitors).

## Requirements

- WordPress 6.8+
- WooCommerce
- PHP 8.2+

## Installation

1. Download the ZIP from the [latest release](../../releases/latest).
2. In WordPress admin: **Plugins → Add New → Upload Plugin**.
3. Activate the plugin.

Install from the release ZIP: it contains the built blocks. A copy of the repository needs `pnpm install && pnpm run build` first; until then the plugin shows a notice and the blocks are missing from the editor.

## Term images

Categories (`product_cat`) and brands (`product_brand`) use WooCommerce's own thumbnail field. For all other product taxonomies (tags, attributes, custom ones) the plugin adds an **Image** field to the term screens and an **Image** column to the term list, under **Products → Tags** for example.

Fallback chain:

```
WooCommerce thumbnail_id → the plugin's wtb_image_id → first product's featured image → block placeholder image → placeholder color
```

## Translations

Bulgarian is included, in the editor and on the site. `languages/` has the `.pot` template for other languages; see [CONTRIBUTING.md](CONTRIBUTING.md#translations).

## Settings

**WooCommerce → Settings → Products → Taxonomy Showcase**: *Keep data when the plugin is deleted*. When unticked, deleting the plugin removes the term images it stored (the media files stay in the library) and the setting.

## Customization

### Filters

```php
// get_terms() arguments of the Taxonomy Grid.
add_filter( 'woo_taxonomy_blocks_grid_query_args', function ( $args, $attributes ) {
	return $args;
}, 10, 2 );

// get_terms() arguments of the Taxonomy Showcase.
add_filter( 'woo_taxonomy_blocks_showcase_query_args', function ( $args, $attributes ) {
	return $args;
}, 10, 2 );

// Each term before it is rendered (Grid).
add_filter( 'woo_taxonomy_blocks_grid_term', function ( $term, $attributes ) {
	return $term;
}, 10, 2 );

// Each term before it is rendered (Showcase).
add_filter( 'woo_taxonomy_blocks_showcase_term', function ( $term, $attributes ) {
	return $term;
}, 10, 2 );

// Whether to cache a block ('grid' or 'showcase').
add_filter( 'woo_taxonomy_blocks_cache_enabled', function ( $enabled, $block, $attributes ) {
	return $enabled;
}, 10, 3 );

// How long to cache a block, in seconds (at least 60).
add_filter( 'woo_taxonomy_blocks_cache_expiration', function ( $seconds, $block, $attributes ) {
	return $seconds;
}, 10, 3 );
```

### CSS custom properties

The blocks set these on the rendered element; override them from a theme:

```css
.wtb-taxonomy-grid {
	--wtb-columns: 3;
	--wtb-aspect-ratio: 4/3;
	--wtb-border-radius: 8px;
	--wtb-gap: 1.5rem;
	--wtb-placeholder-color: #f0f0f0;
}

.wtb-taxonomy-showcase {
	--wtb-overlay-color: #000;
	--wtb-overlay-opacity: 0.4;
	--wtb-text-color: #fff;
	--wtb-border-radius: 12px;
	--wtb-gap: 2rem;
	--wtb-min-height: 400px;
}
```

Values set in the block settings are written inline, so a theme override of those needs `!important`; `--wtb-gap` is not set inline.

<!-- OPENWPCLUB_SPONSORS_START -->
## Open-source supporters

These companies help keep Open WP Club plugins free and maintained.

<a href="https://openwpclub.com/sponsors/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/supporters-dark.png"><img src="https://openwpclub.com/sponsorship/supporters.png" alt="Open WP Club supporters" width="960"></picture></a>

## Sponsored placements

Clearly labelled promotional campaigns, separate from our supporters.

<a href="https://openwpclub.com/advertise/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/repos/taxonomy-showcase-woocommerce/campaigns-dark.png"><img src="https://openwpclub.com/sponsorship/repos/taxonomy-showcase-woocommerce/campaigns.png" alt="Open WP Club sponsored placements" width="960"></picture></a>

[Support our work](https://openwpclub.com/sponsors/) · [Discuss a campaign](https://openwpclub.com/advertise/)
<!-- OPENWPCLUB_SPONSORS_END -->

## Development

```bash
composer install   # PHP tools and the git hooks
pnpm install
pnpm start         # watch mode
pnpm build         # production build into build/
composer test      # PHPUnit
pnpm test          # JavaScript tests
composer check     # every check: PHPCS, PHPStan, tests, audit
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the project layout and translations.

### Releasing

Bump `Version` in the plugin header, `TSWC_VERSION` and `version` in `package.json`, then publish a GitHub release with the version as its tag. The release workflow runs the tests, builds the blocks and attaches the plugin ZIP.
