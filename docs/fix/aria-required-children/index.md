---
layout: default
title: "ARIA roles missing required children: the fix"
description: "Menus, tabs and lists need the right parts inside them, or screen readers get them wrong. Here's how to find and fix the problem in WordPress."
permalink: /fix/aria-required-children/
last_modified_at: 2026-12-28
---

# Menu or list control is missing required parts

[All fix guides](../../guides/)

## Who this affects

Screen readers expect certain controls (menus, tab lists, lists) to contain specific items. When they're missing, the items aren't announced correctly.

## How to fix it in the block editor

1. Find the control using "Where it was found".
2. This is almost always a theme or plugin bug in a menu, tabs or list widget. Report it with the ready-to-send message.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

If you can, swap the widget for the core Navigation, List or Details block, which are built correctly.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
