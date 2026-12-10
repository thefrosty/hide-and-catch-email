<?php
/**
 * Renders a gate: the form while locked, the content once unlocked.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

use WP_Post;

defined('ABSPATH') || exit;

/**
 * Used by the whole-post content filter (and, in Pro, the block).
 *
 * Each gate gets an id of "{post_id}-{n}". Unlocked content is wrapped in
 * <!--hace-gate:ID--> comments instead of an element, so theme layouts
 * (alignwide/alignfull children) are not disturbed. The front-end script uses
 * those markers to swap content in without a full page reload.
 */
final class Gate
{

    /**
     * Per-post render counters.
     *
     * @var array<int, int>
     */
    private array $counters = [];

    /**
     * @param Plugin $plugin Plugin instance.
     */
    public function __construct(private readonly Plugin $plugin)
    {
    }

    /**
     * Whether a post contains any gate.
     *
     * @param WP_Post $post Post.
     */
    public function isGatedPost(WP_Post $post): bool
    {
        $gated = $this->plugin->settings->isHidden($post->ID);

        /**
         * Filter whether a post contains gated content.
         *
         * @param bool    $gated Whether the post is gated.
         * @param WP_Post $post  Post.
         */
        return (bool) apply_filters('hace_is_gated_post', $gated, $post);
    }

    /**
     * Render a gate.
     *
     * @param int                  $post_id Post the gate belongs to.
     * @param string               $content Rendered content being protected.
     * @param string               $context 'post', or in Pro 'block'.
     * @param array<string, mixed> $args    Optional: intro (string), wrapper_attributes (callable(array): string).
     */
    public function render(int $post_id, string $content, string $context = 'post', array $args = []): string
    {
        $gate_id = $this->nextId($post_id);

        if ($this->plugin->access->canBypass($post_id)) {
            return $this->notice() . $this->wrapUnlocked($gate_id, $content);
        }

        if ($this->plugin->access->isUnlocked($post_id)) {
            /**
             * Filter HTML shown before unlocked content.
             *
             * @param string $prefix  HTML. Default ''.
             * @param int    $post_id Post ID.
             * @param string $name    Name the visitor entered.
             * @param string $context Gate context.
             */
            $prefix = (string) apply_filters('hace_unlocked_prefix', '', $post_id, $this->plugin->access->visitorName($post_id), $context);

            return $this->wrapUnlocked($gate_id, $prefix . $content);
        }

        return $this->renderLocked($post_id, $gate_id, $context, $args);
    }

    /**
     * Locked markup: intro text and form.
     *
     * @param int                  $post_id Post ID.
     * @param string               $gate_id Gate id.
     * @param string               $context Gate context.
     * @param array<string, mixed> $args    Render args.
     */
    private function renderLocked(int $post_id, string $gate_id, string $context, array $args): string
    {
        $this->plugin->assets->enqueue();

        $body = $this->plugin->form->render($post_id, $gate_id, $args);

        $attributes = [
            'class'          => 'hace-gate is-locked hace-gate--' . sanitize_html_class($context),
            'id'             => 'hace-gate-' . $gate_id,
            'data-hace-gate' => $gate_id,
            'data-hace-post' => (string) $post_id,
        ];

        $wrapper = $args['wrapper_attributes'] ?? null;

        return sprintf(
            '<div %s>%s</div>',
            is_callable($wrapper) ? (string) $wrapper($attributes) : self::attributes($attributes),
            $body
        );
    }

    /**
     * Notice shown to users who skip the form.
     */
    public function notice(): string
    {
        $html = sprintf(
            '<p class="hace-notice">%s</p>',
            esc_html__('Note: this content is hidden from public view. Visitors see an email form instead.', 'hide-and-catch-email')
        );

        /**
         * Filter the notice shown to users who skip the form. Return '' to hide it.
         *
         * @param string $html Notice HTML.
         */
        return (string) apply_filters('hace_bypass_notice', $html);
    }

    /**
     * Wrap unlocked content in marker comments.
     *
     * @param string $gate_id Gate id.
     * @param string $content Content.
     */
    private function wrapUnlocked(string $gate_id, string $content): string
    {
        return sprintf('<!--hace-gate:%1$s-->%2$s<!--/hace-gate:%1$s-->', esc_attr($gate_id), $content);
    }

    /**
     * Next gate id for a post.
     *
     * @param int $post_id Post ID.
     */
    private function nextId(int $post_id): string
    {
        $this->counters[$post_id] = ($this->counters[$post_id] ?? 0) + 1;

        return $post_id . '-' . $this->counters[$post_id];
    }

    /**
     * Build an escaped HTML attribute string.
     *
     * @param array<string, string> $attributes Name => value.
     */
    public static function attributes(array $attributes): string
    {
        $parts = [];

        foreach ($attributes as $name => $value) {
            $parts[] = sprintf('%s="%s"', esc_attr($name), esc_attr($value));
        }

        return implode(' ', $parts);
    }
}
