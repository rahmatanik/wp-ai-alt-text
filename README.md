# AI Alt Text for WordPress

[![CI](https://github.com/rahmatanik/wp-ai-alt-text/actions/workflows/ci.yml/badge.svg)](https://github.com/rahmatanik/wp-ai-alt-text/actions/workflows/ci.yml) ![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-21759B?logo=wordpress&logoColor=white) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

A lightweight WordPress plugin that writes **accessible, SEO-friendly alt text** for your images using any
**OpenAI-compatible vision model** — OpenAI, OpenRouter, Groq, Together, or a self-hosted model.

## Features

- **Automatic** — new uploads are queued with WP-Cron, so uploading stays instant
- **Bulk** — "Generate AI alt text" bulk action and a per-image link in Media → Library (list view)
- **WP-CLI** — `wp ai-alt-text generate --missing --limit=500` with a progress bar and `--dry-run`
- **Context-aware** — uses the parent post/WooCommerce product title for better descriptions
- **Clean output** — strips "Image of…", quotes and trailing periods; caps at 125 characters on a word boundary
- **Cost-aware** — sends an intermediate image size with `detail: low`
- **Safe defaults** — never overwrites hand-written alt text unless you enable it; key can live in `wp-config.php`

## Install

1. Download this repo as a ZIP → **Plugins → Add New → Upload Plugin**
2. **Settings → AI Alt Text**: set API base URL, key and a vision-capable model (e.g. `gpt-4o-mini`)
3. Upload an image — alt text appears a few seconds later

```php
// wp-config.php (optional)
define('WPAIALT_API_KEY', 'sk-...');
```

## Architecture

```
wp-ai-alt-text.php            bootstrap
includes/
  class-alt-text-sanitizer.php  pure: output cleanup (unit-tested)
  class-vision-request.php      pure: payload builder + response parser (unit-tested)
  class-generator.php           picks image size, calls API via wp_remote_post, saves meta
  class-media-integration.php   upload hook, cron job, bulk/row actions, notices (nonces + caps)
  class-settings.php            Settings API page
  class-cli.php                 WP-CLI command
```

## Tests

```bash
php tests/run.php
```

## Privacy

Images are sent to the provider you configure. Make sure that fits your site's privacy policy.

## License

GPL-2.0-or-later © Rahmat Ullah
