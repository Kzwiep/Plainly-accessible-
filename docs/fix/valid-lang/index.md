---
layout: default
title: "Invalid lang attribute on part of a page: the fix"
description: "A wrong language code can make a screen reader mispronounce part of your page. Here's how to find it and correct it in WordPress."
permalink: /fix/valid-lang/
last_modified_at: 2026-12-28
---

# Part of the page has an invalid language code

[All fix guides](../../guides/)

## Who this affects

Screen readers may mispronounce that section.

## How to fix it in the block editor

1. Find the section using "Where it was found".
2. Correct its `lang` attribute to a standard code, such as "es" for Spanish or "fr" for French.

## Page builders and other editors

Translation plugins sometimes add these codes; check their language settings. If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Only sections in a different language from the page need their own code.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
