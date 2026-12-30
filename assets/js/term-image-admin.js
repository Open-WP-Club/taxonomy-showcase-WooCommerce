/* global wp, jQuery, wtbTermImage */
( function ( $ ) {
	var l10n = window.wtbTermImage || {};

	function reset( $field ) {
		$field.find( 'input[name="wtb_image_id"]' ).val( '' );
		$field.find( '.wtb-image-preview' ).hide().find( 'img' ).attr( 'src', '' );
		$field.find( '.wtb-remove-image' ).hide();
		$field.find( '.wtb-upload-image' ).text( l10n.upload || 'Upload Image' );
	}

	$( document ).on( 'click', '.wtb-upload-image', function ( e ) {
		e.preventDefault();
		var $btn = $( this );
		var $field = $btn.closest( '.wtb-term-image-field' );

		var frame = wp.media( {
			title: l10n.title || 'Choose Image',
			button: { text: l10n.button || 'Use this image' },
			multiple: false,
			library: { type: 'image' },
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();
			var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

			$field.find( 'input[name="wtb_image_id"]' ).val( attachment.id );
			$field.find( '.wtb-image-preview img' ).attr( 'src', url );
			$field.find( '.wtb-image-preview' ).show();
			$field.find( '.wtb-remove-image' ).show();
			$btn.text( l10n.change || 'Change Image' );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.wtb-remove-image', function ( e ) {
		e.preventDefault();
		reset( $( this ).closest( '.wtb-term-image-field' ) );
	} );

	// The Add term form is sent by AJAX and only its visible text fields are
	// cleared, so the next term would get the same image without this.
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( settings && typeof settings.data === 'string' && settings.data.indexOf( 'action=add-tag' ) !== -1 && xhr.responseXML && ! $( xhr.responseXML ).find( 'wp_error' ).length ) {
			reset( $( '#addtag .wtb-term-image-field' ) );
		}
	} );
}( jQuery ) );
