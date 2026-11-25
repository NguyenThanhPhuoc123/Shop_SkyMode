<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\CategoryService;
use App\Services\FlashSaleService;
use App\Services\NewsService;
use App\Services\ProductService;
use App\Services\ReviewService;

final class HomeController
{
    public function index(Request $request): Response
    {
        $productService = new ProductService();
        $flashSale = FlashSaleService::getConfig();
        $flashSaleActive = FlashSaleService::isActive();
        $cats = (new CategoryService())->allOrdered();
        $saleProds = $flashSaleActive ? $productService->onSale(8) : [];
        $prods = $productService->latest(8);
        $news = (new NewsService())->latest(3);
        $reviewSummaries = (new ReviewService())->summariesForProductList(array_merge($saleProds, $prods));

        return View::render('shop/home', $request, [
            'cats' => $cats,
            'sale_prods' => $saleProds,
            'flash_sale' => $flashSale,
            'flash_sale_active' => $flashSaleActive,
            'flash_sale_end_ts' => FlashSaleService::effectiveEndTimestamp(),
            'flash_sale_has_deadline' => $flashSale['ends_at'] !== '',
            'prods' => $prods,
            'news' => $news,
            'review_summaries' => $reviewSummaries,
        ]);
    }
}
