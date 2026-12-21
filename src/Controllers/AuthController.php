<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\PasswordResetService;

final class AuthController
{
    public function showLogin(Request $request): Response
    {
        $user = Session::user();
        if ($user !== null) {
            return Response::redirect($request->url(($user['role'] ?? '') === 'admin' ? '/admin' : '/'));
        }

        $success = (string) Session::get('auth_flash_success', '');
        if ($success !== '') {
            Session::remove('auth_flash_success');
        }

        return View::render('auth/login', $request, [
            'error' => '',
            'success' => $success,
        ]);
    }

    public function login(Request $request): Response
    {
        $result = (new AuthService())->attemptLogin(
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
        );

        if ($result['ok']) {
            $role = (string) ($result['user']['role'] ?? 'user');
            return Response::redirect($request->url($role === 'admin' ? '/admin' : '/'));
        }

        return View::render('auth/login', $request, [
            'error' => (string) ($result['error'] ?? 'Đăng nhập thất bại!'),
            'success' => '',
        ]);
    }

    public function showRegister(Request $request): Response
    {
        return View::render('auth/register', $request, [
            'success' => '',
            'error' => '',
        ]);
    }

    public function register(Request $request): Response
    {
        $result = (new AuthService())->register(
            (string) $request->input('full_name', ''),
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
            (string) $request->input('phone', ''),
            (string) $request->input('address', ''),
        );

        return View::render('auth/register', $request, [
            'success' => (string) ($result['success'] ?? ''),
            'error' => (string) ($result['error'] ?? ''),
        ]);
    }

    public function showForgotPassword(Request $request): Response
    {
        $user = Session::user();
        if ($user !== null) {
            return Response::redirect($request->url(($user['role'] ?? '') === 'admin' ? '/admin' : '/'));
        }

        return View::render('auth/forgot-password', $request, [
            'error' => '',
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function requestPasswordReset(Request $request): Response
    {
        $email = trim((string) $request->input('email', ''));
        $result = (new PasswordResetService())->requestReset($email);

        if (!$result['ok']) {
            return View::render('auth/forgot-password', $request, [
                'error' => (string) ($result['error'] ?? 'Không thể tạo yêu cầu đặt lại mật khẩu!'),
                'email' => $email,
            ]);
        }

        Session::set('password_reset_context', [
            'email' => (string) ($result['email'] ?? $email),
            'delivery' => (string) ($result['delivery'] ?? 'email'),
            'message' => (string) ($result['message'] ?? ''),
            'expires_at' => (string) ($result['expires_at'] ?? ''),
        ]);

        return Response::redirect($request->url('/reset-password'));
    }

    public function showResetPassword(Request $request): Response
    {
        $user = Session::user();
        if ($user !== null) {
            return Response::redirect($request->url(($user['role'] ?? '') === 'admin' ? '/admin' : '/'));
        }

        $ctx = Session::get('password_reset_context', []);
        if (!is_array($ctx)) {
            $ctx = [];
        }

        return View::render('auth/reset-password', $request, [
            'error' => '',
            'email' => (string) ($ctx['email'] ?? $request->query('email', '')),
            'info_message' => (string) ($ctx['message'] ?? ''),
            'expires_at' => (string) ($ctx['expires_at'] ?? ''),
        ]);
    }

    public function resetPassword(Request $request): Response
    {
        $email = trim((string) $request->input('email', ''));
        $otp = (string) $request->input('otp', '');
        $newPassword = (string) $request->input('password', '');
        $confirmPassword = (string) $request->input('password_confirm', '');

        $result = (new PasswordResetService())->resetPassword($email, $otp, $newPassword, $confirmPassword);

        if ($result['ok']) {
            Session::remove('password_reset_context');
            Session::set(
                'auth_flash_success',
                (string) ($result['message'] ?? 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập.'),
            );
            return Response::redirect($request->url('/login'));
        }

        $ctx = Session::get('password_reset_context', []);
        if (!is_array($ctx)) {
            $ctx = [];
        }

        return View::render('auth/reset-password', $request, [
            'error' => (string) ($result['error'] ?? 'Đặt lại mật khẩu thất bại!'),
            'email' => $email,
            'info_message' => (string) ($ctx['message'] ?? ''),
            'expires_at' => (string) ($ctx['expires_at'] ?? ''),
        ]);
    }

    public function logout(Request $request): Response
    {
        (new AuthService())->logout();
        return Response::redirect($request->url('/'));
    }

    public function showProfile(Request $request): Response
    {
        return View::render('auth/profile', $request, [
            'msg' => '',
        ]);
    }

    public function updateProfile(Request $request): Response
    {
        $msg = (new AuthService())->updateProfile(
            (string) $request->input('full_name', ''),
            (string) $request->input('phone', ''),
            (string) $request->input('address', ''),
            $request->file('avatar'),
        );

        return View::render('auth/profile', $request, [
            'msg' => $msg,
        ]);
    }
}
