import { registerBlockType, registerBlockVariation } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import Edit from './edit';
import './style.scss';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );

registerBlockVariation( metadata.name, {
	name:        'categories-grid',
	title:       __( 'Categories Grid', 'taxonomy-showcase-woocommerce' ),
	description: __( 'Product categories as a card grid.', 'taxonomy-showcase-woocommerce' ),
	icon:        'category',
	attributes:  { taxonomy: 'product_cat', columns: 3 },
	isActive:    [ 'taxonomy' ],
} );

registerBlockVariation( metadata.name, {
	name:        'tags-grid',
	title:       __( 'Tags Grid', 'taxonomy-showcase-woocommerce' ),
	description: __( 'Product tags as a card grid.', 'taxonomy-showcase-woocommerce' ),
	icon:        'tag',
	attributes:  { taxonomy: 'product_tag', columns: 4, showCount: true },
	isActive:    [ 'taxonomy' ],
} );

registerBlockVariation( metadata.name, {
	name:        'brands-grid',
	title:       __( 'Brands Grid', 'taxonomy-showcase-woocommerce' ),
	description: __( 'Product brands as a logo grid.', 'taxonomy-showcase-woocommerce' ),
	icon:        'star-filled',
	attributes:  { taxonomy: 'product_brand', columns: 4, showCount: false, showDescription: false },
	isActive:    [ 'taxonomy' ],
} );
