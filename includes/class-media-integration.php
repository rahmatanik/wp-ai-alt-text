<?php
namespace WPAIALT;

final class Media_Integration
{
    public const CRON_HOOK = 'wpaialt_generate';

    public static function init(): void
    {
        add_action('add_attachment', [self::class, 'on_upload']);
        add_action(self::CRON_HOOK, [self::class, 'run_job']);
        add_filter('bulk_actions-upload', [self::class, 'bulk_action']);
        add_filter('handle_bulk_actions-upload', [self::class, 'handle_bulk'], 10, 3);
        add_filter('media_row_actions', [self::class, 'row_action'], 10, 2);
        add_action('admin_post_wpaialt_one', [self::class, 'handle_one']);
        add_action('admin_notices', [self::class, 'notice']);
    }

    /** Queue generation so uploads stay fast. */
    public static function on_upload(int $id): void
    {
        if (!Settings::get()['auto'] || !wp_attachment_is_image($id)) {
            return;
        }
        wp_schedule_single_event(time() + 5, self::CRON_HOOK, [$id]);
    }

    public static function run_job(int $id): void
    {
        Generator::apply($id);
    }

    public static function bulk_action(array $actions): array
    {
        $actions['wpaialt_generate'] = __('Generate AI alt text', 'wp-ai-alt-text');
        return $actions;
    }

    public static function handle_bulk(string $redirect, string $action, array $ids): string
    {
        if ($action !== 'wpaialt_generate' || !current_user_can('upload_files')) {
            return $redirect;
        }
        $ok = 0;
        foreach (array_slice(array_map('intval', $ids), 0, 50) as $id) {
            if (!is_wp_error(Generator::apply($id, true))) {
                $ok++;
            }
        }
        return add_query_arg('wpaialt_done', $ok, $redirect);
    }

    public static function row_action(array $actions, \WP_Post $post): array
    {
        if (wp_attachment_is_image($post->ID) && current_user_can('upload_files')) {
            $url = wp_nonce_url(admin_url('admin-post.php?action=wpaialt_one&id=' . $post->ID), 'wpaialt_one_' . $post->ID);
            $actions['wpaialt'] = '<a href="' . esc_url($url) . '">' . esc_html__('Generate alt text', 'wp-ai-alt-text') . '</a>';
        }
        return $actions;
    }

    public static function handle_one(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        check_admin_referer('wpaialt_one_' . $id);
        if (!current_user_can('upload_files')) {
            wp_die('Not allowed');
        }
        $result = Generator::apply($id, true);
        wp_safe_redirect(add_query_arg('wpaialt_done', is_wp_error($result) ? 0 : 1, admin_url('upload.php?mode=list')));
        exit;
    }

    public static function notice(): void
    {
        if (isset($_GET['wpaialt_done'])) {
            $n = (int) $_GET['wpaialt_done'];
            printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', $n ? 'success' : 'error',
                esc_html(sprintf(_n('Alt text generated for %d image.', 'Alt text generated for %d images.', $n, 'wp-ai-alt-text'), $n)));
        }
    }
}
