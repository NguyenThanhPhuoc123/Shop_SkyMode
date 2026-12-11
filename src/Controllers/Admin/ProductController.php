<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\FlashSaleService;
use App\Services\ProductService;

final class ProductController
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $page = (int) $request->query('page', 1);
        $productService = new ProductService();
        $data = $productService->adminList($search, $page, 10);
        $data['msg'] = (string) Session::pull('success', '');
        $data['flash_sale'] = FlashSaleService::getConfig();
        $data['flash_sale_active'] = FlashSaleService::isActive();
        $data['flash_sale_expired'] = FlashSaleService::isExpired();
        $data['flash_sale_ends_input'] = FlashSaleService::endsAtInputValue();
        $data['sale_product_count'] = $productService->countOnSale();

        return View::render('admin/products', $request, $data);
    }

    public function toggleFlashSale(Request $request): Response
    {
        $current = FlashSaleService::getConfig();
        $targetEnabled = !FlashSaleService::isActive();
        $endsAt = $current['ends_at'];

        // Nếu đang bật lại nhưng thời gian kết thúc cũ đã qua thì tự xóa hạn cũ để Flash Sale chạy ngay
        if ($targetEnabled && $endsAt !== '') {
            $ts = strtotime($endsAt);
            if ($ts !== false && $ts <= time()) {
                $endsAt = '';
            }
        }

        FlashSaleService::saveConfig($targetEnabled, $current['title'], $endsAt);
        Session::set('success', $targetEnabled ? 'Đã BẬT chương trình FLASH SALE!' : 'Đã TẮT chương trình FLASH SALE!');

        return Response::redirect($request->url('/admin/products'));
    }

    public function saveFlashSale(Request $request): Response
    {
        $enabled = (string) $request->input('enabled', '0') === '1';
        $title = (string) $request->input('title', 'FLASH SALE');
        $endsAt = (string) $request->input('ends_at', '');

        FlashSaleService::saveConfig($enabled, $title, $endsAt);
        Session::set(
            'success',
            $enabled ? 'Đã lưu cài đặt & BẬT FLASH SALE!' : 'Đã lưu cài đặt (FLASH SALE đang tắt).',
        );

        return Response::redirect($request->url('/admin/products'));
    }

    public function save(Request $request): Response
    {
        (new ProductService())->adminSave(
            [
                'id' => $request->input('id', 0),
                'category_id' => $request->input('category_id'),
                'name' => $request->input('name', ''),
                'slug' => $request->input('slug', ''),
                'price' => $request->input('price', '0'),
                'discount_percent' => $request->input('discount_percent', 0),
                'size' => $request->input('size', ''),
                'color' => $request->input('color', ''),
                'description' => $request->input('description', ''),
                'stock_quantity' => $request->input('stock_quantity', 0),
                'size_stocks' => $request->input('size_stocks', []),
            ],
            $request->file('main_image'),
            $request->file('demo_images'),
        );

        return Response::redirect($request->url('/admin/products'));
    }

    public function handleGetAction(Request $request): Response
    {
        $deleteImgId = (int) $request->query('delete_img', 0);
        if ($deleteImgId > 0) {
            (new ProductService())->deleteDemoImage($deleteImgId);
            return Response::json(['status' => 'success']);
        }

        $deleteId = (int) $request->query('delete', 0);
        if ($deleteId > 0) {
            (new ProductService())->deleteProduct($deleteId);
        }

        return Response::redirect($request->url('/admin/products'));
    }

    public function demoImages(Request $request): Response
    {
        $productId = (int) $request->query('id', 0);
        return Response::json((new ProductService())->getDemoImages($productId));
    }
}
