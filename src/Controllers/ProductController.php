<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\FlashSaleService;
use App\Services\ProductService;
use App\Services\ReviewService;

final class ProductController
{
    public function index(Request $request): Response
    {
        $catParam = (string) $request->query('category', '');
        $catId = $catParam !== '' ? (int) $catParam : null;
        $gender = (string) $request->query('gender', '');
        $onlySale = (string) $request->query('sale', '') === '1';
        $search = (string) $request->query('search', '');
        $minPrice = (float) $request->query('min_price', 0);
        $maxPrice = (float) $request->query('max_price', 0);
        $page = (int) $request->query('page', 1);

        $data = (new ProductService())->listCatalog(
            $catId,
            $search,
            $minPrice,
            $maxPrice,
            $page,
            6,
            $gender !== '' ? $gender : null,
            $onlySale,
        );
        $data['review_summaries'] = (new ReviewService())->summariesForProductList($data['products']);

        return View::render('shop/products', $request, $data);
    }

    public function category(Request $request): Response
    {
        $slug = (string) $request->query('slug', '');
        $minPrice = (float) $request->query('min_price', 0);
        $maxPrice = (float) $request->query('max_price', 0);
        $page = (int) $request->query('page', 1);

        $data = (new ProductService())->listByCategorySlug($slug, $minPrice, $maxPrice, $page, 9);
        if ($data === null) {
            return Response::redirect($request->url('/products'));
        }

        $data['review_summaries'] = (new ReviewService())->summariesForProductList($data['products']);
        return View::render('shop/category', $request, $data);
    }

    public function detail(Request $request): Response
    {
        $slug = (string) $request->query('slug', '');
        $productService = new ProductService();
        $detail = $productService->detailBySlug($slug);
        if ($detail === null) {
            return Response::redirect($request->url('/'));
        }

        $product = $detail['product'];
        $reviewService = new ReviewService();
        $reviewData = $reviewService->forProduct((int) $product['id'], Session::user());
        $relatedProducts = $productService->relatedForProduct($product, 4);
        $relatedReviewSummaries = $reviewService->summariesForProductList($relatedProducts);
        $sizeStocks = is_array($product['size_stocks'] ?? null) ? $product['size_stocks'] : [];

        return View::render('shop/product-detail', $request, [
            'p' => $product,
            'images' => $detail['images'],
            'size_options' => ProductService::parseOptions((string) ($product['size'] ?? ''), true),
            'size_stocks' => $sizeStocks,
            'color_options' => ProductService::parseOptions((string) ($product['color'] ?? ''), false),
            'review_data' => $reviewData,
            'related_products' => $relatedProducts,
            'related_review_summaries' => $relatedReviewSummaries,
            'flash_sale_active' => FlashSaleService::isActive(),
        ]);
    }
}
