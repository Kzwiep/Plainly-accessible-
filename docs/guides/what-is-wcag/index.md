---
layout: default
title: "What is WCAG? A plain-English guide for WordPress site owners"
description: "WCAG explained without the jargon: what it is, what A, AA and AAA mean, which version to follow, how it connects to the ADA and the European Accessibility Act, and what it means for your WordPress site."
permalink: /guides/what-is-wcag/
---

# What is WCAG? A plain-English guide for WordPress site owners

[All guides](../../)

If you've looked into making your website accessible, you've probably run into the letters "WCAG" again and again. Maybe alongside "AA", "2.1" or "2.2". It can sound like something only developers need to worry about.

It isn't. Once you know what WCAG is and how it's organized, it's a pretty practical checklist. Let's walk through it.

## So, what is WCAG?

WCAG stands for the **Web Content Accessibility Guidelines**. It's a set of rules for making websites usable by people with disabilities, including people who are blind, have low vision, are deaf, can't use a mouse, or have trouble with memory or concentration.

The guidelines are written by the W3C, the international group that also sets standards for things like HTML. They don't belong to any one country or company, which is why governments and courts around the world point to them.

Think of WCAG as the yardstick. When someone asks "Is this website accessible?", WCAG is usually what they're measuring against.

## The four big ideas behind it

Every rule in WCAG fits under one of four principles. They're easy to remember with the word **POUR**:

1. **Perceivable.** People can see or hear your content in some way. For example, images have a text description, and videos have captions.
2. **Operable.** People can use your site however they get around, including with only a keyboard. Nothing should trap them or rush them.
3. **Understandable.** Your content and forms make sense. Labels are clear, and error messages say what went wrong.
4. **Robust.** Your site works with the tools people rely on, like screen readers, now and as those tools change.

If you keep these four ideas in mind, most of the specific rules start to feel like common sense.

## What do A, AA and AAA mean?

Each rule in WCAG is called a **success criterion**, and each one has a level:

- **Level A** covers the basics. Without these, some people can't use your site at all. Example: every image needs a text description.
- **Level AA** builds on A and covers the most common barriers. Example: normal text needs enough contrast against its background to be readable.
- **Level AAA** is the highest bar. It's great where you can manage it, but it isn't expected for whole websites.

**Here's the part that matters: aim for Level AA.** It includes everything in Level A, and it's the level that laws, contracts and most accessibility policies ask for.

## Which version should I follow?

You'll see three version numbers floating around:

- **WCAG 2.0** came out in 2008.
- **WCAG 2.1** came out in June 2018 and added rules for mobile devices, low vision and more.
- **WCAG 2.2** became the newest official version in October 2023.

Each version builds on the last one. Content that meets WCAG 2.2 also meets 2.1 and 2.0. So if you're starting fresh, **aim for WCAG 2.2 Level AA**, and you'll cover the older versions too.

You may also hear about **WCAG 3**. It's still a draft and is a very different format. It isn't expected to become a finished standard for a few years, so there's nothing to do about it today.

## What does WCAG have to do with the law?

WCAG itself isn't a law. But laws and regulations often point to it as the technical standard. Here's the short version:

- **US state and local governments.** In 2024, the US Department of Justice adopted WCAG 2.1 Level AA as the standard for their websites and apps under the ADA. In April 2026, the deadlines were pushed back a year. Larger governments now have until April 26, 2027.
- **US businesses.** There's no specific technical standard written into the ADA rules for private businesses yet. Even so, WCAG 2.1 Level AA is the benchmark that most accessibility complaints and settlements refer to.
- **Selling to people in the EU.** The European Accessibility Act has applied to many businesses since 28 June 2025. Its technical standard is based on WCAG 2.1 Level AA.

In practice, meeting WCAG 2.1 or 2.2 Level AA is the safest target wherever you are.

## What WCAG looks like on a real WordPress site

The official guidelines can read like a legal document. Here's what some of the most common Level A and AA rules mean in everyday WordPress terms:

| Rule in plain English | Level | Where you fix it in WordPress |
| --- | --- | --- |
| Every meaningful image has a text description (alt text) | A | The image block's "Alternative text" box |
| Videos have captions | A | Your video host, or a captions file on the video block |
| Every form field has a label | A | Your form plugin's field settings |
| Everything works with only a keyboard | A | Usually your theme, menus and pop-up plugins |
| Links make sense on their own (no "click here") | A | The link text in the block editor |
| Headings are in order and describe the section | A | The heading block's level (H2, H3…) |
| Text has enough contrast against its background | AA | Your theme's colors or the block's color settings |
| You can always see where the keyboard is on the page | AA | Usually your theme's styles |
| Text can be zoomed to 200% without breaking the layout | AA | Usually your theme |
| Buttons and links are big enough to tap (new in 2.2) | AA | Usually your theme's button and menu styles |

Notice a pattern? Many fixes happen right in the block editor, and that part is fully in your hands. The rest usually come from your theme or plugins, where you can change a setting or ask the developer for a fix.

## How do I check my site against WCAG?

You don't need to read all the guidelines. A sensible routine looks like this:

1. **Run an automatic check** to catch the problems a computer can spot, like missing alt text, missing labels and low contrast. The free [Plainly Accessible plugin](https://wordpress.org/plugins/plainly-accessible/) checks your pages against WCAG 2.0, 2.1 and 2.2 at Levels A and AA, and explains each problem in plain English.
2. **Do a few checks by hand.** Computers can't judge everything, like whether an image description makes sense. Our guide on [how to check your WordPress site for accessibility problems, for free](../check-your-wordpress-site/) walks you through it in about 20 minutes.
3. **Fix the biggest problems first,** starting with anything that stops someone from finishing a task, like sending a form or checking out.

## A quick word about "WCAG compliant" claims

You may see tools that promise to make your site "WCAG compliant" with one click, usually by adding an accessibility widget. These are often called overlays. They don't change the problems in your actual pages, and in 2025 the US Federal Trade Commission fined one well-known overlay company $1 million over claims like that.

Meeting WCAG comes from fixing the real content, one problem at a time. The good news is that most of those fixes are small.

## The short version

- **WCAG** is the worldwide yardstick for website accessibility.
- **Aim for Level AA,** which includes Level A.
- **Follow WCAG 2.2 if you can.** It covers 2.1 and 2.0 too.
- **Laws often point to WCAG 2.1 Level AA,** in the US and in the EU.
- **Start with a free check,** then fix the biggest problems first.

---

*This guide gives practical, general information, not legal advice. If you've received a legal complaint about your website, please talk to a lawyer.*

*Sources: [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/), [W3C announcement of WCAG 2.2](https://www.w3.org/WAI/news/2023-10-05/wcag22rec), [US Department of Justice interim final rule, April 2026](https://www.govinfo.gov/content/pkg/FR-2026-04-20/html/2026-07663.htm).*
