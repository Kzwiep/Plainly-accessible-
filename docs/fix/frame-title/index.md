---
layout: default
title: "iframe does not have a title: how to fix it"
description: "Is it a map, a video or a booking form? Screen reader users can't tell without a title. Here's how to add one to an embed in WordPress."
permalink: /fix/frame-title/
last_modified_at: 2026-12-28
---

# Embedded content has no title

[All fix guides](../../guides/)

## Who this affects

Screen reader users hear "frame" with no idea what's inside: a map, a video, a booking form?

## How to fix it in the block editor

1. Find the embed using "Where it was found".
2. If it's a **Custom HTML** block, add a title to the iframe: `<iframe title="Map to our office" ...>`.
3. If it came from an Embed block or a plugin, check its settings for a title field.
4. Save.

## Page builders and other editors

YouTube and Vimeo embeds pasted as a link usually get a title automatically. Problems come from pasted embed codes.

## Tip

Describe the content, not the technology: "Booking calendar" rather than "Iframe".

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
