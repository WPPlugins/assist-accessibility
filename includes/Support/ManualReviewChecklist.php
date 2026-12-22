<?php
/**
 * The manual review checklist: things automated checks cannot verify.
 *
 * Items are defined in code (so they are translatable and versioned);
 * ManualReviewRepository stores only each item's status and note.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manual review checklist definition.
 */
final class ManualReviewChecklist {

	/**
	 * Category labels, in display order.
	 *
	 * @return array<string,string>
	 */
	public static function categories() {
		return array(
			'keyboard'       => __( 'Keyboard', 'assist-accessibility' ),
			'visual'         => __( 'Visual', 'assist-accessibility' ),
			'screen_readers' => __( 'Screen readers', 'assist-accessibility' ),
			'multimedia'     => __( 'Multimedia', 'assist-accessibility' ),
			'motion'         => __( 'Motion', 'assist-accessibility' ),
			'forms'          => __( 'Forms', 'assist-accessibility' ),
			'authentication' => __( 'Authentication', 'assist-accessibility' ),
		);
	}

	/**
	 * Every checklist item, grouped by category.
	 *
	 * @return array<string,array[]> Category => list of items with key, label, help, wcag, level.
	 */
	public static function items() {
		$items = array(
			'keyboard'       => array(
				self::item( 'keyboard.operable', __( 'Everything works with a keyboard alone', 'assist-accessibility' ), __( 'Unplug the mouse. Use Tab, Shift+Tab, Enter, Space and the arrow keys to reach and operate every link, button, menu, form and widget.', 'assist-accessibility' ), '2.1.1', 'A' ),
				self::item( 'keyboard.no_trap', __( 'Focus is never trapped', 'assist-accessibility' ), __( 'You can always Tab (or Escape) out of menus, modals, embedded players and other widgets.', 'assist-accessibility' ), '2.1.2', 'A' ),
				self::item( 'keyboard.focus_visible', __( 'Keyboard focus is always visible', 'assist-accessibility' ), __( 'While tabbing, you can always see which element has focus.', 'assist-accessibility' ), '2.4.7', 'AA' ),
				self::item( 'keyboard.focus_order', __( 'Focus order is logical', 'assist-accessibility' ), __( 'Focus moves through the page in an order that matches its meaning and layout.', 'assist-accessibility' ), '2.4.3', 'A' ),
				self::item( 'keyboard.focus_not_obscured', __( 'Focused elements are not hidden', 'assist-accessibility' ), __( 'Sticky headers, cookie banners and chat widgets never completely cover the element that has focus.', 'assist-accessibility' ), '2.4.11', 'AA' ),
				self::item( 'keyboard.bypass', __( 'Repeated blocks can be skipped', 'assist-accessibility' ), __( 'A skip link or proper landmarks let keyboard users bypass the header and navigation.', 'assist-accessibility' ), '2.4.1', 'A' ),
			),
			'visual'         => array(
				self::item( 'visual.text_contrast', __( 'Text has enough contrast', 'assist-accessibility' ), __( 'Normal text has at least 4.5:1 contrast with its background, large text at least 3:1. Check text over images and gradients too; the Contrast Checker helps.', 'assist-accessibility' ), '1.4.3', 'AA' ),
				self::item( 'visual.non_text_contrast', __( 'Controls and graphics have enough contrast', 'assist-accessibility' ), __( 'Form field borders, focus indicators, icons and chart elements have at least 3:1 contrast.', 'assist-accessibility' ), '1.4.11', 'AA' ),
				self::item( 'visual.resize', __( 'Text can be zoomed to 200%', 'assist-accessibility' ), __( 'Zoom the browser to 200%: no content is cut off, overlaps or becomes unusable.', 'assist-accessibility' ), '1.4.4', 'AA' ),
				self::item( 'visual.reflow', __( 'Content reflows on narrow screens', 'assist-accessibility' ), __( 'At 320 CSS pixels wide (400% zoom on a 1280px screen) content fits without horizontal scrolling, except for things like maps or data tables.', 'assist-accessibility' ), '1.4.10', 'AA' ),
				self::item( 'visual.text_spacing', __( 'Increased text spacing does not break content', 'assist-accessibility' ), __( 'With larger line, paragraph, letter and word spacing applied, no text is clipped or overlapping.', 'assist-accessibility' ), '1.4.12', 'AA' ),
				self::item( 'visual.use_of_color', __( 'Colour is not the only signal', 'assist-accessibility' ), __( 'Links in text, required fields, errors and chart data are distinguishable without relying on colour alone.', 'assist-accessibility' ), '1.4.1', 'A' ),
			),
			'screen_readers' => array(
				self::item( 'screen_readers.alt_accuracy', __( 'Alt text is accurate', 'assist-accessibility' ), __( 'Informative images describe their content or purpose; decorative images have empty alt text. Automated checks cannot judge accuracy.', 'assist-accessibility' ), '1.1.1', 'A' ),
				self::item( 'screen_readers.structure', __( 'Headings and landmarks match the page structure', 'assist-accessibility' ), __( 'Using a screen reader\'s headings and landmarks lists, the page outline makes sense.', 'assist-accessibility' ), '1.3.1', 'A' ),
				self::item( 'screen_readers.link_purpose', __( 'Link purpose is clear in context', 'assist-accessibility' ), __( 'Each link\'s text, together with its surrounding sentence or heading, explains where it goes.', 'assist-accessibility' ), '2.4.4', 'A' ),
				self::item( 'screen_readers.page_titles', __( 'Pages have descriptive titles', 'assist-accessibility' ), __( 'Each page\'s <title> identifies the page and the site.', 'assist-accessibility' ), '2.4.2', 'A' ),
				self::item( 'screen_readers.status_messages', __( 'Status messages are announced', 'assist-accessibility' ), __( 'Messages like "Added to cart" or "3 results found" are announced by screen readers without moving focus.', 'assist-accessibility' ), '4.1.3', 'AA' ),
				self::item( 'screen_readers.language_parts', __( 'Changes of language are marked', 'assist-accessibility' ), __( 'Passages in a different language from the page use a lang attribute so they are pronounced correctly.', 'assist-accessibility' ), '3.1.2', 'AA' ),
			),
			'multimedia'     => array(
				self::item( 'multimedia.captions', __( 'Videos have accurate captions', 'assist-accessibility' ), __( 'Pre-recorded video with speech has synchronized, accurate captions (auto-generated captions usually need editing).', 'assist-accessibility' ), '1.2.2', 'A' ),
				self::item( 'multimedia.audio_description', __( 'Important visual information in video is described', 'assist-accessibility' ), __( 'Video has audio description, or a text alternative, for visual information not conveyed by the soundtrack.', 'assist-accessibility' ), '1.2.5', 'AA' ),
				self::item( 'multimedia.transcripts', __( 'Audio-only content has a transcript', 'assist-accessibility' ), __( 'Podcasts and other audio-only recordings have a text transcript.', 'assist-accessibility' ), '1.2.1', 'A' ),
				self::item( 'multimedia.autoplay', __( 'Auto-playing audio can be stopped', 'assist-accessibility' ), __( 'Audio that plays automatically for more than 3 seconds can be paused or muted independently of the system volume.', 'assist-accessibility' ), '1.4.2', 'A' ),
			),
			'motion'         => array(
				self::item( 'motion.pause', __( 'Moving content can be paused', 'assist-accessibility' ), __( 'Carousels, animations, tickers and auto-updating content that last more than 5 seconds can be paused, stopped or hidden.', 'assist-accessibility' ), '2.2.2', 'A' ),
				self::item( 'motion.flashing', __( 'Nothing flashes more than three times per second', 'assist-accessibility' ), __( 'No content flashes more than three times in any one-second period.', 'assist-accessibility' ), '2.3.1', 'A' ),
				self::item( 'motion.reduced_motion', __( 'Motion respects the reduced-motion setting', 'assist-accessibility' ), __( 'With the operating system\'s "reduce motion" setting on, non-essential animation triggered by interaction is turned off (an AAA criterion, but a common need).', 'assist-accessibility' ), '2.3.3', 'AAA' ),
			),
			'forms'          => array(
				self::item( 'forms.labels', __( 'Fields have visible labels and instructions', 'assist-accessibility' ), __( 'Every field has a persistent visible label; required fields and formats are explained before submission.', 'assist-accessibility' ), '3.3.2', 'A' ),
				self::item( 'forms.error_identification', __( 'Errors are identified in text', 'assist-accessibility' ), __( 'Submit forms with mistakes: each error is described in text and tied to its field.', 'assist-accessibility' ), '3.3.1', 'A' ),
				self::item( 'forms.error_suggestion', __( 'Error messages suggest a fix', 'assist-accessibility' ), __( 'Where a correction is known (e.g. an email format), the message says how to fix it.', 'assist-accessibility' ), '3.3.3', 'AA' ),
				self::item( 'forms.redundant_entry', __( 'Information is not requested twice', 'assist-accessibility' ), __( 'In multi-step processes, information already entered is filled in or selectable rather than typed again.', 'assist-accessibility' ), '3.3.7', 'A' ),
				self::item( 'forms.target_size', __( 'Click targets are big enough', 'assist-accessibility' ), __( 'Buttons, links and controls are at least 24 by 24 CSS pixels, or have enough space around them.', 'assist-accessibility' ), '2.5.8', 'AA' ),
				self::item( 'forms.dragging', __( 'Dragging has a simple alternative', 'assist-accessibility' ), __( 'Anything done by dragging (sliders, sortable lists, maps) can also be done with single clicks or taps.', 'assist-accessibility' ), '2.5.7', 'AA' ),
				self::item( 'forms.consistent_help', __( 'Help is in a consistent place', 'assist-accessibility' ), __( 'Contact details, chat or help links appear in the same relative place on every page that offers them.', 'assist-accessibility' ), '3.2.6', 'A' ),
			),
			'authentication' => array(
				self::item( 'authentication.accessible', __( 'Logging in needs no puzzle or memory test', 'assist-accessibility' ), __( 'Login does not require solving a puzzle or transcribing characters without an alternative; pasting and password managers work.', 'assist-accessibility' ), '3.3.8', 'AA' ),
				self::item( 'authentication.timeouts', __( 'Time limits can be extended', 'assist-accessibility' ), __( 'Users are warned before a session times out and can extend it, or the time limit can be turned off.', 'assist-accessibility' ), '2.2.1', 'A' ),
				self::item( 'authentication.captcha', __( 'CAPTCHAs have an accessible alternative', 'assist-accessibility' ), __( 'Any CAPTCHA offers a non-visual alternative (for example audio) or is replaced by an invisible check.', 'assist-accessibility' ), '1.1.1', 'A' ),
			),
		);

		/**
		 * Filters the manual review checklist items.
		 *
		 * @param array $items Category => list of items (key, label, help, wcag, level).
		 */
		return apply_filters( 'assist_accessibility_manual_review_items', $items );
	}

	/**
	 * All valid item keys.
	 *
	 * @return string[]
	 */
	public static function keys() {
		$keys = array();
		foreach ( self::items() as $category_items ) {
			foreach ( $category_items as $item ) {
				$keys[] = $item['key'];
			}
		}
		return $keys;
	}

	/**
	 * Build one item.
	 *
	 * @param string $key   Stable key.
	 * @param string $label Short label.
	 * @param string $help  How to test.
	 * @param string $wcag  Success criterion.
	 * @param string $level Conformance level.
	 * @return array
	 */
	private static function item( $key, $label, $help, $wcag, $level ) {
		return array(
			'key'   => $key,
			'label' => $label,
			'help'  => $help,
			'wcag'  => $wcag,
			'level' => $level,
		);
	}
}
