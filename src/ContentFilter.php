<?php
/**
 * Hides the whole post content when enabled in the meta box.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

use WP_Post;

defined('ABSPATH') || exit;

/**
 * Filters the_content late, after blocks and shortcodes have rendered, so the
 * form markup is never mangled by wpautop.
 */
final class ContentFilter
{

    public const int PRIORITY = 99;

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
        add_filter('the_content', $this->filter(...), self::PRIORITY);
    }

    /**
     * Replace hidden content.
     *
     * @param mixed $content Post content.
     * @return mixed
     */
    public function filter(mixed $content): mixed
    {
        if (!is_string($content)) {
            return $content;
        }

        $post = get_post();

        if (!$post instanceof WP_Post || !$this->plugin->settings->isHidden($post->ID)) {
            return $content;
        }

        if (is_feed()) {
            return $this->feedNotice($post);
        }

        // Auto-generated excerpts run the_content; never leak hidden text into them.
        if (doing_filter('get_the_excerpt') || doing_filter('wp_trim_excerpt')) {
            return $this->plugin->access->canBypass($post->ID) || $this->plugin->access->isUnlocked($post->ID)
                ? $content
                : esc_html($this->plugin->settings->intro($post->ID));
        }

        return $this->plugin->gate->render($post->ID, $content, 'post');
    }

    /**
     * Feed readers can't submit forms; point them at the post instead.
     *
     * @param WP_Post $post Post.
     */
    private function feedNotice(WP_Post $post): string
    {
        return sprintf(
            '<p>%s <a href="%s">%s</a></p>',
            esc_html__('This content is hidden from public view.', 'hide-and-catch-email'),
            esc_url((string) get_permalink($post)),
            esc_html__('Visit the site to read it.', 'hide-and-catch-email')
        );
    }
}
