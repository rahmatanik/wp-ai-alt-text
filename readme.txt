=== AI Alt Text ===
Contributors: rahmatanik
Tags: alt text, accessibility, seo, ai, images
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later

Generate concise, accessible alt text for your images with any OpenAI-compatible vision model.

== Description ==

* Background generation on upload (WP-Cron), so uploads stay fast
* Bulk action and per-image link in the Media Library
* WP-CLI: `wp ai-alt-text generate --missing --limit=500`
* Works with OpenAI, OpenRouter, Groq, Together or a local OpenAI-compatible server
* Uses the post/product title as context and cleans phrases like "Image of…"
* Keeps your API key in wp-config.php if you prefer: `define('WPAIALT_API_KEY', '...');`

== Privacy ==

Images are sent to the API provider you configure. Review that provider's data policy before enabling.
