/**
 * The editor helpers in src/shared/utils.mjs.
 */

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { parseTermIds, formatTermIds, taxonomyOptions, moveItem } from '../../src/shared/utils.mjs';

test( 'parseTermIds keeps positive whole numbers, in order, without repeats', () => {
	assert.deepEqual( parseTermIds( '12, 7,abc, -3, 0, 7, 4.5, 15 ' ), [ 12, 7, 15 ] );
} );

test( 'parseTermIds of nothing is an empty list', () => {
	assert.deepEqual( parseTermIds( '' ), [] );
	assert.deepEqual( parseTermIds( undefined ), [] );
	assert.deepEqual( parseTermIds( ' , ,' ), [] );
} );

test( 'formatTermIds', () => {
	assert.equal( formatTermIds( [ 3, 9 ] ), '3, 9' );
	assert.equal( formatTermIds( undefined ), '' );
} );

test( 'taxonomyOptions passes the REST options through', () => {
	const options = [ { value: 'product_cat', label: 'Categories' }, { value: 'product_tag', label: 'Tags' } ];
	assert.deepEqual( taxonomyOptions( options, 'product_tag', 'x' ), options );
} );

test( 'taxonomyOptions falls back to categories when the route failed', () => {
	const fallback = [ { value: 'product_cat', label: 'Product categories' } ];
	assert.deepEqual( taxonomyOptions( [], 'product_cat', 'Product categories' ), fallback );
	assert.deepEqual( taxonomyOptions( null, 'product_cat', 'Product categories' ), fallback );
} );

test( 'taxonomyOptions keeps a taxonomy the route no longer lists', () => {
	const result = taxonomyOptions( [ { value: 'product_cat', label: 'Categories' } ], 'product_brand', 'x' );
	assert.deepEqual( result.at( -1 ), { value: 'product_brand', label: 'product_brand' } );
} );

test( 'moveItem moves an item up and down', () => {
	assert.deepEqual( moveItem( [ 1, 2, 3 ], 2, -1 ), [ 1, 3, 2 ] );
	assert.deepEqual( moveItem( [ 1, 2, 3 ], 0, 1 ), [ 2, 1, 3 ] );
} );

test( 'moveItem leaves the list as is at its ends', () => {
	const list = [ 1, 2, 3 ];
	assert.deepEqual( moveItem( list, 0, -1 ), [ 1, 2, 3 ] );
	assert.deepEqual( moveItem( list, 2, 1 ), [ 1, 2, 3 ] );
	assert.deepEqual( moveItem( list, 9, 1 ), [ 1, 2, 3 ] );
	assert.deepEqual( moveItem( undefined, 0, 1 ), [] );
	assert.deepEqual( list, [ 1, 2, 3 ], 'the list it was given is not changed' );
} );
