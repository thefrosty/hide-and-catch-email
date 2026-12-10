<?php
/**
 * Notification emails.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

use WP_Post;

defined('ABSPATH') || exit;

/**
 * Plain-text emails sent through wp_mail().
 */
final class Mailer
{

    /**
     * Tell the site owner someone unlocked a post.
     *
     * @param WP_Post              $post Post.
     * @param array<string, mixed> $data Submitted data.
     */
    public function notify(WP_Post $post, array $data): bool
    {
        /**
         * Filter who receives submission notifications.
         *
         * @param string|string[]      $recipient Email address(es). Default: the site admin email.
         * @param WP_Post              $post      Post.
         * @param array<string, mixed> $data      Submitted data.
         */
        $to = apply_filters('hace_notification_recipient', (string) get_option('admin_email'), $post, $data);

        $subject = sprintf(
            /* translators: 1: site name, 2: visitor name, 3: post title. */
            __('[%1$s] %2$s wants to view "%3$s"', 'hide-and-catch-email'),
            $this->siteName(),
            $data['name'],
            $this->title($post)
        );

        $body = implode(
            "\n",
            [
                /* translators: %s: visitor name. */
                sprintf(__('Name: %s', 'hide-and-catch-email'), $data['name']),
                /* translators: %s: visitor email. */
                sprintf(__('Email: %s', 'hide-and-catch-email'), $data['email']),
                '',
                __('Message:', 'hide-and-catch-email'),
                (string) $data['message'],
                '',
                /* translators: %s: post URL. */
                sprintf(__('Post: %s', 'hide-and-catch-email'), get_permalink($post)),
                /* translators: %s: Yes or No. */
                sprintf(__('Copy sent to visitor: %s', 'hide-and-catch-email'), !empty($data['send_copy']) ? __('Yes', 'hide-and-catch-email') : __('No', 'hide-and-catch-email')),
            ]
        );

        return wp_mail(
            $to,
            (string) apply_filters('hace_notification_subject', $subject, $post, $data),
            (string) apply_filters('hace_notification_body', $body, $post, $data),
            ['Reply-To: ' . $this->address((string) $data['name'], (string) $data['email'])]
        );
    }

    /**
     * Send the visitor a copy of their submission.
     *
     * @param WP_Post              $post Post.
     * @param array<string, mixed> $data Submitted data.
     */
    public function sendCopy(WP_Post $post, array $data): bool
    {
        /**
         * Filter whether visitors may request a copy of their submission.
         *
         * @param bool    $allowed Default true.
         * @param WP_Post $post    Post.
         */
        if (!apply_filters('hace_allow_send_copy', true, $post)) {
            return false;
        }

        $subject = sprintf(
            /* translators: 1: site name, 2: post title. */
            __('[%1$s] Your request to view "%2$s"', 'hide-and-catch-email'),
            $this->siteName(),
            $this->title($post)
        );

        $body = implode(
            "\n",
            [
                /* translators: %s: visitor name. */
                sprintf(__('Hi %s,', 'hide-and-catch-email'), $data['name']),
                '',
                /* translators: 1: post title, 2: post URL. */
                sprintf(__('Thanks for your interest in "%1$s": %2$s', 'hide-and-catch-email'), $this->title($post), get_permalink($post)),
                '',
                __('Your message:', 'hide-and-catch-email'),
                (string) $data['message'],
                '',
                '— ' . $this->siteName(),
            ]
        );

        return wp_mail(
            (string) $data['email'],
            (string) apply_filters('hace_copy_subject', $subject, $post, $data),
            (string) apply_filters('hace_copy_body', $body, $post, $data)
        );
    }

    /**
     * Site name without HTML entities.
     */
    public function siteName(): string
    {
        return wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
    }

    /**
     * Post title without HTML entities.
     *
     * @param WP_Post $post Post.
     */
    public function title(WP_Post $post): string
    {
        return wp_specialchars_decode(get_the_title($post), ENT_QUOTES);
    }

    /**
     * Header-safe "Name <email>".
     *
     * @param string $name  Display name.
     * @param string $email Address.
     */
    public function address(string $name, string $email): string
    {
        $name = trim(str_replace(['"', '<', '>', "\r", "\n", ','], '', $name));

        return $name === '' ? $email : sprintf('"%s" <%s>', $name, $email);
    }
}
