<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\NewsService;

final class NewsController
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $page = (int) $request->query('page', 1);
        $data = (new NewsService())->adminList($search, $page, 8);
        $data['msg'] = (string) Session::pull('success', '');

        return View::render('admin/news', $request, $data);
    }

    public function save(Request $request): Response
    {
        $user = Session::user();
        (new NewsService())->adminSave(
            [
                'id' => $request->input('id', 0),
                'title' => $request->input('title', ''),
                'slug' => $request->input('slug', ''),
                'summary' => $request->input('summary', ''),
                'content' => $request->input('content', ''),
            ],
            $request->file('thumbnail'),
            (int) ($user['id'] ?? 1),
        );

        return Response::redirect($request->url('/admin/news'));
    }

    public function delete(Request $request): Response
    {
        $id = (int) $request->query('delete', 0);
        if ($id > 0) {
            (new NewsService())->delete($id);
        }

        return Response::redirect($request->url('/admin/news'));
    }
}
