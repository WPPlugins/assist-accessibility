/**
 * Assist Accessibility - classic editor meta box "Scan now".
 */
( function () {
	'use strict';

	var cfg = window.assistA11yMetabox;
	var box = document.querySelector( '.assist-a11y-metabox' );
	if ( ! cfg || ! box || ! window.wp || ! window.wp.i18n ) {
		return;
	}

	var __ = window.wp.i18n.__;
	var _n = window.wp.i18n._n;
	var sprintf = window.wp.i18n.sprintf;
	var button = box.querySelector( '[data-assist-a11y-metabox-scan]' );
	var spinner = box.querySelector( '.spinner' );
	var summary = box.querySelector( '.assist-a11y-metabox__summary' );
	var list = box.querySelector( '.assist-a11y-metabox__list' );
	if ( ! button ) {
		return;
	}

	function render( payload ) {
		var issues = payload.issues || [];
		var errors = 0;
		var others = 0;
		list.textContent = '';

		issues.slice( 0, 10 ).forEach( function ( issue ) {
			var li = document.createElement( 'li' );
			var badge = document.createElement( 'span' );
			badge.className = 'assist-a11y-badge assist-a11y-badge--' + issue.severity;
			badge.textContent = issue.severity_label;
			li.appendChild( badge );
			li.appendChild( document.createTextNode( ' ' + issue.message ) );
			list.appendChild( li );
		} );

		issues.forEach( function ( issue ) {
			if ( issue.severity === 'error' ) {
				errors++;
			} else {
				others++;
			}
		} );

		if ( ! issues.length ) {
			summary.textContent = __( 'Scan complete. No automated issues found.', 'assist-accessibility' );
		} else {
			summary.textContent = sprintf(
				/* translators: 1: number of errors, 2: number of other findings. */
				__( 'Scan complete: %1$s, %2$s.', 'assist-accessibility' ),
				/* translators: %d: number of errors. */
				sprintf( _n( '%d error', '%d errors', errors, 'assist-accessibility' ), errors ),
				/* translators: %d: number of warnings, notices and review items. */
				sprintf( _n( '%d other finding', '%d other findings', others, 'assist-accessibility' ), others )
			);
		}
	}

	button.addEventListener( 'click', function () {
		var body = new window.FormData();
		body.append( 'action', 'assist_a11y_scan_post' );
		body.append( 'post_id', box.getAttribute( 'data-post-id' ) );
		body.append( '_ajax_nonce', cfg.nonce );

		button.disabled = true;
		spinner.classList.add( 'is-active' );
		summary.textContent = __( 'Scanning…', 'assist-accessibility' );

		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( json && json.data && json.data.message ? json.data.message : '' );
				}
				render( json.data );
			} )
			.catch( function ( error ) {
				summary.textContent = error && error.message ? error.message : __( 'The scan failed. Please try again.', 'assist-accessibility' );
			} )
			.then( function () {
				button.disabled = false;
				spinner.classList.remove( 'is-active' );
			} );
	} );
}() );
