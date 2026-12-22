/**
 * Assist Accessibility - front-end diagnostics panel (an admin-only checking tool, not a visitor overlay).
 *
 * Loaded only for a signed-in user who switched diagnostics on. Checks
 * the rendered page in the browser; nothing is stored or sent anywhere.
 * The panel is built with textContent only, so page content is never
 * injected as HTML.
 *
 * Extensible: other scripts can add checks declared through the PHP
 * filter `assist_accessibility_diagnostic_items`:
 *   window.AssistA11yDiagnostics.register( 'my-check', function ( api ) {
 *     return api.query( '.thing' ).map( function ( el ) { return api.finding( el, 'Message' ); } );
 *   } );
 */
( function () {
	'use strict';

	var cfg = window.assistA11yDiagnostics;
	var C = window.AssistA11yContrast;
	if ( ! cfg || ! C ) {
		return;
	}

	var i18n = cfg.i18n;
	var PANEL_ID = 'assist-a11y-diag';
	var MAX_PER_CHECK = 50;
	var FOCUSABLE = 'a[href], area[href], button, input:not([type="hidden"]), select, textarea, iframe, summary, [tabindex], [contenteditable=""], [contenteditable="true"]';
	var registry = {};
	var highlighted = null;

	function toArray( list ) {
		return Array.prototype.slice.call( list );
	}

	function format( template, values ) {
		var i = 0;
		return String( template ).replace( /%(\d+\$)?s/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) - 1 : i++;
			return values[ index ] !== undefined ? String( values[ index ] ) : '';
		} );
	}

	function isOwn( el ) {
		return !! ( el.closest && ( el.closest( '#' + PANEL_ID ) || el.closest( '#wpadminbar' ) ) );
	}

	function query( selector ) {
		return toArray( document.querySelectorAll( selector ) ).filter( function ( el ) {
			return ! isOwn( el );
		} );
	}

	function isRendered( el ) {
		return el.getClientRects().length > 0 && window.getComputedStyle( el ).visibility !== 'hidden';
	}

	function isHiddenFromAT( el ) {
		return !! el.closest( '[aria-hidden="true"]' ) || ! isRendered( el );
	}

	function nameFromContent( node ) {
		var parts = [];
		toArray( node.childNodes ).forEach( function ( child ) {
			var label;
			if ( child.nodeType === 3 ) {
				parts.push( child.nodeValue );
				return;
			}
			if ( child.nodeType !== 1 || /^(SCRIPT|STYLE|TEMPLATE|NOSCRIPT)$/i.test( child.tagName ) ) {
				return;
			}
			if ( child.getAttribute( 'aria-hidden' ) === 'true' || child.hidden ) {
				return;
			}
			label = ( child.getAttribute( 'aria-label' ) || '' ).trim();
			if ( label ) {
				parts.push( label );
			} else if ( child.tagName === 'IMG' || ( child.tagName === 'INPUT' && child.type === 'image' ) ) {
				parts.push( child.getAttribute( 'alt' ) || '' );
			} else {
				parts.push( nameFromContent( child ) );
			}
		} );
		return parts.join( ' ' ).replace( /\s+/g, ' ' ).trim();
	}

	function labelledBy( el ) {
		return ( el.getAttribute( 'aria-labelledby' ) || '' ).split( /\s+/ ).map( function ( id ) {
			var ref = id ? document.getElementById( id ) : null;
			return ref ? ref.textContent : '';
		} ).join( ' ' ).replace( /\s+/g, ' ' ).trim();
	}

	/* Approximates browser accessible-name computation. Placeholder is
	   deliberately not counted as a label for form fields. */
	function accessibleName( el ) {
		var name = labelledBy( el );
		var tag = el.tagName;
		if ( name ) {
			return name;
		}
		name = ( el.getAttribute( 'aria-label' ) || '' ).trim();
		if ( name ) {
			return name;
		}
		if ( /^(INPUT|SELECT|TEXTAREA)$/.test( tag ) && el.type !== 'image' ) {
			if ( el.labels && el.labels.length ) {
				name = toArray( el.labels ).map( nameFromContent ).join( ' ' ).trim();
				if ( name ) {
					return name;
				}
			}
			if ( tag === 'INPUT' && /^(submit|reset|button)$/.test( el.type ) ) {
				name = ( el.value || '' ).trim();
				if ( name ) {
					return name;
				}
				if ( el.type !== 'button' ) {
					return el.type; // Browsers render "Submit"/"Reset".
				}
			}
		} else if ( tag === 'IMG' || ( tag === 'INPUT' && el.type === 'image' ) ) {
			name = ( el.getAttribute( 'alt' ) || '' ).trim();
			if ( name ) {
				return name;
			}
		} else {
			name = nameFromContent( el );
			if ( name ) {
				return name;
			}
		}
		return ( el.getAttribute( 'title' ) || '' ).trim();
	}

	function isTabbable( el ) {
		var tabindex = el.getAttribute( 'tabindex' );
		if ( ! el.matches( FOCUSABLE ) || el.disabled ) {
			return false;
		}
		if ( tabindex !== null && parseInt( tabindex, 10 ) < 0 ) {
			return false;
		}
		return isRendered( el );
	}

	function snippet( el ) {
		var html = ( el.outerHTML || '' ).replace( /\s+/g, ' ' );
		var open = html.indexOf( '>' );
		// The opening tag is the most useful part; keep it short.
		html = open > -1 && open < 200 ? html.slice( 0, open + 1 ) : html;
		return html.length > 200 ? html.slice( 0, 200 ) + '…' : html;
	}

	function hasPlaceholder( el ) {
		return el.tagName !== 'SELECT' && ( el.getAttribute( 'placeholder' ) || '' ).trim() !== '';
	}

	// Fields that need a label and have no name other than a placeholder.
	function unlabelledFields() {
		return query( 'input, select, textarea' ).filter( function ( el ) {
			return ! /^(hidden|submit|reset|button|image)$/.test( el.type ) && ! isHiddenFromAT( el ) && ! accessibleName( el );
		} );
	}

	function finding( el, message ) {
		return { el: el || null, message: message, snippet: el ? snippet( el ) : '' };
	}

	function hasOwnText( el ) {
		return toArray( el.childNodes ).some( function ( child ) {
			return child.nodeType === 3 && child.nodeValue.trim() !== '';
		} );
	}

	/* Composite background colours up the tree; null if an image or
	   gradient is involved (the result would be a guess). */
	function effectiveBackground( el ) {
		var layers = [];
		var node = el;
		var style;
		var color;
		var base = [ 255, 255, 255 ];
		var i;
		while ( node && node.nodeType === 1 ) {
			style = window.getComputedStyle( node );
			if ( style.backgroundImage && style.backgroundImage !== 'none' ) {
				return null;
			}
			color = C.parseCssColor( style.backgroundColor );
			if ( color && color[ 3 ] > 0 ) {
				layers.push( color );
				if ( color[ 3 ] >= 1 ) {
					break;
				}
			}
			node = node.parentElement;
		}
		for ( i = layers.length - 1; i >= 0; i-- ) {
			base = C.blend( layers[ i ], base );
		}
		return base;
	}

	var builtIn = {
		'document-lang': function () {
			return ( document.documentElement.getAttribute( 'lang' ) || '' ).trim() ? [] : [ finding( null, i18n.noLang ) ];
		},
		'document-title': function () {
			return document.title.trim() ? [] : [ finding( null, i18n.noTitle ) ];
		},
		'viewport-zoom': function () {
			var meta = document.querySelector( 'meta[name="viewport"]' );
			var content = meta ? ( meta.getAttribute( 'content' ) || '' ).toLowerCase() : '';
			var max = /maximum-scale\s*=\s*([\d.]+)/.exec( content );
			var blocked = /user-scalable\s*=\s*(no|0)\b/.test( content ) || ( max && parseFloat( max[ 1 ] ) < 2 );
			return blocked ? [ finding( meta, i18n.zoomBlocked ) ] : [];
		},
		landmarks: function () {
			return query( 'main, [role="main"]' ).length ? [] : [ finding( null, i18n.noMain ) ];
		},
		'images-alt': function () {
			return query( 'img:not([alt])' ).filter( isRendered ).map( function ( el ) {
				return finding( el, i18n.imgNoAlt );
			} );
		},
		'links-name': function () {
			return query( 'a[href]' ).filter( function ( el ) {
				return ! isHiddenFromAT( el ) && ! accessibleName( el );
			} ).map( function ( el ) {
				return finding( el, i18n.linkNoName );
			} );
		},
		'buttons-name': function () {
			return query( 'button, [role="button"], input[type="button"], input[type="submit"], input[type="reset"], input[type="image"]' ).filter( function ( el ) {
				return ! isHiddenFromAT( el ) && ! accessibleName( el );
			} ).map( function ( el ) {
				return finding( el, i18n.buttonNoName );
			} );
		},
		'form-labels': function () {
			return unlabelledFields().filter( function ( el ) {
				return ! hasPlaceholder( el );
			} ).map( function ( el ) {
				return finding( el, i18n.fieldNoLabel );
			} );
		},
		// Placeholder-only fields get a browser-computed name, so this is a
		// warning (the hint disappears while typing), not a missing label.
		'form-placeholder': function () {
			return unlabelledFields().filter( hasPlaceholder ).map( function ( el ) {
				return finding( el, i18n.fieldPlaceholder );
			} );
		},
		'headings-order': function () {
			var results = [];
			var previous = 0;
			var hasH1 = false;
			query( 'h1, h2, h3, h4, h5, h6, [role="heading"]' ).forEach( function ( el ) {
				var level;
				if ( isHiddenFromAT( el ) ) {
					return;
				}
				level = el.getAttribute( 'role' ) === 'heading' ? parseInt( el.getAttribute( 'aria-level' ) || '2', 10 ) : parseInt( el.tagName.charAt( 1 ), 10 );
				if ( level === 1 ) {
					hasH1 = true;
				}
				if ( ! accessibleName( el ) ) {
					results.push( finding( el, i18n.headingEmpty ) );
				}
				if ( previous && level > previous + 1 ) {
					results.push( finding( el, format( i18n.headingSkip, [ 'H' + previous, 'H' + level ] ) ) );
				}
				previous = level;
			} );
			// Several H1s are not flagged: that is not a WCAG failure.
			if ( ! hasH1 ) {
				results.unshift( finding( null, i18n.noH1 ) );
			}
			return results;
		},
		'duplicate-ids': function () {
			var referenced = {};
			var results = [];
			query( 'label[for]' ).forEach( function ( el ) {
				referenced[ el.getAttribute( 'for' ) ] = true;
			} );
			query( '[aria-labelledby], [aria-describedby], [aria-controls]' ).forEach( function ( el ) {
				[ 'aria-labelledby', 'aria-describedby', 'aria-controls' ].forEach( function ( attr ) {
					( el.getAttribute( attr ) || '' ).split( /\s+/ ).forEach( function ( id ) {
						if ( id ) {
							referenced[ id ] = true;
						}
					} );
				} );
			} );
			Object.keys( referenced ).forEach( function ( id ) {
				var matches = document.querySelectorAll( '[id="' + ( window.CSS && window.CSS.escape ? window.CSS.escape( id ) : id.replace( /"/g, '\\"' ) ) + '"]' );
				if ( matches.length > 1 ) {
					results.push( finding( matches[ 1 ], format( i18n.duplicateId, [ id, matches.length ] ) ) );
				}
			} );
			return results;
		},
		'positive-tabindex': function () {
			return query( '[tabindex]' ).filter( function ( el ) {
				return parseInt( el.getAttribute( 'tabindex' ), 10 ) > 0;
			} ).map( function ( el ) {
				return finding( el, format( i18n.positiveTabindex, [ el.getAttribute( 'tabindex' ) ] ) );
			} );
		},
		'iframe-title': function () {
			return query( 'iframe' ).filter( function ( el ) {
				return ! isHiddenFromAT( el ) && ! ( el.getAttribute( 'title' ) || '' ).trim() && ! ( el.getAttribute( 'aria-label' ) || '' ).trim() && ! labelledBy( el );
			} ).map( function ( el ) {
				return finding( el, i18n.iframeNoTitle );
			} );
		},
		'aria-hidden-focus': function () {
			var results = [];
			query( '[aria-hidden="true"]' ).forEach( function ( container ) {
				var candidates;
				var i;
				if ( container.parentElement && container.parentElement.closest( '[aria-hidden="true"]' ) ) {
					return; // Reported via the outermost hidden container.
				}
				candidates = [ container ].concat( toArray( container.querySelectorAll( FOCUSABLE ) ) );
				for ( i = 0; i < candidates.length; i++ ) {
					if ( isTabbable( candidates[ i ] ) ) {
						results.push( finding( candidates[ i ], i18n.hiddenFocusable ) );
						break;
					}
				}
			} );
			return results;
		},
		contrast: function () {
			var results = [];
			var checked = 0;
			var elements = toArray( document.body.querySelectorAll( '*' ) );
			var i;
			var el;
			var style;
			var rect;
			var fg;
			var bg;
			var ratio;
			var size;
			var weight;
			var required;
			for ( i = 0; i < elements.length && results.length < MAX_PER_CHECK && checked < 2000; i++ ) {
				el = elements[ i ];
				if ( isOwn( el ) || /^(SCRIPT|STYLE|NOSCRIPT|TEMPLATE|IFRAME|OPTION|SVG)$/i.test( el.tagName ) || ! hasOwnText( el ) || ! isRendered( el ) ) {
					continue;
				}
				rect = el.getBoundingClientRect();
				if ( rect.width <= 1 || rect.height <= 1 ) {
					continue; // Visually hidden "screen reader text".
				}
				style = window.getComputedStyle( el );
				if ( parseFloat( style.opacity ) < 1 ) {
					continue;
				}
				fg = C.parseCssColor( style.color );
				bg = effectiveBackground( el );
				if ( ! fg || ! bg ) {
					continue;
				}
				checked++;
				ratio = C.ratio( fg[ 3 ] < 1 ? C.blend( fg, bg ) : fg, bg );
				size = parseFloat( style.fontSize );
				weight = parseInt( style.fontWeight, 10 ) || 400;
				required = size >= 24 || ( size >= 18.66 && weight >= 700 ) ? 3 : 4.5;
				if ( ratio < required ) {
					results.push( finding( el, format( i18n.lowContrast, [ C.format( ratio ), required + ':1' ] ) ) );
				}
			}
			return results;
		},
	};

	/* ---------- Panel ---------- */

	function make( tag, attrs, textValue ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		if ( textValue !== undefined ) {
			node.textContent = textValue;
		}
		return node;
	}

	function clearHighlight() {
		if ( highlighted ) {
			highlighted.classList.remove( 'assist-a11y-diag-target' );
			highlighted = null;
		}
	}

	function highlight( el, live ) {
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		clearHighlight();
		highlighted = el;
		el.classList.add( 'assist-a11y-diag-target' );
		el.scrollIntoView( { block: 'center', behavior: reduce ? 'auto' : 'smooth' } );
		live.textContent = i18n.highlighted;
	}

	function buildPanel() {
		var panel = make( 'aside', { id: PANEL_ID, class: 'assist-a11y-diag', 'aria-labelledby': PANEL_ID + '-title' } );
		var header = make( 'div', { class: 'assist-a11y-diag__header' } );
		var toggle = make( 'button', { type: 'button', class: 'assist-a11y-diag__toggle', 'aria-expanded': 'true', 'aria-controls': PANEL_ID + '-body' }, i18n.hide );
		var body = make( 'div', { id: PANEL_ID + '-body', class: 'assist-a11y-diag__body' } );
		var actions = make( 'p', { class: 'assist-a11y-diag__actions' } );
		var rerun = make( 'button', { type: 'button' }, i18n.rerun );
		var clear = make( 'button', { type: 'button' }, i18n.clear );
		var off = make( 'a', { href: cfg.toggleUrl }, i18n.turnOff );

		header.appendChild( make( 'h2', { id: PANEL_ID + '-title' }, i18n.title ) );
		header.appendChild( toggle );
		body.appendChild( make( 'p', { class: 'assist-a11y-diag__note' }, i18n.note ) );
		body.appendChild( make( 'p', { class: 'assist-a11y-diag__summary', role: 'status' } ) );
		actions.appendChild( rerun );
		actions.appendChild( clear );
		actions.appendChild( off );
		body.appendChild( actions );
		body.appendChild( make( 'div', { class: 'assist-a11y-diag__results' } ) );
		body.appendChild( make( 'div', { class: 'assist-a11y-diag__live screen-reader-text', 'aria-live': 'polite' } ) );
		panel.appendChild( header );
		panel.appendChild( body );

		toggle.addEventListener( 'click', function () {
			var expanded = toggle.getAttribute( 'aria-expanded' ) === 'true';
			toggle.setAttribute( 'aria-expanded', expanded ? 'false' : 'true' );
			toggle.textContent = expanded ? i18n.show : i18n.hide;
			body.hidden = expanded;
		} );
		rerun.addEventListener( 'click', run );
		clear.addEventListener( 'click', clearHighlight );
		panel.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && ! body.hidden ) {
				toggle.click();
				toggle.focus();
			}
		} );

		document.body.appendChild( panel );
		return panel;
	}

	function render( results ) {
		var panel = document.getElementById( PANEL_ID ) || buildPanel();
		var container = panel.querySelector( '.assist-a11y-diag__results' );
		var live = panel.querySelector( '.assist-a11y-diag__live' );
		var counts = { error: 0, warning: 0, notice: 0 };
		var passed = [];

		container.textContent = '';

		results.forEach( function ( result ) {
			var check = result.check;
			var section;
			var heading;
			var list;
			if ( ! result.findings.length ) {
				passed.push( check.label );
				return;
			}
			counts[ check.severity ] += result.findings.length;

			section = make( 'section', { class: 'assist-a11y-diag__group assist-a11y-diag__group--' + check.severity } );
			heading = make( 'h3', {}, check.label + ' (' + result.findings.length + ')' );
			section.appendChild( heading );
			section.appendChild( make( 'p', { class: 'assist-a11y-diag__meta' }, ( i18n[ check.severity ] || check.severity ) + ( check.wcag ? ' · WCAG ' + check.wcag : '' ) ) );
			list = make( 'ol' );

			result.findings.forEach( function ( item ) {
				var li = make( 'li' );
				var button;
				li.appendChild( make( 'p', {}, item.message ) );
				if ( item.snippet ) {
					li.appendChild( make( 'code', {}, item.snippet ) );
				}
				if ( item.el && document.contains( item.el ) ) {
					button = make( 'button', { type: 'button', class: 'assist-a11y-diag__highlight' }, i18n.highlight );
					button.addEventListener( 'click', function () {
						highlight( item.el, live );
					} );
					li.appendChild( button );
				}
				list.appendChild( li );
			} );

			section.appendChild( list );
			container.appendChild( section );
		} );

		if ( passed.length ) {
			var details = make( 'details', { class: 'assist-a11y-diag__passed' } );
			var ul = make( 'ul' );
			details.appendChild( make( 'summary', {}, format( i18n.passed, [ passed.length ] ) ) );
			passed.forEach( function ( label ) {
				ul.appendChild( make( 'li', {}, label ) );
			} );
			details.appendChild( ul );
			container.appendChild( details );
		}

		panel.querySelector( '.assist-a11y-diag__summary' ).textContent = format( i18n.summary, [ counts.error, counts.warning, counts.notice ] );
	}

	var api = {
		query: query,
		finding: finding,
		accessibleName: accessibleName,
		isHiddenFromAT: isHiddenFromAT,
		register: function ( id, fn ) {
			if ( typeof fn === 'function' ) {
				registry[ id ] = fn;
			}
		},
	};

	function run() {
		clearHighlight();
		render( cfg.checks.map( function ( check ) {
			var fn = registry[ check.id ] || builtIn[ check.id ];
			var found = [];
			if ( fn ) {
				try {
					found = ( fn( api ) || [] ).slice( 0, MAX_PER_CHECK );
				} catch ( e ) {
					found = [];
				}
			}
			return { check: check, findings: found };
		} ) );
	}

	window.AssistA11yDiagnostics = api;

	if ( document.readyState === 'complete' ) {
		run();
	} else {
		window.addEventListener( 'load', run );
	}
}() );
