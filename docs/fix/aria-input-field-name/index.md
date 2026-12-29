---
layout: default
title: "ARIA input fields do not have accessible names"
description: "Without a label, screen reader users don't know what to type in a custom field. Here's how to add a clear one on your WordPress site."
permalink: /fix/aria-input-field-name/
last_modified_at: 2026-12-28
---

# Custom input field has no label

[All fix guides](../../guides/)

## Who this affects

Screen reader users don't know what to enter in this custom field.

## How to fix it in the block editor

1. Find the field using "Where it was found".
2. Give it a visible label, or an `aria-label` that names it.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Visible labels help everyone, not only screen reader users.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
