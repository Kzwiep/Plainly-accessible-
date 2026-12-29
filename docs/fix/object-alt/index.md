---
layout: default
title: "Object elements need alt text: how to fix it"
description: "Screen reader users can't tell what an embedded item is without a description. Here's how to add one on your WordPress site."
permalink: /fix/object-alt/
last_modified_at: 2026-12-28
---

# Embedded object has no text description

[All fix guides](../../guides/)

## Who this affects

Screen reader users can't tell what this embedded item is.

## How to fix it in the block editor

1. Find the object using "Where it was found".
2. Add a short description or `aria-label` to it, or replace it with a modern block (Video, Audio or File).

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Old `<object>` embeds are often outdated; replacing them usually helps.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
