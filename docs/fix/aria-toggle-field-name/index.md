---
layout: default
title: "ARIA toggle fields do not have accessible names"
description: "Screen reader users can hear the switch, but not what it turns on or off. Here's how to give it a clear label on your WordPress site."
permalink: /fix/aria-toggle-field-name/
last_modified_at: 2026-12-28
---

# On/off switch has no label

[All fix guides](../../guides/)

## Who this affects

Screen reader users hear a switch but not what it turns on or off.

## How to fix it in the block editor

1. Find the switch using "Where it was found".
2. Add a visible label next to it, or an `aria-label` such as "Email me updates".

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Name what the switch controls, not its state.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
