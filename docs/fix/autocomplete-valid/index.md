---
layout: default
title: "Invalid autocomplete attribute: how to fix it"
description: "Autofill helps people with memory or movement difficulties fill in forms. Here's how to fix a wrong autofill setting in WordPress."
permalink: /fix/autocomplete-valid/
last_modified_at: 2026-12-28
---

# Form field has an invalid autofill setting

[All fix guides](../../guides/)

## Who this affects

Browsers can fill in names, emails and addresses automatically. People with memory or movement difficulties rely on this, and a wrong setting switches it off.

## How to fix it in the block editor

1. Open the form in your form plugin and find the flagged field.
2. Look for an "autocomplete" setting and choose a standard value, such as "email", "name", "tel" or "street-address".
3. If you can't find a correct value, remove the setting rather than leave a wrong one.
4. Save and check again.

## Page builders and other editors

In custom HTML, use only values from the standard list: `<input type="email" autocomplete="email">`. If it comes from your theme or a plugin, use the ready-to-send message in the check results; the fix needs a change to their code.

## Tip

Only personal-information fields need autocomplete. A "message" box doesn't.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
