---
layout: default
title: "Zoom disabled on mobile: how to turn it back on"
description: "Many people pinch to zoom so they can read small text. Here's how to find what's blocking it on your WordPress site and switch zoom back on."
permalink: /fix/meta-viewport/
last_modified_at: 2026-12-28
---

# Zooming is blocked on phones

[All fix guides](../../guides/)

## Who this affects

People with low vision pinch to zoom on their phones. This setting stops them, so small text stays unreadable.

## How to fix it in the block editor

1. The setting lives in the page's code, usually added by your theme or a mobile plugin.
2. Switch off "Disable zoom" or similar options in any mobile, AMP or app plugin, then check again.
3. If it remains, report it to the theme author with the ready-to-send message.

## Page builders and other editors

Developers: remove `user-scalable=no` and `maximum-scale=1` from the viewport meta tag.

## Tip

Modern browsers handle zooming well; there's no good reason to block it.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
