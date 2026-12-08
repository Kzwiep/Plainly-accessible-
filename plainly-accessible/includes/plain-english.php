<?php
/**
 * Plain-English explanations for the most common accessibility problems.
 *
 * Keys are axe-core rule IDs. Any rule not listed here falls back to the
 * engine's own short description.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule ID => title, who it affects, and how to fix it.
 *
 * @return array<string, array{title: string, who: string, fix: string}>
 */
function plainly_a11y_plain_english_rules() {
	$rules = array(
		'image-alt'                    => array(
			'title' => __( 'Image has no text description', 'plainly-accessible' ),
			'who'   => __( 'Blind visitors using screen readers hear nothing, or just the file name, for this image.', 'plainly-accessible' ),
			'fix'   => __( 'Edit the image in the Media Library or block editor and fill in "Alternative text" with what the image means on this page. If it is purely decorative, leave alt text empty on purpose.', 'plainly-accessible' ),
		),
		'role-img-alt'                 => array(
			'title' => __( 'Graphic has no text description', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot tell what this graphic shows.', 'plainly-accessible' ),
			'fix'   => __( 'Give the element an aria-label that describes it, or mark it decorative if it carries no meaning.', 'plainly-accessible' ),
		),
		'svg-img-alt'                  => array(
			'title' => __( 'Icon or SVG graphic has no text description', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot tell what this icon means.', 'plainly-accessible' ),
			'fix'   => __( 'Add a <title> inside the SVG, or an aria-label on it. If the icon sits next to text that already says the same thing, hide it with aria-hidden="true".', 'plainly-accessible' ),
		),
		'input-image-alt'              => array(
			'title' => __( 'Image button has no text description', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users hear a button but not what it does.', 'plainly-accessible' ),
			'fix'   => __( 'Add alt text to the image button that says what it does, such as "Search" or "Submit order".', 'plainly-accessible' ),
		),
		'label'                        => array(
			'title' => __( 'Form field has no label', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users do not know what to type in this field, and voice-control users cannot say its name to select it.', 'plainly-accessible' ),
			'fix'   => __( 'In your form plugin, turn on visible labels for every field. Placeholder text inside the box does not count as a label.', 'plainly-accessible' ),
		),
		'select-name'                  => array(
			'title' => __( 'Dropdown menu has no label', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users do not know what this dropdown is for.', 'plainly-accessible' ),
			'fix'   => __( 'Give the dropdown a visible label in your form or theme settings.', 'plainly-accessible' ),
		),
		'autocomplete-valid'           => array(
			'title' => __( 'Form field has an invalid autofill setting', 'plainly-accessible' ),
			'who'   => __( 'People with memory or motor difficulties lose the help of browser autofill.', 'plainly-accessible' ),
			'fix'   => __( 'Use a standard autocomplete value such as "email", "name" or "tel" on the field, or remove the setting.', 'plainly-accessible' ),
		),
		'color-contrast'               => array(
			'title' => __( 'Text is hard to read against its background', 'plainly-accessible' ),
			'who'   => __( 'Visitors with low vision or color blindness, and anyone reading on a phone in sunlight.', 'plainly-accessible' ),
			'fix'   => __( 'Darken the text or lighten the background (or the reverse) in your theme or block settings. Normal text needs a contrast ratio of at least 4.5 to 1; large text needs 3 to 1.', 'plainly-accessible' ),
		),
		'link-in-text-block'           => array(
			'title' => __( 'Link only stands out by its color', 'plainly-accessible' ),
			'who'   => __( 'Color-blind visitors cannot tell this link from the text around it.', 'plainly-accessible' ),
			'fix'   => __( 'Underline links inside paragraphs. Most themes have a setting for this.', 'plainly-accessible' ),
		),
		'link-name'                    => array(
			'title' => __( 'Link has no readable text', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users hear "link" with no idea where it goes.', 'plainly-accessible' ),
			'fix'   => __( 'Add text to the link. For an icon-only link (like a social media icon), add an aria-label such as "Our Instagram page".', 'plainly-accessible' ),
		),
		'button-name'                  => array(
			'title' => __( 'Button has no readable name', 'plainly-accessible' ),
			'who'   => __( 'Screen reader and voice-control users cannot tell what the button does.', 'plainly-accessible' ),
			'fix'   => __( 'Add visible text to the button, or an aria-label for icon-only buttons such as menu or close buttons.', 'plainly-accessible' ),
		),
		'html-has-lang'                => array(
			'title' => __( 'Page language is not set', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may read the page with the wrong accent and pronunciation.', 'plainly-accessible' ),
			'fix'   => __( 'Set the Site Language under Settings > General. If that is already set, your theme may be missing language_attributes() in its header.', 'plainly-accessible' ),
		),
		'html-lang-valid'              => array(
			'title' => __( 'Page language code is not valid', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may read the page with the wrong pronunciation.', 'plainly-accessible' ),
			'fix'   => __( 'Pick your language again under Settings > General so WordPress uses a valid code.', 'plainly-accessible' ),
		),
		'document-title'               => array(
			'title' => __( 'Page has no title', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users and anyone with many tabs open cannot tell which page this is.', 'plainly-accessible' ),
			'fix'   => __( 'Give the page a title in the editor. If it has one, your theme may not be adding title-tag support.', 'plainly-accessible' ),
		),
		'heading-order'                => array(
			'title' => __( 'Headings skip a level', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users jump between headings to skim a page, and skipped levels make the outline confusing.', 'plainly-accessible' ),
			'fix'   => __( 'Use headings in order: Heading 2 for main sections, Heading 3 inside them. Pick heading levels for structure, not for size; change the size with the font settings instead.', 'plainly-accessible' ),
		),
		'empty-heading'                => array(
			'title' => __( 'Heading is empty', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users hear a heading with nothing in it.', 'plainly-accessible' ),
			'fix'   => __( 'Delete the empty heading block, or type text into it.', 'plainly-accessible' ),
		),
		'page-has-heading-one'         => array(
			'title' => __( 'Page has no main heading', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users rely on the main heading to confirm what the page is about.', 'plainly-accessible' ),
			'fix'   => __( 'Make sure the page title is shown as a Heading 1. Some themes hide it; check the theme or page settings.', 'plainly-accessible' ),
		),
		'landmark-one-main'            => array(
			'title' => __( 'Page has no main content area marked', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot jump straight to the main content.', 'plainly-accessible' ),
			'fix'   => __( 'Your theme should wrap the content in a <main> element. Ask the theme author, or switch to a theme labeled "Accessibility Ready".', 'plainly-accessible' ),
		),
		'region'                       => array(
			'title' => __( 'Some content sits outside the page\'s marked areas', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users who navigate by area (header, main, footer) can miss this content.', 'plainly-accessible' ),
			'fix'   => __( 'Place the content inside the header, main or footer area. This usually needs a theme fix.', 'plainly-accessible' ),
		),
		'bypass'                       => array(
			'title' => __( 'No way to skip past the menu', 'plainly-accessible' ),
			'who'   => __( 'Keyboard users must tab through the whole menu on every page before reaching the content.', 'plainly-accessible' ),
			'fix'   => __( 'Add a "Skip to content" link at the top of the page. Many themes include one; others need a small theme change.', 'plainly-accessible' ),
		),
		'list'                         => array(
			'title' => __( 'List is built incorrectly', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may not announce how many items the list has.', 'plainly-accessible' ),
			'fix'   => __( 'Use the List block instead of typing dashes or building lists by hand.', 'plainly-accessible' ),
		),
		'listitem'                     => array(
			'title' => __( 'List item is outside a list', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may not announce it as part of a list.', 'plainly-accessible' ),
			'fix'   => __( 'Rebuild it with the List block.', 'plainly-accessible' ),
		),
		'duplicate-id-aria'            => array(
			'title' => __( 'Two elements share the same ID', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may read the wrong label for a field or control.', 'plainly-accessible' ),
			'fix'   => __( 'Usually caused by a form or widget added twice to a page. Remove the duplicate, or contact the plugin author.', 'plainly-accessible' ),
		),
		'frame-title'                  => array(
			'title' => __( 'Embedded content has no title', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot tell what an embedded map, video or form is.', 'plainly-accessible' ),
			'fix'   => __( 'Add a title attribute to the iframe, such as title="Map to our office".', 'plainly-accessible' ),
		),
		'video-caption'                => array(
			'title' => __( 'Video has no captions', 'plainly-accessible' ),
			'who'   => __( 'Deaf and hard-of-hearing visitors, and anyone watching with sound off.', 'plainly-accessible' ),
			'fix'   => __( 'Upload a captions file (.vtt) with the video, or turn on captions where the video is hosted.', 'plainly-accessible' ),
		),
		'meta-viewport'                => array(
			'title' => __( 'Zooming is blocked on phones', 'plainly-accessible' ),
			'who'   => __( 'Visitors with low vision cannot pinch to zoom.', 'plainly-accessible' ),
			'fix'   => __( 'Remove "user-scalable=no" or "maximum-scale=1" from the viewport setting. This is usually in the theme or a mobile plugin.', 'plainly-accessible' ),
		),
		'aria-allowed-attr'            => array(
			'title' => __( 'Element has an accessibility setting it does not support', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may announce the element incorrectly.', 'plainly-accessible' ),
			'fix'   => __( 'Remove the unsupported aria- attribute. If a plugin added it, report it to the plugin author.', 'plainly-accessible' ),
		),
		'aria-required-attr'           => array(
			'title' => __( 'Element is missing a required accessibility setting', 'plainly-accessible' ),
			'who'   => __( 'Screen readers cannot report this control\'s state, such as whether it is open or checked.', 'plainly-accessible' ),
			'fix'   => __( 'Add the missing aria- attribute shown below, or report it to the theme or plugin author.', 'plainly-accessible' ),
		),
		'aria-valid-attr-value'        => array(
			'title' => __( 'Accessibility setting has an invalid value', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may announce wrong information.', 'plainly-accessible' ),
			'fix'   => __( 'Correct the aria- attribute value shown below, or report it to the theme or plugin author.', 'plainly-accessible' ),
		),
		'nested-interactive'           => array(
			'title' => __( 'Clickable element is inside another clickable element', 'plainly-accessible' ),
			'who'   => __( 'Keyboard and screen reader users may not be able to reach the inner control.', 'plainly-accessible' ),
			'fix'   => __( 'Separate the controls, for example move a button so it is not inside a link.', 'plainly-accessible' ),
		),
		'scrollable-region-focusable'  => array(
			'title' => __( 'Scrolling area cannot be reached by keyboard', 'plainly-accessible' ),
			'who'   => __( 'Keyboard users cannot scroll to see the hidden content.', 'plainly-accessible' ),
			'fix'   => __( 'Add tabindex="0" to the scrolling box, or remove the fixed height so it does not scroll.', 'plainly-accessible' ),
		),
		'target-size'                  => array(
			'title' => __( 'Button or link is too small to tap', 'plainly-accessible' ),
			'who'   => __( 'Visitors with tremors or limited movement, and anyone on a phone.', 'plainly-accessible' ),
			'fix'   => __( 'Make the tap area at least 24 by 24 pixels, or add more space around it.', 'plainly-accessible' ),
		),
		'aria-hidden-focus'            => array(
			'title' => __( 'Hidden element can still be reached with the keyboard', 'plainly-accessible' ),
			'who'   => __( 'Keyboard and screen reader users land on a link or button they cannot see or hear, and get lost.', 'plainly-accessible' ),
			'fix'   => __( 'Either show the element to everyone, or also stop it from taking keyboard focus (add tabindex="-1" to links and buttons inside it). Often caused by a hidden menu or slider; report it to the theme or plugin author.', 'plainly-accessible' ),
		),
		'aria-command-name'            => array(
			'title' => __( 'Clickable control has no readable name', 'plainly-accessible' ),
			'who'   => __( 'Screen reader and voice-control users cannot tell what this control does.', 'plainly-accessible' ),
			'fix'   => __( 'Add visible text or an aria-label that says what the control does.', 'plainly-accessible' ),
		),
		'aria-input-field-name'        => array(
			'title' => __( 'Custom input field has no label', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users do not know what to enter here.', 'plainly-accessible' ),
			'fix'   => __( 'Give the field a visible label, or an aria-label that names it.', 'plainly-accessible' ),
		),
		'aria-toggle-field-name'       => array(
			'title' => __( 'On/off switch has no label', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users hear a switch but not what it turns on or off.', 'plainly-accessible' ),
			'fix'   => __( 'Add a visible label or an aria-label to the switch or checkbox.', 'plainly-accessible' ),
		),
		'aria-roles'                   => array(
			'title' => __( 'Element uses an invalid accessibility role', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may ignore the element or announce it wrongly.', 'plainly-accessible' ),
			'fix'   => __( 'Correct or remove the role attribute shown below, or report it to the theme or plugin author.', 'plainly-accessible' ),
		),
		'aria-required-children'       => array(
			'title' => __( 'Menu or list control is missing required parts', 'plainly-accessible' ),
			'who'   => __( 'Screen readers cannot announce the items inside it correctly.', 'plainly-accessible' ),
			'fix'   => __( 'Usually a theme or plugin bug in a menu, tabs or list widget. Report it to its author with the code shown below.', 'plainly-accessible' ),
		),
		'aria-required-parent'         => array(
			'title' => __( 'Menu or list item sits outside its container', 'plainly-accessible' ),
			'who'   => __( 'Screen readers cannot tell which group this item belongs to.', 'plainly-accessible' ),
			'fix'   => __( 'Usually a theme or plugin bug. Report it to its author with the code shown below.', 'plainly-accessible' ),
		),
		'input-button-name'            => array(
			'title' => __( 'Form button has no text', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users hear "button" with no idea what it does.', 'plainly-accessible' ),
			'fix'   => __( 'Give the button a value or label, such as "Send message" or "Subscribe".', 'plainly-accessible' ),
		),
		'frame-focusable-content'      => array(
			'title' => __( 'Embedded content cannot be reached by keyboard', 'plainly-accessible' ),
			'who'   => __( 'Keyboard users cannot use links or controls inside this embed.', 'plainly-accessible' ),
			'fix'   => __( 'Remove tabindex="-1" from the iframe, or replace the embed with one that supports keyboard use.', 'plainly-accessible' ),
		),
		'object-alt'                   => array(
			'title' => __( 'Embedded object has no text description', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot tell what this embedded item is.', 'plainly-accessible' ),
			'fix'   => __( 'Add a short text description or aria-label to the embedded object.', 'plainly-accessible' ),
		),
		'area-alt'                     => array(
			'title' => __( 'Clickable image area has no text description', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot tell where each clickable part of the image goes.', 'plainly-accessible' ),
			'fix'   => __( 'Add alt text to each <area> of the image map.', 'plainly-accessible' ),
		),
		'valid-lang'                   => array(
			'title' => __( 'Part of the page has an invalid language code', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may mispronounce that section.', 'plainly-accessible' ),
			'fix'   => __( 'Correct the lang attribute to a standard code such as "es" or "fr".', 'plainly-accessible' ),
		),
		'meta-refresh'                 => array(
			'title' => __( 'Page reloads or redirects on a timer', 'plainly-accessible' ),
			'who'   => __( 'Visitors who read slowly or use assistive technology lose their place.', 'plainly-accessible' ),
			'fix'   => __( 'Remove the automatic refresh, or let visitors choose when to move on.', 'plainly-accessible' ),
		),
		'td-headers-attr'              => array(
			'title' => __( 'Table cells point to the wrong headers', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users hear the wrong column or row name for a cell.', 'plainly-accessible' ),
			'fix'   => __( 'Rebuild the table with the Table block and turn on its header row.', 'plainly-accessible' ),
		),
		'th-has-data-cells'            => array(
			'title' => __( 'Table header has no cells under it', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users get confusing information when moving through the table.', 'plainly-accessible' ),
			'fix'   => __( 'Remove empty header cells, or use the Table block so headers line up with data.', 'plainly-accessible' ),
		),
		'definition-list'              => array(
			'title' => __( 'Definition list is built incorrectly', 'plainly-accessible' ),
			'who'   => __( 'Screen readers may not announce terms and their meanings together.', 'plainly-accessible' ),
			'fix'   => __( 'Make sure the list contains only term and description items, or use a regular list instead.', 'plainly-accessible' ),
		),
		'no-autoplay-audio'            => array(
			'title' => __( 'Audio plays by itself', 'plainly-accessible' ),
			'who'   => __( 'Screen reader users cannot hear their screen reader over the sound.', 'plainly-accessible' ),
			'fix'   => __( 'Turn off autoplay, or make sure the audio stops within 3 seconds and has a visible pause button.', 'plainly-accessible' ),
		),
		'blink'                        => array(
			'title' => __( 'Text blinks', 'plainly-accessible' ),
			'who'   => __( 'Visitors with attention or seizure-related conditions, and anyone trying to read it.', 'plainly-accessible' ),
			'fix'   => __( 'Remove the blinking effect.', 'plainly-accessible' ),
		),
		'marquee'                      => array(
			'title' => __( 'Text scrolls by itself', 'plainly-accessible' ),
			'who'   => __( 'Visitors who read slowly or have attention difficulties cannot read it.', 'plainly-accessible' ),
			'fix'   => __( 'Replace the scrolling text with static text.', 'plainly-accessible' ),
		),
	);

	/**
	 * Filter the plain-English explanations.
	 *
	 * @param array $rules Rule ID => title, who, fix.
	 */
	return apply_filters( 'plainly_a11y_plain_english_rules', $rules );
}

/**
 * Problem types that have a published step-by-step fix guide.
 *
 * @return string[]
 */
function plainly_a11y_guide_slugs() {
	return array(
		'aria-hidden-focus', 'button-name', 'bypass', 'color-contrast', 'document-title',
		'empty-heading', 'frame-title', 'heading-order', 'html-has-lang', 'image-alt',
		'label', 'landmark-one-main', 'link-in-text-block', 'link-name', 'list',
		'listitem', 'meta-viewport', 'page-has-heading-one', 'region', 'select-name',
	);
}
