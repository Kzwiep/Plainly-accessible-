---
layout: default
title: "Content not contained by landmarks: how to fix it"
description: "Content outside the header, main area and footer is easy for screen reader users to miss. Here's how to put it in the right place in WordPress."
permalink: /fix/region/
last_modified_at: 2026-12-28
---

# Some content sits outside the page's marked areas

[All fix guides](../../guides/)

## Who this affects

Screen reader users navigate by areas: header, main content and footer. Content outside them can be missed entirely.

## How to fix it in the block editor

1. Go to **Appearance > Editor** and open the template for this page.
2. Open the **List View** and find blocks sitting outside the Header, the main Group and the Footer.
3. Drag them into the right area, or wrap them in a Group block and set its **HTML element** (under **Advanced**) to the right type.
4. Save.

## Page builders and other editors

Cookie banners and chat widgets from plugins often cause this. Use the ready-to-send message to report it to the plugin author.

## Tip

This is a lower-priority problem. Fix the critical and serious problems first.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
