=== Plainly Linked – Broken Link Checker ===
Contributors: kzwiep
Tags: broken links, link checker, 404, missing images, accessibility
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Finds broken links and missing pictures, tells you in plain English what's wrong, and helps you fix each one. No account and no link limits.

== Description ==

Plainly Linked goes through your site, tries every link and picture, and shows you the ones that need attention. Each result says what happened, what visitors see, and what to do next.

**What it checks**

* Pages, posts and other public content
* Links to other websites and to your own pages
* Pictures, including files deleted from your Media Library
* Menus, widgets, headers, footers, patterns and comments
* Links to your own pages that are in the Trash or not published yet

**Shows you exactly where**

You see the page, the block and the heading each link is under. "Open in editor" takes you to that block.

**Careful about calling a link broken**

Some websites turn link checkers away even though the link works fine for people. Those go in a separate "Couldn't confirm" list, so your "Needs fixing" list stays short. Slow websites and failed connections get a second try first.

**Fix links from the list**

* Change a link, with a suggestion when we have a good one
* Remove a link and keep its words
* Hide links you know are fine
* Undo a change for up to a day

**A weekly check, if you want it**

Turn it on and your site is checked every week. You get an email only when something new has stopped working.

**Coming from Broken Link Checker?**

Bring over the addresses you chose not to check and the links you marked as fine.

**Your results stay on your site**

There is no account, no limit on links and no outside checking service. The plugin uses one table in your own database, and deleting the plugin removes everything it stored.

= Visits to other websites =

To find out whether a link works, your site visits the addresses you have linked to. This happens when you press "Check my site", during the weekly check if you turned it on, and shortly after you add a link to a page. The website being visited can see your server's IP address and a name that says "PlainlyLinked", and the address it was asked for. Nothing else is sent, and nothing is sent to the makers of this plugin. You can turn off checking other websites in Settings.

== Installation ==

1. In your dashboard, go to Plugins, then Add New Plugin, and search for "Plainly Linked".
2. Press Install Now, then Activate.
3. Open "Links" in the menu and press "Check my site".

== Frequently Asked Questions ==

= Will it slow my site down? =

The check runs in small steps, and visitors' pages don't load anything from this plugin. If your web host is small or busy, choose "Gentle" in Settings.

= How long does a check take? =

It depends on how many different addresses you link to. You can leave the page, and the check carries on in the background.

= Why is a working link in "Couldn't confirm"? =

Some websites, including several social networks, turn link checkers away. Open the link yourself, and if it works press "It's fine, hide this".

= Does it work with page builders? =

It reads links kept in normal WordPress content. For pages built with Elementor, it checks the links in the copy WordPress keeps, and you change them in Elementor.

= Does it change my content by itself? =

No. Links change only when you press a button, and you can undo it.

= Does it work on multisite? =

Yes. Each site has its own results and settings.

== Screenshots ==

1. Every broken link, with what happened, what to do and exactly where it is.
2. Change a link right in the list, with a suggestion when there is a good one.
3. Links that are probably fine are kept apart from the broken ones.
4. Choose what to check, and get an email when something new breaks.

== Changelog ==

= 1.1.0 =
* On pages built with Elementor, links are checked but can no longer be changed from the list, because Elementor keeps its own copy of the page. Open the page in Elementor to change them.
* Added connection points for add-ons.

= 1.0.0 =
* First release.
