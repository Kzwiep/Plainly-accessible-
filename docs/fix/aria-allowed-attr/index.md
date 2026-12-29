---
layout: default
title: "Unsupported ARIA attributes: how to fix them"
description: "An ARIA setting on the wrong kind of element can confuse screen readers. See how to find the problem on your WordPress site and fix it."
permalink: /fix/aria-allowed-attr/
last_modified_at: 2026-12-28
---

# Element has an accessibility setting it does not support

[All fix guides](../../guides/)

## Who this affects

Accessibility settings (attributes starting with `aria-`) tell screen readers how to describe an element. Using one on the wrong kind of element confuses them.

## How to fix it in the block editor

1. Find the element using "Where it was found".
2. If you added it in a Custom HTML block, remove the unsupported `aria-` attribute shown in the technical details.
3. Save and check again.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Fewer `aria-` attributes is usually better. Plain HTML elements are already accessible.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
