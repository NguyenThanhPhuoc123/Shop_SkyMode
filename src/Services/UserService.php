<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\UserRepository;

final class UserService
{
    public function __construct(
        private ?UserRepository $users = null,
        private ?UploadService $uploads = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->uploads = $uploads ?? new UploadService();
    }

    /**
     * @return array<string, mixed>
     */
    public function adminList(string $search, int $page, int $limit = 10): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->users->adminPaginate($search, $limit, $offset);

        return [
            'users' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'search' => $search,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $avatarFile
     */
    public function adminSave(array $input, ?array $avatarFile): void
    {
        $id = (int) ($input['id'] ?? 0);
        $fullName = (string) ($input['full_name'] ?? '');
        $email = (string) ($input['email'] ?? '');
        $phone = (string) ($input['phone'] ?? '');
        $role = (string) ($input['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $password = (string) ($input['password'] ?? '');

        $uploadedAvatar = $this->uploads->storeSingle($avatarFile);

        if ($id > 0) {
            $this->users->adminUpdate($id, $fullName, $email, $phone, $role, $uploadedAvatar);
            if ($password !== '') {
                $this->users->updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
            }
            Session::set('success', 'Cập nhật tài khoản thành công!');
            return;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->users->create(
            $fullName,
            $email,
            $hash,
            $phone,
            null,
            $role,
            $uploadedAvatar ?? 'default-avatar.png'
        );
        Session::set('success', 'Thêm người dùng mới thành công!');
    }

    public function delete(int $id): void
    {
        $this->users->delete($id);
        Session::set('success', 'Đã xóa người dùng khỏi hệ thống!');
    }
}
