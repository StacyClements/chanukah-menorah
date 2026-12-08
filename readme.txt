=== Chanukah Menorah ===
Tags: chanukah, hanukkah, menorah, holiday, jewish
Requires at least: 6.3
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A menorah that lights the right number of candles for each night of Chanukah.

== Description ==

Shows a menorah in a corner of the screen, as a banner across the top of the page (or both at once, each on the pages you choose), or anywhere with the [chanukah_menorah] or [chanukah_banner] shortcode. When the page loads, the shammash lights first, then each candle for tonight, newest first.

* Works out the night of Chanukah with the Hebrew calendar rules built in. No outside services.
* Uses each visitor's own clock, so the next candle appears at their evening.
* Choose "after sundown" (candles added at an evening time you set, 17:00 by default) or "by date".
* Outside the eight nights, hide it or show it unlit.
* Admin preview of every night, plus a test night that only logged-in administrators see.
* Pure SVG and CSS, about 6 KB of CSS and 3.5 KB of JavaScript, loaded only on pages that show it. No jQuery, no images, no tracking.
* Respects "reduce motion", has an accessible label, and the × hides it for the visit.

== Frequently Asked Questions ==

= When does the first candle light? =
On the evening before 25 Kislev. In 2026 that is Friday, December 4.

= Why does my site show a different night from my visitor? =
The page is first drawn with your site's time zone, then each visitor's browser updates it to their own date and time.

== Credits ==

By Stacy M. Clements, Milepost 42. Built with Claude, an AI assistant from Anthropic.

== Changelog ==

= 1.2 =
* The corner menorah and the top banner can now be shown at the same time. Each has its own on/off box and its own "Where" (every page, home page only, or pages you pick).
* On pages with both, the message appears in the banner only, so it is not shown twice.
* The × on the corner and on the banner each hide only that one for the visit.
* The page list appears only when "Only the pages I pick" is chosen.
* Existing settings carry over: whatever was showing before, and on which pages, stays the same.

= 1.1 =
* First public release.
