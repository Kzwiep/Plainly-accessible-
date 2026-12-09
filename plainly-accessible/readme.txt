=== Plainly Accessible ===
Contributors: kzwiep
Tags: accessibility, wcag, ada, a11y, accessibility checker
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find accessibility problems on your pages and fix them with plain-English, step-by-step guidance.

== Description ==

Plainly Accessible checks your pages for common accessibility problems and explains each one in plain English: what is wrong, who it affects, and exactly how to fix it in WordPress.

* Check any published page or post from your dashboard.
* Problems are sorted by severity, from critical to minor.
* Every problem explains who it affects and how to fix it, with a link to a step-by-step guide.
* "Who can fix this" tells you whether a problem is in your page content, your theme, or another plugin, so you know where to go.
* When a theme or plugin causes a problem, you get a ready-to-send message for its author, with all the technical details filled in.
* A short hand-check list covers what automated tools cannot detect.
* Private by design: scans run in your own browser. No page content is sent anywhere.

Automated checks find only part of all accessibility problems. This plugin helps you find and fix issues; it does not make a site automatically compliant with the ADA, WCAG or any other standard.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/, or install it from the Plugins screen.
2. Activate it.
3. Open Accessibility in the admin menu, pick a page and select "Check this page".

== Frequently Asked Questions ==

= Does this make my site compliant? =

No tool can do that alone. Automated checks catch part of all issues; the hand-check list on the results screen covers the rest.

= Does it send my content anywhere? =

No. The check runs in your browser on your own site.

== Changelog ==

= 1.2.1 =
* Added a small "Get Pro" link in the header and a short note under results. Both are hidden when Pro is installed.

= 1.2.0 =
* New look that stays close to WordPress: a small header, rounded cards and buttons.
* Results open with four summary cards (Critical, Serious, Moderate, Minor), each with its own icon so severity never depends on colour alone.
* Each problem shows who can fix it in a coloured strip, with "Edit this page" as a button.
* A clear "No problems found" message when a page passes.
* New hooks for add-ons: plainly_a11y_scan_buttons, plainly_a11y_header_links, plainly_a11y_header_tag.

= 1.1.0 =
* Every explained problem now links to its own plain-English fix guide (51 guides).
* Developers: new window.PlainlyA11y.scanPage() API, a plainly-a11y-scanned browser event, and plainly_a11y_after_scan_form and plainly_a11y_scanner_config hooks.

= 1.0.0 =
* First public release: page checks, plain-English explanations for 51 problem types, "Who can fix this" labels, ready-to-send messages for theme and plugin authors, and step-by-step fix guides.

= 0.3.2 =
* Technical notes under "Where it was found" are now labeled as details for developers.

= 0.3.1 =
* "Step-by-step fix guide" links now open plain-English guides for the 20 most common problems.

= 0.3.0 =
* Problems that come from a theme or plugin now include a ready-to-send message for its author, with a Copy message button and a link to its support forum.

= 0.2.0 =
* New "Who can fix this" label on every problem: your page content (with an Edit this page link), the Site Editor, your theme, or a named plugin.

= 0.1.3 =
* Checks now wait for the page to finish loading menus and other script-built parts, so results are the same every time.

= 0.1.2 =
* Results summary now says "1 problem" and "1 place" instead of "1 problems" and "1 places".

= 0.1.1 =
* Plain-English explanations for 19 more problem types, including hidden elements that can still take keyboard focus.
* Tested with WordPress 7.2.

= 0.1.0 =
* First version: single-page checks with plain-English explanations.

== Third-party code ==

This plugin bundles axe-core by Deque Systems, Inc., licensed under the Mozilla Public License 2.0 (MPL-2.0). Source: https://github.com/dequelabs/axe-core
