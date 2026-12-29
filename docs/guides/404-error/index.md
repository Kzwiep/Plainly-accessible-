---
layout: default
title: "What is a 404 error? How to fix 404 not found"
description: "A 404 error means the page you want isn't at that address. See what to try as a visitor, and how to find and fix 404 errors on your own website."
permalink: /guides/404-error/
no_cta: true
image:
  path: /assets/img/share/404-error.png
  width: 1200
  height: 630
  alt: "What is a 404 error, and how do you fix it?"
---

# What is a 404 error, and how do you fix it?

[All guides](../)

**The short answer: a 404 error means the website is working, but there's no page at the address you tried.** The page may have moved, been deleted, or never been there at all. Often it's just a typo.

You might see it written as "404 not found", "error 404" or "page not found". They all mean the same thing.

What you do next depends on who you are:

- [I'm trying to visit a page](#if-youre-visiting-a-website)
- [It's happening on my own website](#if-its-your-own-website)

## If you're visiting a website

You didn't break anything, and nothing is wrong with your computer. Try these in order:

1. **Reload the page.** Once in a while, that's all it takes.
2. **Check the address.** Look for a missing letter, a space, or a period stuck on the end.
3. **Shorten the address.** Delete the last part, back to the slash before it, and press Enter. You may land on a page that links to the one you want.
4. **Search the website.** Go to its home page and use the search box or the menu.
5. **Search the web.** Type the name of the page and the name of the website into your search engine. The page may have a new address.
6. **Look for a saved copy.** Paste the address into the [Wayback Machine](https://web.archive.org/), a free library of old web pages.

Still stuck? Send the website owner a quick note. They may not know the link is broken, and you'll be helping the next person too.

## If it's your own website

First, work out which problem you have. The fix is different for each one.

| What you see | What it usually means | Where to start |
| --- | --- | --- |
| **One page is missing** | It was moved, renamed or deleted | [Fix a page that moved](#fix-a-page-that-moved-or-was-deleted) |
| **A link goes to the wrong place** | There's a typo, or the other website changed | [Fix a broken link](#fix-a-broken-link) |
| **Your home page works, but every other page is missing** | WordPress has lost track of your addresses | [Fix every page at once](#fix-every-page-at-once-in-wordpress) |

### Fix every page at once in WordPress

This one looks scary, but the fix is often quick:

1. In your WordPress dashboard, go to **Settings**, then **Permalinks**.
2. Don't change anything. Scroll down and press **Save Changes**.
3. Open one of the missing pages again.

"Permalinks" is just WordPress's word for your page addresses. Saving that screen makes WordPress write its list of addresses again.

If that doesn't help, think about what changed last. A new plugin or theme can cause this. Turn off the newest plugin and try the page again. If you're still stuck, ask your web host for help, and tell them you've already saved your permalinks.

### Fix a page that moved or was deleted

**Did you delete it by accident?** Go to **Pages** or **Posts**, choose **Trash**, and press **Restore**. WordPress normally keeps things there for 30 days. Then check that it's published, because a restored page may come back as a draft.

**Does it have a new address?** Set up a [301 redirect](../301-redirect/). That's like mail forwarding for a web page: anyone who visits the old address is sent to the new one. The free [Redirection plugin](https://wordpress.org/plugins/redirection/) can do it for you:

1. Install and activate Redirection, then go to **Tools**, then **Redirection**, and follow the setup steps.
2. Under **Add redirect**, put the old address in **Source URL**.
3. Put the new address in **Target URL**.
4. Press **Add redirect**, then visit the old address to test it.

**Is it gone for good?** If another page answers the same question, send people there. If nothing replaces it, it's fine to leave the 404 in place.

Try not to send every missing page to your home page. People who wanted one thing end up somewhere else, with no idea why. [Google advises against it too](https://developers.google.com/search/docs/crawling-indexing/troubleshoot-crawling-errors).

### Fix a broken link

1. Open the page with the broken link in your WordPress editor.
2. Click the link, then press the pencil icon to edit it.
3. Type the right address, or remove the link if the page is gone.
4. Save the page, then click the link to test it.

If the link goes to someone else's website, search for the page's new address first. If you can't find it, link to another helpful page instead.

## How to find 404 errors on your website

You don't have to wait for someone to complain. Here are three free ways to look:

- **Click through your main pages.** Start with your menu, your footer and your most popular page. It takes a few minutes, and these are the links people use most.
- **Look in Google Search Console.** Open **Pages** under **Indexing**, and look for **Not found (404)**. It lists missing addresses that Google has tried to visit.
- **Use a link checker.** On WordPress, our free [Plainly Linked](../../linked/) plugin tries the links on your site and gives you one list to fix. Not on WordPress? The [W3C Link Checker](https://validator.w3.org/checklink) is free and works in your browser. Give it a page address, and it tries the links on that page.

Links break slowly, as other websites change. A quick look every few months will catch most of them.

## Do 404 errors hurt your place in Google?

Mostly, no. Google expects pages to come and go. It says that [404s for pages that no longer exist](https://developers.google.com/search/docs/crawling-indexing/troubleshoot-crawling-errors) don't harm how the rest of your site appears in search.

The missing page itself will drop out of search, though. So if it was a page people looked for, bring it back or set up a redirect.

The bigger cost is your visitors. Someone wanted to read your page, book a visit or buy something, and they hit a dead end. Fix those links first.

## Make a friendlier 404 page

You can't stop every typo, so give lost visitors a kind way back. A good 404 page:

- says in plain words that the page can't be found
- doesn't blame the visitor
- keeps your normal menu
- links to your home page and a few popular pages
- has a search box, if your site has one

Here's some wording you can copy:

> **We can't find that page.** It may have moved, or the address may have a typo. Try the menu above, or go back to our home page. If you followed a link from our site, please let us know so we can fix it.

If you use a WordPress block theme, go to **Appearance**, then **Editor**, then **Templates**, and look for **Page: 404** or **404**. With other themes, look in your theme's settings or ask its author.

## Is it a 404 or something else?

Other numbers look similar, but they mean different things.

| Error | In plain English | What to do |
| --- | --- | --- |
| **400 bad request** | The website couldn't understand what your browser sent | Check the address, then clear your cookies for that website |
| **403 forbidden** | The website won't let you see the page | Sign in if you need to, or ask the owner |
| **404 not found** | There's no page at this address | Check the address, or search for the page |
| **410 gone** | The page was removed on purpose | Look for a newer page |
| **500 server error** | The website itself has a problem | Try again later |

## Questions people often ask

### Is a 404 error my fault?

Usually not. You might have mistyped the address, but it's just as likely that the page moved or the link was wrong.

### Is a 404 error dangerous?

No. It isn't a virus, and it doesn't mean that you've been hacked. It only means that a page wasn't found.

### Why is it called 404?

Websites answer every visit with a three-digit code. Codes that start with 4 mean something was off with the request, and 404 is the one for "not found".

### Will a 404 error go away on its own?

Sometimes, if the owner is in the middle of making changes. If it's still there tomorrow, the page has probably moved or been removed.

## The short version

- A 404 means there's no page at that address.
- **Visiting?** Check the address, then search for the page.
- **Every page missing on your WordPress site?** Go to **Settings**, then **Permalinks**, and press **Save Changes**.
- **Page moved?** Set up a redirect.
- **Page gone for good?** A friendly 404 page is all you need.

While you're looking after your site, you might like our guide to [checking your WordPress site for accessibility problems](../check-your-wordpress-site/). It's free, and it takes about 20 minutes.

<aside class="article-cta" aria-label="Plainly Linked">
  <img src="{{ site.baseurl }}/assets/img/linked-icon.png" alt="" width="52" height="52">
  <div>
    <p><strong>Find your broken links in one list.</strong> Plainly Linked is a free WordPress plugin that tries your links and pictures, then tells you what's wrong and how to fix it.</p>
    <a href="https://wordpress.org/plugins/plainly-linked/">Get Plainly Linked free</a>
  </div>
</aside>
