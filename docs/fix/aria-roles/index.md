---
layout: default
title: "Invalid ARIA roles: how to fix them in WordPress"
description: "A misspelled or made-up role can make screen readers describe something wrongly. See how to find it and fix it on your WordPress site."
permalink: /fix/aria-roles/
last_modified_at: 2026-12-28
---

# Element uses an invalid accessibility role

[All fix guides](../../guides/)

## Who this affects

A misspelled or made-up role makes screen readers ignore the element or describe it wrongly.

## How to fix it in the block editor

1. Find the element using "Where it was found".
2. Correct the `role` attribute to a valid one, or remove it. Plain HTML elements usually don't need a role.

## Page builders and other editors

If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

A real `<button>` is better than `<div role="button">`.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
