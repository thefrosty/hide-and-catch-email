<?php
/**
 * Handles form posts when JavaScript is unavailable.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

/**
 * Processes the post on template_redirect, before any output, so cookies can be
 * set and a successful submission can redirect (Post/Redirect/Get).
 */
final class FormController
{

    /**
     * Results from this request, keyed by post ID.
     *
     * @var array<int, array{gate: string, result: Result}>
     */
    private array $results = [];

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
        add_action('template_redirect', $this->maybeHandle(...), 5);
    }

    /**
     * Handle a no-JS submission.
     *
     * phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
     */
    public function maybeHandle(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Public form; protected by honeypot and rate limiting.
        $method = sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''));
        $action = sanitize_key(wp_unslash($_POST['hace_action'] ?? ''));

        if ($method !== 'POST' || $action !== 'submit') {
            return;
        }

        $input = wp_unslash($_POST);
        // phpcs:enable

        $post_id = absint($input['hace_post_id'] ?? 0);
        $step = sanitize_key((string) ($input['hace_step'] ?? 'details'));
        $gate = sanitize_text_field((string) ($input['hace_gate'] ?? ''));
        $result = $this->plugin->handler->handle($post_id, $step, (array) $input);

        if ($result->status === ResultStatus::Unlocked) {
            wp_safe_redirect((string) get_permalink($post_id));
            exit;
        }

        $this->results[$post_id] = [
            'gate' => $gate,
            'result' => $result,
        ];
    }

    /**
     * Result to show in a gate during this request.
     *
     * Field errors and values only go to the gate that was submitted; a new step
     * applies to every gate on the post.
     *
     * @param int    $post_id Post ID.
     * @param string $gate_id Gate id.
     */
    public function resultFor(int $post_id, string $gate_id): ?Result
    {
        $entry = $this->results[$post_id] ?? null;

        if ($entry === null) {
            return null;
        }

        if ($entry['gate'] === $gate_id || $entry['result']->status === ResultStatus::Step) {
            return $entry['result'];
        }

        return null;
    }
}
