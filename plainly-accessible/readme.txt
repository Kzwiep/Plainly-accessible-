=== Plainly Accessible – Accessibility Checker ===
Contributors: kzwiep
Tags: accessibility, accessibility checker, ada, wcag, alt text
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find accessibility problems on your pages and fix them with plain-English, step-by-step guidance.

== Description ==

**For site owners and the people who build their sites.** Plainly Accessible checks your pages for common accessibility problems, the kind that make a site hard to use for people who are blind, have low vision, or use a keyboard instead of a mouse, or touchscreen. Then it explains each one in plain English: what is wrong, who it affects, and exactly how to fix it in WordPress.

No overlay. No false promise of instant compliance. Just real problems, found and explained, so you can fix them.

= What it does =

* Check any published page or post from your dashboard.
* Problems are sorted by severity, from critical to minor, with a clear summary at the top.
* Every problem explains who it affects and how to fix it, with a link to a step-by-step guide. There are guides for 51 problem types.
* "Who can fix this" tells you whether a problem is in your page content, the Site Editor, your theme or another plugin, so you know where to go.
* When a theme or plugin causes a problem, you get a ready-to-send message for its author, with all the technical details filled in.
* A short hand-checklist that covers what automated tools cannot detect.
* Private by design: checks run in your own browser. No page content is sent anywhere.

= Who it is for =

* **Site owners** who want to know whether their site works for everyone, and what to fix first.
* **Freelancers and agencies** who build WordPress sites and want to hand clients accessible work.
* **Nonprofits, schools and churches** that want to welcome every visitor.

= Plainly Accessible Pro =

[Plainly Accessible Pro](https://plainlyplugins.com/pricing/) is an optional add-on for people who check sites regularly:

* **Whole-site check** with a progress bar: every page in one go.
* **Scan history**, so you can see whether each page is getting better or worse.
* **One-click image descriptions**: add missing alternative text to images across your site from one screen.
* **Branded PDF reports** with your logo and colour, a note to your client and an optional hand-checks page.

The free plugin is complete on its own and never stops working.

= A quick note about limitations =

Automated checks find only part of all accessibility problems. This plugin helps you find and fix issues; it does not make a site automatically compliant with the ADA, WCAG or any other standard. The hand-check list on the results screen helps you cover the rest.

== Installation ==

1. In your dashboard, go to Plugins > Add New Plugin and search for "Plainly Accessible", or upload the plugin zip.
2. Activate it.
3. Open Accessibility in the admin menu, pick a page and select "Check this page".

== Frequently Asked Questions ==

= Does this make my site compliant? =

No tool can do that alone. Automated checks catch part of all issues; the hand-check list on the results screen covers the rest. Plainly Accessible shows you what to fix and how.

= Is this an accessibility overlay? =

No. Overlays add a widget to your site that tries to patch problems as visitors arrive. Plainly Accessible adds nothing to your public site. It finds the problems so you can fix them at the source, which is what actually helps visitors.

= Does it work with page builders like Elementor or Divi? =

Yes. It checks the published page as visitors see it, whatever built it. "Who can fix this" points you to the page editor, your theme or the plugin responsible.

= How is this different from a free online checker? =

Online checkers list technical rule codes. Plainly Accessible explains each problem in plain English, tells you how to fix it in WordPress, or says who can fix it, and writes the message to send a theme or plugin author.

= Does it send my content anywhere? =

No. The check runs in your browser on your own site.

= Which standard does it check against? =

It uses the open-source axe-core engine to test for WCAG 2.0, 2.1 and 2.2 issues that can be detected automatically, at levels A and AA.

== Screenshots ==

1. Results start with a summary: how many problems were found, sorted from critical to minor.
2. Each problem explains who it affects, how to fix it, and who can fix it.
3. When a theme or plugin causes a problem, copy a ready-made message for its author.
4. A short hand-check list covers what automated checks cannot find.

== Changelog ==

= 1.3.0 =
* Behind-the-scenes improvements so Plainly Accessible Pro can offer ignoring problems with notes, a choice of WCAG level and turning individual checks off.

= 1.2.6 =
* Links now point to our new home, plainlyplugins.com.
* Plugin name now matches the directory listing.

= 1.2.5 =
* Updated the plugin directory title and tags.

= 1.2.4 =
* Small wording update to the plugin description.

= 1.2.3 =
* Wording updates to the plugin description and banner.

= 1.2.2 =
* After a few checks, a small, one-time note on the plugin's own screen asks whether you would leave a review. It can be dismissed for good and never appears anywhere else.
* Clearer plugin description, new FAQ answers and screenshots.

= 1.2.1 =
* Added a small "Get Pro" link in the header and a short note under results. Both are hidden when Pro is installed.

= 1.2.0 =
* New look that stays close to WordPress: a small header, rounded cards and buttons.
* Results open with four summary cards (Critical, Serious, Moderate, Minor), each with its own icon so severity never depends on colour alone.
* Each problem shows who can fix it in a coloured strip, with "Edit this page" as a button.
* A clear "No problems found" message when a page passes.

Earlier versions are listed in changelog.txt.

== Third-party code ==

This plugin bundles axe-core by Deque Systems, Inc., licensed under the Mozilla Public License 2.0 (MPL-2.0). Source: https://github.com/dequelabs/axe-core
