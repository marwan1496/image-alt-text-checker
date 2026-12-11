=== Image Alt Text Checker ===
Contributors: mshokry
Tags: alt text, accessibility, images, media library, seo
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find images in your media library that are missing alt text and fix them in bulk.

== Description ==

Scan your whole media library for images without alt text and fix them from one screen.

**Features**

* Overview with total images, missing alt text, decorative images and a coverage meter
* Filter by Missing, Has alt text, Decorative or All
* Edit alt text for many images at once and save with one click
* Mark images as decorative so they stop being flagged
* Alt text status column in the Media Library list view
* Adjustable items per page
* No tracking, no external requests

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it through the **Plugins** screen.
3. Open **Media → Alt Text Checker**.

== Frequently Asked Questions ==

= What counts as missing? =

An image whose alt text is empty or not set, and which has not been marked decorative.

= What does decorative mean? =

Purely visual images (dividers, backgrounds) should have an empty alt attribute so screen readers skip them. Marking an image decorative saves an empty alt text and removes it from the missing list.

= Does it change my posts? =

It only updates the alt text stored on the media item. Images inserted earlier may keep the alt value they had when inserted; re-save the post to refresh them.

= Who can use it? =

Users who can upload files. Each image also requires permission to edit it.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
