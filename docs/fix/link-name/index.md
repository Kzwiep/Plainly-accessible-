---
layout: default
title: "Links do not have a discernible name: how to fix"
description: "Social media icons and other picture links often have no text, so screen readers can't say where they go. Here's the fix for WordPress."
permalink: /fix/link-name/
last_modified_at: 2026-12-28
---

# Link has no readable text

[All fix guides](../../guides/)

## Who this affects

A screen reader announces "link" with nothing after it, so the visitor has no idea where it goes. This usually happens with icon-only links, such as social media icons.

## How to fix it in the block editor

1. Find the link on the page. The "Where it was found" section of the check shows its code.
2. If it's a **Social Icons** block, select each icon and fill in its **Label** in the settings panel (for example "Our Instagram page").
3. If it's an image wrapped in a link, give the image alt text that says where the link goes, such as "Home" for a logo.
4. Save the page.

## Page builders and other editors

For a custom HTML link, add an `aria-label` that describes the destination: `<a href="/cart" aria-label="Shopping cart">`.

## Tip

Avoid vague link text like "Click here" or "Read more". "Read our pricing guide" tells everyone where they're going.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
