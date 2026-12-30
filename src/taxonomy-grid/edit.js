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
		columns,
		aspectRatio,
		imageSize,
		showCount,
		showDescription,
		cardBorderRadius,
		cardShadow,
		hoverEffect,
		placeholderImageId,
		placeholderColor,
		showAlphabetFilter,
		showSearch,
		searchPlaceholder,
		excludeTermIds,
		termIds,
		showName,
		showImage,
		imageFit,
		titlePosition,
		cardStyle,
		textAlign,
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
						fallback={ 6 }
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
							{ value: 'ASC',  label: __( 'Ascending', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'DESC', label: __( 'Descending', 'taxonomy-showcase-woocommerce' ) },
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
				</PanelBody>

				{ /* ── Layout ── */ }
				<PanelBody title={ __( 'Layout', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
					<ToggleControl
						label={ __( 'Live search', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'Show a search input that filters terms as you type.', 'taxonomy-showcase-woocommerce' ) }
						checked={ showSearch }
						onChange={ ( val ) => setAttributes( { showSearch: val } ) }
					/>
					{ showSearch && (
						<TextControl
							__next40pxDefaultSize
							label={ __( 'Search placeholder text', 'taxonomy-showcase-woocommerce' ) }
							value={ searchPlaceholder }
							placeholder={ __( 'Search…', 'taxonomy-showcase-woocommerce' ) }
							onChange={ ( val ) => setAttributes( { searchPlaceholder: val } ) }
						/>
					) }
					<ToggleControl
						label={ __( 'Alphabet index', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'Group terms A–Z with a sticky navigation. Works best with Order by: Name.', 'taxonomy-showcase-woocommerce' ) }
						checked={ showAlphabetFilter }
						onChange={ ( val ) => setAttributes( { showAlphabetFilter: val } ) }
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __( 'Columns', 'taxonomy-showcase-woocommerce' ) }
						value={ columns }
						min={ 1 }
						max={ 6 }
						onChange={ ( val ) => setAttributes( { columns: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Aspect ratio', 'taxonomy-showcase-woocommerce' ) }
						value={ aspectRatio }
						options={ [
							{ value: '1/1',  label: '1:1' },
							{ value: '4/3',  label: '4:3' },
							{ value: '3/2',  label: '3:2' },
							{ value: '16/9', label: '16:9' },
						] }
						onChange={ ( val ) => setAttributes( { aspectRatio: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Image fit', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'Fit shows the whole image, which suits logos.', 'taxonomy-showcase-woocommerce' ) }
						value={ imageFit }
						options={ [
							{ value: 'cover', label: __( 'Fill the card', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'contain', label: __( 'Fit the whole image', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { imageFit: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Image size', 'taxonomy-showcase-woocommerce' ) }
						value={ imageSize }
						options={ [
							{ value: 'thumbnail', label: __( 'Thumbnail', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'medium',    label: __( 'Medium', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'large',     label: __( 'Large', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'full',      label: __( 'Full', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { imageSize: val } ) }
					/>
				</PanelBody>

				{ /* ── Card ── */ }
				<PanelBody title={ __( 'Card', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Card style', 'taxonomy-showcase-woocommerce' ) }
						value={ cardStyle }
						options={ [
							{ value: 'card', label: __( 'Card', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'plain', label: __( 'Plain: no frame, shadow or background', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { cardStyle: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Title position', 'taxonomy-showcase-woocommerce' ) }
						value={ titlePosition }
						options={ [
							{ value: 'below', label: __( 'Below the image', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'above', label: __( 'Above the image', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'overlay', label: __( 'Over the image', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { titlePosition: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Text alignment', 'taxonomy-showcase-woocommerce' ) }
						value={ textAlign }
						options={ [
							{ value: 'left', label: __( 'Left', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'center', label: __( 'Center', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'right', label: __( 'Right', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { textAlign: val } ) }
					/>
					<ToggleControl
						label={ __( 'Show image', 'taxonomy-showcase-woocommerce' ) }
						checked={ showImage }
						onChange={ ( val ) => setAttributes( { showImage: val } ) }
					/>
					<ToggleControl
						label={ __( 'Show name', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'Turn off the name, count and description to show only the images.', 'taxonomy-showcase-woocommerce' ) }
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

				{ /* ── Style ── */ }
				<PanelBody title={ __( 'Style', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
					<RangeControl
						__next40pxDefaultSize
						label={ __( 'Border radius (px)', 'taxonomy-showcase-woocommerce' ) }
						value={ cardBorderRadius }
						min={ 0 }
						max={ 32 }
						onChange={ ( val ) => setAttributes( { cardBorderRadius: val } ) }
					/>
					<ToggleControl
						label={ __( 'Card shadow', 'taxonomy-showcase-woocommerce' ) }
						disabled={ cardStyle === 'plain' }
						checked={ cardShadow }
						onChange={ ( val ) => setAttributes( { cardShadow: val } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Hover effect', 'taxonomy-showcase-woocommerce' ) }
						help={ __( 'None turns off every change on hover.', 'taxonomy-showcase-woocommerce' ) }
						value={ hoverEffect }
						options={ [
							{ value: 'none', label: __( 'None', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'lift', label: __( 'Lift', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'zoom', label: __( 'Zoom image', 'taxonomy-showcase-woocommerce' ) },
							{ value: 'glow', label: __( 'Glow', 'taxonomy-showcase-woocommerce' ) },
						] }
						onChange={ ( val ) => setAttributes( { hoverEffect: val } ) }
					/>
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
							onChange: ( val ) => setAttributes( { placeholderColor: val ?? '#f0f0f0' } ),
							label:    __( 'Background color', 'taxonomy-showcase-woocommerce' ),
						},
					] }
				/>
			</InspectorControls>

			{ /* The preview is not interactive: a click on a card or a product
			   would load that page inside the editor canvas. */ }
			<Disabled>
				<ServerSideRender
					block="woo-taxonomy-blocks/taxonomy-grid"
					attributes={ attributes }
					EmptyResponsePlaceholder={ EmptyPlaceholder }
				/>
			</Disabled>
		</div>
	);
}
