<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

final class AuthController
{
    public function showLogin(Request $request): Response
    {
        $user = Session::user();
        if ($user !== null) {
            return Response::redirect($request->url(($user['role'] ?? '') === 'admin' ? '/admin' : '/'));
        }

        return View::render('auth/login', $request, ['error' => '']);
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
