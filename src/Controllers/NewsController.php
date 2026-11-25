<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\NewsService;

final class NewsController
{
    public function index(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $data = (new NewsService())->storefrontList($page, 6);

        return View::render('shop/news', $request, $data);
    }

    public function detail(Request $request): Response
    {
        $slug = (string) $request->query('slug', '');
        $detail = (new NewsService())->detailBySlug($slug);
        if ($detail === null) {
            return Response::redirect($request->url('/news'));
        }

        return View::render('shop/news-detail', $request, [
            'n' => $detail['article'],
            'recent_news' => $detail['recent_news'],
        ]);
    }
}
