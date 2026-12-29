---
layout: default
title: "Accessible WordPress themes for local government"
description: "Choosing a WordPress theme for a town or public service? Learn what WCAG claims mean, try a 10-minute test, and see what to ask the seller."
permalink: /guides/accessible-government-wordpress-theme/
image:
  path: /assets/img/share/government-theme.png
  width: 1200
  height: 630
  alt: "How to choose an accessible theme for a town website"
last_modified_at: 2026-12-28
---

# How to choose an accessible WordPress theme for a town or public service

[All guides](../)

People come to a town website because they need something. They want to pay a water bill, find out when the trash goes out, or see when the council meets. Some of them can't see the screen. Some can't use a mouse. They all need the same answers.

Your theme makes a big difference here. It controls the menu, the colors, the headings and the search box on every page. A good one gives you a head start. A poor one gives you the same problem on every page you have.

The tricky part is that lots of themes say they're accessible. Let's look at how to tell, and you don't need to be a developer.

## The short answer

1. **Look for a theme that names WCAG 2.1 or 2.2, Level AA.**
2. **Look for the "Accessibility Ready" label** on WordPress.org. It's a good sign, but not a guarantee.
3. **Test the demo yourself.** It takes about ten minutes.
4. **Try it on a copy of your site** before you switch.
5. **Plan time for your own pages.** No theme can fix those for you.

## Which standard does a government site need?

In the US, the rule for state and local government websites uses **WCAG 2.1, Level AA**. WCAG is a list of things that make a website work for people with disabilities. Here's [what WCAG means in plain English](../what-is-wcag/).

| Who | Deadline |
| --- | --- |
| Governments serving 50,000 people or more | April 26, 2027 |
| Governments serving fewer than 50,000 people, and special districts | April 26, 2028 |

The rule covers what visitors use on your site, even if another company built it. So "the theme came that way" won't get a town off the hook. Our guide to the [ADA website rules](../ada-website-rules/) has the details.

Outside the US, your country may have its own rule. Many of them use WCAG too.

## What theme claims really mean

Here are the words you'll see most often, and what to make of them.

| What the theme says | What it tells you |
| --- | --- |
| **WCAG 2.2 AA** | A strong claim, using the newest version. It goes further than the US rule asks. Look for details about how it was tested. |
| **WCAG 2.1 AA** | This matches the US rule for governments. Again, look for how it was tested. |
| **WCAG 2.0** | An older version, from 2008. It leaves out things that were added later, like some rules for phones. Ask if the theme has been checked against 2.1. |
| **Accessibility Ready** | A WordPress.org label for themes that aim to meet its accessibility checklist. |
| **ADA compliant** | Be careful with this one. A theme can't make your whole website meet the law, because it doesn't control what you put on your pages. |

### More about "Accessibility Ready"

This label is worth looking for. WordPress volunteers check these themes against a list, including keyboard use, headings, form labels, color contrast and link text.

WordPress also says clearly that the label **doesn't** mean a theme meets WCAG Level AA. Think of it as a solid starting point.

The checklist was updated in May 2026, and theme authors were asked to have their themes looked at again. So choose one that's been updated recently.

To find them:

1. In your WordPress dashboard, go to **Appearance**, then **Themes**.
2. Click **Add New Theme**.
3. Click **Feature Filter**.
4. Tick **Accessibility Ready**, then click **Apply Filters**.

## Test a theme in ten minutes

Open the theme's demo on a computer. Then put your mouse aside.

**1. Press the Tab key.** Does a "Skip to content" link appear? It lets people jump past the menu. Press Enter on it and see if it works.

**2. Keep pressing Tab.** Can you always see where you are? There should be a clear outline or a change of color on each link and button.

**3. Open the menu with the keyboard.** Can you get to every item, including the ones that drop down? Can you get back out again?

**4. Make it bigger.** Zoom your browser to 200%, then 400%. (Hold Ctrl, or Command on a Mac, and press the plus key.) The page should rearrange itself so you can read it without scrolling sideways. Nothing should overlap or disappear.

**5. Look at the colors.** Is any text pale or hard to read? Check it with our [free contrast checker](../../tools/contrast-checker/). Normal-size text needs a contrast of at least 4.5 to 1.

**6. Find the links in a paragraph.** Can you spot them without relying on color? An underline is best.

**7. Look for things that move.** If the home page has a slideshow that plays by itself, is there a pause button? Better still, can you turn the slideshow off?

**8. Try it on your phone.** Open the menu, and use the search box. Are the buttons easy to tap?

If a theme stumbles on the first three, move on. The menu is on every page, so your visitors would hit that problem every time.

## Then try it on a copy of your site

A demo shows a theme at its best. Your site has real pages, plugins and photos.

Ask your web host for a **staging site**. That's a private copy of your website where you can try things safely. Many hosts include one.

1. Switch the copy to the new theme.
2. Open your busiest pages, like payments, meetings and contact.
3. Do the keyboard test again.
4. Run a free check. [Plainly Accessible](../../accessible/) checks a page at a time inside WordPress, tells you what's wrong in plain English, and shows which theme or plugin caused it.

That last part helps here. If a problem comes from the theme, it's likely to be on every page. Now you know before you switch, not after.

## Two free themes to look at first

We haven't tested these ourselves, so please treat them as a place to start. Do the ten-minute test on each one.

- **[GovPress](https://wordpress.org/themes/govpress/)** is made for government websites. Its makers say it meets WCAG 2.2 AA, and that they test each release with screen readers. It has the Accessibility Ready label, and it was updated in December 2026. They also say that your own pages still need care, which is a good sign.
- **[Twenty Twenty-Five](https://wordpress.org/themes/twentytwentyfive/)** is made by the WordPress team. It has the Accessibility Ready label too. It isn't designed for towns, so you'd build the layout yourself with blocks.

## Questions to ask a theme seller

Thinking of paying for a theme? Send this first. You can copy it.

> Hello,
>
> We're choosing a WordPress theme for a public website, and it needs to work well for people with disabilities. Could you tell us:
>
> 1. Which version and level of WCAG has the theme been tested against?
> 2. Who tested it, and when?
> 3. Did you test it with a keyboard and a screen reader?
> 4. Are there any accessibility problems you know about?
> 5. If we find a problem, how quickly do you usually fix it?
>
> Thank you!

A good seller will be happy to answer. If the reply is only "yes, it's ADA compliant", ask again.

## What a theme can't do for you

Even a wonderful theme leaves some jobs to you:

- **Photos** need a short description. Our guide to [alt text](../alt-text/) shows you how.
- **PDFs**, like agendas and forms, need to be accessible too. Often, a normal web page is easier for everyone.
- **Videos** need captions.
- **Tools from other companies**, like payment pages, maps and calendars, need their own check. The US rule covers those too.
- **Your words** should be easy to follow. Here's [what reading level to aim for](../reading-level/). You can test a page with our [free reading level checker](../../tools/reading-level-checker/).

And please skip the one-click accessibility widgets. They [don't fix the problems underneath](../accessibility-overlays/).

## Do you really need a new theme?

Maybe not. Changing themes is a big job, and it can bring new problems of its own.

Check your current site first. If you find a handful of problems, it may be quicker to fix them. Our [step-by-step fix guides](../#fix-guides) cover 51 common ones. If the menu doesn't work with a keyboard, or the theme hasn't been updated in years, a new theme may well be worth it.

## Where to start today

Open your own website and press the Tab key a few times. Can you see where you are? Can you reach the menu?

That one small test will tell you a lot. If it goes well, you may already have a good theme. If it doesn't, you know what to look for in the next one.

---

*This guide gives practical, general information, not legal advice. Theme details were checked in December 2026 and can change.*

*Sources: [ADA.gov: the web rule for state and local governments](https://www.ada.gov/resources/2024-03-08-web-rule/), [WordPress: accessibility-ready requirements](https://make.wordpress.org/themes/handbook/review/accessibility/required/), [WordPress: what "accessibility-ready" means](https://developer.wordpress.org/themes/functionality/accessibility/), [WordPress: requirements updated, May 2026](https://make.wordpress.org/accessibility/2026/05/06/accessibility-ready-requirements-updated/).*
