<?php
/**
 * Validates and processes form submissions.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

use WP_Post;

defined('ABSPATH') || exit;

/**
 * Shared by the REST endpoint and the no-JavaScript form post.
 *
 * Steps are pluggable through the `hace_step_handlers` filter; the core
 * plugin ships a single "details" step (name, email, message).
 */
final class SubmissionHandler
{

    /**
     * @param Plugin $plugin Plugin instance.
     */
    public function __construct(private readonly Plugin $plugin)
    {
    }

    /**
     * Process a submission for a step.
     *
     * @param int                  $post_id Post ID.
     * @param string               $step    Step name.
     * @param array<string, mixed> $input   Unslashed, prefixed form fields (hace_name, hace_email, ...).
     */
    public function handle(int $post_id, string $step, array $input): Result
    {
        $step = sanitize_key($step) ?: 'details';
        $post = get_post($post_id);

        if (!$post instanceof WP_Post || !$this->isAvailable($post)) {
            return Result::error(__('This content is not available.', 'hide-and-catch-email'), step: $step);
        }

        $data = $this->normalize($input);

        // Honeypot: real visitors never see or fill this field.
        if ($data['hp'] !== '') {
            return Result::error(__('Your submission could not be accepted.', 'hide-and-catch-email'), step: $step);
        }

        if (!$this->plugin->rate_limiter->hit($step, $post->ID)) {
            return Result::error(__('Too many attempts. Please try again later.', 'hide-and-catch-email'), values: $data, step: $step);
        }

        /**
         * Filter the step handlers. Each receives (WP_Post $post, array $data) and returns a Result.
         *
         * @param array<string, callable> $handlers Step name => handler.
         * @param WP_Post                 $post     Post being unlocked.
         */
        $handlers = (array) apply_filters('hace_step_handlers', ['details' => $this->handleDetails(...)], $post);
        $handler  = $handlers[$step] ?? null;

        if (!is_callable($handler)) {
            return Result::error(__('Nothing has been submitted.', 'hide-and-catch-email'), step: 'details');
        }

        $result = $handler($post, $data);

        return $result instanceof Result
            ? $result->withStep($step)
            : Result::error(__('Something went wrong. Please try again.', 'hide-and-catch-email'), step: $step);
    }

    /**
     * Default "details" step: validate, notify, unlock.
     *
     * @param WP_Post              $post Post.
     * @param array<string, mixed> $data Normalized data.
     */
    public function handleDetails(WP_Post $post, array $data): Result
    {
        $errors = $this->validateDetails($data);

        if ($errors) {
            return Result::error(__('There was an error submitting the form.', 'hide-and-catch-email'), $errors, $data, 'details');
        }

        return $this->accept($post, $data);
    }

    /**
     * Send notifications and unlock the post. Shared with extensions that add steps.
     *
     * @param WP_Post              $post Post.
     * @param array<string, mixed> $data Normalized data (name, email, message, send_copy).
     */
    public function accept(WP_Post $post, array $data): Result
    {
        $this->plugin->mailer->notify($post, $data);

        if (!empty($data['send_copy'])) {
            $this->plugin->mailer->sendCopy($post, $data);
        }

        $this->plugin->access->unlock($post->ID, (string) $data['name']);

        /**
         * Fires after a submission is accepted and the post unlocked.
         *
         * @param WP_Post              $post Post.
         * @param array<string, mixed> $data Submitted data.
         */
        do_action('hace_submission_accepted', $post, $data);

        return Result::unlocked(__('Thank you! Loading the content…', 'hide-and-catch-email'));
    }

    /**
     * Validate the details step.
     *
     * @param array<string, mixed> $data Normalized data.
     * @return array<string, string> Field id => message.
     */
    public function validateDetails(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = __('You forgot to enter your name.', 'hide-and-catch-email');
        }

        if ($data['raw_email'] === '') {
            $errors['email'] = __('You forgot to enter your email address.', 'hide-and-catch-email');
        } elseif (!is_email($data['raw_email'])) {
            $errors['email'] = __('You entered an invalid email address.', 'hide-and-catch-email');
        }

        /**
         * Filter whether the message field is required.
         *
         * @param bool $required Default true.
         */
        if ($data['message'] === '' && apply_filters('hace_require_message', true)) {
            $errors['message'] = __('You forgot to enter your comments.', 'hide-and-catch-email');
        }

        /**
         * Filter validation errors for the details step.
         *
         * @param array<string, string> $errors Field id => message.
         * @param array<string, mixed>  $data   Normalized data.
         */
        return (array) apply_filters('hace_validate_details', $errors, $data);
    }

    /**
     * Whether a post can receive submissions.
     *
     * @param WP_Post $post Post.
     */
    public function isAvailable(WP_Post $post): bool
    {
        return get_post_status($post) === 'publish'
            && is_post_type_viewable($post->post_type)
            && !post_password_required($post)
            && $this->plugin->gate->isGatedPost($post);
    }

    /**
     * Turn prefixed raw input into clean data.
     *
     * @param array<string, mixed> $input Unslashed input.
     * @return array{name:string, email:string, raw_email:string, message:string, send_copy:bool, hp:string, key:string, submission:string}
     */
    public function normalize(array $input): array
    {
        $get = static fn(string $field): string => isset($input["hace_{$field}"]) && is_scalar($input["hace_{$field}"])
            ? trim((string) $input["hace_{$field}"])
            : '';

        return [
            'name'       => mb_substr(sanitize_text_field($get('name')), 0, 100),
            'email'      => sanitize_email($get('email')),
            'raw_email'  => $get('email'),
            'message'    => mb_substr(sanitize_textarea_field($get('message')), 0, 5000),
            'send_copy'  => Settings::isTruthy($get('send_copy')),
            'hp'         => $get('hp'),
            'key'        => sanitize_text_field($get('key')),
            'submission' => sanitize_key($get('submission')),
        ];
    }
}
