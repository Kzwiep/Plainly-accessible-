---
layout: default
title: "How to check your WordPress site for accessibility problems, for free"
description: "A plain-English, 20-minute routine for finding accessibility problems on a WordPress site using free tools and a few hand checks. No overlay, no account."
permalink: /guides/check-your-wordpress-site/
---

# How to check your WordPress site for accessibility problems, for free

[All guides](../../)

You don't need an expensive audit to find out whether your WordPress site works for people with disabilities. With one free plugin and about 20 minutes of checking by hand, you can find most of the common problems yourself and fix them in the editor you already use.

This guide walks you through it in four steps.

## Why it's worth 20 minutes

About one in four adults in the US lives with a disability. Some are blind and use a screen reader that reads the page aloud. Some can't use a mouse and move around with the keyboard. Some have low vision and zoom in, or find pale grey text impossible to read.

When a site isn't built with them in mind, they can't book, buy or get in touch, so they leave. Accessibility problems are also behind a steady stream of legal complaints against small business websites in the US, and the European Accessibility Act now applies to many businesses that sell to people in the EU.

The good news: most problems on WordPress sites are small and repeat across pages. A missing image description, a button with no name, a form field with no label. Once you can see them, they're quick to fix.

## Step 1: Pick the pages that matter most

Don't try to check everything at once. Start with the five or so pages where people actually do things:

- your home page
- your contact page, or any page with a form
- your most-visited page or blog post
- your shop, booking or checkout page, if you have one
- your about or services page

Fixing these first helps the most people for the least work. Problems that come from your theme, like the header, menu or footer, usually show up on every page, so fixing them once fixes them everywhere.

## Step 2: Run an automatic check (5 minutes)

An automatic checker reads the code of your page and flags problems a computer can spot reliably, such as images with no text description, links with no readable text or text that's too faint against its background.

You can do this inside your dashboard with the free [Plainly Accessible plugin](https://wordpress.org/plugins/plainly-accessible/):

1. In your dashboard, go to **Plugins → Add New**, search for **Plainly Accessible**, then select **Install Now** and **Activate**.
2. Go to **Accessibility** in the dashboard menu.
3. Under **Page to check**, pick one of your important pages and select **Check this page**.
4. You'll see each problem with a plain-English explanation, who it affects, and step-by-step instructions for fixing it. A **Who can fix this** box tells you whether you can fix it in the page editor or whether it comes from your theme or a plugin.

The check runs on your own site. It doesn't add anything to your pages, and you don't need an account.

Prefer an online tool? Free checkers such as WAVE (wave.webaim.org) do a similar job from your browser, page by page. Any of them is a good start. Just remember the limit below.

**The important limit:** automatic checkers can only find part of all accessibility problems. A computer can tell that an image has a description, but not whether the description makes sense. That's what the next step is for.

## Step 3: Check by hand (15 minutes)

These checks need a human, and you don't need any special skills. Do them on each of your important pages.

### Use only your keyboard

Click in your browser's address bar, then put your mouse aside. Press **Tab** to move forward through the page and **Shift + Tab** to move back. Press **Enter** to follow links and **Space** to press buttons.

Ask yourself:

- Can I reach every link, button, menu item and form field?
- Can I always see where I am? There should be a visible outline or highlight on the item you're on.
- Can I open and close menus and pop-ups without getting stuck?

On a Mac using Safari, turn on **Settings → Advanced → Press Tab to highlight each item on a webpage** first, or Tab will skip links.

### Read your image descriptions

For each image, ask: if I couldn't see this, would the description tell me what I need to know? "Our team at the spring craft fair" helps. "IMG_2041" or "photo" doesn't. Decorative images, like patterns and dividers, should have an empty description so screen readers skip them.

### Zoom to 200%

Press **Command +** (Mac) or **Ctrl +** (Windows) until your browser shows 200%. Is all the text still readable without scrolling sideways? Do any words, buttons or menus get cut off or overlap?

### Listen with a screen reader for two minutes

Every Mac, iPhone and iPad has VoiceOver built in, and Windows has Narrator. On a Mac, press **Command + F5** to turn VoiceOver on and off. On Windows, press **Ctrl + Windows key + Enter** for Narrator.

Listen to the top of your page and move through it. Do headings describe what comes next? Do links make sense on their own, or do you hear "click here" and "read more" over and over? It feels strange at first, and that's the point: you'll quickly notice what's confusing.

### Check videos and forms

- Do your videos have captions? Does any audio-only content have a transcript?
- Submit each form with a mistake in it, like a missing email. Is the error message clear, and does it appear next to the field it's about?

## Step 4: Fix the biggest problems first

You'll probably end up with a list. Work through it in this order:

1. **Anything that blocks a task.** If someone can't submit your contact form or reach your checkout using the keyboard, fix that before anything else.
2. **Problems on every page.** These usually come from your theme or a plugin. Fix them once in the theme settings, or ask the theme's author.
3. **Page-by-page problems.** Image descriptions, link text, headings and colour contrast. These are usually quick fixes in the block editor.

Our [fix guides](../../) explain each common problem in plain English, with steps for the block editor and page builders like Elementor and Divi.

When you've made a fix, run the check again on that page. When the problem no longer shows up, it's fixed.

## A word about "one-click" accessibility tools

You may have seen tools that add an accessibility button or widget to your site and promise to make it compliant automatically. These are often called overlays. They don't fix the underlying problems in your pages, many disabled users find them get in the way, and in 2025 the US Federal Trade Commission fined one well-known overlay company $1 million for claiming it could make any site compliant.

Fixing the real problems, a few at a time, is slower but it's what actually works.

## Make it a habit

Accessibility isn't a one-time job. Every new page, image or plugin can add problems. A simple routine keeps it under control:

- Check each new page before you publish it.
- Re-check your important pages every few months, or after you change your theme or add a plugin.
- Keep a short list of what you fixed and when. It's useful if anyone ever asks what you've done.

If you look after several sites, or want to check every page at once and keep a history, [Plainly Accessible Pro](../../pricing/) adds whole-site checks, saved results and a PDF report you can share with clients.

---

*This guide gives practical, general information, not legal advice. If you've received a legal complaint about your website, talk to a lawyer.*
