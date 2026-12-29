---
layout: default
title: "WordPress images not showing? How to fix them"
description: "Images not showing on your WordPress site? Use one quick test to find the cause, then follow simple steps to fix it. Help for visitors too."
permalink: /guides/images-not-showing/
no_cta: true
image:
  path: /assets/img/share/images-not-showing.png
  width: 1200
  height: 630
  alt: "WordPress images not showing? How to fix them"
last_modified_at: 2026-12-29
---

# WordPress images not showing? How to fix them

[All guides](../)

**The page is asking for a picture that it can't get.** Usually the file was deleted, moved or renamed, or the page has the wrong address for it. Sometimes the picture is fine, and something in your browser is hiding it.

You might see a small broken image icon, an empty space, or a few words where the picture should be.

What you do next depends on who you are:

- [It's happening on my own website](#if-its-your-own-website)
- [I'm trying to view someone else's website](#if-youre-visiting-a-website)

## If it's your own website

First, find out what the picture itself is doing. This one test saves a lot of guessing:

1. Open the page on a computer.
2. Right-click the broken image and choose **Open image in new tab**. The wording changes a little from browser to browser.
3. See what opens, then find it in this table.

| What you see | What it usually means | Where to start |
| --- | --- | --- |
| **"Not found" or a 404 page** | The file was deleted, moved or renamed | [Put the picture back](#put-a-missing-picture-back) |
| **"Forbidden" or a 403 page** | The file may be there, but your website won't share it | [Ask your web host](#when-to-ask-your-web-host) |
| **The picture opens just fine** | Something on the page is hiding it | [Look for what's hiding it](#find-out-whats-hiding-a-picture) |
| **An address that starts with someone else's website** | You're borrowing the picture, and they've moved or blocked it | [Use your own copy](#stop-borrowing-pictures-from-other-websites) |

If you can't right-click the picture, start with [putting it back](#put-a-missing-picture-back). It fixes a lot of missing pictures.

### Put a missing picture back

In WordPress, go to **Media** and look for the picture.

**Is it there, and does it look right?** The page just has an old address for it:

1. Open the page in your editor and click the broken picture.
2. Choose **Replace**, then open the Media Library.
3. Pick the picture, then save the page.

**Is it missing?** Upload it again from your computer, then add it to the page the same way. WordPress doesn't normally keep deleted pictures in the trash. If you don't have a copy, ask your web host whether they have a backup.

**Does it look blank or broken in the Media Library too?** The file itself is gone or damaged. Upload a fresh copy and use that one.

### Check the file name and type

If you typed the picture's address yourself, or you uploaded files without using WordPress, look closely at the name.

- **Capital letters count.** On most web hosts, `Garden.jpg` and `garden.jpg` are two different files.
- **Spaces and symbols can cause trouble.** Use plain letters, numbers and hyphens, like `red-garden-gate.jpg`.
- **The ending has to match.** A picture saved as `.png` won't open at an address that ends in `.jpg`.
- **iPhone photos may be HEIC files.** They can show in Safari and be missing in other browsers. Save the photo as a JPEG, then upload that.

### Fix pictures that vanished after you moved your site

Did the pictures disappear when you changed your web address, or when your site got its padlock and moved from `http` to `https`? Your pages may still be asking for them at the old address. Browsers can refuse to load an old `http` picture on a secure page.

1. In WordPress, go to **Settings**, then **General**.
2. Check that **WordPress Address** and **Site Address** both start with `https://`. If they don't, **don't change them yet.** A mistake here can lock you out of your site, so ask your web host to check first.
3. If both are right, open **Tools**, then **Site Health**, and see whether it mentions HTTPS.

If a lot of pictures still have the old address, your web host can change them all at once. Make a backup first.

### Fix pictures that vanished after you changed your theme

WordPress saves several sizes of each picture. A new theme may ask for a size that was never made.

The free [Regenerate Thumbnails plugin](https://wordpress.org/plugins/regenerate-thumbnails/) makes those sizes for you:

1. Install and activate it.
2. Go to **Tools**, then **Regenerate Thumbnails**.
3. Press the button to do all of your pictures.

It works from your original pictures, so it can't bring back one that has been deleted.

### Fix a featured image that doesn't show

The featured image is the main picture for a post. You set it separately from the pictures inside the post.

1. Open the post in your editor.
2. In the settings on the right, choose the **Post** tab. If you don't see any settings, press the **Settings** button near the top right.
3. Look for the featured image. If it's empty, press **Set featured image** and pick one.
4. Save the post, then look at it again.

Is it set, but still not showing? Your theme decides where featured images appear, and some themes leave them off the post itself. Look in your theme's settings, or ask its author.

### Find out what's hiding a picture

If the picture opens by itself but not on your page, something is getting in the way. Try these in order, and check the page after each one:

1. **Clear your saved pages.** If you use a caching plugin, press its button to clear or purge the cache. Then look at the page in a private window.
2. **Think about what changed last.** Plugins that shrink pictures, or wait to load them until you scroll, are common causes.
3. **Turn that plugin off.** If the pictures come back, you've found it. Look through its settings, or ask its author for help.

### Stop borrowing pictures from other websites

If you copied a picture from another website or an online document, your page may be loading it from there. When the owner moves it or blocks it, your page has a hole in it.

Check that you're allowed to use the picture. Then save your own copy, upload it in **Media**, and use that one instead.

## When to ask your web host

Get in touch with them if:

- the picture opens as "forbidden"
- every picture on your site disappeared at once
- new pictures won't upload

Here's a message you can copy:

> **The pictures on my website have stopped showing.** Here's the address of one that won't open: [paste it here]. Could you check that the file is there, that the permissions on my uploads folder are right, and that hotlink protection isn't blocking my own website?

You don't need to know what all of that means. They will.

## How to find broken images on your website

- **Look at your main pages.** Check your home page, your most popular page and your contact page, on a phone and on a computer.
- **Scroll right to the bottom.** Many pictures only load when you reach them.
- **Look at your oldest posts.** They've been through the most changes.
- **Use a private window.** Your own browser may show you a saved copy of a picture that's gone.

Do this every few months, and any time you change your theme, your web host or your web address.

## If you're visiting a website

Start with a quick test: open a different website. If its pictures show, the problem is probably with the first website. If pictures are missing everywhere, it's more likely your browser or your connection.

Then try these in order:

1. **Reload the page.** A slow connection can stop a picture halfway.
2. **Try a private window.** It starts without your saved files, and it often leaves out your add-ons too. If the pictures show there, clear your browser's saved files, which are called the cache.
3. **Pause your ad blocker for that website.** Blockers sometimes hide ordinary pictures by mistake.
4. **Check that pictures are turned on.** In Chrome on a computer, go to **Settings**, then **Privacy and security**, then **Site settings**, then **Images**.
5. **Try another browser or device.** If the pictures are missing there too, the website needs to fix them.

If it's the website's problem, send the owner a quick note with the address of the page. They may have no idea.

## Why a few words help when a picture can't load

When a picture is missing, most browsers show its **alt text** instead. That's the short description you add to a picture. It's also what screen readers read aloud to people who can't see the picture.

So if your photo of a sale poster won't load, "Spring sale, 20% off all plants until May 1" still gets the message across. Our guide to [writing alt text](../alt-text/) shows you how.

## Questions people often ask

### Why do my images show on my computer but not on my phone?

Your computer may be showing you a saved copy. Look at the page in a private window on your computer. If the picture is missing there too, the file is gone or has moved. If it only fails on your phone, check whether it's an HEIC photo, or whether your theme hides it on small screens.

### Why are my images not loading in WordPress after an update?

An update can clash with a plugin that handles pictures. Clear your cache first. Then turn off your picture plugins one at a time, and check the page after each one.

### Why does my image show as a small icon with a tear in it?

That's how some browsers say, "There should be a picture here, but I couldn't get it."

### Will the images come back on their own?

Sometimes, if the website is just slow or busy. If they're still missing tomorrow, someone needs to fix them.

## The short version

- A missing picture usually means that the file was deleted, moved or renamed.
- **Your own site?** Open the picture in a new tab to see what's wrong.
- **File gone?** Upload it again in **Media** and replace it on the page.
- **All of them gone at once?** Ask your web host.
- **Visiting someone else's site?** Reload the page, then try a private window.
- **Always add alt text**, so your message gets through even when a picture doesn't.

A missing picture and a missing page often have the same cause. If your links are broken too, see [how to fix a 404 error](../404-error/).
