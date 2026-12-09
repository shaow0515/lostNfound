<?php

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Registration, login, logout and login throttling.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

namespace App\Modules\Module1\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Modules\Module1\Models\User;

class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        return $this->view('Module1.auth/login', ['title' => 'Sign in'], 'auth');
    }

    public function login(Request $request): Response
    {
        $attempts = Session::get('login_attempts', []);
        $attempts = is_array($attempts) ? $attempts : [];
        $now = time();
        $attempts = array_values(array_filter(
            $attempts,
            static fn (mixed $time): bool => is_numeric($time) && (int) $time > $now - 600
        ));

        if (count($attempts) >= 5) {
            Logger::security('Login throttled after repeated failures.', ['email' => $request->string('email')]);
            $this->flashError('Too many failed login attempts. Please wait 10 minutes and try again.');

            return $this->redirect('/login');
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:150',
            'password' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->validationRedirect('/login', $validator->errors(), [
                'email' => $request->string('email'),
            ], 'Please enter your email address and password.');
        }

        $email = $request->string('email');
        $password = (string) $request->input('password', '');

        if (!Auth::attempt($email, $password)) {
            $attempts[] = $now;
            Session::put('login_attempts', $attempts);
            Logger::security('Failed login attempt.', ['email' => $email]);

            return $this->validationRedirect('/login', [
                'email' => ['The email address or password is incorrect.'],
            ], ['email' => $email], 'The email address or password is incorrect.');
        }

        Session::forget('login_attempts');
        $intended = Session::get('intended_path');
        Session::forget('intended_path');
        $this->flashSuccess('Welcome back, ' . (Auth::user()?->name ?? 'user') . '.');

        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            return $this->redirect($intended);
        }

        return $this->redirect('/dashboard');
    }

    public function showRegister(Request $request): Response
    {
        return $this->view('Module1.auth/register', ['title' => 'Create an account'], 'auth');
    }

    public function register(Request $request): Response
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|phone|max:30',
            'password' => 'required|string|min:8|max:72|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->validationRedirect('/register', $validator->errors(), [
                'name' => $request->string('name'),
                'email' => $request->string('email'),
                'phone' => $request->string('phone'),
            ], 'Please correct the highlighted fields.');
        }

        $email = strtolower($request->string('email'));

        if (User::query()->where('email', $email)->exists()) {
            return $this->validationRedirect('/register', [
                'email' => ['An account with this email address already exists.'],
            ], [
                'name' => $request->string('name'),
                'email' => $email,
                'phone' => $request->string('phone'),
            ], 'An account with this email address already exists.');
        }

        $user = User::create([
            'name' => $request->string('name'),
            'email' => $email,
            'password_hash' => password_hash((string) $request->input('password'), PASSWORD_DEFAULT),
            'role' => 'student',
            'phone' => $request->string('phone') !== '' ? $request->string('phone') : null,
            'student_staff_id' => null,
            'is_active' => 1,
        ]);

        Auth::login($user);
        $this->flashSuccess('Your account has been created. Welcome to TULFMS.');

        return $this->redirect('/dashboard');
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        Session::flash('success', 'You have been logged out.');

        return $this->redirect('/login');
    }
}
