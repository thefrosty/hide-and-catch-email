<?php
/**
 * Per-post settings stored in post meta.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

use WP_Post;

defined('ABSPATH') || exit;

/**
 * Defines, registers, sanitizes and reads the per-post settings.
 *
 * Meta keys are unchanged from earlier versions so existing posts keep working.
 */
final class Settings
{

    public const string META_HIDE         = '_HACE';
    public const string META_CAPABILITY   = '_HACE_Capability';
    public const string META_INTRO        = '_HACE_Content';
    public const string DEFAULT_CAPABILITY = 'activate_plugins';

    /**
     * Hook meta registration.
     */
    public function register(): void
    {
        add_action('init', $this->registerMeta(...));
    }

    /**
     * Register each field as typed, sanitized post meta.
     */
    public function registerMeta(): void
    {
        foreach ($this->storedFields() as $field) {
            register_post_meta(
                '',
                $field['key'],
                [
                    'type'              => 'string',
                    'single'            => true,
                    'show_in_rest'      => false,
                    'sanitize_callback' => fn(mixed $value): string => $this->sanitize($field, $value),
                    'auth_callback'     => static fn(mixed $allowed, mixed $meta_key, mixed $post_id): bool => current_user_can('edit_post', (int) $post_id),
                ]
            );
        }
    }

    /**
     * The settings fields shown in the post meta box.
     *
     * Each field: key, type (checkbox|select|text|textarea|html), label, description,
     * options (select only, label => value), default.
     *
     * An "html" field stores nothing: it has no key and prints its escaped `html`
     * string. Any field may set `visible`, a callable( WP_Post ): bool.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array
    {
        $fields = [
            'hide'       => [
                'key'         => self::META_HIDE,
                'type'        => 'checkbox',
                'label'       => __('Hide the entire post content behind the email form', 'hide-and-catch-email'),
                'description' => __('When ticked, the full content is replaced by the email form gate. Visitors see only the form until they submit it.', 'hide-and-catch-email'),
                'default'     => '',
            ],
            'capability' => [
                'key'         => self::META_CAPABILITY,
                'type'        => 'select',
                'label'       => __('Skip the form for', 'hide-and-catch-email'),
                'description' => __('Logged-in users with this role or higher always see the content.', 'hide-and-catch-email'),
                'options'     => $this->capabilityOptions(),
                'default'     => self::DEFAULT_CAPABILITY,
            ],
            'intro'      => [
                'key'         => self::META_INTRO,
                'type'        => 'textarea',
                'label'       => __('Text above the form', 'hide-and-catch-email'),
                'description' => __('Optional. Explain what visitors get by submitting the form.', 'hide-and-catch-email'),
                'default'     => '',
            ],
            'upgrade'    => [
                'type'    => 'html',
                'html'    => sprintf(
                    '<p class="description">%s <a href="%s" target="_blank" rel="noopener noreferrer">%s<span class="screen-reader-text"> %s</span></a></p>',
                    esc_html__('Want to hide only part of a post? Hide & Catch Email Pro adds a Hidden Content block.', 'hide-and-catch-email'),
                    esc_url('https://frosty.media/plugins/wordpress-lead-generation/'),
                    esc_html__('Get Pro', 'hide-and-catch-email'),
                    esc_html__('(opens in a new tab)', 'hide-and-catch-email')
                ),
                // Only in the block editor, and only while Pro isn't installed.
                'visible' => static fn(WP_Post $post): bool => !defined('HACE_PRO_VERSION') && use_block_editor_for_post($post),
            ],
        ];

        /**
         * Filter the settings fields.
         *
         * @param array<string, array<string, mixed>> $fields Field definitions keyed by id.
         */
        return (array) apply_filters('hace_settings_fields', $fields);
    }

    /**
     * Fields that are saved to post meta (everything except "html" fields).
     *
     * @return array<string, array<string, mixed>>
     */
    public function storedFields(): array
    {
        return array_filter($this->fields(), static fn(array $field): bool => !empty($field['key']));
    }

    /**
     * Role label => capability used to decide who skips the form.
     *
     * @return array<string, string>
     */
    public function capabilityOptions(): array
    {
        $options = [
            __('Super Admin', 'hide-and-catch-email')   => 'manage_network',
            __('Administrator', 'hide-and-catch-email') => 'activate_plugins',
            __('Editor', 'hide-and-catch-email')        => 'moderate_comments',
            __('Author', 'hide-and-catch-email')        => 'edit_published_posts',
            __('Contributor', 'hide-and-catch-email')   => 'edit_posts',
            __('Subscriber', 'hide-and-catch-email')    => 'read',
        ];

        /**
         * Filter the role => capability choices.
         *
         * @param array<string, string> $options Label => capability.
         */
        return (array) apply_filters('hace_capability_options', $options);
    }

    /**
     * Sanitize a raw value for a field.
     *
     * @param array<string, mixed> $field Field definition.
     * @param mixed                $value Raw value.
     */
    public function sanitize(array $field, mixed $value): string
    {
        $value = is_scalar($value) ? (string) $value : '';

        return match ($field['type'] ?? 'text') {
            'checkbox' => self::isTruthy($value) ? '1' : '',
            'select'   => $this->sanitizeSelect($field, $value),
            'textarea' => sanitize_textarea_field($value),
            default    => sanitize_text_field($value),
        };
    }

    /**
     * Keep select values to known options, but never discard a valid capability
     * saved by an earlier version.
     *
     * @param array<string, mixed> $field Field definition.
     * @param string               $value Raw value.
     */
    private function sanitizeSelect(array $field, string $value): string
    {
        $value   = sanitize_key($value);
        $allowed = array_map('strval', array_values((array) ($field['options'] ?? [])));

        if (in_array($value, $allowed, true)) {
            return $value;
        }

        if ($field['key'] === self::META_CAPABILITY && $value !== '') {
            return $value;
        }

        return (string) ($field['default'] ?? '');
    }

    /**
     * Raw meta value for a field id, falling back to its default.
     *
     * @param int    $post_id  Post ID.
     * @param string $field_id Field id from fields().
     */
    public function get(int $post_id, string $field_id): string
    {
        $fields = $this->fields();

        if (!isset($fields[$field_id]['key'])) {
            return '';
        }

        $value = get_post_meta($post_id, $fields[$field_id]['key'], true);

        return is_scalar($value) && (string) $value !== '' ? (string) $value : (string) ($fields[$field_id]['default'] ?? '');
    }

    /**
     * Whether the whole post content is hidden.
     *
     * @param int $post_id Post ID.
     */
    public function isHidden(int $post_id): bool
    {
        return self::isTruthy((string) get_post_meta($post_id, self::META_HIDE, true));
    }

    /**
     * Whether a checkbox-style field is on.
     *
     * @param int    $post_id  Post ID.
     * @param string $field_id Field id.
     */
    public function isEnabled(int $post_id, string $field_id): bool
    {
        return self::isTruthy($this->get($post_id, $field_id));
    }

    /**
     * Capability that lets a logged-in user skip the form.
     *
     * @param int $post_id Post ID.
     */
    public function capability(int $post_id): string
    {
        return $this->get($post_id, 'capability') ?: self::DEFAULT_CAPABILITY;
    }

    /**
     * Text shown above the form.
     *
     * @param int $post_id Post ID.
     */
    public function intro(int $post_id): string
    {
        return $this->get($post_id, 'intro');
    }

    /**
     * Earlier versions stored 'true'/'false' strings; newer ones store '1'.
     *
     * @param string $value Stored value.
     */
    public static function isTruthy(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'on', 'yes'], true);
    }
}
