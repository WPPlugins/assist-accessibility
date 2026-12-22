/**
 * Assist Accessibility - drives batched full-site scans from the Scan
 * screen. Each request scans one small batch; progress lives on the
 * server, so the run survives reloads and can be resumed or handed to
 * WP-Cron.
 */
( function () {
	'use strict';

	var cfg = window.assistA11yScan;
	var root = document.getElementById( 'assist-a11y-scan' );
	if ( ! cfg || ! root ) {
		return;
	}

	var buttons = {};
	[ 'start', 'resume', 'cancel', 'background' ].forEach( function ( name ) {
		buttons[ name ] = root.querySelector( '[data-assist-a11y-action="' + name + '"]' );
	} );
	var box = root.querySelector( '[data-assist-a11y-progress]' );
	var bar = root.querySelector( 'progress' );
	var text = root.querySelector( '[data-assist-a11y-progress-text]' );
	var live = root.querySelector( '[data-assist-a11y-live]' );
	var running = false;
	var lastAnnounced = -1;

	function format( template, values ) {
		var i = 0;
		return template.replace( /%(\d+\$)?s/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) - 1 : i++;
			return values[ index ] !== undefined ? String( values[ index ] ) : '';
		} ).replace( /%%/g, '%' );
	}

	function announce( message ) {
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = message;
		}, 50 );
	}

	function show( element, visible ) {
		if ( element ) {
			element.hidden = ! visible;
		}
	}

	function request( action ) {
		var body = new window.FormData();
		body.append( 'action', action );
		body.append( '_ajax_nonce', cfg.nonce );
		return window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( json && json.data && json.data.message ? json.data.message : 'request failed' );
				}
				return json.data;
			} );
	}

	function render( progress ) {
		var message;
		show( box, progress.active || progress.done || progress.cancelled );
		bar.value = progress.percent;
		bar.textContent = progress.percent + '%';

		if ( progress.cancelled ) {
			message = cfg.i18n.cancelled;
		} else if ( progress.done && progress.total >= 0 && progress.started ) {
			message = format( cfg.i18n.done, [ progress.processed, progress.new_issues, progress.resolved_issues ] );
		} else if ( progress.busy ) {
			message = cfg.i18n.busy;
		} else {
			message = format( cfg.i18n.progress, [ progress.processed, progress.total, progress.percent ] );
		}
		text.textContent = message;

		// Announce start, each quarter, and the end; not every batch.
		var quarter = Math.floor( progress.percent / 25 );
		if ( progress.done || progress.cancelled || quarter !== lastAnnounced ) {
			lastAnnounced = quarter;
			announce( message );
		}

		show( buttons.cancel, progress.active );
		show( buttons.background, progress.active );
		show( buttons.resume, progress.active && ! running );
		if ( buttons.start ) {
			buttons.start.disabled = progress.active;
		}

		if ( progress.done && ! progress.cancelled && progress.started ) {
			var link = document.createElement( 'a' );
			link.href = cfg.issuesUrl;
			link.textContent = cfg.i18n.viewIssues;
			text.appendChild( document.createTextNode( ' ' ) );
			text.appendChild( link );
		}
	}

	function fail() {
		running = false;
		text.textContent = cfg.i18n.error;
		announce( cfg.i18n.error );
		show( buttons.resume, true );
		show( buttons.background, true );
	}

	function loop() {
		running = true;
		request( 'assist_a11y_scan_batch' ).then( function ( progress ) {
			render( progress );
			if ( progress.active && running ) {
				window.setTimeout( loop, progress.busy ? 3000 : 150 );
			} else {
				running = false;
				render( progress );
			}
		} ).catch( fail );
	}

	if ( buttons.start ) {
		buttons.start.addEventListener( 'click', function () {
			lastAnnounced = -1;
			show( box, true );
			text.textContent = cfg.i18n.starting;
			announce( cfg.i18n.starting );
			request( 'assist_a11y_scan_start' ).then( function ( progress ) {
				render( progress );
				if ( progress.active ) {
					loop();
				}
			} ).catch( fail );
		} );
	}

	buttons.resume.addEventListener( 'click', function () {
		if ( ! running ) {
			loop();
		}
	} );

	buttons.cancel.addEventListener( 'click', function () {
		running = false;
		request( 'assist_a11y_scan_cancel' ).then( render ).catch( fail );
	} );

	buttons.background.addEventListener( 'click', function () {
		running = false;
		request( 'assist_a11y_scan_background' ).then( function ( progress ) {
			render( progress );
			text.textContent = cfg.i18n.background;
			announce( cfg.i18n.background );
			show( buttons.resume, true );
		} ).catch( fail );
	} );

	if ( cfg.progress && cfg.progress.active ) {
		render( cfg.progress );
		if ( cfg.autoStart ) {
			loop();
		}
	}
}() );
