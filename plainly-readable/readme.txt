=== Plainly Readable ===
Contributors: kzwiep
Tags: readability, plain language, accessibility, writing, content
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Write clearer posts. See your reading level as you type, and get plain-language fixes for long sentences, passive voice and wordy phrases.

== Description ==

Plainly Readable helps you write content that more people can understand. It adds a sidebar to the block editor that checks your writing as you go.

**What it checks**

* **Reading level** – a US school grade level (Flesch-Kincaid) and a Reading Ease score, compared with the target you choose.
* **Long sentences** – sentences over your word limit.
* **Wordy phrases** – over 60 common phrases, each with a plainer word to use instead ("utilize" → "use", "in order to" → "to").
* **Passive voice** – sentences that hide who is doing what.
* **Long paragraphs** – blocks of text that are hard to scan.
* **Missing headings** – long stretches with no heading.

Click any issue to jump straight to that block.

**On the Posts screen**

A sortable "Reading level" column shows the grade for every post and page, so you can find your hardest-to-read content fast.

**Why plain language matters**

Clear writing helps everyone, including people with cognitive disabilities, people reading in a second language and busy readers on phones. WCAG 2.2 success criterion 3.1.5 (Reading Level) asks that content needing more than a lower secondary education reading level has a simpler version.

**Privacy**

Plainly Readable does all its checks inside your own site. It sends nothing to any outside service and adds nothing to the front end of your site.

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

= Does it work with the Classic Editor? =

The sidebar needs the block editor. The Reading level column on the Posts screen works with either editor.

= Which languages does it support? =

The scores and wordy-phrase list are built for English.

= Can I add my own wordy phrases? =

Yes. Developers can use the `plainly_readable_wordy_phrases` filter.

== Screenshots ==

1. The Plainly Readable sidebar in the block editor, with the reading level and things to tidy up.
2. Each issue explains what to change, with a plainer word to use. Click one to jump to it.
3. The "Reading level" column on the Posts screen.

== Changelog ==

= 1.0.0 =
* First release.
