---
layout: default
title: "HTML has no lang attribute: fix it in WordPress"
description: "Screen readers use your page language to choose the right voice. Here's how to set the language of your WordPress site."
permalink: /fix/html-has-lang/
last_modified_at: 2026-12-28
---

# Page language is not set

[All fix guides](../../guides/)

## Who this affects

Screen readers choose their accent and pronunciation from the page language. Without it, an English page may be read with the wrong voice, or words may be mispronounced.

## How to fix it in the block editor

1. Go to **Settings > General**.
2. Choose your language under **Site Language**.
3. Select **Save Changes**, then run the check again.

## Page builders and other editors

If the language is already set and the problem remains, your theme is missing a small piece of code in its header. Report it to the theme author with the ready-to-send message.

## Tip

Multilingual sites: your translation plugin should set the language for each translated page automatically.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
