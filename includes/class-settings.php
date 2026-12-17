<?php
namespace WPAIALT;

final class Settings
{
    public const DEFAULTS = [
        'base_url' => 'https://api.openai.com/v1',
        'api_key' => '',
        'model' => 'gpt-4o-mini',
        'language' => 'English',
        'auto' => 1,
        'overwrite' => 0,
    ];

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'register']);
    }

    /** @return array<string,mixed> */
    public static function get(): array
    {
        $saved = get_option(WPAIALT_OPTION, []);
        $settings = array_merge(self::DEFAULTS, is_array($saved) ? $saved : []);
        if (defined('WPAIALT_API_KEY')) { // allow keeping the key in wp-config.php
            $settings['api_key'] = WPAIALT_API_KEY;
        }
        return $settings;
    }

    public static function menu(): void
    {
        add_options_page('AI Alt Text', 'AI Alt Text', 'manage_options', 'wp-ai-alt-text', [self::class, 'render']);
    }

    public static function register(): void
    {
        register_setting('wpaialt', WPAIALT_OPTION, ['sanitize_callback' => [self::class, 'sanitize']]);
    }

    public static function sanitize($input): array
    {
        $input = is_array($input) ? $input : [];
        $old = self::get();
        return [
            'base_url' => esc_url_raw($input['base_url'] ?? self::DEFAULTS['base_url']),
            // keep the stored key when the field is left blank
            'api_key' => ($input['api_key'] ?? '') !== '' ? sanitize_text_field($input['api_key']) : $old['api_key'],
            'model' => sanitize_text_field($input['model'] ?? self::DEFAULTS['model']),
            'language' => sanitize_text_field($input['language'] ?? 'English'),
            'auto' => empty($input['auto']) ? 0 : 1,
            'overwrite' => empty($input['overwrite']) ? 0 : 1,
        ];
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = self::get();
        $field = static fn ($k) => esc_attr(WPAIALT_OPTION . "[$k]");
        ?>
        <div class="wrap">
            <h1>AI Alt Text</h1>
            <form method="post" action="options.php">
                <?php settings_fields('wpaialt'); ?>
                <table class="form-table" role="presentation">
                    <tr><th scope="row"><label for="wpaialt-base">API base URL</label></th>
                        <td><input id="wpaialt-base" class="regular-text" name="<?php echo $field('base_url'); ?>" value="<?php echo esc_attr($s['base_url']); ?>">
                        <p class="description">Any OpenAI-compatible endpoint (OpenAI, OpenRouter, Groq, Together, a local server).</p></td></tr>
                    <tr><th scope="row"><label for="wpaialt-key">API key</label></th>
                        <td><input id="wpaialt-key" type="password" class="regular-text" name="<?php echo $field('api_key'); ?>" placeholder="<?php echo $s['api_key'] ? '•••••••• (saved)' : ''; ?>" autocomplete="off" <?php disabled(defined('WPAIALT_API_KEY')); ?>>
                        <p class="description">Or define <code>WPAIALT_API_KEY</code> in wp-config.php.</p></td></tr>
                    <tr><th scope="row"><label for="wpaialt-model">Vision model</label></th>
                        <td><input id="wpaialt-model" class="regular-text" name="<?php echo $field('model'); ?>" value="<?php echo esc_attr($s['model']); ?>"></td></tr>
                    <tr><th scope="row"><label for="wpaialt-lang">Language</label></th>
                        <td><input id="wpaialt-lang" name="<?php echo $field('language'); ?>" value="<?php echo esc_attr($s['language']); ?>"></td></tr>
                    <tr><th scope="row">Behaviour</th><td>
                        <label><input type="checkbox" name="<?php echo $field('auto'); ?>" value="1" <?php checked($s['auto']); ?>> Generate automatically for new uploads</label><br>
                        <label><input type="checkbox" name="<?php echo $field('overwrite'); ?>" value="1" <?php checked($s['overwrite']); ?>> Overwrite existing alt text</label>
                    </td></tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
