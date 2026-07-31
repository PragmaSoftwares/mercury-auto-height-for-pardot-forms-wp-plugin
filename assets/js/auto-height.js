(function () {
	'use strict';

	if ( typeof window.pragmaMercuryConfig === 'undefined' ) {
		return;
	}

	var CONFIG = window.pragmaMercuryConfig;
	var TRUSTED_ORIGIN = CONFIG.origin;
	var HEIGHT_BUFFER = parseInt( CONFIG.buffer, 10 ) || 0;
	// wp_localize_script casts booleans to "1"/"" strings, so check both that and a real boolean.
	// Deliberately admin-gated: the "Enable debug logging" setting is the only way to turn this on,
	// there is no URL query trigger, so a visitor cannot switch on logging without admin approval.
	var DEBUG = ( CONFIG.debug === '1' || CONFIG.debug === true );

	function debugLog() {
		if ( ! DEBUG ) {
			return;
		}
		var args = [ '[Mercury - Auto Height for Pardot Forms]' ].concat( Array.prototype.slice.call( arguments ) );
		console.log.apply( console, args );
	}

	function parseIframeSrc( src ) {
		if ( ! src ) {
			return null;
		}
		try {
			var url = new URL( src, window.location.href );
			var parts = url.pathname.split( '/' ).filter( Boolean );
			return { origin: url.origin, id: parts.length ? parts[ parts.length - 1 ] : null };
		} catch ( e ) {
			return null;
		}
	}

	function findMatchingIframes() {
		return Array.prototype.slice.call( document.querySelectorAll( 'iframe' ) )
			.map( function ( frame ) {
				return { frame: frame, parsed: parseIframeSrc( frame.src ) };
			} )
			.filter( function ( c ) {
				return c.parsed && c.parsed.origin === TRUSTED_ORIGIN;
			} );
	}

	if ( DEBUG ) {
		var startupCandidates = findMatchingIframes();
		debugLog( 'debug mode active, listening for messages from ' + TRUSTED_ORIGIN );
		debugLog(
			startupCandidates.length
				? startupCandidates.length + ' matching iframe(s) already on this page, waiting for a height message from each:'
				: 'no matching iframes on this page yet, still listening in case one is added later',
			startupCandidates.map( function ( c ) {
				return c.frame.id || c.frame.src;
			} )
		);
	}

	window.addEventListener( 'message', function ( event ) {
		if ( event.origin !== TRUSTED_ORIGIN ) {
			return;
		}

		var data = event.data;
		if ( ! data || data.type !== 'pragmaMercuryFormHeight' ) {
			return;
		}

		var height = parseInt( data.height, 10 );
		if ( ! height || height < 1 ) {
			return;
		}

		var applied = height + HEIGHT_BUFFER;

		debugLog( 'received height=' + height + 'px id=' + ( data.id || '(none)' ) + ' from ' + event.origin );

		var candidates = findMatchingIframes();

		var matches;
		if ( data.id ) {
			matches = candidates.filter( function ( c ) {
				return c.parsed.id === data.id;
			} ).map( function ( c ) {
				return c.frame;
			} );
		} else {
			matches = candidates.length === 1 ? [ candidates[ 0 ].frame ] : [];
		}

		if ( DEBUG ) {
			if ( matches.length ) {
				debugLog( 'applying ' + applied + 'px to ' + matches.length + ' iframe(s):', matches.map( function ( f ) {
					return f.id || f.src;
				} ) );
			} else {
				debugLog( 'no matching iframe found, candidates on this page:', candidates.map( function ( c ) {
					return { id: c.frame.id || '(no id)', formId: c.parsed.id, src: c.frame.src };
				} ) );
			}
		}

		matches.forEach( function ( frame ) {
			frame.style.height = applied + 'px';
			frame.setAttribute( 'height', applied );
			frame.style.overflow = 'hidden';
		} );
	}, false );
})();
