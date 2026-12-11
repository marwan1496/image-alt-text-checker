<p align="center"><img src=".wordpress-org/banner-1544x500.png" alt="Image Alt Text Checker"></p>

# Image Alt Text Checker

[![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-21759b?logo=wordpress&logoColor=white)](https://wordpress.org) [![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white)](https://www.php.net) [![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE) [![CI](https://github.com/marwan1496/image-alt-text-checker/actions/workflows/ci.yml/badge.svg)](https://github.com/marwan1496/image-alt-text-checker/actions/workflows/ci.yml)

Find images in your media library that are missing alt text and fix them in bulk.

Scan your whole media library for images without alt text and fix them from one screen.

## Features

* Overview with total images, missing alt text, decorative images and a coverage meter
* Filter by Missing, Has alt text, Decorative or All
* Edit alt text for many images at once and save with one click
* Mark images as decorative so they stop being flagged
* Alt text status column in the Media Library list view
* Adjustable items per page
* No tracking, no external requests

## Requirements

* WordPress 6.2 or newer
* PHP 7.4 or newer

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it through the **Plugins** screen.
3. Open **Media → Alt Text Checker**.

## FAQ

**What counts as missing?**  

An image whose alt text is empty or not set, and which has not been marked decorative.

**What does decorative mean?**  

Purely visual images (dividers, backgrounds) should have an empty alt attribute so screen readers skip them. Marking an image decorative saves an empty alt text and removes it from the missing list.

**Does it change my posts?**  

It only updates the alt text stored on the media item. Images inserted earlier may keep the alt value they had when inserted; re-save the post to refresh them.

**Who can use it?**  

Users who can upload files. Each image also requires permission to edit it.

## Development

```bash
composer install
composer lint   # WordPress Coding Standards (phpcs)
composer fix    # auto-fix what can be fixed
```

The plugin follows the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/). User-facing strings are translatable with the `image-alt-text-checker` text domain.

```
image-alt-text-checker/
|-- image-alt-text-checker.php      # plugin header and bootstrap
|-- includes/       # classes
|-- assets/         # admin CSS/JS
|-- uninstall.php   # removes plugin data
`-- readme.txt      # WordPress.org listing
```

## Release

Bump the version in the plugin header, `readme.txt` (Stable tag and changelog) and the version constant, then push a tag such as `1.0.0`. The workflow in `.github/workflows/deploy-wporg.yml` publishes to WordPress.org when the `SVN_USERNAME` and `SVN_PASSWORD` repository secrets are set. Listing images live in `.wordpress-org/`.

## License

GPL-2.0-or-later. Copyright Marwan Shokry ([@marwan1496](https://github.com/marwan1496)).
