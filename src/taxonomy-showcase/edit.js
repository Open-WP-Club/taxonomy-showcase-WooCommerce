import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls, PanelColorSettings } from '@wordpress/block-editor';
import { Disabled, PanelBody, SelectControl, RangeControl, ToggleControl, TextControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { TaxonomySelect, ExcludeTermIdsControl, PlaceholderImagePanel, EmptyPlaceholder, TermPicker, TermLimitControl, orderbyOptions } from '../shared/controls';

export default function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const {
		taxonomy,
		limit,
		orderby,
		order,
		hideEmpty,
		imageSize,
		minHeight,
		borderRadius,
		overlayColor,
		overlayOpacity,
		textColor,
		showCount,
		showDescription,
		buttonText,
		buttonStyle,
		showProducts,
		productsPerTerm,
		placeholderImageId,
		placeholderColor,
		excludeTermIds,
		termIds,
		showName,
		showButton,
		hoverEffect,
	} = attributes;

	return (
		<div { ...blockProps }>
			<InspectorControls>
				{ /* ── Content ── */ }
				<PanelBody title={ __( 'Content', 'taxonomy-showcase-woocommerce' ) } initialOpen={ true }>
					<TaxonomySelect value={ taxonomy } onChange={ ( val ) => setAttributes( { taxonomy: val, termIds: [] } ) } />
					<TermPicker
						key={ taxonomy }
						taxonomy={ taxonomy }
						value={ termIds }
						onChange={ ( ids ) => setAttributes( { termIds: ids } ) }
					/>
					<TermLimitControl
						value={ limit }
						fallback={ 3 }
						picked={ termIds.length > 0 }
						onChange={ ( val ) => setAttributes( { limit: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Order by', 'taxonomy-showcase-woocommerce' ) }
						value={ orderby }
						options={ orderbyOptions() }
						onChange={ ( val ) => setAttributes( { orderby: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Order', 'taxonomy-showcase-woocommerce' ) }
						value={ order }
						options={ [
							{ value: 'DESC', label: __( 'Descending', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'ASC',  label: __( 'Ascending', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { order: val } ) }
					/>
					<ToggleControl
						label={ __( 'Hide empty terms', 'taxonomy-showcase-woocommerce' ) }
						checked={ hideEmpty }
						onChange={ ( val ) => setAttributes( { hideEmpty: val } ) }
					/>
					<ExcludeTermIdsControl
						value={ excludeTermIds }
						onChange={ ( ids ) => setAttributes( { excludeTermIds: ids } ) }
					/>
					<ToggleControl
						label={ __( 'Show name', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'Turn off the name, count, description and button, and set the overlay opacity to 0, to show only the images.', 'taxonomy-showcase-woocommerce' ) }
						checked={ showName }
						onChange={ ( val ) => setAttributes( { showName: val } ) }
					/>
					<ToggleControl
						label={ __( 'Show product count', 'taxonomy-showcase-woocommerce' ) }
						checked={ showCount }
						onChange={ ( val ) => setAttributes( { showCount: val } ) }
					/>
					<ToggleControl
						label={ __( 'Show description', 'taxonomy-showcase-woocommerce' ) }
						checked={ showDescription }
						onChange={ ( val ) => setAttributes( { showDescription: val } ) }
					/>
				</PanelBody>

				{ /* ── Layout ── */ }
				<PanelBody title={ __( 'Layout', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Hover effect', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'None turns off every change on hover.', 'taxonomy-showcase-woocommerce' ) }
						value={ hoverEffect }
						options={ [
							{ value: 'zoom', label: __( 'Zoom image', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'none', label: __( 'None', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { hoverEffect: val } ) }
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __( 'Minimum height (px)', 'taxonomy-showcase-woocommerce' ) }
						value={ minHeight }
						min={ 200 }
						max={ 800 }
						step={ 20 }
						onChange={ ( val ) => setAttributes( { minHeight: val } ) }
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __( 'Border radius (px)', 'taxonomy-showcase-woocommerce' ) }
						value={ borderRadius }
						min={ 0 }
						max={ 32 }
						onChange={ ( val ) => setAttributes( { borderRadius: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Image size', 'taxonomy-showcase-woocommerce' ) }
						value={ imageSize }
						options={ [
							{ value: 'medium', label: __( 'Medium', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'large',  label: __( 'Large', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'full',   label: __( 'Full', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { imageSize: val } ) }
					/>
				</PanelBody>

				{ /* ── Overlay ── */ }
				<PanelColorSettings
					title={ __( 'Overlay', 'taxonomy-showcase-woocommerce' ) }
					initialOpen={ false }
					colorSettings={ [
						{
							value:    overlayColor,
							onChange: ( val ) => setAttributes( { overlayColor: val ?? '#000000' } ),
							label:    __( 'Overlay color', 'taxonomy-showcase-woocommerce' ),
						},
						{
							value:    textColor,
							onChange: ( val ) => setAttributes( { textColor: val ?? '#ffffff' } ),
							label:    __( 'Text color', 'taxonomy-showcase-woocommerce' ),
						},
					] }
				>
					<RangeControl
						__next40pxDefaultSize
						label={ __( 'Overlay opacity (%)', 'taxonomy-showcase-woocommerce' ) }
						value={ overlayOpacity }
						min={ 0 }
						max={ 100 }
						onChange={ ( val ) => setAttributes( { overlayOpacity: val } ) }
					/>
				</PanelColorSettings>

				{ /* ── Button ── */ }
				<PanelBody title={ __( 'Button', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
					<ToggleControl
						label={ __( 'Show button', 'taxonomy-showcase-woocommerce' ) }
						checked={ showButton }
						onChange={ ( val ) => setAttributes( { showButton: val } ) }
					/>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Button text', 'taxonomy-showcase-woocommerce' ) }
						disabled={ ! showButton }
						value={ buttonText }
						onChange={ ( val ) => setAttributes( { buttonText: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Button style', 'taxonomy-showcase-woocommerce' ) }
						value={ buttonStyle }
						options={ [
							{ value: 'outline', label: __( 'Outline', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'filled',  label: __( 'Filled', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'text',    label: __( 'Text only', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { buttonStyle: val } ) }
					/>
				</PanelBody>

				{ /* ── Featured products ── */ }
				<PanelBody title={ __( 'Featured products', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
					<ToggleControl
						label={ __( 'Show featured products', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'Displays a product strip below each term panel.', 'taxonomy-showcase-woocommerce' ) }
						checked={ showProducts }
						onChange={ ( val ) => setAttributes( { showProducts: val } ) }
					/>
					{ showProducts && (
						<RangeControl
							__next40pxDefaultSize
							label={ __( 'Products per term', 'taxonomy-showcase-woocommerce' ) }
							value={ productsPerTerm }
							min={ 2 }
							max={ 8 }
							onChange={ ( val ) => setAttributes( { productsPerTerm: val } ) }
						/>
					) }
				</PanelBody>

				{ /* ── Placeholder ── */ }
				<PlaceholderImagePanel
					value={ placeholderImageId }
					onChange={ ( id ) => setAttributes( { placeholderImageId: id } ) }
				/>

				<PanelColorSettings
					title={ __( 'Placeholder color', 'taxonomy-showcase-woocommerce' ) }
					initialOpen={ false }
					colorSettings={ [
						{
							value:    placeholderColor,
							onChange: ( val ) => setAttributes( { placeholderColor: val ?? '#cccccc' } ),
							label:    __( 'Background color', 'taxonomy-showcase-woocommerce' ),
						},
					] }
				/>
			</InspectorControls>

			{ /* The preview is not interactive: a click on a card or a product
			   would load that page inside the editor canvas. */ }
			<Disabled>
				<ServerSideRender
					block="woo-taxonomy-blocks/taxonomy-showcase"
					attributes={ attributes }
					EmptyResponsePlaceholder={ EmptyPlaceholder }
				/>
			</Disabled>
		</div>
	);
}
