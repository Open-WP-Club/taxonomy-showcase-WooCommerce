import { __ } from '@wordpress/i18n';
import { MediaUploadCheck, MediaUpload } from '@wordpress/block-editor';
import { PanelBody, SelectControl, Spinner, TextControl, Button, FormTokenField, BaseControl, RangeControl, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { parseTermIds, formatTermIds, taxonomyOptions, moveItem } from './utils.mjs';

/**
 * The taxonomy select, filled from the plugin's REST route.
 *
 * @param {Object}   props          Props.
 * @param {string}   props.value    The block's taxonomy.
 * @param {Function} props.onChange Called with the new taxonomy.
 */
export function TaxonomySelect( { value, onChange } ) {
	const [ options, setOptions ] = useState( null );

	useEffect( () => {
		let active = true;
		apiFetch( { path: '/woo-taxonomy-blocks/v1/taxonomies' } )
			.then( ( data ) => active && setOptions( data ) )
			.catch( () => active && setOptions( [] ) );
		return () => {
			active = false;
		};
	}, [] );

	if ( options === null ) {
		return <Spinner />;
	}

	return (
		<SelectControl
			__next40pxDefaultSize
			label={ __( 'Taxonomy', 'taxonomy-showcase-woocommerce' ) }
			value={ value }
			options={ taxonomyOptions( options, value, __( 'Product categories', 'taxonomy-showcase-woocommerce' ) ) }
			onChange={ onChange }
		/>
	);
}

/**
 * The "Exclude term IDs" field. It keeps what is typed while it has focus, so
 * typing "12, " is not rewritten to "12" before the next ID.
 *
 * @param {Object}   props          Props.
 * @param {number[]} props.value    Excluded IDs.
 * @param {Function} props.onChange Called with the new IDs.
 */
export function ExcludeTermIdsControl( { value, onChange } ) {
	const [ text, setText ] = useState( formatTermIds( value ) );

	return (
		<TextControl
			__next40pxDefaultSize
			label={ __( 'Exclude term IDs', 'taxonomy-showcase-woocommerce' ) }
			help={ __( 'Comma-separated term IDs to exclude.', 'taxonomy-showcase-woocommerce' ) }
			value={ text }
			onChange={ ( next ) => {
				setText( next );
				onChange( parseTermIds( next ) );
			} }
			onBlur={ () => setText( formatTermIds( value ) ) }
		/>
	);
}

/**
 * The placeholder image panel.
 *
 * @param {Object}   props          Props.
 * @param {number}   props.value    Attachment ID, 0 for none.
 * @param {Function} props.onChange Called with the new attachment ID.
 */
export function PlaceholderImagePanel( { value, onChange } ) {
	const url = useSelect(
		( select ) => ( value ? select( 'core' ).getMedia( value )?.source_url ?? null : null ),
		[ value ]
	);

	return (
		<PanelBody title={ __( 'Placeholder', 'taxonomy-showcase-woocommerce' ) } initialOpen={ false }>
			<MediaUploadCheck>
				<MediaUpload
					onSelect={ ( media ) => onChange( media.id ) }
					allowedTypes={ [ 'image' ] }
					value={ value }
					render={ ( { open } ) => (
						<>
							{ url && (
								<img
									src={ url }
									alt=""
									style={ { width: '100%', marginBottom: '8px', borderRadius: '4px', display: 'block' } }
								/>
							) }
							<Button
								variant="secondary"
								onClick={ open }
								style={ { width: '100%', justifyContent: 'center', marginBottom: '4px' } }
							>
								{ value
									? __( 'Change placeholder image', 'taxonomy-showcase-woocommerce' )
									: __( 'Upload placeholder image', 'taxonomy-showcase-woocommerce' ) }
							</Button>
							{ value > 0 && (
								<Button variant="link" isDestructive onClick={ () => onChange( 0 ) }>
									{ __( 'Remove', 'taxonomy-showcase-woocommerce' ) }
								</Button>
							) }
						</>
					) }
				/>
			</MediaUploadCheck>
		</PanelBody>
	);
}

/**
 * Shown in the editor when the block has no terms to show.
 */
export function EmptyPlaceholder() {
	return (
		<p style={ { padding: '2rem', textAlign: 'center', color: '#666', border: '1px dashed #ccc' } }>
			{ __( 'No terms found. Select a taxonomy or adjust your settings.', 'taxonomy-showcase-woocommerce' ) }
		</p>
	);
}

/**
 * The "Order by" options both blocks offer.
 *
 * @return {Array<{value: string, label: string}>} Options.
 */
export function orderbyOptions() {
	return [
		{ value: 'name', label: __( 'Name', 'taxonomy-showcase-woocommerce' ) },
		{ value: 'count', label: __( 'Product count', 'taxonomy-showcase-woocommerce' ) },
		{ value: 'menu_order', label: __( 'Custom order (WooCommerce)', 'taxonomy-showcase-woocommerce' ) },
		{ value: 'include', label: __( 'Picked order', 'taxonomy-showcase-woocommerce' ) },
		{ value: 'random', label: __( 'Random', 'taxonomy-showcase-woocommerce' ) },
		{ value: 'id', label: __( 'ID', 'taxonomy-showcase-woocommerce' ) },
		{ value: 'slug', label: __( 'Slug', 'taxonomy-showcase-woocommerce' ) },
	];
}

/**
 * Pick the terms to show and put them in order. With no terms picked the
 * block shows the taxonomy's terms by its "Order by".
 *
 * @param {Object}   props          Props.
 * @param {string}   props.taxonomy The block's taxonomy.
 * @param {number[]} props.value    Picked term IDs, in order.
 * @param {Function} props.onChange Called with the new IDs.
 */
export function TermPicker( { taxonomy, value, onChange } ) {
	const ids = Array.isArray( value ) ? value : [];
	const [ names, setNames ] = useState( {} );
	const [ suggestions, setSuggestions ] = useState( [] );
	const [ search, setSearch ] = useState( '' );

	// Names of the picked terms.
	const missing = ids.filter( ( id ) => ! names[ id ] );
	useEffect( () => {
		if ( ! missing.length ) {
			return;
		}
		let active = true;
		apiFetch( {
			path: `/woo-taxonomy-blocks/v1/terms?taxonomy=${ encodeURIComponent( taxonomy ) }&${ missing.map( ( id ) => `include[]=${ id }` ).join( '&' ) }`,
		} )
			.then( ( terms ) => {
				if ( active ) {
					setNames( ( prev ) => ( { ...prev, ...Object.fromEntries( terms.map( ( t ) => [ t.id, t.name ] ) ) } ) );
				}
			} )
			.catch( () => {} );
		return () => {
			active = false;
		};
	}, [ taxonomy, missing.join( ',' ) ] ); // eslint-disable-line react-hooks/exhaustive-deps

	// Terms that match what is typed.
	useEffect( () => {
		let active = true;
		const timer = setTimeout( () => {
			apiFetch( {
				path: `/woo-taxonomy-blocks/v1/terms?taxonomy=${ encodeURIComponent( taxonomy ) }&search=${ encodeURIComponent( search ) }`,
			} )
				.then( ( terms ) => {
					if ( active ) {
						setSuggestions( terms );
						setNames( ( prev ) => ( { ...prev, ...Object.fromEntries( terms.map( ( t ) => [ t.id, t.name ] ) ) } ) );
					}
				} )
				.catch( () => active && setSuggestions( [] ) );
		}, 250 );
		return () => {
			active = false;
			clearTimeout( timer );
		};
	}, [ taxonomy, search ] );

	const label = ( id ) => names[ id ] || `#${ id }`;
	const byLabel = ( text ) => suggestions.find( ( t ) => t.name === text )?.id ?? ids.find( ( id ) => label( id ) === text );

	return (
		<BaseControl
			__nextHasNoMarginBottom
			id="wtb-term-picker"
			label={ __( 'Show only these terms', 'taxonomy-showcase-woocommerce' ) }
			help={ __( 'Leave empty to show the terms by "Order by". Pick "Picked order" to keep the order below.', 'taxonomy-showcase-woocommerce' ) }
		>
			<FormTokenField
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Search terms', 'taxonomy-showcase-woocommerce' ) }
				value={ ids.map( label ) }
				suggestions={ suggestions.map( ( t ) => t.name ) }
				onInputChange={ setSearch }
				__experimentalShowHowTo={ false }
				onChange={ ( tokens ) => {
					const next = tokens
						.map( ( token ) => ( typeof token === 'string' ? byLabel( token ) : byLabel( token.value ) ) )
						.filter( ( id ) => Number.isInteger( id ) && id > 0 );
					onChange( [ ...new Set( next ) ] );
				} }
			/>
			{ ids.length > 1 && (
				<ol className="wtb-term-order">
					{ ids.map( ( id, index ) => (
						<li key={ id } style={ { display: 'flex', alignItems: 'center', gap: '4px' } }>
							<span style={ { flex: 1 } }>{ label( id ) }</span>
							<Button
								size="small"
								icon="arrow-up-alt2"
								label={ __( 'Move up', 'taxonomy-showcase-woocommerce' ) }
								disabled={ index === 0 }
								onClick={ () => onChange( moveItem( ids, index, -1 ) ) }
							/>
							<Button
								size="small"
								icon="arrow-down-alt2"
								label={ __( 'Move down', 'taxonomy-showcase-woocommerce' ) }
								disabled={ index === ids.length - 1 }
								onClick={ () => onChange( moveItem( ids, index, 1 ) ) }
							/>
						</li>
					) ) }
				</ol>
			) }
		</BaseControl>
	);
}

/**
 * "Number of terms" with a "Show all terms" toggle. 0 means all of them.
 * Picked terms are always all shown, so it hides itself then.
 *
 * @param {Object}   props          Props.
 * @param {number}   props.value    The limit attribute, 0 for all.
 * @param {number}   props.fallback The number to go back to when "Show all" is turned off.
 * @param {boolean}  props.picked   Whether terms are picked.
 * @param {Function} props.onChange Called with the new limit.
 */
export function TermLimitControl( { value, fallback, picked, onChange } ) {
	if ( picked ) {
		return (
			<p className="components-base-control__help">
				{ __( 'Every picked term is shown.', 'taxonomy-showcase-woocommerce' ) }
			</p>
		);
	}
	const all = value === 0;
	return (
		<>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Show all terms', 'taxonomy-showcase-woocommerce' ) }
				checked={ all }
				onChange={ ( on ) => onChange( on ? 0 : fallback ) }
			/>
			{ ! all && (
				<RangeControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Number of terms', 'taxonomy-showcase-woocommerce' ) }
					value={ value }
					min={ 1 }
					max={ 100 }
					onChange={ ( val ) => onChange( val ?? fallback ) }
				/>
			) }
		</>
	);
}
