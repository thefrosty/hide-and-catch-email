<?php
/**
 * Plugin Name:       Hide & Catch Email
 * Plugin URI:        https://austin.passy.co/wordpress-plugins/hide-and-catch-email
 * Description:       Hide a post's content behind a simple email-capture form. Enable it per post in the "Hide &amp; Catch Email" box.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Tested up to:      7.2
 * Requires PHP:      8.3
 * Author:            Austin Passy
 * Author URI:        https://austin.passy.co
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hide-and-catch-email
 * @package HideAndCatchEmail
 */

declare(strict_types=1);

use HideAndCatchEmail\Plugin;

defined('ABSPATH') || exit;

spl_autoload_register(
    static function (string $class_name): void {
        $prefix = 'HideAndCatchEmail\\';

        if (!str_starts_with($class_name, $prefix)) {
            return;
        }

        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class_name, strlen($prefix))) . '.php';

        if (is_readable($file)) {
            require $file;
        }
    }
);

add_action(
    'plugins_loaded',
    static function (): void {
        Plugin::boot(__FILE__);
        require_once __DIR__ . '/src/functions.php';
    }
);
