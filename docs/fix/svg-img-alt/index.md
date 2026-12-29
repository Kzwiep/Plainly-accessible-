---
layout: default
title: "SVG icons need alt text: how to fix it"
description: "When an icon carries meaning, screen reader users need words for it too. Here's how to describe icons and SVG graphics in WordPress."
permalink: /fix/svg-img-alt/
last_modified_at: 2026-12-28
---

# Icon or SVG graphic has no text description

[All fix guides](../../guides/)

## Who this affects

Screen reader users can't tell what the icon means. This matters most when the icon is the only way information is shown.

## How to fix it in the block editor

1. Find the icon using "Where it was found".
2. If the icon sits next to text that says the same thing (a phone icon beside a phone number), hide it from screen readers with `aria-hidden="true"`.
3. If the icon carries meaning on its own, add a `<title>` inside the SVG, or an `aria-label` on it.
4. Save and check again.

## Page builders and other editors

Icon plugins and page builders often have an "accessible label" or "aria-label" field for each icon. If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

When in doubt, add visible text next to the icon. Text helps everyone.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
