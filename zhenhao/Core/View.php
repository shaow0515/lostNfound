<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * PHP view renderer with layout support.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function path(string $view): string
    {
        return BASE_PATH . '/Views/' . str_replace('.', '/', $view) . '.php';
    }

    public static function render(string $view, array $data = [], string $layout = 'app'): string
    {
        $viewFile = self::path($view);

        if (!is_file($viewFile)) {
            throw new RuntimeException('View not found: ' . $view);
        }

        $data['authUser'] ??= Auth::user();
        $data['unreadCount'] ??= unread_notifications_count();

        ob_start();
        extract($data, EXTR_SKIP);
        require $viewFile;
        $content = (string) ob_get_clean();

        $layoutFile = BASE_PATH . '/Views/layouts/' . $layout . '.php';

        if (!is_file($layoutFile)) {
            return $content;
        }

        ob_start();
        extract($data, EXTR_SKIP);
        require $layoutFile;

        return (string) ob_get_clean();
    }
}
