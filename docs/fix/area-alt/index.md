---
layout: default
title: "Image map areas need alt text: how to fix it"
description: "When part of an image is clickable, screen reader users need to know where it goes. Here's how to describe each clickable area in WordPress."
permalink: /fix/area-alt/
last_modified_at: 2026-12-28
---

# Clickable image area has no text description

[All fix guides](../../guides/)

## Who this affects

Screen reader users can't tell where each clickable part of the image goes.

## How to fix it in the block editor

1. Find the image map using "Where it was found".
2. Add alt text to each `<area>` that says where it links, such as "Northern region office".

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Consider replacing image maps with a simple list of links, which works better on phones too.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
