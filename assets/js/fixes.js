/**
 * Assist Accessibility - front-end fixes.
 *
 * Only features enabled in Settings > Fixes are present in
 * window.assistA11yFixes; everything else in this file is inert.
 * No network requests, no tracking, no dependencies.
 */
( function () {
	'use strict';

	var config = window.assistA11yFixes || {};

	function ready( callback ) {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', callback );
		} else {
			callback();
		}
	}

	function removeNode( node ) {
		if ( node && node.parentNode ) {
			node.parentNode.removeChild( node );
		}
	}

	/* Language / direction fallback: only fills in missing attributes. */
	function documentAttributes( settings ) {
		var html = document.documentElement;
		if ( settings.lang && ! html.getAttribute( 'lang' ) ) {
			html.setAttribute( 'lang', settings.lang );
		}
		if ( settings.dir && ! html.getAttribute( 'dir' ) ) {
			html.setAttribute( 'dir', settings.dir );
		}
	}

	function isFocusable( element ) {
		return /^(A|BUTTON|INPUT|SELECT|TEXTAREA|SUMMARY)$/.test( element.tagName ) || element.hasAttribute( 'tabindex' );
	}

	/* Skip link: resolve a real target, or remove the link. */
	function skipLink( settings ) {
		var link = document.querySelector( '.assist-a11y-skip-link' );
		var anchors;
		var target;
		var i;

		if ( ! link ) {
			// Theme without wp_body_open(): insert as the first element.
			link = document.createElement( 'a' );
			link.className = 'assist-a11y-skip-link';
			link.href = '#assist-a11y-main';
			link.textContent = settings.label || 'Skip to content';
			document.body.insertBefore( link, document.body.firstChild );
		}

		// The theme (or another plugin) already provides a skip link.
		anchors = document.querySelectorAll( 'a[href^="#"]' );
		for ( i = 0; i < anchors.length; i++ ) {
			if ( anchors[ i ] !== link && /skip/i.test( anchors[ i ].textContent || '' ) ) {
				removeNode( link );
				return;
			}
		}

		target = settings.target ? document.getElementById( settings.target ) : null;
		if ( ! target ) {
			target = document.querySelector( 'main, [role="main"], #main, #content, #primary, #site-content' );
		}
		if ( ! target ) {
			// A skip link that goes nowhere is worse than none.
			removeNode( link );
			return;
		}

		if ( ! target.id ) {
			target.id = 'assist-a11y-main';
		}
		if ( ! isFocusable( target ) ) {
			target.setAttribute( 'tabindex', '-1' );
		}

		link.setAttribute( 'href', '#' + target.id );
		link.addEventListener( 'click', function () {
			// Some browsers scroll to the fragment without moving focus.
			window.setTimeout( function () {
				target.focus();
			}, 0 );
		} );
	}

	/* Positive tabindex -> 0, now and for content added later. */
	function normalizeElement( element ) {
		var value;
		if ( element.nodeType !== 1 || ! element.hasAttribute( 'tabindex' ) ) {
			return;
		}
		value = parseInt( element.getAttribute( 'tabindex' ), 10 );
		if ( value > 0 ) {
			element.setAttribute( 'tabindex', '0' );
		}
	}

	function normalizeTree( root ) {
		var nodes;
		var i;
		if ( ! root || root.nodeType !== 1 ) {
			return;
		}
		normalizeElement( root );
		nodes = root.querySelectorAll( '[tabindex]' );
		for ( i = 0; i < nodes.length; i++ ) {
			normalizeElement( nodes[ i ] );
		}
	}

	function tabindex() {
		normalizeTree( document.body );

		if ( ! ( 'MutationObserver' in window ) ) {
			return;
		}

		new window.MutationObserver( function ( mutations ) {
			var i;
			var j;
			for ( i = 0; i < mutations.length; i++ ) {
				if ( mutations[ i ].type === 'attributes' ) {
					normalizeElement( mutations[ i ].target );
				} else {
					for ( j = 0; j < mutations[ i ].addedNodes.length; j++ ) {
						normalizeTree( mutations[ i ].addedNodes[ j ] );
					}
				}
			}
		} ).observe( document.body, {
			subtree: true,
			childList: true,
			attributes: true,
			attributeFilter: [ 'tabindex' ],
		} );
	}

	if ( config.documentAttributes ) {
		documentAttributes( config.documentAttributes );
	}

	ready( function () {
		if ( config.skipLink ) {
			skipLink( config.skipLink );
		}
		if ( config.tabindex ) {
			tabindex();
		}
	} );
}() );
