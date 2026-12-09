<?php
declare(strict_types=1);

namespace App\Services;

class UserValidator
{
    public function registration(array $input): array
    {
        [$data, $errors] = $this->profile($input);
        $data['user_id'] = strtoupper(trim((string) ($input['user_id'] ?? '')));
        if (!preg_match('/^[A-Z0-9_-]{4,64}$/D', $data['user_id'])) {
            $errors['user_id'] = 'User ID must contain 4–64 letters, numbers, underscores, or hyphens.';
        }
        $this->password($input, $errors, $data, false);
        return [$data, $errors];
    }

    public function profile(array $input): array
    {
        $data = [
            'full_name' => trim((string) ($input['full_name'] ?? '')),
            'email' => mb_strtolower(trim((string) ($input['email'] ?? ''))),
            'phone' => trim((string) ($input['phone'] ?? '')),
        ];
        $errors = [];
        if (mb_strlen($data['full_name']) < 2 || mb_strlen($data['full_name']) > 100) {
            $errors['full_name'] = 'Full name must contain 2–100 characters.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 254) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($data['phone'] !== '' && !preg_match('/^[0-9+() -]{7,25}$/D', $data['phone'])) {
            $errors['phone'] = 'Phone number may contain only digits, spaces, +, parentheses, and hyphens.';
        }
        if ($data['phone'] === '') { $data['phone'] = null; }
        return [$data, $errors];
    }

    public function password(array $input, array &$errors, array &$data, bool $currentRequired): void
    {
        $password = (string) ($input['password'] ?? '');
        $confirmation = (string) ($input['password_confirmation'] ?? '');
        if ($currentRequired && trim((string) ($input['current_password'] ?? '')) === '') {
            $errors['current_password'] = 'Enter your current password.';
        }
        $maxBytes = PASSWORD_DEFAULT === PASSWORD_BCRYPT ? 72 : 255;
        if (strlen($password) < 12 || strlen($password) > $maxBytes || str_contains($password, "\0")) {
            $errors['password'] = 'Password must be 12–' . $maxBytes . ' bytes and must not contain null bytes.';
        } elseif (!hash_equals($password, $confirmation)) {
            $errors['password_confirmation'] = 'Password confirmation does not match.';
        } else {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            if ($data['password_hash'] === false) { $errors['password'] = 'Password could not be secured. Please try again.'; }
        }
    }
}
