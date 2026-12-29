---
layout: default
title: "Fix low color contrast text in WordPress"
description: "Light gray text on white is hard for many people to read. Here's how to find low-contrast text in WordPress and choose colors that work."
permalink: /fix/color-contrast/
last_modified_at: 2026-12-28
---

# Text is hard to read against its background

[All fix guides](../../guides/)

## Who this affects

People with low vision or color blindness struggle to read light gray text on white, or white text on a pale color. So does anyone reading on a phone in sunlight.

## How to fix it in the block editor

1. Open the page in the editor and select the block with the hard-to-read text.
2. In the settings panel, open **Styles**, then **Color**.
3. Make the text darker or the background lighter (or the reverse for light text on dark).
4. Aim for a strong difference: normal text needs a contrast ratio of at least 4.5 to 1; large text (about 24px, or 19px bold) needs 3 to 1. The editor warns you when the contrast is too low.
5. Save, then run the check again.

Not sure if your colors pass? Try them in our [free color contrast checker](../../tools/contrast-checker/). If they fail, it suggests the closest color that works.

## Page builders and other editors

If the color comes from your theme's global styles, change it once for the whole site in **Appearance > Editor > Styles > Colors**.

## Tip

Brand colors often fail. Keep your brand color for buttons and headings, and use a darker shade of it for small text.

## If it comes from your theme or a plugin

The check's **Who can fix this** box tells you where the problem lives. If it names your theme or a plugin, open **Message for the author**, select **Copy message**, and send it through the author's support forum.

## Check your fix

Go to **Accessibility** in your dashboard, pick the same page and select **Check this page**. When the problem no longer appears, it's fixed.
