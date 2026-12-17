<?php
namespace WPAIALT;

use WP_Error;

final class Generator
{
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /** @return string|WP_Error */
    public static function generate(int $attachmentId)
    {
        $settings = Settings::get();
        if (empty($settings['api_key'])) {
            return new WP_Error('wpaialt_no_key', __('Add an API key under Settings → AI Alt Text.', 'wp-ai-alt-text'));
        }
        $mime = get_post_mime_type($attachmentId);
        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            return new WP_Error('wpaialt_unsupported', sprintf('Unsupported type %s', $mime));
        }

        // Prefer an intermediate size to save tokens and bandwidth.
        $file = get_attached_file($attachmentId);
        $meta = wp_get_attachment_metadata($attachmentId);
        foreach (['medium_large', 'large', 'medium'] as $size) {
            if (!empty($meta['sizes'][$size]['file'])) {
                $candidate = path_join(dirname($file), $meta['sizes'][$size]['file']);
                if (is_readable($candidate)) { $file = $candidate; break; }
            }
        }
        if (!$file || !is_readable($file) || filesize($file) > 8 * MB_IN_BYTES) {
            return new WP_Error('wpaialt_file', 'Image file is missing or larger than 8 MB.');
        }

        $parent = (int) wp_get_post_parent_id($attachmentId);
        $context = $parent ? get_the_title($parent) : '';
        $payload = Vision_Request::payload(
            $settings['model'],
            Vision_Request::data_url((string) file_get_contents($file), $mime),
            $settings['language'],
            (string) $context
        );

        $response = wp_remote_post(Vision_Request::endpoint($settings['base_url']), [
            'timeout' => 45,
            'headers' => ['Authorization' => 'Bearer ' . $settings['api_key'], 'Content-Type' => 'application/json'],
            'body' => wp_json_encode($payload),
        ]);
        if (is_wp_error($response)) {
            return $response;
        }
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        if ($code >= 400) {
            return new WP_Error('wpaialt_http', sprintf('API returned HTTP %d: %s', $code, mb_substr($body, 0, 300)));
        }
        $raw = Vision_Request::parse_response($body);
        $alt = $raw ? Alt_Text_Sanitizer::clean($raw) : '';
        return $alt !== '' ? $alt : new WP_Error('wpaialt_empty', 'The model returned no alt text.');
    }

    /** Generate and save. Respects the "overwrite" setting unless $force. */
    public static function apply(int $attachmentId, bool $force = false)
    {
        $existing = (string) get_post_meta($attachmentId, '_wp_attachment_image_alt', true);
        if ($existing !== '' && !$force && empty(Settings::get()['overwrite'])) {
            return $existing;
        }
        $alt = self::generate($attachmentId);
        if (is_wp_error($alt)) {
            update_post_meta($attachmentId, '_wpaialt_error', $alt->get_error_message());
            return $alt;
        }
        update_post_meta($attachmentId, '_wp_attachment_image_alt', sanitize_text_field($alt));
        update_post_meta($attachmentId, '_wpaialt_generated', time());
        delete_post_meta($attachmentId, '_wpaialt_error');
        return $alt;
    }
}
