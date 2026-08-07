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

	// Cheap backstop so no single iframe can grow without limit, regardless of the cause. No genuine
	// Pardot form needs anywhere near this many pixels.
	var MAX_APPLIED_HEIGHT = 8000;

	// frame -> the height (px) we ourselves last applied to it. Resizing an iframe fires a native
	// "resize" event inside the iframe's own document even across origins, which the generated
	// Pardot-side script (see Settings::get_code_snippet()) re-measures and reports back. If that
	// form's own CSS ties its body/html height to its viewport, something we have no control over
	// since it lives on the admin's Pardot account, the height it reports after that echo lands right
	// back on what we just applied, not on real content growth. Comparing against what we last applied
	// lets us tell the two apart and stop a self-reinforcing resize loop before it starts.
	var lastAppliedHeight = new WeakMap();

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

		var rawApplied = height + HEIGHT_BUFFER;
		var applied = Math.min( rawApplied, MAX_APPLIED_HEIGHT );

		debugLog( 'received height=' + height + 'px id=' + ( data.id || '(none)' ) + ' from ' + event.origin );

		if ( rawApplied > MAX_APPLIED_HEIGHT ) {
			debugLog( 'height+buffer=' + rawApplied + 'px exceeds the ' + MAX_APPLIED_HEIGHT + 'px ceiling, capping at ' + applied + 'px' );
		}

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

		if ( DEBUG && ! matches.length ) {
			debugLog( 'no matching iframe found, candidates on this page:', candidates.map( function ( c ) {
				return { id: c.frame.id || '(no id)', formId: c.parsed.id, src: c.frame.src };
			} ) );
		}

		matches.forEach( function ( frame ) {
			var previouslyApplied = lastAppliedHeight.get( frame );

			// Within a couple of px of what we last applied to this exact iframe ourselves -- almost
			// certainly our own resize echoing back through the iframe's native "resize" event, not
			// real content growth. Ignore it rather than re-adding the buffer on top of our own edit.
			if ( previouslyApplied !== undefined && Math.abs( height - previouslyApplied ) <= 2 ) {
				debugLog( 'ignoring height=' + height + 'px for ' + ( frame.id || frame.src ) + ' -- matches our own last resize (echo), not real growth' );
				return;
			}

			frame.style.height = applied + 'px';
			frame.setAttribute( 'height', applied );
			frame.style.overflow = 'hidden';
			lastAppliedHeight.set( frame, applied );

			debugLog( 'applied ' + applied + 'px to ' + ( frame.id || frame.src ) );
		} );
	}, false );
})();
