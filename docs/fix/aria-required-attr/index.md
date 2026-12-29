---
layout: default
title: "Required ARIA attributes are missing: the fix"
description: "Some controls need to say if they're open, closed or checked. See how to find the missing setting on your WordPress site and get it fixed."
permalink: /fix/aria-required-attr/
last_modified_at: 2026-12-28
---

# Element is missing a required accessibility setting

[All fix guides](../../guides/)

## Who this affects

Some controls must report their state, such as whether a menu is open or a box is checked. Without it, screen reader users can't tell.

## How to fix it in the block editor

1. Find the element using "Where it was found".
2. The technical details name the missing attribute, such as `aria-expanded` or `aria-checked`.
3. If you built it yourself, add that attribute. Otherwise report it to its author.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Menus, accordions and toggle switches are the usual places this happens.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
