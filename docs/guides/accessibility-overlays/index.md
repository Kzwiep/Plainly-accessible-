---
layout: default
title: "Accessibility overlays: why they don't fix your site"
description: "What accessibility widgets do, why they don't make a website accessible, what people with disabilities say about them, and what to do instead."
permalink: /guides/accessibility-overlays/
image:
  path: /assets/img/share/overlays.png
  width: 1200
  height: 630
  alt: "Why one-click accessibility widgets don't fix your site"
last_modified_at: 2026-12-28
---

# Accessibility overlays: why one-click widgets don't fix your site

[All guides](../)

You've probably seen the ads. "Make your website ADA compliant in 48 hours." "One line of code. Full accessibility. Lawsuit protection included."

If you're a busy site owner, that sounds like a dream. Paste in a snippet, get a little accessibility button in the corner, and never think about it again.

We wish it worked that way. It doesn't. Let's talk about why, in plain English, and what actually helps instead.

## What is an accessibility overlay?

An overlay (sometimes called an accessibility widget or toolbar) is a piece of code you add to your website. It usually shows up as a small round button with an accessibility icon in a corner of the page.

When a visitor clicks it, they get a menu of options: make the text bigger, change the contrast, pause animations, use a dyslexia-friendly font, and so on. Many overlays also claim to fix problems automatically in the background as each page loads, often using AI.

They're popular because they're easy. You don't have to change anything on your site, and the button is a visible sign that you care about accessibility.

## So what's the problem?

There are a few, and they add up.

### 1. They don't fix the problems in your actual pages

This is the big one. An overlay sits on top of your site. Your real pages, the content and code underneath, stay exactly as they were.

So if a form field has no label, or an image has no description, or a menu can't be used with a keyboard, those problems are still there. The overlay may try to guess a fix as the page loads, but guesses go wrong. An AI can tell that a photo shows "a woman smiling," but it can't know that the photo is of your head nurse and the point is to show who'll greet patients.

### 2. People who rely on accessibility often don't need the menu

Here's something that surprises a lot of people. Most people with disabilities already have the tools they need built into their own devices.

Someone who is blind uses a screen reader they've set up just how they like it. Someone with low vision already zooms in or uses high-contrast settings on their computer. Someone who can't use a mouse already gets around with a keyboard or switch device.

What they need from your website isn't another menu. They need your site to work properly with the tools they already have.

### 3. They can make things worse

Overlays can clash with screen readers and other assistive tools, changing how a page behaves in unexpected ways.

When researchers at the University of Washington surveyed and interviewed blind and low-vision web users, as many as 42% said they had stopped using websites with overlays, most often because the site had become less accessible than before. Some people even install browser add-ons just to block overlays.

### 4. The people who know accessibility best don't recommend them

In a WebAIM survey of accessibility professionals, 72% of respondents with disabilities said overlays were "not at all" or "not very" effective. Hundreds of accessibility experts and people with disabilities have also signed a public statement, the Overlay Fact Sheet, asking site owners not to rely on them.

### 5. They don't protect you legally

This is where the ads get most misleading.

In 2025, the US Federal Trade Commission ordered accessiBe, one of the best-known overlay companies, to pay $1 million. The FTC said the company had claimed, without evidence, that its tool could make any website compliant with accessibility standards, and that some reviews were made to look independent when they weren't. Under the order, it can't make those claims again without proof.

Meanwhile, sites with overlays installed keep getting sued. One industry count found that roughly one in four website accessibility lawsuits filed in 2025 were against sites that already had an accessibility widget.

That makes sense when you think about it. The person bringing the complaint still can't use the site, because the real problems are still there.

## Is there anything good about them?

To be fair, yes, a little.

Some visitors do like having a quick way to make text bigger or turn off animations, especially people who don't know their device can do that. Those settings aren't harmful on their own.

The problem is the promise. A widget is, at best, a small convenience. It isn't accessibility, it isn't compliance, and it's not a substitute for fixing your pages.

## What should you do instead?

Here's the good news: most accessibility problems on WordPress sites are small and fixable. Here's what works:

1. **Find the real problems.** Run a free accessibility checker on your most important pages. Our guide on [how to check your WordPress site for accessibility problems, for free](../check-your-wordpress-site/) walks you through it in about 20 minutes.
2. **Fix them at the source.** Add the missing image description, give the form field a label, fix the heading order. Most of these take a minute or two in the editor you already use. Our [fix guides](../#fix-guides) show you how, step by step.
3. **Ask for help where you need it.** If a problem comes from your theme or a plugin, ask its developer to fix it. Good developers want to know.
4. **Check by hand, too.** Try your site with only the keyboard, and zoom in to 200%. No tool catches everything.
5. **Keep it up.** New pages and updates can bring new problems. Check again regularly, and fix as you go.

It's slower than one line of code, but it actually works, and every fix helps a real person use your site.

## Already have an overlay installed?

No judgment. Lots of good people bought one because the ads made it sound like the responsible thing to do.

You don't have to rip it out today. But please don't treat it as "done." Start checking and fixing your pages using the steps above. Once the real problems are fixed, you can decide whether the widget is still worth paying for. Many people find it isn't.

Thinking of moving on? Our page for people [looking for a UserWay or accessiBe alternative](../../alternatives/accessibility-overlays/) compares the prices and shows you how to switch, step by step.

And if your overlay plan includes "legal protection," read the fine print carefully, so you know exactly what it does and doesn't cover.

## How to tell a checker from an overlay

When you're shopping for an accessibility tool, here's a quick test:

| An overlay… | A checker… |
|---|---|
| Adds a widget or button to your public site | Adds nothing to your public site |
| Tries to patch problems as each page loads | Shows you the problems so you can fix them for good |
| Often promises "instant" or "automatic" compliance | Is clear that automated checks find only part of the problems |
| Usually charges a recurring fee for as long as you keep it | Is often free, or a simple yearly fee |

Plainly Accessible is a checker, on purpose. It runs in your WordPress dashboard, adds nothing to the pages your visitors see, and explains every problem in plain English so you can fix it at the source.

## The short version

- **Overlays sit on top of your site.** Your real problems stay underneath.
- **People with disabilities mostly don't need them,** and many say overlays make things worse.
- **They don't make you compliant,** and the FTC fined one well-known overlay company over claims like that.
- **Sites with overlays still get sued.**
- **What works:** find the real problems, fix them at the source, and keep checking.

Real accessibility isn't one line of code. But it's also not as hard as it sounds. One fix at a time is how every accessible website gets built.

---

*This guide gives practical, general information, not legal advice. If you've received a legal complaint about your website, please talk to a lawyer.*

*Sources: [FTC: final order requiring accessiBe to pay $1 million (April 2025)](https://www.ftc.gov/news-events/news/press-releases/2025/04/ftc-approves-final-order-requiring-accessibe-pay-1-million), [WebAIM Survey of Web Accessibility Practitioners #3](https://webaim.org/projects/practitionersurvey3/), [University of Washington CREATE: Accessibility overlays can make websites less accessible](https://create.uw.edu/accessibility-overlays-can-make-websites-less-accessible), [Overlay Fact Sheet](https://overlayfactsheet.com/), [SettlementInsight: ADA website lawsuit statistics](https://settlementinsight.com/ada-website-lawsuits).*
