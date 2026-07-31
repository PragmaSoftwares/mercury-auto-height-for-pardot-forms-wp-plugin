document.addEventListener( 'DOMContentLoaded', function () {
	var button = document.querySelector( '.pragma-mercury-copy' );
	var textarea = document.querySelector( '.pragma-mercury-snippet' );

	if ( ! button || ! textarea ) {
		return;
	}

	button.addEventListener( 'click', function () {
		textarea.focus();
		textarea.select();
		textarea.setSelectionRange( 0, textarea.value.length );

		try {
			document.execCommand( 'copy' );
		} catch ( e ) {
			// Older browsers without execCommand support just leave the text selected.
		}

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( textarea.value );
		}

		var originalLabel = button.getAttribute( 'data-default-label' );
		button.textContent = button.getAttribute( 'data-copied-label' );

		setTimeout( function () {
			button.textContent = originalLabel;
		}, 2000 );
	} );
} );
