---
layout: default
title: "Lists are not built correctly: how to fix them"
description: "Screen readers tell people how many items are in a list, but only if it's built properly. Here's how to fix a broken list in WordPress."
permalink: /fix/list/
last_modified_at: 2026-12-28
---

# List is built incorrectly

[All fix guides](../../guides/)

## Who this affects

Screen readers announce lists ("list, 5 items") so listeners know what's coming. When a list is built wrongly, that announcement is lost or the items are read as one blur.

## How to fix it in the block editor

1. Find the list using "Where it was found".
2. If it's in your page content, replace typed dashes or bullets with the **List** block.
3. If it's in the header or footer (often the menu), go to **Appearance > Editor**, open that part, and rebuild the menu with the **Navigation** block.
4. Save.

## Page builders and other editors

If the list comes from a plugin or theme and you can't edit it, use the ready-to-send message.

## Tip

Only list items belong directly inside a list. Headings or images placed between items break it.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
