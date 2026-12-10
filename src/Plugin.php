<?php
/**
 * Plugin container and bootstrap.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

use HideAndCatchEmail\Admin\MetaBox;
use LogicException;

defined('ABSPATH') || exit;

/**
 * Wires the plugin's services together and registers their hooks.
 */
final class Plugin
{

    public const string VERSION = '1.0.0';
    public const string HANDLE  = 'hide-and-catch-email';

    private static ?Plugin $instance = null;

    public readonly Settings $settings;
    public readonly Access $access;
    public readonly RateLimiter $rate_limiter;
    public readonly Mailer $mailer;
    public readonly Assets $assets;
    public readonly Form $form;
    public readonly Gate $gate;
    public readonly SubmissionHandler $handler;
    public readonly FormController $form_controller;

    /**
     * @param string $file Absolute path to the main plugin file.
     */
    private function __construct(public readonly string $file)
    {
        $this->settings        = new Settings();
        $this->access          = new Access($this->settings);
        $this->rate_limiter    = new RateLimiter();
        $this->mailer          = new Mailer();
        $this->assets          = new Assets($this);
        $this->form            = new Form($this);
        $this->gate            = new Gate($this);
        $this->handler         = new SubmissionHandler($this);
        $this->form_controller = new FormController($this);
    }

    /**
     * Create the singleton and register hooks. Safe to call more than once.
     *
     * @param string $file Absolute path to the main plugin file.
     */
    public static function boot(string $file): self
    {
        if (self::$instance === null) {
            self::$instance = new self($file);
            self::$instance->register();
        }

        return self::$instance;
    }

    /**
     * Return the booted plugin.
     *
     * @throws \LogicException When called before boot().
     */
    public static function instance(): self
    {
        return self::$instance ?? throw new LogicException('Hide & Catch Email has not been booted yet.');
    }

    /**
     * Register every component's hooks.
     */
    private function register(): void
    {
        $this->settings->register();
        $this->assets->register();
        $this->form_controller->register();
        (new ContentFilter($this))->register();
        (new RestController($this))->register();

        // Older versions had a [hide-content] tag. Quietly remove it, and anything it
        // wrapped, from existing posts rather than showing the raw tag.
        add_shortcode('hide-content', '__return_empty_string');

        if (is_admin()) {
            (new MetaBox($this))->register();
        }

        /**
         * Fires once the plugin's services are ready. Extensions hook in here.
         *
         * @param Plugin $plugin The plugin instance.
         */
        do_action('hace_loaded', $this);
    }

    /**
     * URL to a file inside the plugin.
     *
     * @param string $path Relative path.
     */
    public function url(string $path = ''): string
    {
        return plugins_url($path, $this->file);
    }

    /**
     * Absolute path to a file inside the plugin.
     *
     * @param string $path Relative path.
     */
    public function path(string $path = ''): string
    {
        return plugin_dir_path($this->file) . ltrim($path, '/');
    }
}
