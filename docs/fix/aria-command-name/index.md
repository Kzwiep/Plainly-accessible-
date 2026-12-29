---
layout: default
title: "Controls do not have an accessible name: the fix"
description: "If a clickable control has no name, screen reader and voice-control users can't tell what it does. Here's how to give it one in WordPress."
permalink: /fix/aria-command-name/
last_modified_at: 2026-12-28
---

# Clickable control has no readable name

[All fix guides](../../guides/)

## Who this affects

Screen reader and voice-control users can't tell what the control does.

## How to fix it in the block editor

1. Find the control using "Where it was found".
2. Add visible text, or an `aria-label` that says what it does.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Name the action: "Close dialog", "Next slide".

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
