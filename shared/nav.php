<?php

declare(strict_types=1);

namespace Shared;

final class Navigation
{
    public static function startBuffer(): void
    {
        ob_start(self::pageDecorator());
    }

    public static function decorate(string $page): string
    {
        return (self::pageDecorator())($page);
    }

    private static function pageDecorator(): \Closure
    {
        $escape = static fn(string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $route = (string) ($_GET['route'] ?? '');

        $profilePage = str_contains($uri, '/team') &&
            in_array($route, ['profile', 'account', 'notifications', 'admin/dashboard', 'admin/overview', 'admin/users', 'admin/notifications', 'admin/activity', 'admin/settings'], true);
        $active = 'found';
        if (str_contains($uri, '/claim')) {
            $active = 'claims';
        } elseif (str_contains($uri, '/team')) {
            if ($profilePage || in_array($route, ['login', 'register', 'forgot-password', 'reset-password'], true)) {
                $active = 'signin';
            } else {
                $active = 'lost';
            }
        } elseif (str_contains($uri, '/found-items') || str_contains($uri, '/unclaimed')) {
            $active = 'found';
        }

        $isDark = in_array($active, ['claims', 'signin'], true);
        $pageTheme = $profilePage ? 'profile' : $active;
        $bodyClass = 'tulfms-shell tulfms-page-' . $pageTheme . ($isDark ? ' tulfms-dark' : '');

        // Shared assets must load from the current origin under the page's CSP.
        $publicBase = rtrim((string) parse_url(Settings::publicUrl(), PHP_URL_PATH), '/');
        $rootBase = preg_replace('#/public$#', '', $publicBase);
        $homeUrl = $rootBase . '/front_end/home.html';
        $logoUrl = $rootBase . '/front_end/images/tarumt-logo-transparent.png?v=school-icon';
        $sharedCssUrl = $rootBase . '/front_end/css/shared-ui.css?v=claims-horizontal-header-1';
        $bgJsUrl = $rootBase . '/front_end/js/bg-parallax.js?v=found-tilt-2';

        $links = [
            'home' => ['label' => 'Home', 'url' => $homeUrl],
            'found' => ['label' => 'Found items', 'url' => Settings::publicUrl('/found-items')],
            'lost' => ['label' => 'Lost reports', 'url' => Settings::teamUrl('reports')],
            'claims' => ['label' => 'Claims item', 'url' => Settings::claimUrl()],
            'signin' => ['label' => 'Sign in', 'url' => Settings::teamUrl('login')],
        ];

        $pageName = match (true) {
            str_contains($uri, '/team') => match ($route) {
                'login' => 'Sign in',
                'register' => 'Register',
                'forgot-password' => 'Forgot password',
                'reset-password', 'reset-password/exchange' => 'Reset password',
                'profile' => 'Profile',
                'account' => 'Account security',
                'notifications' => 'Notifications',
                'reports/create' => 'Submit lost report',
                'reports/edit' => 'Edit lost report',
                'reports/show' => 'Lost report details',
                'admin/dashboard' => 'Admin Dashboard',
                'admin/overview' => 'Dashboard Overview',
                'admin/users' => 'Manage users',
                'admin/notifications' => 'Notifications',
                'admin/settings' => 'System settings',
                'admin/activity' => 'Activity',
                default => 'Lost reports',
            },
            str_contains($uri, '/claim') => 'Claims item',
            str_contains($uri, '/unclaimed-items') => 'Unclaimed tracking',
            str_contains($uri, '/found-items/create') => 'Register found item',
            str_contains($uri, '/found-items/for-report/') => 'Submit found item for a report',
            str_contains($uri, '/found-items/my-registrations') => 'My registered items',
            str_contains($uri, '/found-items/intake') => 'Campus intake',
            preg_match('#/found-items/[^/]+/edit#', $uri) === 1 => 'Edit found item',
            preg_match('#/found-items/[^/]+/matches#', $uri) === 1 => 'Potential matches',
            preg_match('#/found-items/[^/?]+#', $uri) === 1 => 'Found item details',
            default => 'Found items',
        };

        ob_start();
        require dirname(__DIR__) . '/front_end/partials/navbar.php';
        $nav = (string) ob_get_clean();

        return static function (string $page) use ($bodyClass, $nav, $logoUrl, $escape): string {
            $favicon = '<link rel="icon" type="image/png" href="' . $escape($logoUrl) . '">';
            $page = (string) preg_replace('/<link\b(?=[^>]*\brel\s*=\s*["\x27](?:shortcut\s+)?icon["\x27])[^>]*>\s*/i', '', $page);
            $page = (string) preg_replace('/<\/head\s*>/i', $favicon . '</head>', $page, 1);
            return (string) preg_replace_callback(
                '/<body([^>]*)>/i',
                static function (array $match) use ($bodyClass, $nav): string {
                    $attrs = $match[1];
                    if (preg_match('/class="([^"]*)"/i', $attrs)) {
                        $attrs = (string) preg_replace(
                            '/class="([^"]*)"/i',
                            'class="$1 ' . $bodyClass . '"',
                            $attrs,
                            1,
                        );
                    } else {
                        $attrs .= ' class="' . $bodyClass . '"';
                    }
                    return '<body' . $attrs . '>' . $nav;
                },
                $page,
                1,
            );
        };
    }
}
