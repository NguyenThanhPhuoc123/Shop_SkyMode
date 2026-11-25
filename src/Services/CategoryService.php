<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\CategoryRepository;

final class CategoryService
{
    public function __construct(private ?CategoryRepository $categories = null)
    {
        $this->categories = $categories ?? new CategoryRepository();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allOrdered(): array
    {
        return $this->categories->allOrderedByName();
    }

    /**
     * Nhóm danh mục theo giới tính: nam / nu / unisex (kèm ảnh preview sản phẩm).
     *
     * @return array{nam: array<int, array<string, mixed>>, nu: array<int, array<string, mixed>>, unisex: array<int, array<string, mixed>>}
     */
    public function groupedByGender(): array
    {
        $groups = ['nam' => [], 'nu' => [], 'unisex' => []];
        foreach ($this->categories->allWithPreview() as $cat) {
            $gender = (string) ($cat['gender'] ?? 'unisex');
            if (!isset($groups[$gender])) {
                $gender = 'unisex';
            }
            $groups[$gender][] = $cat;
        }
        return $groups;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->categories->findBySlug($slug);
    }

    /**
     * @return array{categories: array<int, array<string, mixed>>, total_pages: int, page: int, search: string}
     */
    public function adminList(string $search, int $page, int $limit = 10): array
    {
        $safePage = max(1, $page);
        $offset = ($safePage - 1) * $limit;
        $result = $this->categories->paginate($search, $limit, $offset);

        return [
            'categories' => $result['items'],
            'total_pages' => (int) ceil($result['total'] / $limit),
            'page' => $safePage,
            'search' => $search,
        ];
    }

    public function save(int $id, string $name, string $slug, string $gender = 'unisex'): void
    {
        $safeGender = in_array($gender, ['nam', 'nu', 'unisex'], true) ? $gender : 'unisex';
        if ($id > 0) {
            $this->categories->update($id, $name, $slug, $safeGender);
            Session::set('success', 'Cập nhật loại sản phẩm thành công!');
            return;
        }

        $this->categories->create($name, $slug, $safeGender);
        Session::set('success', 'Thêm loại sản phẩm mới thành công!');
    }

    public function delete(int $id): void
    {
        $this->categories->delete($id);
        Session::set('success', 'Đã xóa loại sản phẩm thành công!');
    }
}
