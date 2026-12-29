---
layout: default
title: "Scrollable region needs keyboard access: the fix"
description: "People who use a keyboard can miss everything hidden inside a scrolling box. Here's how to make it reachable on your WordPress site."
permalink: /fix/scrollable-region-focusable/
last_modified_at: 2026-12-28
---

# Scrolling area cannot be reached by keyboard

[All fix guides](../../guides/)

## Who this affects

Keyboard users can't scroll a box that doesn't take focus, so the content hidden inside it is out of reach.

## How to fix it in the block editor

1. Find the scrolling box using "Where it was found".
2. If you set a fixed height on it, remove the height so the content isn't cut off.
3. If it must scroll, add `tabindex="0"` to the box in Custom HTML so keyboard users can focus and scroll it.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Tables and code blocks on narrow screens are common examples.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
