---
layout: default
title: "Nested interactive controls: how to fix them"
description: "When one link or button sits inside another, people may not reach the right one. Here's how to find the problem and fix it in WordPress."
permalink: /fix/nested-interactive/
last_modified_at: 2026-12-28
---

# Clickable element is inside another clickable element

[All fix guides](../../guides/)

## Who this affects

Keyboard and screen reader users may not be able to reach the inner control, or may trigger the wrong one.

## How to fix it in the block editor

1. Find the element using "Where it was found".
2. Separate the controls. For example, move a button so it sits next to a link instead of inside it.
3. Save and check again.

## Page builders and other editors

Card layouts in page builders, where a whole card is a link containing a button, often cause this. Make either the card or the button clickable, not both. If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

One action, one control.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
