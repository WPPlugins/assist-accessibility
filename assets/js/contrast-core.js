/**
 * Assist Accessibility - WCAG contrast math (shared).
 *
 * Used by the admin Contrast Checker and the front-end diagnostics
 * diagnostics panel. Mirrors includes/Diagnostics/ContrastCalculator.php. Runs
 * entirely in the browser; no colours are ever sent anywhere.
 */
( function ( root, factory ) {
	'use strict';
	if ( typeof module === 'object' && module.exports ) {
		module.exports = factory();
	} else {
		root.AssistA11yContrast = factory();
	}
}( typeof self !== 'undefined' ? self : this, function () {
	'use strict';

	/** "#rgb" / "#rrggbb" -> [r, g, b] (0-255), or null. */
	function parseHex( hex ) {
		var value = String( hex || '' ).trim().replace( /^#/, '' );
		if ( /^[0-9a-f]{3}$/i.test( value ) ) {
			value = value.charAt( 0 ) + value.charAt( 0 ) + value.charAt( 1 ) + value.charAt( 1 ) + value.charAt( 2 ) + value.charAt( 2 );
		}
		if ( ! /^[0-9a-f]{6}$/i.test( value ) ) {
			return null;
		}
		return [
			parseInt( value.substr( 0, 2 ), 16 ),
			parseInt( value.substr( 2, 2 ), 16 ),
			parseInt( value.substr( 4, 2 ), 16 ),
		];
	}

	/** Computed-style colour ("rgb(1, 2, 3)" / "rgba(1, 2, 3, 0.5)") -> [r, g, b, a], or null. */
	function parseCssColor( value ) {
		var match = /^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:[\s,/]+([\d.]+%?))?\s*\)$/i.exec( String( value || '' ).trim() );
		var alpha;
		if ( ! match ) {
			return null;
		}
		alpha = match[ 4 ] === undefined ? 1 : ( /%$/.test( match[ 4 ] ) ? parseFloat( match[ 4 ] ) / 100 : parseFloat( match[ 4 ] ) );
		return [ Math.round( parseFloat( match[ 1 ] ) ), Math.round( parseFloat( match[ 2 ] ) ), Math.round( parseFloat( match[ 3 ] ) ), alpha ];
	}

	/** Composite a translucent colour over an opaque background. */
	function blend( fg, bg ) {
		var alpha = fg.length > 3 ? fg[ 3 ] : 1;
		return [
			Math.round( fg[ 0 ] * alpha + bg[ 0 ] * ( 1 - alpha ) ),
			Math.round( fg[ 1 ] * alpha + bg[ 1 ] * ( 1 - alpha ) ),
			Math.round( fg[ 2 ] * alpha + bg[ 2 ] * ( 1 - alpha ) ),
		];
	}

	/** WCAG relative luminance of [r, g, b]. */
	function luminance( rgb ) {
		var channels = rgb.slice( 0, 3 ).map( function ( value ) {
			var c = value / 255;
			return c <= 0.04045 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * channels[ 0 ] + 0.7152 * channels[ 1 ] + 0.0722 * channels[ 2 ];
	}

	/** Contrast ratio between two [r, g, b] colours (unrounded). */
	function ratio( a, b ) {
		var l1 = luminance( a );
		var l2 = luminance( b );
		return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
	}

	/** Contrast ratio between two hex colours, or null if either is invalid. */
	function ratioHex( foreground, background ) {
		var fg = parseHex( foreground );
		var bg = parseHex( background );
		return fg && bg ? ratio( fg, bg ) : null;
	}

	/** Display format: truncated, never rounded up (4.499 shows 4.49:1). */
	function format( value ) {
		return ( Math.floor( value * 100 ) / 100 ).toFixed( 2 ) + ':1';
	}

	/** Pass/fail against WCAG thresholds, using the unrounded ratio. */
	function evaluate( value ) {
		return {
			ratio: value,
			display: format( value ),
			aaNormal: value >= 4.5,
			aaLarge: value >= 3,
			aaaNormal: value >= 7,
			aaaLarge: value >= 4.5,
			nonText: value >= 3,
		};
	}

	return {
		parseHex: parseHex,
		parseCssColor: parseCssColor,
		blend: blend,
		luminance: luminance,
		ratio: ratio,
		ratioHex: ratioHex,
		format: format,
		evaluate: evaluate,
	};
} ) );
