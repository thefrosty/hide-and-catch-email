<?php
/**
 * Per-post settings meta box.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail\Admin;

use HideAndCatchEmail\Plugin;
use WP_Post;

defined('ABSPATH') || exit;

/**
 * Renders and saves the fields from Settings::fields(). Works in both the
 * block editor and the classic editor.
 */
final class MetaBox
{

    public const string ID     = 'hide-and-catch-email';
    public const string NONCE  = 'hace_save_settings';
    public const string FIELD  = 'hace_settings';

    /**
     * @param Plugin $plugin Plugin instance.
     */
    public function __construct(private readonly Plugin $plugin)
    {
    }

    /**
     * Hook in.
     */
    public function register(): void
    {
        add_action('add_meta_boxes', $this->add(...), 10, 2);
        add_action('save_post', $this->save(...), 10, 2);
    }

    /**
     * Add the box to every public post type.
     *
     * @param string $post_type Post type.
     */
    public function add(string $post_type): void
    {
        if (!is_post_type_viewable($post_type) || $post_type === 'attachment') {
            return;
        }

        add_meta_box(
            self::ID,
            __('Hide & Catch Email', 'hide-and-catch-email'),
            $this->render(...),
            $post_type,
            'side'
        );
    }

    /**
     * Render the box.
     *
     * @param WP_Post $post Post.
     */
    public function render(WP_Post $post): void
    {
        wp_nonce_field(self::NONCE, '_hace_nonce');

        foreach ($this->plugin->settings->fields() as $id => $field) {
            if (isset($field['visible']) && is_callable($field['visible']) && !$field['visible']($post)) {
                continue;
            }

            $this->renderField((string) $id, $field, $this->plugin->settings->get($post->ID, (string) $id));
        }

        /**
         * Fires after the settings fields, inside the meta box.
         *
         * @param WP_Post $post Post being edited.
         */
        do_action('hace_meta_box_after_fields', $post);
    }

    /**
     * Render one field.
     *
     * @param string               $id    Field id.
     * @param array<string, mixed> $field Definition.
     * @param string               $value Current value.
     */
    private function renderField(string $id, array $field, string $value): void
    {
        $input_id = 'hace-field-' . $id;
        $name     = self::FIELD . '[' . $id . ']';

        printf('<div class="hace-setting hace-setting--%s" style="margin-block:0 1em">', esc_attr($id));

        switch ($field['type']) {
            case 'html':
                echo wp_kses_post((string) ($field['html'] ?? ''));
                break;

            case 'checkbox':
                printf(
                    '<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s> %4$s</label>',
                    esc_attr($input_id),
                    esc_attr($name),
                    checked($value === '1' || $value === 'true', true, false),
                    esc_html($field['label'])
                );
                break;

            case 'select':
                $options = (array) ($field['options'] ?? []);

                // Keep a capability saved by an older version selectable.
                if ($value !== '' && !in_array($value, $options, true)) {
                    $options[$value] = $value;
                }

                printf('<label for="%s" style="display:block;font-weight:600">%s</label>', esc_attr($input_id), esc_html($field['label']));
                printf('<select id="%s" name="%s" style="width:100%%">', esc_attr($input_id), esc_attr($name));
                foreach ($options as $label => $option) {
                    printf('<option value="%s"%s>%s</option>', esc_attr((string) $option), selected($value, (string) $option, false), esc_html((string) $label));
                }
                echo '</select>';
                break;

            case 'textarea':
                printf('<label for="%s" style="display:block;font-weight:600">%s</label>', esc_attr($input_id), esc_html($field['label']));
                printf('<textarea id="%s" name="%s" rows="3" style="width:100%%">%s</textarea>', esc_attr($input_id), esc_attr($name), esc_textarea($value));
                break;

            default:
                printf('<label for="%s" style="display:block;font-weight:600">%s</label>', esc_attr($input_id), esc_html($field['label']));
                printf('<input type="text" id="%s" name="%s" value="%s" style="width:100%%">', esc_attr($input_id), esc_attr($name), esc_attr($value));
        }

        if (!empty($field['description'])) {
            printf('<p class="description" style="margin-top:.25em">%s</p>', esc_html((string) $field['description']));
        }

        echo '</div>';
    }

    /**
     * Save the fields.
     *
     * @param int     $post_id Post ID.
     * @param WP_Post $post    Post.
     *
     * phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
     */
    public function save(int $post_id, WP_Post $post): void
    {
        if (
            !isset($_POST['_hace_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_hace_nonce'])), self::NONCE)
            || wp_is_post_autosave($post_id)
            || wp_is_post_revision($post_id)
            || !current_user_can('edit_post', $post_id)
        ) {
            return;
        }

        $input = isset($_POST[self::FIELD]) && is_array($_POST[self::FIELD]) ? wp_unslash($_POST[self::FIELD]) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below.

        foreach ($this->plugin->settings->storedFields() as $id => $field) {
            $value = $this->plugin->settings->sanitize($field, $input[$id] ?? '');

            if ($value === '') {
                delete_post_meta($post_id, $field['key']);
            } else {
                update_post_meta($post_id, $field['key'], $value);
            }
        }
    }
}
