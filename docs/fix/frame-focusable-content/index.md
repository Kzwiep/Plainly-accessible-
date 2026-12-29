---
layout: default
title: "Embed can't be reached by keyboard: how to fix it"
description: "Can everyone use the map, form or video on your page? See how to fix embedded content that keyboard users can't reach in WordPress."
permalink: /fix/frame-focusable-content/
last_modified_at: 2026-12-28
---

# Embedded content cannot be reached by keyboard

[All fix guides](../../guides/)

## Who this affects

Keyboard users can't use links or buttons inside this embedded map, form or video.

## How to fix it in the block editor

1. Find the embed using "Where it was found".
2. If you pasted the embed code, remove `tabindex="-1"` from the iframe.
3. If it comes from a plugin, report it, or replace the embed with one that works by keyboard.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Try the embed yourself with only the Tab key.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
