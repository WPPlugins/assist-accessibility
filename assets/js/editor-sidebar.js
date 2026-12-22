/**
 * Assist Accessibility - block editor sidebar.
 *
 * Plain JavaScript on the wp.* globals (no build step). Lists the open
 * issues of the saved post, scans on demand and refreshes after each
 * save. Issue text is always rendered as text, never as HTML.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wp.apiFetch || ! wp.components ) {
		return;
	}

	// WordPress 6.6+ exposes PluginSidebar in wp.editor; older versions in wp.editPost.
	var slots = wp.editor && wp.editor.PluginSidebar ? wp.editor : wp.editPost;
	if ( ! slots || ! slots.PluginSidebar ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useCallback = wp.element.useCallback;
	var useSelect = wp.data.useSelect;
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;
	var c = wp.components;
	var cfg = window.assistA11yEditor || {};
	var SIDEBAR = 'assist-accessibility-sidebar';

	function speak( message ) {
		if ( wp.a11y && wp.a11y.speak ) {
			wp.a11y.speak( message, 'polite' );
		}
	}

	function countsText( issues ) {
		var counts = { error: 0, warning: 0, notice: 0, manual_review: 0 };
		var parts = [];
		issues.forEach( function ( issue ) {
			if ( counts[ issue.severity ] !== undefined ) {
				counts[ issue.severity ]++;
			}
		} );
		if ( counts.error ) {
			/* translators: %d: number of errors. */
			parts.push( sprintf( _n( '%d error', '%d errors', counts.error, 'assist-accessibility' ), counts.error ) );
		}
		if ( counts.warning ) {
			/* translators: %d: number of warnings. */
			parts.push( sprintf( _n( '%d warning', '%d warnings', counts.warning, 'assist-accessibility' ), counts.warning ) );
		}
		if ( counts.notice ) {
			/* translators: %d: number of notices. */
			parts.push( sprintf( _n( '%d notice', '%d notices', counts.notice, 'assist-accessibility' ), counts.notice ) );
		}
		if ( counts.manual_review ) {
			/* translators: %d: number of items to review manually. */
			parts.push( sprintf( _n( '%d to review', '%d to review', counts.manual_review, 'assist-accessibility' ), counts.manual_review ) );
		}
		return parts.join( ', ' );
	}

	function reasonOptions() {
		var reasons = cfg.reasons || {};
		return Object.keys( reasons ).map( function ( key ) {
			return { value: key, label: reasons[ key ] };
		} );
	}

	function IssueItem( props ) {
		var issue = props.issue;
		var openState = useState( false );
		var reasonState = useState( 'false_positive' );
		var open = openState[ 0 ];
		var reason = reasonState[ 0 ];

		return el(
			'li',
			{ className: 'assist-a11y-editor__issue assist-a11y-editor__issue--' + issue.severity },
			el(
				'p',
				{ className: 'assist-a11y-editor__meta' },
				el( 'span', { className: 'assist-a11y-editor__badge assist-a11y-editor__badge--' + issue.severity }, issue.severity_label ),
				issue.wcag ? ' WCAG ' + issue.wcag + ' (' + issue.wcag_level + ')' : ''
			),
			el( 'p', { className: 'assist-a11y-editor__message' }, issue.message ),
			issue.element_html ? el( 'code', { className: 'assist-a11y-editor__snippet' }, issue.element_html ) : null,
			issue.remediation ? el(
				'details',
				null,
				el( 'summary', null, __( 'How to fix', 'assist-accessibility' ) ),
				el( 'p', null, issue.remediation ),
				issue.documentation_url ? el( c.ExternalLink, { href: issue.documentation_url }, __( 'WCAG guidance', 'assist-accessibility' ) ) : null
			) : null,
			open ? el(
				'div',
				{ className: 'assist-a11y-editor__dismiss' },
				el( c.SelectControl, {
					label: __( 'Dismiss as', 'assist-accessibility' ),
					value: reason,
					options: reasonOptions(),
					onChange: reasonState[ 1 ],
					__nextHasNoMarginBottom: true,
				} ),
				el( c.Button, { variant: 'secondary', disabled: props.busy, onClick: function () {
					props.onDismiss( issue, reason );
				} }, __( 'Confirm dismissal', 'assist-accessibility' ) ),
				el( c.Button, { variant: 'tertiary', onClick: function () {
					openState[ 1 ]( false );
				} }, __( 'Cancel', 'assist-accessibility' ) )
			) : el(
				'p',
				{ className: 'assist-a11y-editor__actions' },
				el( c.Button, { variant: 'link', onClick: function () {
					openState[ 1 ]( true );
				} }, __( 'Dismiss…', 'assist-accessibility' ) ),
				issue.detail_url ? el( 'a', { href: issue.detail_url, className: 'assist-a11y-editor__details' }, __( 'Details', 'assist-accessibility' ) ) : null
			)
		);
	}

	function Sidebar() {
		var editor = useSelect( function ( select ) {
			var store = select( 'core/editor' );
			return {
				postId: store.getCurrentPostId(),
				status: store.getEditedPostAttribute( 'status' ),
				saving: store.isSavingPost() && ! store.isAutosavingPost(),
				dirty: store.isEditedPostDirty(),
			};
		}, [] );
		var dataState = useState( null );
		var busyState = useState( false );
		var errorState = useState( '' );
		var data = dataState[ 0 ];
		var busy = busyState[ 0 ];
		var error = errorState[ 0 ];
		var wasSaving = useRef( false );
		var summaryRef = useRef( null );
		var base = '/' + ( cfg.namespace || 'assist-accessibility/v1' );

		var fail = function ( err ) {
			busyState[ 1 ]( false );
			errorState[ 1 ]( err && err.message ? err.message : __( 'The request failed.', 'assist-accessibility' ) );
		};

		var load = useCallback( function () {
			if ( ! editor.postId ) {
				return Promise.resolve();
			}
			return wp.apiFetch( { path: base + '/posts/' + editor.postId + '/issues' } ).then( function ( payload ) {
				errorState[ 1 ]( '' );
				dataState[ 1 ]( payload );
			} ).catch( fail );
		}, [ editor.postId ] );

		useEffect( function () {
			load();
		}, [ load ] );

		// Saves can trigger an automatic scan on the server; refresh after each one.
		useEffect( function () {
			if ( wasSaving.current && ! editor.saving ) {
				load();
			}
			wasSaving.current = editor.saving;
		}, [ editor.saving, load ] );

		function scan() {
			busyState[ 1 ]( true );
			errorState[ 1 ]( '' );
			wp.apiFetch( { path: base + '/posts/' + editor.postId + '/scan', method: 'POST' } ).then( function ( payload ) {
				var text = countsText( payload.issues || [] );
				busyState[ 1 ]( false );
				dataState[ 1 ]( payload );
				speak( text ?
					/* translators: %s: counts such as "2 errors, 1 warning". */
					sprintf( __( 'Scan complete. Open issues: %s.', 'assist-accessibility' ), text ) :
					__( 'Scan complete. No automated issues found.', 'assist-accessibility' ) );
			} ).catch( fail );
		}

		function dismiss( issue, reason ) {
			busyState[ 1 ]( true );
			wp.apiFetch( { path: base + '/issues/' + issue.id + '/dismiss', method: 'POST', data: { reason: reason } } ).then( function () {
				busyState[ 1 ]( false );
				speak( __( 'Issue dismissed.', 'assist-accessibility' ) );
				return load();
			} ).then( function () {
				// The dismissed item is gone; keep keyboard focus in the panel.
				if ( summaryRef.current ) {
					summaryRef.current.focus();
				}
			} ).catch( fail );
		}

		var issues = data && data.issues ? data.issues : [];
		var neverSaved = editor.status === 'auto-draft';
		var summary;

		if ( ! data ) {
			summary = __( 'Loading…', 'assist-accessibility' );
		} else if ( ! data.last_scan ) {
			summary = __( 'Not scanned yet.', 'assist-accessibility' );
		} else if ( ! issues.length ) {
			summary = __( 'No automated issues found in the last scan.', 'assist-accessibility' );
		} else {
			/* translators: %s: counts such as "2 errors, 1 warning". */
			summary = sprintf( __( 'Open issues: %s.', 'assist-accessibility' ), countsText( issues ) );
		}

		return el(
			'div',
			{ className: 'assist-a11y-editor' },
			el( 'p', { className: 'assist-a11y-editor__summary', ref: summaryRef, tabIndex: -1 }, summary ),
			error ? el( c.Notice, { status: 'error', isDismissible: false }, error ) : null,
			neverSaved ?
				el( 'p', null, __( 'Save a draft to scan this content.', 'assist-accessibility' ) ) :
				el(
					Fragment,
					null,
					el( c.Button, { variant: 'secondary', onClick: scan, disabled: busy, isBusy: busy }, busy ? __( 'Scanning…', 'assist-accessibility' ) : __( 'Scan now', 'assist-accessibility' ) ),
					el( 'p', { className: 'assist-a11y-editor__hint' }, editor.dirty ?
						__( 'You have unsaved changes. Scans check the last saved version, so save first.', 'assist-accessibility' ) :
						__( 'Scans check the last saved version of this content.', 'assist-accessibility' ) )
				),
			issues.length ? el( 'ul', { className: 'assist-a11y-editor__list' }, issues.map( function ( issue ) {
				return el( IssueItem, { key: issue.id, issue: issue, busy: busy, onDismiss: dismiss } );
			} ) ) : null,
			el( 'p', { className: 'assist-a11y-editor__note' }, __( 'Automated checks find only some accessibility barriers. Review the results, and test with a keyboard and a screen reader.', 'assist-accessibility' ) )
		);
	}

	wp.plugins.registerPlugin( 'assist-accessibility', {
		icon: 'universal-access-alt',
		render: function () {
			return el(
				Fragment,
				null,
				slots.PluginSidebarMoreMenuItem ? el( slots.PluginSidebarMoreMenuItem, { target: SIDEBAR, icon: 'universal-access-alt' }, __( 'Accessibility', 'assist-accessibility' ) ) : null,
				el( slots.PluginSidebar, { name: SIDEBAR, title: __( 'Accessibility', 'assist-accessibility' ), icon: 'universal-access-alt' }, el( Sidebar ) )
			);
		},
	} );
}( window.wp ) );
