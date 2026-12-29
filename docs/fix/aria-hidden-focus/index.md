---
layout: default
title: "aria-hidden elements with focusable content: fix it"
description: "Hidden menus, sliders and pop-ups can trap people who use a keyboard. See how to find the hidden link or button and fix it in WordPress."
permalink: /fix/aria-hidden-focus/
last_modified_at: 2026-12-28
---

# Hidden element can still be reached with the keyboard

[All fix guides](../../guides/)

## Who this affects

Keyboard and screen reader users land on a link or button they can't see or hear, and lose their place on the page. Hidden menus, sliders and pop-ups are the usual cause.

## How to fix it in the block editor

1. Look at "Where it was found" to see which part of the page it is.
2. If it's a menu, slider or pop-up from a plugin or your theme, use the ready-to-send message to report it. This needs a code fix.
3. If you added the hidden content yourself with custom HTML, either show it to everyone, or add `tabindex="-1"` to every link and button inside it.

## Page builders and other editors

Try switching off the slider or pop-up plugin and checking again, to confirm which one causes it.

## Tip

Don't hide content only from screen readers if sighted users can see and use it.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
