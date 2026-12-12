<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);
namespace App\Controllers;
use App\Services\PasswordResetService;
use App\Services\UserValidator;
use App\Services\PasswordResetThrottleService;
use App\Services\PasswordResetConfiguration;
use App\Services\PasswordResetDeliveryFactory;

class PasswordResetController
{
    public function forgot(): void
    {
        $submitted = false;
        $retryAfter = null;
        $delivery = PasswordResetDeliveryFactory::fromEnvironment((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $secret = PasswordResetConfiguration::throttleSecret();
        $deliveryAvailable = $delivery !== null && strlen($secret) >= 32;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $email = is_string($_POST['email'] ?? null) ? mb_substr(trim($_POST['email']), 0, 254) : '';
            if ($deliveryAvailable) {
                try {
                    $retryAfter = (new PasswordResetService())->request(
                        $email,
                        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                        $secret,
                        $delivery,
                    );
                } catch (\Throwable) {
                    error_log('TULFMS password reset request failed.');
                    http_response_code(503);
                    $deliveryAvailable = false;
                }
                if ($retryAfter !== null) {
                    http_response_code(429);
                    header('Retry-After: ' . $retryAfter);
                }
                $submitted = $deliveryAvailable;
            }
        }
        view('users/forgot-password', compact('submitted', 'deliveryAvailable', 'retryAfter'));
    }

    public function reset(): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $secret = PasswordResetConfiguration::throttleSecret();
            $allowed = false;
            if (is_string($secret) && strlen($secret) >= 32) {
                try { $allowed = (new PasswordResetThrottleService())->allowRedemption((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $secret); } catch (\Throwable) { $allowed = false; }
            }
            $data = [];
            (new UserValidator())->password($_POST, $errors, $data, false);
            $hash = $_SESSION['password_reset_hash'] ?? '';
            if (!$errors && $allowed && is_string($hash) && (new PasswordResetService())->redeemHash($hash, $data['password_hash'])) {
                unset($_SESSION['password_reset_hash']);
                flash('Your password has been reset. Please sign in.');
                redirect('login');
            }
            if (!$errors) { $errors['token'] = 'This reset link is invalid or expired.'; }
        }
        view('users/reset-password', compact('errors'));
    }

    public function exchange(): void
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        verifyCsrf();
        unset($_SESSION['password_reset_hash']);
        $secret = PasswordResetConfiguration::throttleSecret();
        $token = $_POST['token'] ?? '';
        $allowed = false;
        if (is_string($secret) && strlen($secret) >= 32) {
            try { $allowed = (new PasswordResetThrottleService())->allowRedemption((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $secret); } catch (\Throwable) { $allowed = false; }
        }
        if ($allowed && is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token)) {
            $_SESSION['password_reset_hash'] = hash('sha256', $token);
        }
        redirect('reset-password');
    }
}
