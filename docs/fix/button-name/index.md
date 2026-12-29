---
layout: default
title: "Buttons do not have an accessible name: how to fix"
description: "Menu, search and close buttons that only show an icon often have no name. Here's how to add one in WordPress, so everyone knows what they do."
permalink: /fix/button-name/
last_modified_at: 2026-12-28
---

# Button has no readable name

[All fix guides](../../guides/)

## Who this affects

Screen reader and voice-control users can't tell what the button does. Menu, search and close buttons that show only an icon are the usual cause.

## How to fix it in the block editor

1. Find the button using the code in "Where it was found".
2. If it's a **Button** block, type visible text into it.
3. If it's the theme's menu or search button, it lives in the header: go to **Appearance > Editor**, open the header, select the Navigation or Search block, and look for a label or "Show icon button" setting.
4. Save.

## Page builders and other editors

For a custom button, add an `aria-label`: `<button aria-label="Open menu">`.

## Tip

If the button comes from your theme or a plugin and you can't edit it, use the ready-to-send message in the check results to report it.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
