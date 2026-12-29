/**
 * Analytify MCP notice: example questions typed into the field, and dismissal without a reload.
 *
 * Plain ES5, no dependencies. Every string comes from the server-rendered markup,
 * so nothing needs to be localized here. Nothing moves under prefers-reduced-motion.
 */
(function () {
	'use strict';

	function reducedMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function texts( root, selector ) {
		var nodes = root.querySelectorAll( selector );
		var list = [];
		for ( var k = 0; k < nodes.length; k++ ) {
			list.push( nodes[ k ].textContent );
		}
		return list;
	}

	/**
	 * Questions typed into the example field. Shorter questions, when the markup has
	 * them, are used above 1280px, where the field is narrow.
	 *
	 * @param {HTMLElement} notice The notice element.
	 */
	function initTyping( notice ) {
		var questions = texts( notice, '[data-mcp-prompt]' );
		var shortQuestions = texts( notice, '[data-mcp-prompt-short]' );
		var typed = notice.querySelector( '[data-mcp-typed]' );
		var caret = notice.querySelector( '[data-mcp-caret]' );
		var i = 0, n = 0, list = questions;

		if ( ! typed || ! caret || ! questions.length ) {
			return;
		}

		function pickList() {
			var wide = window.matchMedia && window.matchMedia( '(min-width: 1281px)' ).matches;
			return ( wide && shortQuestions.length ) ? shortQuestions : questions;
		}

		// While a finished question stays on screen, the caret blinks (CSS); typing shows it solid.
		function hold() {
			caret.style.opacity = '';
			caret.classList.add( 'ssb-mcp-notice__caret--blink' );
			window.setTimeout( next, 2600 );
		}

		function next() {
			if ( ! notice.isConnected ) {
				return; // Dismissed.
			}
			list = pickList();
			i = ( i + 1 ) % list.length;
			n = 0;
			typed.textContent = '';
			caret.classList.remove( 'ssb-mcp-notice__caret--blink' );
			caret.style.opacity = '1';
			type();
		}

		function type() {
			n++;
			typed.textContent = list[ i ].slice( 0, n );
			if ( n < list[ i ].length ) {
				window.setTimeout( type, 50 );
				return;
			}
			hold();
		}

		hold();
	}

	/**
	 * The × removes the notice at once and saves the dismissal in the background.
	 * Without fetch, or if the request fails, the link itself dismisses it (page reload).
	 *
	 * @param {HTMLElement} notice The notice element.
	 */
	function initDismiss( notice ) {
		var link = notice.querySelector( '.ssb-mcp-notice__dismiss' );
		var action = notice.getAttribute( 'data-mcp-dismiss-action' );

		if ( ! link || ! action || ! window.fetch || ! window.URLSearchParams || ! window.ajaxurl ) {
			return;
		}

		link.addEventListener( 'click', function ( event ) {
			var nonce = new URL( link.href, window.location.href ).searchParams.get( '_wpnonce' );
			var body = new URLSearchParams();
			var boxes = document.querySelectorAll( '[data-mcp-notice-box="ssb"]' );

			if ( ! nonce ) {
				return;
			}
			event.preventDefault();

			body.append( 'action', action );
			body.append( '_wpnonce', nonce );

			// Some pages print a desktop and a mobile copy: remove both.
			for ( var b = 0; b < boxes.length; b++ ) {
				boxes[ b ].remove();
			}

			window.fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						window.location.href = link.href;
					}
				} )
				.catch( function () {
					window.location.href = link.href;
				} );
		} );
	}

	function init() {
		var notices = document.querySelectorAll( '[data-ssb-mcp-notice]' );
		for ( var s = 0; s < notices.length; s++ ) {
			if ( notices[ s ].getAttribute( 'data-mcp-init' ) ) {
				continue;
			}
			notices[ s ].setAttribute( 'data-mcp-init', '1' );
			initDismiss( notices[ s ] );
			if ( ! reducedMotion() ) {
				initTyping( notices[ s ] );
			}
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}());
