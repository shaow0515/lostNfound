<?php
// Module owner: Lim Zhan Li
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Models\User;
use App\Services\UserValidator;
use App\Services\ActivityLogService;
use App\Services\SystemSettingsService;
use App\Services\PasswordResetService;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\QueryException;

class UserController
{
    public function register(): void
    {
        if (userId() && (currentUser() || (config('app.demo_mode') && in_array(userId(), ['DEMO001', 'DEMO002'], true)))) { redirect(); }
        if (userId()) { clearUserSession(); }
        try { $registrationEnabled = (new SystemSettingsService())->get()['registration_enabled'] === '1'; }
        catch (\Throwable) { throw new HttpException(503, 'Registration is temporarily unavailable. Please try again later.'); }
        if (!$registrationEnabled) { throw new HttpException(403, 'Student registration is currently disabled.'); }
        $data = ['user_id' => '', 'full_name' => '', 'email' => '', 'phone' => ''];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            [$data, $errors] = (new UserValidator())->registration($_POST);
            if (!$errors) {
                try {
                    $user = DB::connection()->transaction(function () use ($data) {
                        try { $enabled = (new SystemSettingsService())->get(true)['registration_enabled'] === '1'; }
                        catch (\Throwable) { throw new HttpException(503, 'Registration is temporarily unavailable. Please try again later.'); }
                        if (!$enabled) { throw new HttpException(403, 'Student registration is currently disabled.'); }
                        try { $user = User::create($data + ['role' => 'Student', 'status' => 'Active']); }
                        catch (QueryException $error) {
                            if (($error->errorInfo[1] ?? null) === 1062) { throw new HttpException(409, 'That user ID or email address is already registered.'); }
                            throw $error;
                        }
                        (new ActivityLogService())->record($user->user_id, 'user.registered', $user->user_id);
                        $user->refresh();
                        if (!sessionVersionMatches($user->session_version, $user->session_version)) { throw new \RuntimeException('Session version is unavailable.'); }
                        return $user;
                    });
                } catch (HttpException $error) {
                    if ($error->status !== 409) { throw $error; }
                    $errors['account'] = $error->getMessage();
                }
                if (!$errors) {
                    establishUserSession($user);
                    flash('Your Student account has been created.');
                    redirect('profile');
                }
            }
        }
        view('users/register', compact('data', 'errors'));
    }

    public function login(): void
    {
        if (userId() && (currentUser() || (config('app.demo_mode') && in_array(userId(), ['DEMO001', 'DEMO002'], true)))) { redirect(); }
        if (userId()) { clearUserSession(); }
        $errors = [];
        $identifier = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            if (config('app.demo_mode') && requestString($_POST, 'demo_user_id') !== '') {
                if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
                    throw new HttpException(403, 'Demo access is available only on this computer.');
                }
                $id = requestString($_POST, 'demo_user_id');
                if (!in_array($id, ['DEMO001', 'DEMO002'], true)) {
                    throw new HttpException(403, 'This demo account is not available.');
                }
                $user = (new \App\Services\UserApiClient())->fetch($id);
                session_regenerate_id(true);
                $_SESSION[config('app.user_session_key')] = $user['userId'];
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                redirect();
            }
            $identifier = requestString($_POST, 'identifier');
            $password = (string) ($_POST['password'] ?? '');
            $user = User::findByIdentifier($identifier);
            if (!$user || !$user->isActive() || !password_verify($password, $user->getRawOriginal('password_hash'))) {
                $errors['login'] = 'Invalid credentials or inactive account.';
            } else {
                try {
                    $authenticated = DB::connection()->transaction(function () use ($user, $password): bool {
                        $locked = User::where('user_id', $user->user_id)->lockForUpdate()->first();
                        if (!$locked || !$locked->isActive() || !password_verify($password, $locked->getRawOriginal('password_hash'))) { return false; }
                        if (password_needs_rehash($locked->getRawOriginal('password_hash'), PASSWORD_DEFAULT)) {
                            $locked->password_hash = password_hash($password, PASSWORD_DEFAULT);
                            $locked->save();
                        }
                        (new ActivityLogService())->record($locked->user_id, 'user.login');
                        establishUserSession($locked);
                        return true;
                    });
                } catch (\Throwable $error) { clearUserSession(); throw $error; }
                if ($authenticated) { redirect(); }
                $errors['login'] = 'Invalid credentials or inactive account.';
            }
        }
        view('login', compact('errors', 'identifier'));
    }

    public function logout(): void
    {
        verifyCsrf();
        try {
            $id = userId();
            if ($id && !(config('app.demo_mode') && in_array($id, ['DEMO001', 'DEMO002'], true))) {
                $user = currentUser();
                if ($user) { (new ActivityLogService())->record($user->user_id, 'user.logout'); }
            }
        } catch (\Throwable) {
            error_log('TULFMS: logout audit recording failed.');
        } finally { clearUserSession(); }
        redirect('login');
    }

    public function profile(): void
    {
        $user = requireActiveUser();
        $data = $user->only(['full_name', 'email', 'phone']);
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            [$data, $errors] = (new UserValidator())->profile($_POST);
            if (!$errors && User::where('email', $data['email'])->where('user_id', '!=', $user->user_id)->exists()) {
                $errors['email'] = 'That email address is already registered.';
            }
            if (!$errors) {
                DB::connection()->transaction(function () use ($user, $data): void {
                    $user->fill($data)->save();
                    (new ActivityLogService())->record($user->user_id, 'user.profile_updated', $user->user_id);
                });
                flash('Your profile has been updated.');
                redirect('profile');
            }
        }
        view('users/profile', compact('user', 'data', 'errors'));
    }

    public function account(): void
    {
        $user = requireActiveUser();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $data = [];
            $validator = new UserValidator();
            $validator->password($_POST, $errors, $data, true);
            if (!isset($errors['current_password']) && !password_verify((string) $_POST['current_password'], $user->getRawOriginal('password_hash'))) {
                $errors['current_password'] = 'Current password is incorrect.';
            }
            if (!$errors) {
                DB::connection()->transaction(function () use ($user, $data): void {
                    $locked = User::where('user_id', $user->user_id)->lockForUpdate()->first();
                    if (!$locked || $locked->getRawOriginal('password_hash') !== $user->getRawOriginal('password_hash')) {
                        throw new HttpException(409, 'Your password changed. Please try again.');
                    }
                    $locked->password_hash = $data['password_hash'];
                    $locked->save();
                    PasswordResetService::invalidate($user->user_id);
                    (new ActivityLogService())->record($user->user_id, 'user.password_changed', $user->user_id);
                });
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                flash('Your password has been updated.');
                redirect('account');
            }
        }
        view('users/account', compact('user', 'errors'));
    }

    public function users(): void
    {
        requireRole('Administrator');
        $users = User::orderBy('created_at')->get();
        view('users/manage', compact('users'));
    }

    public function updateUser(): void
    {
        $actor = requireRole('Administrator');
        verifyCsrf();
        $id = requestString($_POST, 'user_id');
        $role = requestString($_POST, 'role');
        $status = requestString($_POST, 'status');
        if (!in_array($role, User::ROLES, true) || !in_array($status, User::STATUSES, true)) {
            throw new HttpException(422, 'Invalid role or account status.');
        }
        if ($id === $actor->user_id) {
            throw new HttpException(403, 'Administrators cannot change their own role or account status.');
        }
        DB::connection()->transaction(function () use ($id, $role, $status, $actor): void {
            $target = User::where('user_id', $id)->lockForUpdate()->first();
            if (!$target) { throw new HttpException(404, 'User not found.'); }
            if ($target->role === 'Administrator' && $target->status === 'Active' && ($role !== 'Administrator' || $status !== 'Active')) {
                $remaining = User::where('role', 'Administrator')->where('status', 'Active')->where('user_id', '!=', $id)->lockForUpdate()->count();
                if ($remaining === 0) { throw new HttpException(409, 'At least one active Administrator account is required.'); }
            }
            $roleChanged = $target->role !== $role;
            $statusChanged = $target->status !== $status;
            $target->role = $role;
            $target->status = $status;
            $target->save();
            $audit = new ActivityLogService();
            if ($roleChanged) { $audit->record($actor->user_id, 'user.role_changed', $target->user_id); }
            if ($statusChanged) { $audit->record($actor->user_id, 'user.status_changed', $target->user_id); }
        });
        flash('User role and account status updated.');
        redirect('admin/users');
    }
}
