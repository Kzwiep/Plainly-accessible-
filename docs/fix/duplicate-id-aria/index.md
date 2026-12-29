---
layout: default
title: "Duplicate IDs in ARIA and labels: how to fix them"
description: "When two elements share an ID, a screen reader may read the wrong label. Here's how to find the duplicate and fix it on your WordPress site."
permalink: /fix/duplicate-id-aria/
last_modified_at: 2026-12-28
---

# Two elements share the same ID

[All fix guides](../../guides/)

## Who this affects

Labels and descriptions point to elements by their ID. When two elements share an ID, screen readers may read the wrong label for a field.

## How to fix it in the block editor

1. Look at "Where it was found" to see which element is duplicated.
2. The usual cause is the same form or widget added twice to one page. Remove the duplicate if you don't need it.
3. If you need both, check the form plugin for a setting that gives each copy unique IDs.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Search widgets placed in both the header and the sidebar are a common cause.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
