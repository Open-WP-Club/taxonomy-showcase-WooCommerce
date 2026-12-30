'use strict';

/**
 * The front-end script of the Taxonomy Grid: live search and the alphabet index.
 */

const { test, describe, beforeEach } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { JSDOM } = require( 'jsdom' );

const source = fs.readFileSync( path.join( __dirname, '../../src/taxonomy-grid/view.js' ), 'utf8' );

let dom;
let observed;
let scrolled;

function load( html ) {
	dom = new JSDOM( `<!DOCTYPE html><body>${ html }</body>`, { runScripts: 'outside-only' } );
	observed = [];
	scrolled = [];
	const win = dom.window;
	win.IntersectionObserver = class {
		constructor( callback, options ) {
			this.callback = callback;
			this.options = options;
			this.targets = [];
			observed.push( this );
		}
		observe( el ) {
			this.targets.push( el );
		}
		disconnect() {}
	};
	win.HTMLElement.prototype.scrollIntoView = function ( options ) {
		scrolled.push( { id: this.id, options: JSON.parse( JSON.stringify( options ) ) } );
	};
	win.eval( source );
	return win.document;
}

function type( doc, value ) {
	const input = doc.querySelector( '.wtb-search__input' );
	input.value = value;
	input.dispatchEvent( new dom.window.Event( 'input' ) );
}

const visible = ( doc ) =>
	[ ...doc.querySelectorAll( '.wtb-card' ) ].filter( ( c ) => ! c.hidden ).map( ( c ) => c.textContent.trim() );

const card = ( name ) => `<a class="wtb-card" href="#"><span class="wtb-card__name">${ name }</span></a>`;

const FLAT = `
	<div class="wtb-taxonomy-grid" data-search="1">
		<div class="wtb-search"><input class="wtb-search__input" type="search" /></div>
		${ card( 'Accessories' ) }${ card( 'Bags' ) }${ card( 'Clothes' ) }
	</div>`;

const ALPHA = `
	<div class="wtb-taxonomy-grid" data-search="1" data-alpha="1">
		<div class="wtb-search"><input class="wtb-search__input" type="search" /></div>
		<nav class="wtb-alpha-nav">
			<a class="wtb-alpha-nav__btn" href="#g-A" data-letter="A">A</a>
			<a class="wtb-alpha-nav__btn" href="#g-B" data-letter="B">B</a>
			<a class="wtb-alpha-nav__btn" href="#g-missing" data-letter="C">C</a>
		</nav>
		<div class="wtb-letter-group" id="g-A" data-letter="A">${ card( 'Apples' ) }${ card( 'Avocados' ) }</div>
		<div class="wtb-letter-group" id="g-B" data-letter="B">${ card( 'Bananas' ) }</div>
	</div>`;

describe( 'live search, flat grid', () => {
	let doc;
	beforeEach( () => {
		doc = load( FLAT );
	} );

	test( 'hides the cards that do not match', () => {
		type( doc, 'bag' );
		assert.deepEqual( visible( doc ), [ 'Bags' ] );
	} );

	test( 'is case-insensitive and ignores surrounding spaces', () => {
		type( doc, '  CLOTH ' );
		assert.deepEqual( visible( doc ), [ 'Clothes' ] );
	} );

	test( 'matches inside the name', () => {
		type( doc, 'es' );
		assert.deepEqual( visible( doc ), [ 'Accessories', 'Clothes' ] );
	} );

	test( 'hides every card when nothing matches', () => {
		type( doc, 'zzz' );
		assert.deepEqual( visible( doc ), [] );
	} );

	test( 'shows every card again when the query is cleared', () => {
		type( doc, 'bag' );
		type( doc, '' );
		assert.deepEqual( visible( doc ), [ 'Accessories', 'Bags', 'Clothes' ] );
	} );
} );

describe( 'live search, Cyrillic', () => {
	test( 'matches Cyrillic names whatever the case', () => {
		const doc = load( `
			<div class="wtb-taxonomy-grid" data-search="1">
				<div class="wtb-search"><input class="wtb-search__input" type="search" /></div>
				${ card( 'Обувки' ) }${ card( 'Чанти' ) }${ card( 'Обеци' ) }
			</div>` );
		type( doc, 'ОБ' );
		assert.deepEqual( visible( doc ), [ 'Обувки', 'Обеци' ] );
		type( doc, 'чан' );
		assert.deepEqual( visible( doc ), [ 'Чанти' ] );
	} );

	test( 'hides a Cyrillic letter group with no match', () => {
		const doc = load( `
			<div class="wtb-taxonomy-grid" data-search="1" data-alpha="1">
				<div class="wtb-search"><input class="wtb-search__input" type="search" /></div>
				<nav class="wtb-alpha-nav">
					<a class="wtb-alpha-nav__btn" href="#g-u411" data-letter="Б">Б</a>
					<a class="wtb-alpha-nav__btn" href="#g-u427" data-letter="Ч">Ч</a>
				</nav>
				<div class="wtb-letter-group" id="g-u411" data-letter="Б">${ card( 'Бижута' ) }</div>
				<div class="wtb-letter-group" id="g-u427" data-letter="Ч">${ card( 'Чанти' ) }</div>
			</div>` );
		type( doc, 'биж' );
		assert.equal( doc.getElementById( 'g-u427' ).hidden, true );
		assert.equal( doc.querySelector( 'a[data-letter="Ч"]' ).classList.contains( 'is-empty' ), true );
		assert.equal( doc.querySelector( 'a[data-letter="Б"]' ).classList.contains( 'is-empty' ), false );
	} );
} );

describe( 'live search, alphabet index', () => {
	let doc;
	beforeEach( () => {
		doc = load( ALPHA );
	} );

	const group = ( letter ) => doc.querySelector( `.wtb-letter-group[data-letter="${ letter }"]` );
	const navEmpty = ( letter ) =>
		doc.querySelector( `.wtb-alpha-nav a[data-letter="${ letter }"]` ).classList.contains( 'is-empty' );

	test( 'hides a letter group when none of its cards match, and dims its letter', () => {
		type( doc, 'banana' );
		assert.equal( group( 'A' ).hidden, true );
		assert.equal( group( 'B' ).hidden, false );
		assert.equal( navEmpty( 'A' ), true );
		assert.equal( navEmpty( 'B' ), false );
	} );

	test( 'keeps a group while one of its cards matches', () => {
		type( doc, 'avo' );
		assert.equal( group( 'A' ).hidden, false );
		assert.deepEqual( visible( doc ), [ 'Avocados' ] );
	} );

	test( 'restores the groups and the letters when the query is cleared', () => {
		type( doc, 'banana' );
		type( doc, '' );
		assert.equal( group( 'A' ).hidden, false );
		assert.equal( navEmpty( 'A' ), false );
	} );
} );

describe( 'alphabet index navigation', () => {
	test( 'observes every letter group', () => {
		load( ALPHA );
		assert.equal( observed.length, 1 );
		assert.deepEqual( observed[ 0 ].targets.map( ( g ) => g.id ), [ 'g-A', 'g-B' ] );
	} );

	test( 'marks the letter of the group in view as current', () => {
		const doc = load( ALPHA );
		observed[ 0 ].callback( [ { isIntersecting: true, target: doc.getElementById( 'g-B' ) } ] );
		const current = [ ...doc.querySelectorAll( '.wtb-alpha-nav a.is-current' ) ].map( ( a ) => a.dataset.letter );
		assert.deepEqual( current, [ 'B' ] );
	} );

	test( 'scrolls smoothly to the group of a clicked letter', () => {
		const doc = load( ALPHA );
		const event = new dom.window.MouseEvent( 'click', { bubbles: true, cancelable: true } );
		doc.querySelector( 'a[data-letter="B"]' ).dispatchEvent( event );
		assert.equal( event.defaultPrevented, true );
		assert.deepEqual( scrolled, [ { id: 'g-B', options: { behavior: 'smooth', block: 'start' } } ] );
	} );

	test( 'leaves a link alone when its group does not exist', () => {
		const doc = load( ALPHA );
		const event = new dom.window.MouseEvent( 'click', { bubbles: true, cancelable: true } );
		doc.querySelector( 'a[data-letter="C"]' ).dispatchEvent( event );
		assert.equal( event.defaultPrevented, false );
		assert.deepEqual( scrolled, [] );
	} );

	test( 'does nothing on a grid without the index or search', () => {
		load( `<div class="wtb-taxonomy-grid">${ card( 'Hats' ) }</div>` );
		assert.equal( observed.length, 0 );
	} );
} );
