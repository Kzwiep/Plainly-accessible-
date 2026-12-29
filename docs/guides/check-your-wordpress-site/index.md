---
layout: default
title: "Check your WordPress site's accessibility for free"
description: "A plain-English, 20-minute routine for finding accessibility problems on a WordPress site using free tools and a few hand checks. No overlay, no account."
permalink: /guides/check-your-wordpress-site/
image:
  path: /assets/img/share/check-your-site.png
  width: 1200
  height: 630
  alt: "Check your WordPress site for accessibility, for free"
last_modified_at: 2026-12-29
---

# How to check your WordPress site for accessibility problems, for free

[All guides](../)

Want to know if your WordPress site works for people with disabilities? Good news: you don't need to pay for an expensive audit to find out.

With one free plugin and about 20 minutes of clicking around, you can find most of the common problems yourself. Better still, you can fix most of them in the same editor you already use every day.

Let's walk through it together, one step at a time.

## First, why bother?

About one in four adults in the US has a disability. That's a lot of your visitors.

Some of them are blind and use a screen reader, which reads the page out loud. Some can't use a mouse, so they get around with the keyboard instead. Others have low vision and zoom way in, or simply can't read pale gray text.

If your site isn't built with them in mind, they can't book an appointment, buy something or get in touch with you. So they leave.

There's a legal side, too. Small business websites in the US get a steady stream of accessibility complaints. And if you sell to people in the EU, the European Accessibility Act may now apply to you. (Our guide to [ADA website rules](../ada-website-rules/) explains who has to do what, and by when.)

Here's the encouraging part: most problems on WordPress sites are small, and they tend to repeat from page to page. Think of a missing image description, a button with no name, or a form field with no label. Once you can see them, they're usually quick to fix.

## Step 1: Start with the pages that matter most

Don't try to check your whole site at once. That's overwhelming, and you don't need to.

Instead, pick the five or so pages where people actually *do* something:

- your home page
- your contact page, or any page with a form
- your most-visited page or blog post
- your shop, booking or checkout page, if you have one
- your about or services page

Fixing these first helps the most people for the least amount of work.

One handy tip: problems in your header, menu or footer usually come from your theme, so they show up on every page. Fix them once, and they're fixed everywhere.

## Step 2: Let a computer do a quick check (about 5 minutes)

An automatic checker reads the code behind your page and flags the problems a computer can reliably spot. Things like images with no text description, links with no readable text, or text that's too faint to read against its background.

You can do this right inside your WordPress dashboard with the free [Plainly Accessible plugin](https://wordpress.org/plugins/plainly-accessible/). Here's how:

1. In your dashboard, go to **Plugins → Add New**. Search for **Plainly Accessible**, then select **Install Now**, and then **Activate**.
2. Find **Accessibility** in your dashboard menu and open it.
3. Under **Page to check**, choose one of your important pages and select **Check this page**.
4. You'll get a list of problems, each explained in plain English. For every one, you'll see who it affects and step-by-step instructions for fixing it. A **Who can fix this** box tells you whether it's something you can fix in the page editor, or whether it's coming from your theme or a plugin.

The check runs on your own site. It doesn't add anything to your pages, and you don't need to sign up for an account.

Rather use an online tool? Free checkers like WAVE (wave.webaim.org) do a similar job from your browser, one page at a time. Either way is a great start. Just keep the next point in mind.

**Here's the catch:** automatic checkers can only find part of the problem. A computer can tell whether an image *has* a description, but it can't tell whether that description actually makes sense. That's where you come in.

## Step 3: Check a few things by hand (about 15 minutes)

These checks need a human. But don't worry, you don't need any special skills. Just go through each of your important pages and try the following.

### Put your mouse away

Click in your browser's address bar, then set your mouse aside. Now try getting around using only the keyboard:

- **Tab** moves you forward through the page.
- **Shift + Tab** moves you back.
- **Enter** follows a link.
- **Space** presses a button.

As you go, ask yourself:

- Can I reach every link, button, menu item and form field?
- Can I always tell where I am? You should see an outline or highlight on whatever you're currently on.
- Can I open and close menus and pop-ups without getting stuck?

Using Safari on a Mac? Turn on **Settings → Advanced → Press Tab to highlight each item on a webpage** first. Otherwise, Tab will skip right over your links.

### Read your image descriptions

Look at each image and ask: if I couldn't see this, would the description tell me what I need to know?

"Our team at the spring craft fair" is helpful. "IMG_2041" or "photo" isn't.

What about purely decorative images, like patterns or dividers? Those should have an *empty* description, so screen readers know to skip them.

### Zoom in to 200%

Press **Command +** on a Mac, or **Ctrl +** on Windows, until your browser shows 200%.

Can you still read everything without scrolling sideways? Are any words, buttons or menus cut off or overlapping?

### Listen to your page for two minutes

This one sounds intimidating, but it's easy. Every Mac, iPhone and iPad comes with a screen reader called VoiceOver, and Windows has one called Narrator.

- On a Mac, press **Command + F5** to turn VoiceOver on or off.
- On Windows, press **Ctrl + Windows key + Enter** to turn Narrator on or off.

Listen to the top of your page, then move through it. Do your headings describe what comes next? Do your links make sense on their own, or do you keep hearing "click here" and "read more" over and over?

It'll feel a little strange at first. That's actually the point: you'll notice what's confusing very quickly.

### Check your videos and forms

- Do your videos have captions? If you have audio-only content, like a podcast, is there a transcript?
- Try submitting each form with a mistake on purpose, like leaving out your email. Is the error message clear? Does it show up next to the field it's talking about?

## Step 4: Fix the biggest problems first

By now, you probably have a list. That's normal! Here's the order to tackle it in:

1. **Anything that stops someone from finishing a task.** If a visitor can't send your contact form or reach your checkout using only the keyboard, fix that before anything else.
2. **Problems that show up on every page.** These usually come from your theme or a plugin. Fix them once in your theme settings, or ask the theme's author for help.
3. **Page-by-page problems.** Things like image descriptions, link text, headings and [color contrast](../../tools/contrast-checker/). These are usually quick fixes in the block editor.

Not sure how to fix something? Our [fix guides](../) explain each common problem in plain English, with steps for the block editor and page builders like Elementor and Divi.

After you make a fix, run the check on that page again. If the problem doesn't show up anymore, it's fixed.

## A quick word about "one-click" accessibility tools

You may have seen tools that add an accessibility button or widget to your site and promise to make it compliant instantly. These are often called overlays.

The trouble is, they don't fix the actual problems in your pages. Many disabled users find they get in the way. And in 2025, the US Federal Trade Commission fined one well-known overlay company $1 million for claiming it could make any site compliant.

Fixing the real problems, a few at a time, takes a bit longer. But it's what actually works.

## Make it a habit

Accessibility isn't a one-and-done job. Every new page, image or plugin can bring new problems with it. The good news is that a simple routine keeps things under control:

- Check each new page before you publish it.
- Re-check your important pages every few months, and any time you change your theme or add a plugin.
- Keep a short list of what you fixed and when. It's handy if anyone ever asks what you've done.
- Tell visitors how to reach you if they get stuck. Our [free statement maker](../../tools/accessibility-statement-generator/) writes a short page for you.

Looking after several sites, or want to check every page at once and keep a history? [Plainly Accessible Pro](../../pricing/) adds whole-site checks, saved results and a PDF report you can share with clients.

---

*This guide gives practical, general information, not legal advice. If you've received a legal complaint about your website, please talk to a lawyer.*
