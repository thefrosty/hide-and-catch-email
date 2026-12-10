<?php
/**
 * Front-end scripts and styles.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

/**
 * Registers assets early and enqueues them only on pages that render a locked gate.
 */
final class Assets
{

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
        add_action('wp_enqueue_scripts', $this->registerAssets(...));
    }

    /**
     * Register the script and style.
     */
    public function registerAssets(): void
    {
        if (wp_script_is(Plugin::HANDLE, 'registered')) {
            return;
        }

        wp_register_script(
            Plugin::HANDLE,
            $this->plugin->url('library/js/frontend.js'),
            [],
            Plugin::VERSION,
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );

        $config = [
            'restUrl' => esc_url_raw(rest_url(RestController::ROUTE_NAMESPACE . '/submit')),
            // Only logged-in users need a REST nonce; omitting it keeps cached pages working for visitors.
            'nonce'   => is_user_logged_in() ? wp_create_nonce('wp_rest') : '',
            'i18n'    => [
                'submitting' => __('Submitting…', 'hide-and-catch-email'),
                'error'      => __('Something went wrong. Please try again.', 'hide-and-catch-email'),
            ],
        ];

        wp_add_inline_script(
            Plugin::HANDLE,
            'window.hideAndCatchEmail = ' . wp_json_encode($config) . ';',
            'before'
        );

        wp_register_style(Plugin::HANDLE, $this->plugin->url('library/css/frontend.css'), [], Plugin::VERSION);
    }

    /**
     * Enqueue on demand (called while rendering a locked gate).
     */
    public function enqueue(): void
    {
        if (is_admin() && !wp_doing_ajax()) {
            return;
        }

        $this->registerAssets();
        wp_enqueue_script(Plugin::HANDLE);
        wp_enqueue_style(Plugin::HANDLE);
    }
}
