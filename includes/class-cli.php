<?php
namespace WPAIALT;

use WP_CLI;

/**
 * Generate alt text from the command line.
 */
final class CLI
{
    /**
     * Generate alt text for images.
     *
     * ## OPTIONS
     *
     * [--missing]
     * : Only images without alt text (default).
     *
     * [--all]
     * : Regenerate for every image.
     *
     * [--limit=<n>]
     * : Max images to process. Default 100.
     *
     * [--dry-run]
     * : List images without calling the API.
     *
     * ## EXAMPLES
     *
     *     wp ai-alt-text generate --missing --limit=500
     */
    public function generate(array $args, array $assoc): void
    {
        $all = !empty($assoc['all']);
        $query = [
            'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image',
            'fields' => 'ids', 'posts_per_page' => (int) ($assoc['limit'] ?? 100), 'orderby' => 'ID', 'order' => 'DESC',
        ];
        if (!$all) {
            $query['meta_query'] = ['relation' => 'OR',
                ['key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS'],
                ['key' => '_wp_attachment_image_alt', 'value' => ''],
            ];
        }
        $ids = get_posts($query);
        if (!$ids) {
            WP_CLI::success('Nothing to do.');
            return;
        }
        $progress = \WP_CLI\Utils\make_progress_bar('Generating alt text', count($ids));
        $ok = 0;
        foreach ($ids as $id) {
            if (!empty($assoc['dry-run'])) {
                WP_CLI::log("#$id " . get_the_title($id));
            } else {
                $r = Generator::apply((int) $id, $all);
                is_wp_error($r) ? WP_CLI::warning("#$id " . $r->get_error_message()) : $ok++;
            }
            $progress->tick();
        }
        $progress->finish();
        WP_CLI::success(sprintf('%d/%d images updated.', $ok, count($ids)));
    }
}
