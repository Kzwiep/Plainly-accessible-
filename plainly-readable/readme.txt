=== Plainly Readable – Readability Checker ===
Contributors: kzwiep
Tags: readability, plain language, accessibility, writing, content
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Write clearer posts. See your reading level as you type, and get plain-language fixes for long sentences, passive voice and wordy phrases.

== Description ==

Plainly Readable is a readability checker for WordPress. It helps you write content that more people can understand, in plain English. It adds a sidebar to the block editor (Gutenberg) that tests your writing as you go, with no account and no copying text into another tool.

**What it checks**

* **Reading level** – a US school grade level (Flesch-Kincaid) and a Reading Ease score, compared with the target you choose.
* **Long sentences** – sentences over your word limit.
* **Wordy phrases** – over 60 common phrases, each with a plainer word to use instead ("utilize" → "use", "in order to" → "to").
* **Passive voice** – sentences that hide who is doing what.
* **Long paragraphs** – blocks of text that are hard to scan.
* **Missing headings** – long stretches with no heading.

Click any issue to jump straight to that block.

It also shows your word count, reading time and average sentence length.

**Highlights in your text**

Long sentences, wordy phrases and passive voice are marked right where you're writing, each in its own color. Wordy phrases and passive voice are underlined too, so you don't have to rely on color. Highlights are only for you: they're never saved in your post, and visitors never see them. Turn them off any time.

**One-click word swaps**

Press "Use this" and the plainer word goes straight into your post. Your bold, links and other formatting stay as they are, and Undo puts it back. Where a swap would break the sentence, you get the advice without the button.

**Plain-language summaries**

Some pages have to stay complex. For those, write a short, simple summary in the sidebar and see its reading level as you type. Visitors see it before or after the content, in your theme's own style.

**On the Posts screen**

A sortable "Reading level" column shows the grade for every post and page, so you can find your hardest-to-read content fast.

**Why plain language matters**

Clear writing helps everyone, including people with cognitive disabilities, people reading in a second language and busy readers on phones. WCAG 2.2 success criterion 3.1.5 (Reading Level) (level AAA) asks for a simpler version, or extra help, when content needs more than a lower secondary education reading level. A plain-language summary is one way to offer that.

**Privacy**

Plainly Readable does all its checks inside your own site. It sends nothing to any outside service. It adds nothing to the public side of your site unless you write a plain-language summary.

**Who it is for**

* **Site owners and bloggers** who want visitors to understand a page the first time they read it.
* **Schools, nonprofits, health and government sites** that write for the general public.
* **Editors, freelancers and agencies** who look after other people's writing.

**Plainly Readable Pro**

[Plainly Readable Pro](https://plainlyplugins.com/pricing/#readable-pro) is an optional add-on for people who look after a whole site:

* **Whole-site check**: test every post and page in one click, with the hardest to read listed first.
* **Weekly email** that lists the pages that got harder to read.
* **PDF and CSV reports**, with a chart of your progress.
* **Targets for each content type**, with a reminder or a stop before hard text is published.
* **About 600 plain-word swaps**, plus jargon and acronym checks.
* **More readability scores**: Gunning Fog, SMOG, Coleman-Liau and ARI.

The free plugin is complete on its own and never stops working. You can try Pro free for 14 days, with no card needed.

**Works well with**

[Plainly Accessible](https://wordpress.org/plugins/plainly-accessible/), our accessibility checker.

== Installation ==

1. Upload the plugin from Plugins → Add New, or search for "Plainly Readable".
2. Activate it.
3. Open any post in the block editor and click the Plainly Readable icon in the top toolbar.
4. Optional: set your target reading level under Settings → Plainly Readable.

== Frequently Asked Questions ==

= What reading level should I aim for? =

Grade 8 or lower works for most public websites. Health, government and legal content often aims for grade 6.

= How is the reading level worked out? =

It uses the Flesch-Kincaid grade level and the Flesch Reading Ease score. Both look at how long your sentences and words are. They are a guide, not a judge: a low grade doesn't always mean the writing is clear, so read it through as well.

= Is readability good for SEO? =

Plainly Readable is not an SEO plugin and doesn't promise better rankings. It helps people read and understand your pages, which is a good reason to do it on its own.

= I don't see the highlights. Why? =

Check that "Highlight in the text" is on, near the top of the Plainly Readable sidebar. Highlights show while the sidebar is open, and they need a recent version of Chrome, Edge, Safari or Firefox. In an older browser, everything else still works.

= Does it work with the Classic Editor? =

The sidebar needs the block editor. The Reading level column on the Posts screen works with either editor.

= Which languages does it support? =

The scores and wordy-phrase list are built for English.

= Where does the plain-language summary show? =

On the post or page itself, before the content. You can move it after the content, or turn it off, under Settings → Plainly Readable. It only shows where you have written one.

= Can I add my own wordy phrases? =

Yes. Developers can use the `plainly_readable_wordy_phrases` filter.

== Screenshots ==

1. Color highlights show long sentences, wordy phrases and passive voice as you write, with your reading level beside them.
2. Each issue explains what to change, with a plainer word to use. Click one to jump to it.
3. The "Reading level" column on the Posts screen.

== Changelog ==

= 1.2.0 =
* New: color highlights mark long sentences, wordy phrases and passive voice right in your text. They're never saved in your post, and you can turn them off.

= 1.1.1 =
* New: a short note in the sidebar explains what Plainly Readable Pro adds, with a link to try it free for 14 days (no card needed). Only administrators see it, "Not now" hides it for 30 days, and it never appears when Pro is active.
* New: "Try Pro free" link on the Plugins screen, and a short section on the settings page.
* Clearer plugin description and new answers to common questions.

= 1.1.0 =
* New: "Use this" buttons swap a wordy phrase for a plainer one, keeping your formatting.
* New: plain-language summaries for pages that have to stay complex, shown before or after the content.
* Better: words like "request" are no longer flagged when they name a thing, as in "a request".

= 1.0.0 =
* First release.
