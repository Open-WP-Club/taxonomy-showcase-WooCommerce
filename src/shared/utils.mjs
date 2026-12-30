/**
 * Helpers shared by the block editors. No WordPress imports here, so the
 * tests in tests/js can load this file in plain Node.
 */

/**
 * Turn "12, 7, abc, -3" into [ 12, 7 ]: positive integers only, no repeats.
 *
 * @param {string} value Comma-separated term IDs as typed.
 * @return {number[]} Term IDs.
 */
export function parseTermIds( value ) {
	const ids = String( value ?? '' )
		.split( ',' )
		.map( ( part ) => part.trim() )
		.filter( ( part ) => /^\d+$/.test( part ) )
		.map( ( part ) => parseInt( part, 10 ) )
		.filter( ( id ) => id > 0 );
	return [ ...new Set( ids ) ];
}

/**
 * Show term IDs in the text field.
 *
 * @param {number[]} ids Term IDs.
 * @return {string} "12, 7".
 */
export function formatTermIds( ids ) {
	return Array.isArray( ids ) ? ids.join( ', ' ) : '';
}

/**
 * The taxonomy options for the select: what the REST route returned, plus
 * the block's current taxonomy when the route does not list it (a taxonomy
 * from a plugin that is now off), so the select never shows a wrong value.
 *
 * @param {Array<{value: string, label: string}>|null} options  From the REST route.
 * @param {string}                                     current  The block's taxonomy.
 * @param {string}                                     fallback Label for product_cat when the route failed.
 * @return {Array<{value: string, label: string}>} Options.
 */
export function taxonomyOptions( options, current, fallback ) {
	const list = Array.isArray( options ) && options.length
		? [ ...options ]
		: [ { value: 'product_cat', label: fallback } ];
	if ( current && ! list.some( ( option ) => option.value === current ) ) {
		list.push( { value: current, label: current } );
	}
	return list;
}

/**
 * Move an item of a list up (-1) or down (+1). Out of range leaves it as is.
 *
 * @param {Array}  list  The list.
 * @param {number} index Position of the item.
 * @param {number} delta -1 or +1.
 * @return {Array} A new list.
 */
export function moveItem( list, index, delta ) {
	const target = index + delta;
	if ( ! Array.isArray( list ) || index < 0 || index >= list.length || target < 0 || target >= list.length ) {
		return Array.isArray( list ) ? [ ...list ] : [];
	}
	const next = [ ...list ];
	[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
	return next;
}

