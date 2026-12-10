<?php
/**
 * Form rendering.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

/**
 * Renders form steps from overridable templates.
 *
 * Themes can override any template by copying it to
 * yourtheme/hide-and-catch-email/{template}.php.
 */
final class Form
{

    /**
     * @param Plugin $plugin Plugin instance.
     */
    public function __construct(private readonly Plugin $plugin)
    {
    }

    /**
     * Render the form for a gate.
     *
     * @param int                  $post_id Post ID.
     * @param string               $gate_id Gate id.
     * @param array<string, mixed> $args    Render args (intro).
     * @param Result|null          $result  Result to reflect (errors, next step). Defaults to the no-JS submission state.
     */
    public function render(int $post_id, string $gate_id, array $args = [], ?Result $result = null): string
    {
        $result ??= $this->plugin->form_controller->resultFor($post_id, $gate_id);

        /**
         * Filter the step shown when a gate first renders.
         *
         * @param string $step    Step name. Default 'details'.
         * @param int    $post_id Post ID.
         */
        $step = ($result !== null && $result->step !== '')
            ? $result->step
            : (string) apply_filters('hace_initial_step', 'details', $post_id);

        $ctx = [
            'post_id'  => $post_id,
            'gate_id'  => $gate_id,
            'step'     => $step,
            'intro'    => isset($args['intro']) ? (string) $args['intro'] : $this->plugin->settings->intro($post_id),
            'action'   => (string) (get_permalink($post_id) ?: home_url('/')),
            'message'  => $result?->message ?? '',
            'is_error' => $result?->status === ResultStatus::Error,
            'values'   => $result?->values ?? [],
            'errors'   => $result?->errors ?? [],
        ];

        /**
         * Render a custom step. Return a string to use it.
         *
         * @param string|null          $html Markup.
         * @param array<string, mixed> $ctx  Template context.
         * @param Form                 $form This renderer.
         */
        $html = apply_filters("hace_render_step_{$step}", null, $ctx, $this);

        return is_string($html) ? $html : $this->template('form-details.php', $ctx);
    }

    /**
     * Render a template with a context array.
     *
     * @param string               $name     Template file name.
     * @param array<string, mixed> $ctx      Context, available as $ctx inside the template.
     * @param string               $base_dir Directory holding the default template.
     */
    public function template(string $name, array $ctx, string $base_dir = ''): string
    {
        $file = locate_template('hide-and-catch-email/' . $name);

        if ($file === '') {
            $file = ($base_dir !== '' ? trailingslashit($base_dir) : $this->plugin->path('templates/')) . $name;
        }

        if (!is_readable($file)) {
            return '';
        }

        ob_start();
        (static function (string $hace_template, array $ctx): void {
            include $hace_template;
        })($file, $ctx);

        return (string) ob_get_clean();
    }
}
