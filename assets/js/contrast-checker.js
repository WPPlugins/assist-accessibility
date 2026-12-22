/**
 * Assist Accessibility - live Contrast Checker (Diagnostic Tools).
 * Progressive enhancement: without JavaScript the form submits and the
 * server calculates the same result (ContrastCalculator.php).
 */
( function () {
	'use strict';

	var form = document.querySelector( '[data-assist-a11y-contrast]' );
	var C = window.AssistA11yContrast;
	var i18n = window.assistA11yContrastI18n || {};
	if ( ! form || ! C ) {
		return;
	}

	var inputs = {
		fg: form.querySelector( '[data-assist-a11y-color="fg"]' ),
		bg: form.querySelector( '[data-assist-a11y-color="bg"]' ),
	};
	var pickers = {
		fg: form.querySelector( '[data-assist-a11y-picker="fg"]' ),
		bg: form.querySelector( '[data-assist-a11y-picker="bg"]' ),
	};
	var preview = form.querySelector( '[data-assist-a11y-preview]' );
	var ratioText = form.querySelector( '[data-assist-a11y-ratio]' );
	var timer = null;

	function normalize( value ) {
		value = String( value || '' ).trim();
		return value.charAt( 0 ) === '#' ? value : '#' + value;
	}

	function expand( hex ) {
		var rgb = C.parseHex( hex );
		if ( ! rgb ) {
			return null;
		}
		return '#' + rgb.map( function ( channel ) {
			return ( '0' + channel.toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	function setResult( key, pass ) {
		var cell = form.querySelector( '[data-assist-a11y-result="' + key + '"] span' );
		if ( ! cell ) {
			return;
		}
		cell.className = 'assist-a11y-result assist-a11y-result--' + ( pass ? 'pass' : 'fail' );
		cell.textContent = pass ? i18n.pass : i18n.fail;
	}

	function clearResult( key ) {
		var cell = form.querySelector( '[data-assist-a11y-result="' + key + '"] span' );
		if ( cell ) {
			cell.className = 'assist-a11y-result';
			cell.textContent = '\u2014';
		}
	}

	function markInvalid( input, invalid ) {
		if ( invalid ) {
			input.setAttribute( 'aria-invalid', 'true' );
		} else {
			input.removeAttribute( 'aria-invalid' );
		}
	}

	function update() {
		var fg = expand( normalize( inputs.fg.value ) );
		var bg = expand( normalize( inputs.bg.value ) );
		var result;

		markInvalid( inputs.fg, ! fg );
		markInvalid( inputs.bg, ! bg );

		if ( ! fg || ! bg ) {
			// Cancel a pending announcement of the previous (valid) ratio and
			// clear the stale results, so nothing contradicts the message.
			window.clearTimeout( timer );
			ratioText.textContent = i18n.invalid;
			[ 'aa_normal', 'aa_large', 'aaa_normal', 'aaa_large', 'non_text' ].forEach( clearResult );
			return;
		}

		preview.style.color = fg;
		preview.style.backgroundColor = bg;
		pickers.fg.value = fg;
		pickers.bg.value = bg;

		result = C.evaluate( C.ratioHex( fg, bg ) );
		setResult( 'aa_normal', result.aaNormal );
		setResult( 'aa_large', result.aaLarge );
		setResult( 'aaa_normal', result.aaaNormal );
		setResult( 'aaa_large', result.aaaLarge );
		setResult( 'non_text', result.nonText );

		// Debounced so screen readers hear the final value, not every keystroke.
		window.clearTimeout( timer );
		timer = window.setTimeout( function () {
			ratioText.textContent = String( i18n.ratio ).replace( '%s', result.display );
		}, 400 );
	}

	[ 'fg', 'bg' ].forEach( function ( key ) {
		inputs[ key ].addEventListener( 'input', update );
		pickers[ key ].addEventListener( 'input', function () {
			inputs[ key ].value = pickers[ key ].value.toUpperCase();
			update();
		} );
	} );

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		update();
	} );
}() );
