<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Controllers;

use App\Core\HttpException;
use App\Services\UserApiClient;

class AuthController
{
    public function login(): void
    {
        if (userId()) { redirect(); }
        if (config('app.demo_mode') && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
            throw new HttpException(403, 'Demo access is available only on this computer.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            if (!config('app.demo_mode')) { throw new HttpException(403, 'Sign in through the shared User Management module.'); }
            $id = requestString($_POST, 'user_id');
            $user = (new UserApiClient())->fetch($id);
            session_regenerate_id(true);
            $_SESSION[config('app.user_session_key')] = $user['userId'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirect();
        }
        view('login');
    }

    public function logout(): void
    {
        verifyCsrf();
        unset($_SESSION[config('app.user_session_key')]);
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        redirect('login');
    }
}
