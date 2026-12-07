=== ACF Tweaks by AfzaliWP ===
Contributors: mohammadafzali
Tags: acf, advanced custom fields, elementor, repeater, loop grid
Requires at least: 6.5
Requires PHP: 8.0
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modular extensions for Advanced Custom Fields. Turn each feature on or off from the ACF Tweaks screen under the ACF menu.

== Description ==

ACF Tweaks by AfzaliWP is a home for small, focused extensions to Advanced Custom Fields. It requires Advanced Custom Fields (free or PRO) — WordPress will not let you activate it until ACF is active.

Every feature lives in its own class and is switched on or off from a single screen: **ACF → ACF Tweaks**. Disabled features are never loaded, so the plugin costs nothing for what you do not use.

**Features**

* **ACF Repeater Loop** – use ACF Repeater rows as the source of Elementor Pro Loop Grid and Loop Carousel, with dedicated dynamic tags (Text, Image, URL) for each subfield.
* **Serialized Group** – an ACF Group that stores all sub field values in a single meta row instead of one row per sub field. Same editor and template tags, two database rows instead of dozens.

Each feature checks its own requirements before it loads. If something is missing (for example Elementor Pro), the feature simply stays off and the screen tells you why.

== Installation ==

1. Install and activate Advanced Custom Fields (free or PRO).
2. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
3. Activate the plugin through the **Plugins** screen in WordPress.
4. Go to **ACF → ACF Tweaks** and switch features on or off.

== Frequently Asked Questions ==

= Is it safe to turn a feature off? =

Only if you are sure you are not using it. Anything built with a turned-off feature stops working until you turn it back on. If you are not sure whether a feature is in use on your site, leave it on.

= Where do I report a bug or suggest a feature? =

Please open an issue on the project GitHub: https://github.com/afzaliwp/acf-tweaks-by-afzaliwp

== Changelog ==

= 1.2.0 =

* Renamed to **ACF Tweaks by AfzaliWP** (previously "AfzaliWP ACF Addon"). Settings are migrated automatically on activation.

= 1.1.0 =

* New feature: Serialized Group field type (`serialized_group`) – native Group behavior with single-row storage, nested groups supported, sub fields never write their own meta rows.

= 1.0.0 =

* First release.
* ACF Repeater Loop for Elementor Pro, moved from the standalone "AfzaliWP ACF Repeater Loop" plugin.
* Feature screen under the ACF menu with per-feature switches and requirement checks.
* English (default) and Farsi (fa_IR) translations.
