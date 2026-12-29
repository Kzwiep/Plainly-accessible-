---
layout: default
title: "What is WCAG? A plain-English guide"
description: "WCAG without the jargon: what A, AA and AAA mean, which version to follow, how it fits with the ADA, and what it means for your WordPress site."
permalink: /guides/what-is-wcag/
image:
  path: /assets/img/share/what-is-wcag.png
  width: 1200
  height: 630
  alt: "What is WCAG? A plain-English guide"
last_modified_at: 2026-12-28
---

# What is WCAG? A plain-English guide for WordPress site owners

[All guides](../)

If you've spent any time reading about website accessibility, you've bumped into "WCAG". Usually with friends like "AA", "2.1" or "2.2" tagging along. And it's easy to think, "That sounds like something for developers," and quietly close the tab.

Stay with me for a few minutes. WCAG is a lot friendlier than it looks, and once you get the basic idea, you'll know exactly what people mean when they ask whether your site is "accessible".

## First things first: what is it?

WCAG stands for the **Web Content Accessibility Guidelines**. (Most people say it "wuh-kag".)

In plain terms, it's a list of rules for making websites work for people with disabilities. That includes people who are blind or have low vision, people who are deaf, people who can't use a mouse, and people who find it hard to concentrate or remember things.

The rules are written by the W3C, the international group that also looks after web standards like HTML. No single country or company owns them, which is why governments and courts all over the world point to them.

So when someone asks, "Is your website accessible?", WCAG is usually the yardstick they're holding up.

## The four big ideas (this is the easy part)

Every single rule in WCAG falls under one of four ideas. They spell **POUR**, which makes them handy to remember:

1. **Perceivable.** Can people take in your content, whether they see it, hear it or use a screen reader? Think image descriptions and video captions.
2. **Operable.** Can people actually use your site, including with just a keyboard? Nothing should trap them or rush them.
3. **Understandable.** Does it make sense? Clear labels, clear instructions, and error messages that say what went wrong.
4. **Robust.** Does it work with the tools people rely on, like screen readers, today and down the road?

Honestly, if you keep these four questions in the back of your mind, most of the individual rules start to feel like common sense.

## A, AA, AAA: what's with all the letters?

Each rule in WCAG has a level, a bit like difficulty settings:

- **Level A** is the must-have stuff. Miss these, and some people can't use your site at all. Example: every image needs a text description.
- **Level AA** covers the most common barriers. Example: your text needs enough contrast against its background so people can actually read it. You can test yours with our [free contrast checker](../../tools/contrast-checker/).
- **Level AAA** is the gold standard. Lovely where you can manage it, but nobody expects a whole website to hit it.

Here's the one thing to take away: **aim for Level AA.** It includes everything in Level A, and it's what laws, contracts and accessibility policies almost always ask for.

## 2.0, 2.1, 2.2… which one do I need?

Good news: you don't have to pick a side. Each version simply builds on the one before:

- **WCAG 2.0** arrived in 2008.
- **WCAG 2.1** came along in June 2018, adding rules for phones, low vision and more.
- **WCAG 2.2** is the newest, from October 2023.

If your site meets WCAG 2.2, it also meets 2.1 and 2.0. So if you're starting now, **go for WCAG 2.2 Level AA** and you've got the older versions covered too.

You might also hear whispers about **WCAG 3**. It's still a draft, it looks quite different, and it's not expected to be finished for a few years. You can safely ignore it for now.

## Okay, but is this a legal thing?

Sort of. WCAG itself isn't a law. But a lot of laws and rules point to it as "here's how you tell if a website is accessible". Here's the quick tour:

- **US state and local governments.** In 2024, the US Department of Justice made WCAG 2.1 Level AA the standard for their websites and apps under the ADA. In April 2026, the deadlines were pushed back a year. Larger governments now have until April 26, 2027.
- **US businesses.** There isn't a specific technical standard written into the ADA rules for private businesses yet. But when accessibility complaints and settlements come up, WCAG 2.1 Level AA is the benchmark they usually point to.
- **Selling to people in the EU?** The European Accessibility Act has covered many businesses since 28 June 2025, and its technical standard is based on WCAG 2.1 Level AA.

Long story short: meeting WCAG 2.1 or 2.2 Level AA is your safest bet, wherever you are. For the full picture on US deadlines, see our guide to [ADA website rules and what changed in 2026](../ada-website-rules/).

## What does this look like on my WordPress site?

The official guidelines read a bit like a legal contract. So here's what some of the most common Level A and AA rules mean in everyday WordPress terms:

| In plain English | Level | Where you'd fix it |
| --- | --- | --- |
| Every meaningful image has a text description (alt text) | A | The "Alternative text" box on the image block |
| Videos have captions | A | Your video host, or a captions file on the video block |
| Every form field has a label | A | Your form plugin's field settings |
| Everything works with just a keyboard | A | Usually your theme, menus and pop-up plugins |
| Links make sense on their own (no "click here") | A | The link text in the block editor |
| Headings are in order and describe their section | A | The heading block's level (H2, H3…) |
| Text stands out clearly from its background | AA | Your theme's colors or the block's color settings |
| You can always see where you are when using the keyboard | AA | Usually your theme's styles |
| Text can be zoomed to 200% without the page falling apart | AA | Usually your theme |
| Buttons and links are big enough to tap (new in 2.2) | AA | Usually your theme's button and menu styles |

See the pattern? A lot of these fixes happen right in the block editor, which means they're completely in your hands. The rest usually come from your theme or a plugin, where you can change a setting or ask the developer to fix it.

## How do I check my own site?

Nobody expects you to read the whole guideline document (truly, nobody reads it for fun). Here's a much friendlier routine:

1. **Let a free tool do the first pass.** It catches the things a computer can spot, like missing alt text, missing form labels and low contrast. The free [Plainly Accessible plugin](https://wordpress.org/plugins/plainly-accessible/) checks your pages against WCAG 2.0, 2.1 and 2.2 at Levels A and AA, and explains each problem in plain English.
2. **Do a few quick checks yourself.** A computer can't tell whether an image description actually makes sense, for example. Our guide on [how to check your WordPress site for accessibility problems, for free](../check-your-wordpress-site/) walks you through it in about 20 minutes.
3. **Fix the biggest problems first.** Start with anything that stops someone from finishing a task, like sending a contact form or checking out.

## A quick heads-up about "instant compliance"

You might come across tools promising to make your site "WCAG compliant" in one click, usually by adding an accessibility button or widget. These are often called overlays.

The catch? They don't fix the actual problems in your pages. And in 2025, the US Federal Trade Commission fined one well-known overlay company $1 million over claims like that.

Real accessibility comes from fixing the real content, a little at a time. (More on this in our guide to [accessibility overlays](../accessibility-overlays/).) The nice thing is that most of those fixes are small.

## The short version

- **WCAG** is the worldwide yardstick for website accessibility.
- **Aim for Level AA,** which includes everything in Level A.
- **Go for WCAG 2.2 if you can.** It covers 2.1 and 2.0 too.
- **Laws usually point to WCAG 2.1 Level AA,** in the US and the EU.
- **Start with a free check,** then tackle the biggest problems first.

You've got this.

---

*This guide gives practical, general information, not legal advice. If you've received a legal complaint about your website, please talk to a lawyer.*

*Sources: [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/), [W3C announcement of WCAG 2.2](https://www.w3.org/WAI/news/2023-10-05/wcag22rec), [US Department of Justice interim final rule, April 2026](https://www.govinfo.gov/content/pkg/FR-2026-04-20/html/2026-07663.htm).*
