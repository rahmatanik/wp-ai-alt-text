<?php
/**
 * Plugin Name:       AI Alt Text
 * Description:       Generates concise, accessible alt text for images using any OpenAI-compatible vision model. Runs in the background on upload, in bulk from the Media Library, or via WP-CLI.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Rahmat Ullah
 * Author URI:        https://rahmatanik.com
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-ai-alt-text
 */

defined('ABSPATH') || exit;

define('WPAIALT_VERSION', '1.0.0');
define('WPAIALT_OPTION', 'wpaialt_settings');

require_once __DIR__ . '/includes/class-alt-text-sanitizer.php';
require_once __DIR__ . '/includes/class-vision-request.php';
require_once __DIR__ . '/includes/class-generator.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-media-integration.php';

add_action('plugins_loaded', static function () {
    WPAIALT\Settings::init();
    WPAIALT\Media_Integration::init();
    if (defined('WP_CLI') && WP_CLI) {
        require_once __DIR__ . '/includes/class-cli.php';
        WP_CLI::add_command('ai-alt-text', WPAIALT\CLI::class);
    }
});
