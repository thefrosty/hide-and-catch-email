<?php
/**
 * Simple per-IP throttle for form submissions.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

/**
 * Counts attempts per IP, post and bucket in a transient.
 */
final class RateLimiter
{

    /**
     * Record an attempt. Returns false when the limit has been reached.
     *
     * @param string $bucket  Attempt type, e.g. the form step.
     * @param int    $post_id Post ID.
     */
    public function hit(string $bucket, int $post_id): bool
    {
        /**
         * Filter the number of attempts allowed per hour. Return 0 to disable.
         *
         * @param int    $limit   Attempts per hour.
         * @param string $bucket  Attempt type.
         * @param int    $post_id Post ID.
         */
        $limit = (int) apply_filters('hace_rate_limit', 10, $bucket, $post_id);

        if ($limit <= 0) {
            return true;
        }

        $key   = 'hace_rl_' . md5($bucket . '|' . $post_id . '|' . $this->ip());
        $count = (int) get_transient($key);

        if ($count >= $limit) {
            return false;
        }

        set_transient($key, $count + 1, HOUR_IN_SECONDS);

        return true;
    }

    /**
     * Client IP. Uses REMOTE_ADDR only; filter it if you sit behind a trusted proxy.
     *
     * phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
     */
    private function ip(): string
    {
        $ip = filter_var(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''), FILTER_VALIDATE_IP); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated as an IP.

        /**
         * Filter the client IP used for rate limiting.
         *
         * @param string $ip Client IP.
         */
        return (string) apply_filters('hace_client_ip', is_string($ip) ? $ip : 'unknown');
    }
}
