=== B2B AI Content Generator for WooCommerce ===
Contributors: your-wporg-username
Tags: woocommerce, ai, content generation, product description, seo
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate B2B-optimised product descriptions, excerpts, and SEO meta from your existing WooCommerce product data using AI.

== Description ==

Most AI content plugins are built for B2C stores and write like a lifestyle brand. If you run a B2B WooCommerce store — wholesale, trade, manufacturing, or enterprise — you need content that speaks to buyers who care about specs, ROI, compatibility, and integration. This plugin does that.

It pulls from your existing product data automatically (name, categories, attributes, dimensions, weight, existing content, and public custom fields) — no copy-pasting into a prompt box. Open a product, click Generate, review, and apply.

= Features =

* Generates full product description, short excerpt, and SEO meta (title + description)
* Pulls from product name, type, SKU, categories, tags, attributes, dimensions, weight, existing content, and public custom fields (ACF-friendly)
* Four B2B tones: Professional, Technical, Consultative, Formal
* Optional buyer persona field to tailor output to your specific audience
* Supports OpenAI (GPT-4o), Anthropic (Claude), Google (Gemini), and OpenRouter (any model)
* API keys encrypted at rest — never exposed to the browser
* Applies generated content directly to WooCommerce product fields, including Yoast SEO and RankMath

= Requirements =

* WordPress 6.0+
* WooCommerce 7.0+
* PHP 7.4+
* An API key from one of the supported providers

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/b2b-content-generator` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to WooCommerce → AI Content Gen to configure your API key and defaults.
4. Open any product — the B2B AI Content Generator metabox appears in the sidebar.

== Frequently Asked Questions ==

= Which AI providers are supported? =

OpenAI (GPT-4o), Anthropic (Claude), Google (Gemini), and OpenRouter (which gives access to most other model providers).

= Are my API keys stored securely? =

Yes. Keys are encrypted before being saved to the database and are never sent to the browser or logged.

= Does this plugin send my data to third parties? =

Only the product data needed to generate content is sent to the AI provider you configure. No data is sent anywhere else.

== Screenshots ==

1. Settings page — configure your AI provider and content defaults.
2. Product edit screen — the Generate B2B Content metabox.

== Changelog ==

= 1.1.0 =
* Security: restrict AI JSON responses to an explicit field allow-list, close a stored-XSS path via unexpected response keys, harden API key transport and file access.
* Full WordPress Coding Standards (WPCS) compliance pass, with PHPDoc added throughout.
* Fixed text domain mismatch and localized remaining hardcoded JavaScript strings.
* Added WordPress 7.1 compatibility headers (`Tested up to`, `Requires Plugins`).

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.0 =
Recommended update: includes a security fix for AI response rendering plus WordPress 7.1 compatibility.
