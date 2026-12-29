---
layout: default
title: "Graphic with role img needs alt text: the fix"
description: "If a graphic has no description, screen reader users miss what it shows. Here's how to find it and add one on your WordPress site."
permalink: /fix/role-img-alt/
last_modified_at: 2026-12-28
---

# Graphic has no text description

[All fix guides](../../guides/)

## Who this affects

Screen reader users can't tell what this graphic shows. It's marked as an image in the code but has no description.

## How to fix it in the block editor

1. Find the graphic using "Where it was found".
2. If you added it with a Custom HTML block, add an `aria-label` that describes it, such as `aria-label="5-star rating"`.
3. If it's purely decorative, replace its `role="img"` with `aria-hidden="true"` so screen readers skip it.
4. Save and check again.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Describe what the graphic tells the visitor, not what it looks like.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
