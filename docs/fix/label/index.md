---
layout: default
title: "Form elements do not have associated labels: the fix"
description: "Placeholder text isn't enough. Here's how to add clear labels to your WordPress forms, so everyone knows what to type in each box."
permalink: /fix/label/
last_modified_at: 2026-12-28
---

# Form field has no label

[All fix guides](../../guides/)

## Who this affects

Screen reader users hear an empty box and don't know what to type. People using voice control can't say the field's name to select it. Placeholder text inside the box doesn't count: it disappears as soon as someone starts typing.

## How to fix it in the block editor

1. Open the form in your form plugin (for example Contact Form 7, WPForms or Gravity Forms).
2. Find the settings for the field the check flagged.
3. Turn on, or type in, a visible **Label** such as "Email address".
4. If the plugin has an option like "Hide label" or "Use placeholder as label", turn it off.
5. Save the form.

## Page builders and other editors

In Contact Form 7, put each field inside a label in the form template: `<label>Your email [email* your-email]</label>`.

## Tip

Keep labels short and specific. "Phone (optional)" is clearer than "Phone" with a hidden note.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
