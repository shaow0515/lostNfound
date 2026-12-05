<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/UserValidator.php';

use App\Services\UserValidator;

$validator = new UserValidator();
[$valid, $validErrors] = $validator->registration([
    'user_id' => '25wmr09877', 'full_name' => 'Test Student', 'email' => 'TEST@example.com',
    'phone' => '+60 12-345 6789', 'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery',
]);
if ($validErrors || $valid['user_id'] !== '25WMR09877' || $valid['email'] !== 'test@example.com' || !password_verify('correct-horse-battery', $valid['password_hash'])) {
    throw new RuntimeException('Expected valid registration data to be normalized and hashed.');
}
[, $invalidErrors] = $validator->registration([
    'user_id' => 'bad id!', 'full_name' => 'A', 'email' => 'not-an-email',
    'password' => 'short', 'password_confirmation' => 'different',
]);
foreach (['user_id', 'full_name', 'email', 'password'] as $key) {
    if (!isset($invalidErrors[$key])) { throw new RuntimeException('Missing expected validation error: ' . $key); }
}
echo "User validation checks passed.\n";
