---
layout: default
title: "Image buttons need alt text: how to fix it"
description: "When a form button is a picture, screen reader users need words to know what it does. Here's how to describe it in WordPress."
permalink: /fix/input-image-alt/
last_modified_at: 2026-12-28
---

# Image button has no text description

[All fix guides](../../guides/)

## Who this affects

Screen reader users hear "button" but not what it does, because the button is an image with no description.

## How to fix it in the block editor

1. Find the button using "Where it was found".
2. Add alt text to the image button that says what it does: `<input type="image" alt="Search" ...>`.
3. Save and check again.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Describe the action ("Subscribe"), not the picture ("Arrow").

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
