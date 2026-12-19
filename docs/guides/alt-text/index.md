---
layout: default
title: "How to write alt text in WordPress: a plain-English guide with examples"
description: "What alt text is, how to write good image descriptions (with before-and-after examples), when to leave it empty, and exactly where to add it in WordPress, Elementor and Divi."
permalink: /guides/alt-text/
---

# How to write alt text in WordPress: a plain-English guide with examples

[All guides](../)

Missing image descriptions are the most common accessibility problem on the web. They're also one of the easiest to fix, once you know what to write.

So let's make this simple. By the end of this guide, you'll know what alt text is, how to write it well, when to leave it out on purpose, and exactly where the box is in WordPress.

## What is alt text?

Alt text (short for "alternative text") is a short written description of an image. You don't see it on the page. It sits behind the image, ready for anyone who can't see the picture.

Who uses it?

- **People who are blind or have low vision.** Their screen reader reads the alt text out loud when it reaches an image.
- **People on slow connections.** If an image doesn't load, the alt text shows in its place.
- **Search engines.** Google reads alt text to understand what your images show, which helps them turn up in image search.

When an image has no alt text, a screen reader might read out the file name instead. Imagine hearing "IMG underscore 2 0 4 1 dot jpeg" in the middle of a sentence. That's what a lot of websites sound like.

In the accessibility guidelines ([WCAG](../what-is-wcag/)), this is the very first rule: success criterion 1.1.1, "Non-text Content".

## The one question to ask

Here's the secret to good alt text. Don't ask, "What's in this picture?" Ask:

> **"If I couldn't show this image, what would I say instead?"**

Picture yourself reading the page to a friend over the phone. When you reach the image, what would you tell them? That's your alt text.

This is why the same photo can need different alt text on different pages. A photo of your bakery's front window might be:

- On your **contact page:** "Our shop on Main Street, with a green door and a striped awning."
- On a **blog post about your new display:** "Our window full of gingerbread houses, lit up at night."

Same photo, different job, different description.

## Examples: before and after

| Image | Weak alt text | Better alt text |
| --- | --- | --- |
| Team photo on an About page | "image" | "Our five-person team standing outside the office." |
| Product photo in a shop | "shoe.jpg" | "Brown leather ankle boot with a side zip." |
| Chart in a report | "Chart" | "Sales rose every month in 2026, from 120 in January to 310 in December." |
| Logo that links to your home page | "logo" | "Plainly Plugins home" |
| Photo of a person in a news post | "woman smiling" | "Dr. Ana Ruiz, our new head of research." |
| Button made from an icon (a magnifying glass) | "magnifying glass" | "Search" |

Notice a pattern? The better versions say what the image **means**, not just what it **looks like**. And when an image is a link or a button, describe where it goes or what it does.

## Tips for writing it well

- **Keep it short.** One sentence is usually plenty. Most good alt text is under about 125 characters.
- **Skip "image of" or "picture of".** Screen readers already announce that it's an image.
- **Put the important part first.** People can stop listening once they've got what they need.
- **Include any words in the image.** If a graphic says "50% off this weekend", your alt text should too.
- **Don't stuff in keywords.** Writing "best cheap plumber Atlanta plumber plumbing" annoys people and doesn't fool Google.
- **For charts and diagrams, give the takeaway.** Say what the chart shows in a sentence. If people need the full numbers, put them in the page text or a table too.

## When to leave alt text empty

Some images don't need a description at all, because they add nothing to the meaning. Think of:

- Background patterns and swirls
- Dividers and decorative lines
- An icon sitting right next to a text label that already says the same thing
- A stock photo that's purely there for looks

For these, the right answer is **empty alt text**. That tells screen readers to skip the image quietly, instead of reading out something pointless.

The important word is *on purpose*. Leaving the box empty because you forgot is the problem. Leaving it empty because the image is decoration is the fix.

If you're not sure, ask: "Would someone miss anything if this image vanished?" If the answer is no, it's decoration.

## Where to add alt text in WordPress

### In the block editor (Gutenberg)

1. Open your page or post and click the image once to select it.
2. Look at the settings panel on the right. If you don't see it, click the **Settings** icon (a square split in two) at the top right.
3. Find the box called **Alternative text** and type your description.
4. If the image is just decoration, tick **Mark as decorative** right under the box. Screen readers will then skip it. (Older versions of WordPress don't have this checkbox. If yours doesn't, just leave the box empty.)
5. Click **Save** or **Update**.

### In the Media Library

1. Go to **Media → Library** in the WordPress menu.
2. Click an image to open its details.
3. Fill in the **Alternative Text** box. It saves by itself.

Here's a catch that trips up a lot of people. When you add an image to a page, WordPress copies the alt text from the Media Library at that moment. If you change it in the Media Library *later*, pages that already use the image keep the old text. To update them, open each page and change the alt text on the image itself.

The upside: if you fill in alt text in the Media Library *before* you use an image, it comes along automatically every time.

### In Elementor

The Image widget uses the alt text from the Media Library. Click the image in the widget's settings to open the Media Library, fill in **Alternative Text** there, then click **Insert Media**.

### In Divi

Open the Image module's settings and look for the box for the image's alternative text. Fill it in and save.

### Featured images

Featured images use the alt text from the Media Library. Set it there, using the steps above.

## How to find images that are missing alt text

Checking every image by hand gets old fast. That's where a checker helps.

[Plainly Accessible](../../accessible/) is a free WordPress plugin that finds images with no description on your pages and tells you exactly which ones to fix. Its pre-publish check also catches undescribed images in the editor, before you click Publish, so new problems don't sneak in. And if you have a lot of images, Plainly Accessible Pro lists every image on your site with its description, so you can fill in the gaps in one place.

## The short version

- Alt text is a short description of an image, read out by screen readers.
- Ask yourself: "What would I say if I couldn't show this image?"
- Describe what the image **means** on this page, in one short sentence.
- For links and buttons, describe where they go or what they do.
- Leave it empty on purpose for pure decoration.
- In WordPress, select the image and use the **Alternative text** box on the right.

A few minutes of writing today makes your site work for a lot more people. And your images get a little boost in search while you're at it.
