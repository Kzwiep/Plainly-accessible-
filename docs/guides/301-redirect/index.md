---
layout: default
title: "What is a 301 redirect? How to set one up"
description: "A 301 redirect sends visitors from an old web address to a new one for good. See when to use one, and how to set it up in WordPress without code."
permalink: /guides/301-redirect/
no_cta: true
image:
  path: /assets/img/share/301-redirect.png
  width: 1200
  height: 630
  alt: "What is a 301 redirect, and how do you set one up?"
---

# What is a 301 redirect, and how do you set one up?

[All guides](../)

**The short answer: a 301 redirect sends people from an old web address to a new one, for good.** It works like mail forwarding when you move house. Someone goes to the old address, and they land on the new page without doing anything.

The number is a code that websites use behind the scenes. 301 means "moved permanently", so it tells browsers and search engines that the new address is the one to use from now on.

What you need next depends on why you're here:

- [I want to redirect a page on my WordPress site](#how-to-set-up-a-301-redirect-in-wordpress)
- [I saw "301 moved permanently" and don't know what it means](#what-does-301-moved-permanently-mean)
- [I set one up and it isn't working](#what-to-do-if-your-redirect-isnt-working)

## When should you use a 301 redirect?

Use one when a page has a new home and isn't coming back. For example:

- You changed a page's address, such as `/our-services/` to `/services/`.
- You deleted a page, and another page answers the same question.
- You joined two short pages into one better page.
- You moved your whole website to a new name.

You don't need one when you only change the words or pictures on a page. The address is still the same, so nothing is broken.

**If nothing replaces the old page, let it go.** Try not to send every old address to your home page. People who wanted one thing end up somewhere else, with no idea why. A friendly "page not found" message is kinder, and our [404 guide](../404-error/#make-a-friendlier-404-page) has wording you can copy.

## How to set up a 301 redirect in WordPress

### Check whether WordPress has already done it

WordPress remembers the old address when you change the address of a published **post**, and it sends visitors to the new one. It [doesn't do this for pages](https://developer.wordpress.org/reference/functions/wp_check_for_changed_slugs/), so those need your help.

Not sure? Type the old address into your browser. If you land on the right page, you're done.

### Use a free plugin

This is the easiest way, and you won't touch any code. These steps are for [Redirection](https://wordpress.org/plugins/redirection/), a popular free plugin:

1. In your WordPress dashboard, go to **Plugins** and choose to add a new one. Search for **Redirection**, then install and activate it.
2. Go to **Tools**, then **Redirection**, and follow the setup steps.
3. Find the **Add redirect** form.
4. In **Source URL**, put the old address without your website's name, such as `/old-page/`.
5. In **Target URL**, put the new address, such as `/new-page/`.
6. Press **Add redirect**.

It makes a 301 unless you choose something else.

**One thing to check first:** some SEO plugins and web hosts have a redirect tool too. If you already use one, stick with it. Two tools looking after redirects can trip over each other.

### Ask your web host

Many web hosts have a page for redirects in their control panel. If you can't find it, send them a message like this:

> Hi, please set up a permanent (301) redirect from [old address] to [new address]. Thank you!

This is also the best route if you're moving your whole website to a new name. It's a bigger job, and Google has [a step-by-step guide to moving a site](https://developers.google.com/search/docs/crawling-indexing/site-move-with-url-changes).

### If you're comfortable editing files

On Apache web servers, you can add one line to a file called `.htaccess`, with your own addresses in it:

```
Redirect 301 /old/ /new/
```

Save a copy of the file before you change it. One typo in there can take your whole website offline.

## Test it, then fix your own links

1. **Open a private window.** Browsers remember 301 redirects, so your normal window may show you an old result.
2. **Go to the old address.** You should land on the new page.
3. **Change the links on your own site.** Update your menu, buttons and posts so they go straight to the new page. The redirect is there for everyone else's links, old emails and bookmarks.

## 301, 302 and the others

They all send people somewhere else. The difference is whether the move is for good.

| Code | In plain English | When to use it |
| --- | --- | --- |
| **301** | Moved for good | A page has a new address |
| **302** | Moved for now | A page is away for a while, such as during a sale or repairs |
| **307** | Moved for now, with stricter rules for forms | Mostly used by developers |
| **308** | Moved for good, with stricter rules for forms | Mostly used by developers |

If you're choosing between 301 and 302, ask yourself: "Is the old address ever coming back?" If not, use a 301.

## What does "301 moved permanently" mean?

It means the page you asked for has a new address. It isn't an error, and you didn't do anything wrong.

Your browser normally takes you to the new page so quickly that you never see those words. If you do see them, there's usually a link to the new page underneath, so try that. If there isn't one, go to the website's home page and look for the page from there.

You might also see it in a report from a link checker. Our free [Plainly Linked](../../linked/) plugin keeps these in a list called **Moved**. It's only telling you that a link still works but takes a small detour. Change the link to the new address when you have a minute.

## What to do if your redirect isn't working

| What you see | What it usually means | What to try |
| --- | --- | --- |
| **You still get the old page** | The old page is still published, or you're seeing a saved copy | Clear your site's cache, then test in a private window |
| **"Page not found"** | There's a typo in one of the addresses | Compare both addresses letter by letter |
| **"Too many redirects"** | Two addresses keep sending people back to each other | Delete one of the two redirects |
| **You land on the wrong page** | Another redirect is getting there first | Look for an older redirect for the same address |

**Watch out for chains.** If page A goes to page B, and page B goes to page C, change the first one so A goes straight to C. It's quicker for visitors, and [Google suggests it too](https://developers.google.com/search/docs/crawling-indexing/site-move-with-url-changes).

## Do 301 redirects hurt your place in Google?

No, not when they're used well. Google treats a permanent redirect as [a sign that the new page should be the one in search results](https://developers.google.com/search/docs/crawling-indexing/301-redirects). It also says that what it knows about the old page, such as links from other websites, is [passed along](https://developers.google.com/search/help/crawling-index-faq).

It can take a while for the new address to show up, so don't worry if you still see the old one at first.

## Questions people often ask

### How long should I keep a 301 redirect?

At least a year, and longer if you can. [Google suggests a year](https://developers.google.com/search/docs/crawling-indexing/site-move-with-url-changes) so it has time to catch up. Visitors may use old links and bookmarks for much longer, so there's rarely a good reason to remove one.

### Can I undo a 301 redirect?

Yes. Delete it in the same place you made it. Some people's browsers may remember it for a while, though, so use a 302 if you think you'll change your mind.

### Can I redirect to a different website?

Yes. Put the full address of the other website in the target, starting with `https://`.

### Is a redirect the same as a broken link?

No. A broken link leaves people at a dead end. A redirect still gets them where they wanted to go.

## The short version

- A 301 redirect sends people from an old address to a new one, for good.
- **Changed a post's address?** WordPress has probably handled it. **Changed a page's address?** Set up a redirect.
- Send people to the page that best matches, not to your home page.
- Test it in a private window, then update your own links.
- Keep it for at least a year.

Has a page gone missing altogether? Our guide to [404 errors](../404-error/) shows you how to find it and fix it.

<aside class="article-cta" aria-label="Plainly Linked">
  <img src="{{ site.baseurl }}/assets/img/linked-icon.png" alt="" width="52" height="52">
  <div>
    <p><strong>See which of your links have moved.</strong> Plainly Linked is a free WordPress plugin that tries your links and pictures, then shows you which ones are broken and which have a new address.</p>
    <a href="https://wordpress.org/plugins/plainly-linked/">Get Plainly Linked free</a>
  </div>
</aside>
