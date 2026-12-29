---
layout: default
title: "Document does not have a main landmark: the fix"
description: "Marking your main content lets screen reader users skip straight to it. Here's how to do that in your WordPress theme or template."
permalink: /fix/landmark-one-main/
last_modified_at: 2026-12-28
---

# Page has no main content area marked

[All fix guides](../../guides/)

## Who this affects

Screen reader users can jump straight to the "main" area of a page, skipping the menu. If it isn't marked, they have to listen through everything first.

## How to fix it in the block editor

1. Go to **Appearance > Editor** and open the template for this page.
2. Select the Group block that holds the page content.
3. In the settings panel, open **Advanced** and set **HTML element** to **main**.
4. Save.

## Page builders and other editors

Classic themes need a code change: the content should sit inside a `<main>` element. Report it to the theme author.

## Tip

Use only one main area per page.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
