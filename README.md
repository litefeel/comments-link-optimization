# Comments Link Optimization
**Contributors:** litefeel<br>
**Tags:** comments, seo, links<br>
**Donate Link:** https://www.paypal.me/litefeel<br>
**Requires at least:** 4.7<br>
**Tested up to:** 7.1<br>
**Requires PHP:** 5.6<br>
**Stable tag:** 1.10.6<br>
**License:** GPLv2 or later<br>
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html<br>

Adds a noindex interstitial to external links in comments.

## Description

External HTTP(S) links in comment author names and comment text open an interstitial on your site. The page shows the destination and lets the visitor decide whether to continue. It does not automatically redirect.

Comment text links use the WordPress HTML Tag Processor (WordPress 6.2 and later). On older WordPress versions only comment author links are wrapped. Internal links and comment reply links are left alone.

## Installation

Install and activate the plugin from the Plugins screen in WordPress.

## Frequently Asked Questions

### Do I need to change robots.txt?

No. The interstitial includes a noindex, nofollow directive.

### What about old interstitial links?

Old unsigned links are no longer accepted. Clear any page and CDN caches after upgrading so freshly rendered comments use the new links. WordPress authentication salt changes also invalidate previously generated interstitial URLs; clear caches if you rotate those salts.

## Changelog

### 1.10.6

* Secure external comment links with signed destinations and an explicit, script-free confirmation page.
* Leave internal links intact and preserve query strings and fragments in external URLs.

### 1.10.5

* Change author to litefeel.

## Upgrade Notice

### 1.10.6

Security update. Clear page and CDN caches after upgrading.
