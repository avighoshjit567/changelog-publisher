<?php

/**
 * Plugin Name: xCloud Changelog Publisher
 * Description: Generate customer-facing changelog posts from GitHub releases using an LLM.
 * Version: 0.1.0
 * Requires PHP: 8.1
 * Author: xCloud
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$autoload = __DIR__ . '/vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;

    add_action('plugins_loaded', static function (): void {
        (new XCloud\ChangelogPublisher\Plugin())->boot();
    });
}
