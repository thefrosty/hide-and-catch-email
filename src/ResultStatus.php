<?php
/**
 * Submission result states.
 *
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

namespace HideAndCatchEmail;

defined('ABSPATH') || exit;

enum ResultStatus: string
{
    case Error    = 'error';
    case Step     = 'step';
    case Unlocked = 'unlocked';
}
