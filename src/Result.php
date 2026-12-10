<?php
/**
 * Outcome of a form submission.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

/**
 * Immutable result shared by the REST and no-JS paths.
 */
final readonly class Result
{

    /**
     * @param ResultStatus          $status  Outcome.
     * @param string                $message Message for the visitor.
     * @param array<string, string> $errors  Field id => error message.
     * @param string                $step    Form step to show next (or re-show on error).
     * @param array<string, mixed>  $values  Values to refill the form with.
     */
    public function __construct(
        public ResultStatus $status,
        public string $message = '',
        public array $errors = [],
        public string $step = '',
        public array $values = [],
    ) {
    }

    /**
     * @param string                $message Message.
     * @param array<string, string> $errors  Field errors.
     * @param array<string, mixed>  $values  Values to refill.
     * @param string                $step    Step to re-show.
     */
    public static function error(string $message, array $errors = [], array $values = [], string $step = ''): self
    {
        return new self(ResultStatus::Error, $message, $errors, $step, $values);
    }

    /**
     * @param string               $step    Next step.
     * @param string               $message Message.
     * @param array<string, mixed> $values  Values for the next step.
     */
    public static function step(string $step, string $message = '', array $values = []): self
    {
        return new self(ResultStatus::Step, $message, [], $step, $values);
    }

    /**
     * @param string $message Message.
     */
    public static function unlocked(string $message = ''): self
    {
        return new self(ResultStatus::Unlocked, $message);
    }

    /**
     * Copy with a step set, used to tag generic errors with the step that produced them.
     *
     * @param string $step Step.
     */
    public function withStep(string $step): self
    {
        return $this->step !== '' ? $this : new self($this->status, $this->message, $this->errors, $step, $this->values);
    }

    /**
     * Public representation (never includes submitted values).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status'  => $this->status->value,
            'message' => $this->message,
            'errors'  => (object) $this->errors,
            'step'    => $this->step,
        ];
    }
}
