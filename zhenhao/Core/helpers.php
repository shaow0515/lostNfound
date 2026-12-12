<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Global helper functions shared by controllers, services and views.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;
use App\Integration\NotificationInbox;

require_once dirname(__DIR__, 2) . '/shared/DateWindow.php';

/** Resolve only known app pages; never accept an arbitrary return URL. */
function claim_origin_navigation(object $claim, mixed $source): array
{
    if (!in_array($source, ['claimed', 'found-item', 'found-report', 'lost-report'], true)) {
        return ['query' => '', 'href' => null, 'label' => null];
    }
    $href = null;
    $label = null;
    if ($source === 'lost-report') {
        if (preg_match('/^Claim submitted from original Lost Report #([1-9][0-9]*)\./', (string) $claim->proof_details, $match)) {
            $href = \Shared\Settings::teamUrl('reports/show', ['id' => $match[1]]);
            $label = 'Back to my lost report';
        }
    } else {
        $query = $source === 'claimed' ? '?status=claimed' : ($source === 'found-report' ? '?from_list=report' : '');
        if ($source === 'claimed' && is_admin()) { $query .= '&from_list=unclaimed'; }
        $href = \Shared\Settings::publicUrl('/found-items/' . (int) $claim->found_item_id . $query);
        $label = 'Back to found item details';
    }
    return ['query' => $href === null ? '' : '?from=' . $source, 'href' => $href, 'label' => $label];
}

function base_path(string $path = ''): string
{
    return BASE_PATH . ($path !== '' ? '/' . ltrim($path, '/\\') : '');
}

function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/\\') : ''));
}

function public_path(string $path = ''): string
{
    return base_path('public' . ($path !== '' ? '/' . ltrim($path, '/\\') : ''));
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);

    if ($value === false || $value === null) {
        return $default;
    }

    return match (strtolower((string) $value)) {
        'true' => true,
        'false' => false,
        'null' => null,
        default => $value,
    };
}

function env_bool(string $key, bool $default = false): bool
{
    $value = env($key, $default);

    if (is_bool($value)) {
        return $value;
    }

    return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string
{
    static $resolved = null;

    if ($resolved !== null) {
        return $resolved;
    }

    $configured = env('APP_URL');

    if (is_string($configured) && trim($configured) !== '') {
        return $resolved = rtrim($configured, '/');
    }

    if (PHP_SAPI === 'cli') {
        return $resolved = 'http://localhost/IPass/public';
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $directory = rtrim(str_replace('\\', '/', dirname($script)), '/');

    if ($directory === '.' || $directory === '/') {
        $directory = '';
    }

    return $resolved = $scheme . '://' . $host . $directory;
}

function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): App\Core\Response
{
    return App\Core\Response::redirect(url($path));
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

function old(string $key, mixed $default = ''): mixed
{
    static $old = null;

    if ($old === null) {
        $old = Session::getFlash('_old', []);
        $old = is_array($old) ? $old : [];
    }

    return $old[$key] ?? $default;
}

/** @return array<string, array<int, string>> */
function form_errors(): array
{
    static $errors = null;

    if ($errors === null) {
        $errors = Session::getFlash('_errors', []);
        $errors = is_array($errors) ? $errors : [];
    }

    return $errors;
}

function error_for(string $field): ?string
{
    return form_errors()[$field][0] ?? null;
}

function flash(string $key, mixed $default = null): mixed
{
    return Session::getFlash($key, $default);
}

function auth_user(): ?App\Integration\Models\User
{
    return Auth::user();
}

function is_admin(): bool
{
    return Auth::isAdmin();
}

function format_datetime(?string $value, string $format = 'd M Y, h:i A'): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? e($value) : date($format, $timestamp);
}

function format_date(?string $value, string $format = 'd M Y'): string
{
    return format_datetime($value, $format);
}

function status_label(?string $status): string
{
    return match ($status) {
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'collection_arranged' => 'Collection Arranged',
        'handed_over' => 'Handed Over',
        'unclaimed' => 'Unclaimed',
        'reserved' => 'Reserved',
        'claimed' => 'Claimed',
        'archived' => 'Archived',
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'missed' => 'Missed',
        default => ucwords(str_replace('_', ' ', (string) $status)),
    };
}

function status_badge_class(?string $status): string
{
    return match ($status) {
        'submitted' => 'badge-blue',
        'under_review' => 'badge-amber',
        'approved' => 'badge-green',
        'rejected' => 'badge-red',
        'collection_arranged' => 'badge-purple',
        'handed_over' => 'badge-teal',
        'unclaimed' => 'badge-green',
        'reserved' => 'badge-amber',
        'claimed' => 'badge-teal',
        'archived' => 'badge-grey',
        'scheduled' => 'badge-purple',
        'completed' => 'badge-teal',
        'cancelled' => 'badge-red',
        'missed' => 'badge-red',
        default => 'badge-grey',
    };
}

function initials(?string $name): string
{
    $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
    $letters = '';

    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        if (mb_strlen($letters) >= 2) {
            break;
        }
    }

    return $letters !== '' ? $letters : '?';
}

function unread_notifications_count(): int
{
    static $count = null;

    if ($count !== null) {
        return $count;
    }

    $user = Auth::user();

    if ($user === null) {
        return $count = 0;
    }

    return $count = NotificationInbox::unreadCount((int) $user->id);
}

function truncate(?string $value, int $length = 120): string
{
    $value = trim((string) $value);

    if (mb_strlen($value) <= $length) {
        return $value;
    }

    return rtrim(mb_substr($value, 0, $length - 1)) . '…';
}

function current_path(): string
{
    return App\Core\Request::capture()->path();
}

function is_api_request(): bool
{
    return str_starts_with(current_path(), '/api');
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

function json_encode_pretty(mixed $value): string
{
    return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
