---
layout: default
title: "accessiBe and UserWay alternative for WordPress: fix the source instead"
description: "Looking for an alternative to accessiBe, UserWay or another accessibility widget? How overlays differ from a checker like Plainly Accessible, what each costs, and what the FTC said about overlay claims."
permalink: /alternatives/accessibility-overlays/
nav: guides
---

# An alternative to accessiBe, UserWay and other overlays

[All comparisons](../)

Accessibility widgets, often called overlays, are the little round buttons in the corner of many websites. accessiBe, UserWay and AudioEye are the best-known names. They're easy to install, and many promise to make your site compliant in one step.

If you're looking for an alternative, you've probably started to wonder whether that promise holds up. This page explains the difference between an overlay and a checker like Plainly Accessible, what each costs, and when you might still want both.

*Prices checked on December 19, 2026. If anything here is out of date, [tell us](/support/) and we'll fix it.*

## The short version

- **An overlay** adds a widget on top of your site and tries to patch problems as each page loads. Your real pages stay as they were.
- **Plainly Accessible** finds the problems in your actual pages and shows you, in plain English, how to fix them at the source. Once fixed, they stay fixed, with nothing added to your public site.

## Side by side

| Feature | **Plainly Accessible** | **Typical overlay (accessiBe, UserWay)** |
|---|---|---|
| **What it does** | Checks your pages and explains each fix | Adds a visitor widget and applies automatic changes as pages load |
| **Changes to your real pages** | Yes, you fix the source, guided step by step | No, the underlying pages stay the same |
| **Added to your public site** | Nothing, unless you turn on an optional safe fix. Each one corrects a specific thing in your page code, such as a missing form label, and is the same for every visitor | A script on every page |
| **Where the work happens** | In your WordPress dashboard; checks run in your browser | Through the vendor's script, loaded from their servers |
| **Free version** | Yes, and it never stops working | A trial or a limited free widget; paid plans for the full product |
| **Price per year** | Free, or Pro from **$129** for 1 site, **$279** for 5, **$899** for up to 50 | From **$490** per site, rising with traffic |
| **Promise of compliance** | None. We tell you what automated checks can't catch | Varies by vendor; see below |

accessiBe's widget plans start at $490 a year and rise with your site's traffic. UserWay's Pro widget is $490 a year for sites with up to 100,000 page views, according to [UserWay's pricing page](https://userway.org/pricing/).

## What the FTC said about overlay claims

In April 2025, the US Federal Trade Commission approved a [final order against accessiBe](https://www.ftc.gov/news-events/news/press-releases/2025/04/ftc-approves-final-order-requiring-accessibe-pay-1-million). The FTC said the company had claimed its widget could make any website compliant with WCAG, the main web accessibility standard. The order required accessiBe to pay $1 million and bars it from claiming its automated products can make any site compliant without evidence to back it up.

That doesn't mean every overlay is useless. It does mean you should be careful with any tool, ours included, that promises compliance or lawsuit protection from software alone.

## Why fixing the source works better

Most people who rely on accessibility, such as screen reader users and keyboard users, already have their own tools set up on their own devices. What gets in their way is a missing image description, a form field with no label, or a menu that can't be opened with a keyboard. Those live in your pages, and the reliable way to remove them is to fix the pages.

That's what Plainly Accessible is built for:

- It finds common problems on any page and explains each one in plain English: what's wrong, who it affects and where to click in WordPress to fix it.
- It tells you whether each problem comes from your content, your theme or a specific plugin, and writes the message to send that plugin's author.
- It checks drafts when you click Publish, so new problems don't creep back in.
- For common theme and plugin problems you can't easily edit yourself, it offers optional safe fixes: 11 in the free plugin and 18 with Pro, such as naming icon-only social links and labelling form fields. They change the page code your server sends, so they work for every visitor and every screen reader, with no widget and no script from anyone else.
- Pro checks your whole site (or every site in a multisite network), keeps a history so you can see progress, sends a weekly summary, and makes branded PDF reports for clients.

We cover the overlay question in more depth in our guide, [Accessibility overlays: why one-click widgets don't fix your site](/guides/accessibility-overlays/).

## Can you use both?

Yes. Some people like offering visitors a text-size or contrast menu, and that's fine. Just don't let a widget take the place of fixing your pages. If you do keep one, run Plainly Accessible with the widget switched off, so you see what your site is really like underneath.

## The part no tool can do for you

Automated checks, including ours, find only part of all accessibility problems. The rest needs a person to look, which is why Plainly Accessible includes a short hand-check list with every result. It helps you find and fix issues, but it does not make a site automatically compliant with the ADA, WCAG or any other standard.

## Try it yourself

You can [try Plainly Accessible in your browser](https://wordpress.org/plugins/plainly-accessible/) with the Live Preview button on WordPress.org, with nothing to install. If it helps, [see what Pro adds](/accessible/).
