=== Plainly Accessible – Accessibility Checker ===
Contributors: kzwiep
Tags: accessibility, accessibility checker, ada, wcag, alt text
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Check your WordPress site for WCAG and ADA accessibility problems, and fix each one with plain-English, step-by-step guidance. No overlay.

== Description ==

**For site owners and the people who build their sites.** Plainly Accessible is a WordPress accessibility checker and scanner. It tests your website's pages against WCAG 2.2 and 2.1 (levels A and AA), the standard behind the ADA and the European Accessibility Act (EAA), and finds common accessibility (a11y) problems, the kind that make a site hard to use for people with disabilities, such as people who use a screen reader, have low vision, or use a keyboard instead of a mouse or touchscreen. Then it explains each one in plain English: what is wrong, who it affects, and exactly how to fix it in WordPress.

No overlay. No false promise of instant compliance. Just real problems, found and explained, so you can fix them.

= What it does =

* Check any published page or post from your dashboard.
* Problems are sorted by severity, from critical to minor, with a clear summary at the top.
* Every problem explains who it affects and how to fix it, with a link to a step-by-step guide. There are guides for 51 problem types.
* "Who can fix this" tells you whether a problem is in your page content, the Site Editor, your theme or another plugin, so you know where to go.
* Problems on the page itself and problems in shared parts of your site (menu, header, footer, sidebar and WooCommerce product cards) are counted and listed separately, so you know which ones need fixing only once.
* "Go to this block" opens the block editor with the exact block selected. For pictures that get their description from the Media Library, a link opens that picture.
* Password-protected pages are checked properly: you see the real page, not the password form.
* When a theme or plugin causes a problem, you get a ready-to-send message for its author, with all the technical details filled in.
* Contrast fixer: for text that is hard to read, it suggests the nearest text or background color that passes, in the same color family.
* Check before publishing: when you click Publish in the block editor, the draft is checked and any problems in the content are listed with how to fix them.
* Eleven optional safe fixes for common theme problems: a "Skip to content" link, a visible keyboard outline, names for the search box and comment fields, pinch-to-zoom on phones, the page language, a warning on links that open a new tab, post titles on "Read more" links, titles for embedded videos and maps, names for icon-only social links, underlined links in your content, and calmer animations for people who ask for less motion. All are off until you turn them on.
* A short hand-checklist that covers what automated tools cannot detect.
* Private by design: checks run in your own browser. No page content is sent anywhere.
* Lightweight: nothing is added to your public site unless you turn on a safe fix, and those are a few lines of code each.
* Works with any theme and page builder, including the block editor, Elementor, Divi, Beaver Builder and WooCommerce shop pages.

= Problems it finds =

* Missing alt text on images
* Low color contrast between text and its background
* Form fields with no label
* Links and buttons a screen reader can't name, such as icon-only links
* Lists and tables built in a way screen readers can't follow
* A missing page title or page language
* Embedded videos and maps with no title
* ARIA mistakes in menus, tabs and pop-ups
* Zoom turned off on phones

= Who it is for =

* **Site owners** who want to know whether their site works for everyone, and what to fix first.
* **Freelancers and agencies** who build WordPress sites and want to hand clients accessible work.
* **Nonprofits, schools and churches** that want to welcome every visitor.

= Plainly Accessible Pro =

[Plainly Accessible Pro](https://plainlyplugins.com/pricing/) is an optional add-on for people who check sites regularly:

* **Whole-site check** with a progress bar: every page in one go, including private and password-protected pages, custom post types and WooCommerce products.
* **Shared parts of your site**: problems in your menu, header, footer or sidebar, listed once with where to fix them, so one fix clears every page.
* **Scan history**, so you can see whether each page is getting better or worse.
* **One-click image descriptions**: add missing alternative text to images across your site from one screen.
* **Branded PDF reports** with your logo and color, a note to your client and an optional hand-checks page.
* **Ignore problems you have reviewed**, with a note and a log of who ignored what and why.
* **Accessibility column** on your Posts and Pages lists, a 30-day progress chart and CSV export.
* **Accessibility statement builder** that writes a plain-English statement from your latest checks.
* **Weekly whole-site check** with an emailed summary.
* **Choose WCAG 2.2 AA, WCAG 2.1 AA or Section 508**, and turn individual checks on or off.
* **Seven more safe fixes**: keyboard order, empty headings, icon-only menu buttons, sound that plays by itself, contact-field autofill, the main content area, and labels in Contact Form 7, WPForms, Gravity Forms, Ninja Forms and WooCommerce forms.
* **CSS and HTML checks**: finds stylesheets that hide the keyboard outline or ignore "reduce motion", very small or justified text, repeated IDs, outdated tags, links inside links and tags that do not match. All in your browser.
* **Problems by cause**: every problem across the site, grouped by your content, the theme and each plugin, with one message per author.
* **Require fixes before publishing**: keep the Publish button locked until critical and serious problems are fixed.
* **Highlight problems on the live page**, numbered, from the admin bar.
* **Archives, product categories and the 404 page** in the whole-site check, up to 1,000 pages.
* **PDF files list**: find PDFs that are missing tags, a title or a language.
* **Fix plan** in the PDF report, grouped by who fixes each problem.
* **Client sites overview** (Agency plan) and **WP-CLI commands**.

The free plugin is complete on its own and never stops working. You can try Pro free for 14 days, with no card needed.

= A quick note about limitations =

Automated checks find only part of all accessibility problems. This plugin helps you find and fix issues; it does not make a site automatically compliant with the ADA, WCAG or any other standard. The hand-check list on the results screen helps you cover the rest.

== Installation ==

1. In your dashboard, go to Plugins > Add New Plugin and search for "Plainly Accessible", or upload the plugin zip.
2. Activate it.
3. Open Accessibility in the admin menu, pick a page and select "Check this page".

== Frequently Asked Questions ==

= Does this make my site compliant? =

No tool can do that alone. Automated checks catch part of all issues; the hand-check list on the results screen covers the rest. Plainly Accessible shows you what to fix and how.

= Can I use it for a website accessibility audit? =

It's a good first step. The results give you a list of what to fix, and the hand-check list covers things no scanner can judge, such as whether a page makes sense in a screen reader. A full audit also needs testing by people.

= Is this an accessibility overlay? =

No. Overlays add a widget or toolbar to your site that tries to patch problems as visitors arrive. Plainly Accessible finds the problems so you can fix them at the source, which is what actually helps visitors. The optional safe fixes are not a widget either: each one corrects a specific piece of your theme's code, and they are all off until you turn them on.

= Does it work with page builders like Elementor or Divi? =

Yes. It checks the published page as visitors see it, whatever built it. "Who can fix this" points you to the page editor, your theme or the plugin responsible.

= How is this different from a free online checker? =

Online checkers list technical rule codes. Plainly Accessible explains each problem in plain English, tells you how to fix it in WordPress, or says who can fix it, and writes the message to send a theme or plugin author.

= Will it slow down my site? =

No. Checks only run when you start one from your dashboard or click Publish. Unless you turn on a safe fix, nothing is added to the pages your visitors see; each safe fix adds only a few lines.

= Does it help with ADA compliance, Section 508 or the European Accessibility Act (EAA)? =

These rules point to WCAG, mostly WCAG 2.1 level AA. Plainly Accessible checks for the WCAG problems that can be found automatically and shows you how to fix them, and the hand-check list helps with the rest. It is a tool for finding and fixing problems, not a legal guarantee, and no plugin can promise compliance on its own.

= Does it check WooCommerce shop and product pages? =

Yes. Pick any published shop, product, cart or checkout page and check it like any other page.

= Can it check a page before I publish it? =

Yes. In the block editor (Gutenberg), clicking Publish checks the draft and lists problems in the page content. You can also run the check any time from the Accessibility panel in the editor sidebar, or turn it off in Accessibility > Settings.

= Does it send my content anywhere? =

No. The check runs in your browser on your own site.

= Which standard does it check against? =

It uses the open-source axe-core engine to test for WCAG 2.0, 2.1 and 2.2 issues that can be detected automatically, at levels A and AA.

== Screenshots ==

1. The summary counts problems on this page, with shared parts of your site, such as the footer, counted separately.
2. Each problem explains who it affects, how to fix it and who can fix it, with a button that goes straight to the block.
3. "Go to this block" opens the editor with the exact block selected, ready to fix.
4. When a theme or plugin causes a problem, copy a ready-made message for its author.
5. A short hand-check list covers what automated checks cannot find.

== Changelog ==

= 1.8.1 =
* Clearer help for links that are pictures.
* New screenshots, and small wording and spelling fixes.

= 1.8.0 =
* New: problems on this page and problems in shared parts of your site (menu, header, footer or sidebar) now have separate counts and separate lists. The big numbers count this page only.
* New: "Go to this block" opens the block editor with the exact block selected and its settings open.
* New: when a picture's description comes from the Media Library, a link opens that picture so you can add it.
* New: problems in the design of a WooCommerce product card are marked as shared, because one fix covers every product.
* Fixed: on sites with WooCommerce, problems in your own content, header or footer were often blamed on WooCommerce. "Who can fix this" now points to the right place.
* Edit links open in a new tab, so your results stay open while you work.

= 1.7.2 =
* Clearer plugin description, a list of the problems it finds, and a new answer to a common question.

= 1.7.1 =
* Six new optional safe fixes: a hidden "(opens in a new tab)" note on links that open a new tab, the post title on "Read more" links, titles for embedded videos and maps, names for icon-only social links, underlined links in your content, and calmer animations for visitors who have turned on "Reduce motion". That makes eleven, all off until you turn them on.
* Settings show which safe fixes come with Pro.
* Behind-the-scenes improvements so Plainly Accessible Pro can add its own safe fixes and checks.

= 1.6.0 =
* Password-protected pages are now checked as the page itself, instead of the password form. Only people who can edit the page see it this way, and only inside the check; visitors still need the password.
* Problems in a menu, the site header, the site footer or a sidebar are labeled with where they are, and a note explains that one fix there fixes every page.
* The page list shows which pages are private or password protected.
* Behind-the-scenes improvements so Plainly Accessible Pro can include private pages and list problems in shared parts of the site.

= 1.5.0 =
* After a check, a short note under the results explains what Plainly Accessible Pro would add for that page, with a link to try Pro free for 14 days (no card needed). "Not now" hides it for 30 days, it appears only on this plugin's own screen, and it never appears when Pro is installed.
* "Try Pro free" link on the Plugins screen (hidden when Pro is installed).

= 1.4.1 =
* The check before publishing now catches images with no description that are not marked decorative, with a button to jump to each one. WordPress saves these in a way no page check can see, but the editor knows.

= 1.4.0 =
* New: contrast fixer. Text that is hard to read gets suggested colors that pass.
* New: check before publishing. The block editor checks the draft when you click Publish, and from its Accessibility panel any time.
* New: Settings screen with five optional safe fixes (skip link, keyboard outline, search and comment field names, pinch-to-zoom, page language). All off by default.

= 1.3.2 =
* The optional review note now appears at a better moment: right after a page passes, or has fewer problems than last time. It also has a "Maybe later" choice.

= 1.3.1 =
* Clearer plugin description and new answers to common questions.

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
* Results open with four summary cards (Critical, Serious, Moderate, Minor), each with its own icon so severity never depends on color alone.
* Each problem shows who can fix it in a colored strip, with "Edit this page" as a button.
* A clear "No problems found" message when a page passes.

Earlier versions are listed in changelog.txt.

== Third-party code ==

This plugin bundles axe-core by Deque Systems, Inc., licensed under the Mozilla Public License 2.0 (MPL-2.0). Source: https://github.com/dequelabs/axe-core
