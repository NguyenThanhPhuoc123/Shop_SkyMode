<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Models\User;
use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(
        private ?UserRepository $users = null,
        private ?UploadService $uploads = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->uploads = $uploads ?? new UploadService();
    }

    /**
     * @return array{ok: bool, user?: array<string, mixed>, error?: string}
     */
    public function attemptLogin(string $email, string $password): array
    {
        $userRow = $this->users->findByEmail(trim($email));
        if ($userRow === null || !password_verify($password, (string) $userRow['password'])) {
            return ['ok' => false, 'error' => 'Email hoặc mật khẩu không chính xác!'];
        }

        $user = User::fromArray($userRow);
        $sessionData = $user->toSessionArray();
        Session::set('user', $sessionData);

        return ['ok' => true, 'user' => $sessionData];
    }

    /**
     * @return array{ok: bool, error?: string, success?: string}
     */
    public function register(string $fullName, string $email, string $password, string $phone, string $address): array
    {
        $cleanEmail = trim($email);
        if ($this->users->emailExists($cleanEmail)) {
            return ['ok' => false, 'error' => 'Email này đã được sử dụng!'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->users->create(trim($fullName), $cleanEmail, $hash, trim($phone), trim($address), 'user');

        return ['ok' => true, 'success' => 'Đăng ký thành công! Đang chuyển hướng...'];
    }

    public function logout(): void
    {
        Session::destroy();
    }

    /**
     * @param array<string, mixed>|null $avatarFile
     */
    public function updateProfile(string $fullName, string $phone, string $address, ?array $avatarFile): string
    {
        $user = Session::user();
        if ($user === null) {
            return '';
        }

        $avatar = (string) ($user['avatar'] ?? 'default-avatar.png');
        $uploaded = $this->uploads->storeSingle($avatarFile);
        if ($uploaded !== null) {
            $avatar = $uploaded;
        }

        $updated = $this->users->updateProfile((int) $user['id'], $fullName, $phone, $address, $avatar);
        if ($updated) {
            $user['full_name'] = $fullName;
            $user['phone'] = $phone;
            $user['address'] = $address;
            $user['avatar'] = $avatar;
            Session::set('user', $user);
            return 'Cập nhật thông tin thành công!';
        }

        return '';
    }
}
