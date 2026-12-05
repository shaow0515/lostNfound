<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
$capture = new App\Services\LocalPasswordResetCapture();
$capture->capture('test@example.invalid', str_repeat('a', 64));
if (count($capture->messages()) !== 1) { throw new RuntimeException('CLI capture failed.'); }
$service = new App\Services\PasswordResetService();
if ($service->redeem('invalid', 'unused') !== false) { throw new RuntimeException('Malformed token accepted.'); }
$errors = []; $data = [];
(new App\Services\UserValidator())->password(['password' => 'short', 'password_confirmation' => 'short'], $errors, $data, false);
if (!isset($errors['password'])) { throw new RuntimeException('Invalid password accepted.'); }
echo "Password reset validation checks passed.\n";
