<?php
/**
 * Decides who can see gated content and remembers unlocked visitors.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

/**
 * Capability bypass plus signed, HttpOnly "unlocked" cookies (one per post).
 */
final class Access
{

    public const string COOKIE_PREFIX = 'hace_unlocked_';

    /**
     * @param Settings $settings Settings service.
     */
    public function __construct(private readonly Settings $settings)
    {
    }

    /**
     * Logged-in users who can edit the post, or who meet the post's capability, skip the form.
     *
     * @param int $post_id Post ID.
     */
    public function canBypass(int $post_id): bool
    {
        if (!is_user_logged_in()) {
            return false;
        }

        $bypass = current_user_can('edit_post', $post_id) || current_user_can($this->settings->capability($post_id));

        /**
         * Filter whether the current user skips the form.
         *
         * @param bool $bypass  Whether to skip the form.
         * @param int  $post_id Post ID.
         */
        return (bool) apply_filters('hace_can_bypass', $bypass, $post_id);
    }

    /**
     * Whether this visitor has unlocked the post.
     *
     * @param int $post_id Post ID.
     */
    public function isUnlocked(int $post_id): bool
    {
        return $this->readUnlockCookie($post_id) !== null;
    }

    /**
     * Name the visitor gave when they unlocked the post, or ''.
     *
     * @param int $post_id Post ID.
     */
    public function visitorName(int $post_id): string
    {
        return $this->readUnlockCookie($post_id) ?? '';
    }

    /**
     * Unlock a post for the current visitor.
     *
     * @param int    $post_id Post ID.
     * @param string $name    Visitor name to remember.
     */
    public function unlock(int $post_id, string $name = ''): void
    {
        $name = mb_substr(sanitize_text_field($name), 0, 60);

        /**
         * Filter how long a post stays unlocked, in seconds.
         *
         * @param int $lifetime Seconds.
         * @param int $post_id  Post ID.
         */
        $lifetime = (int) apply_filters('hace_cookie_lifetime', WEEK_IN_SECONDS, $post_id);

        $this->setCookie(
            self::COOKIE_PREFIX . $post_id,
            self::base64urlEncode($name) . '.' . $this->sign($post_id, $name),
            time() + max(MINUTE_IN_SECONDS, $lifetime)
        );

        /**
         * Fires after a post is unlocked for the current visitor.
         *
         * @param int    $post_id Post ID.
         * @param string $name    Visitor name.
         */
        do_action('hace_unlocked', $post_id, $name);
    }

    /**
     * HMAC tying a value to a post, keyed with the site's auth salt.
     *
     * @param int    $post_id Post ID.
     * @param string $value   Value to sign.
     */
    public function sign(int $post_id, string $value): string
    {
        return hash_hmac('sha256', $post_id . '|' . $value, wp_salt('auth'));
    }

    /**
     * Read a signed "value.signature" cookie and return the value if the signature checks out.
     *
     * @param string $name    Cookie name.
     * @param int    $post_id Post ID the value was signed for.
     *
     * phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
     */
    public function readSignedCookie(string $name, int $post_id): ?string
    {
        $raw = $_COOKIE[$name] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Verified by HMAC below.

        if (!is_string($raw)) {
            return null;
        }

        $raw = wp_unslash($raw);

        if (!str_contains($raw, '.')) {
            return null;
        }

        [$encoded, $signature] = explode('.', $raw, 2);
        $value                   = self::base64urlDecode($encoded);

        if ($value === null || !hash_equals($this->sign($post_id, $value), $signature)) {
            return null;
        }

        return $value;
    }

    /**
     * Build a signed cookie value for readSignedCookie().
     *
     * @param int    $post_id Post ID.
     * @param string $value   Value.
     */
    public function signedValue(int $post_id, string $value): string
    {
        return self::base64urlEncode($value) . '.' . $this->sign($post_id, $value);
    }

    /**
     * Set an HttpOnly cookie and expose it for the rest of the current request.
     *
     * @param string $name    Cookie name.
     * @param string $value   Cookie value.
     * @param int    $expires Unix timestamp.
     *
     * phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
     */
    public function setCookie(string $name, string $value, int $expires): void
    {
        if (!headers_sent()) {
            setcookie(
                $name,
                $value,
                [
                    'expires'  => $expires,
                    'path'     => COOKIEPATH ? COOKIEPATH : '/',
                    'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            );
        }

        if ($expires > time()) {
            $_COOKIE[$name] = $value;
        } else {
            unset($_COOKIE[$name]);
        }
    }

    /**
     * Expire a cookie.
     *
     * @param string $name Cookie name.
     */
    public function clearCookie(string $name): void
    {
        $this->setCookie($name, '', time() - YEAR_IN_SECONDS);
    }

    /**
     * @param int $post_id Post ID.
     */
    private function readUnlockCookie(int $post_id): ?string
    {
        return $this->readSignedCookie(self::COOKIE_PREFIX . $post_id, $post_id);
    }

    /**
     * @param string $value Raw value.
     */
    private static function base64urlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * @param string $value Encoded value.
     */
    private static function base64urlDecode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
