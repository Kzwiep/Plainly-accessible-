---
layout: default
title: "Invalid ARIA attribute values: how to fix them"
description: "One small typo in an ARIA setting can make screen readers say the wrong thing, or nothing at all. See how to find and fix it in WordPress."
permalink: /fix/aria-valid-attr-value/
last_modified_at: 2026-12-28
---

# Accessibility setting has an invalid value

[All fix guides](../../guides/)

## Who this affects

A misspelled or out-of-range value makes screen readers announce wrong information, or nothing at all.

## How to fix it in the block editor

1. Find the element using "Where it was found".
2. The technical details show which value is wrong. Common mistakes: `aria-expanded="yes"` instead of `"true"`, or pointing to an ID that doesn't exist.
3. Correct it in your Custom HTML, or report it to the author.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Values like true and false must be written exactly that way.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
