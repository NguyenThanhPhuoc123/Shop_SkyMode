<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\OrderService;

final class OrderController
{
    public function index(Request $request): Response
    {
        $user = Session::user();
        $page = (int) $request->query('page', 1);

        $data = (new OrderService())->userOrders((int) $user['id'], $page, 5);
        $data['flash_info'] = (string) Session::pull('orders_flash_info', '');
        $data['flash_error'] = (string) Session::pull('orders_flash_error', '');
        return View::render('shop/my-orders', $request, $data);
    }

    public function detail(Request $request): Response
    {
        $user = Session::user();
        $orderId = (int) $request->query('id', 0);
        $items = (new OrderService())->customerOrderDetails($orderId, (int) $user['id'], Session::isAdmin());

        return Response::json($items);
    }

    public function cancel(Request $request): Response
    {
        $user = Session::user();
        $cancelId = (int) $request->query('cancel', 0);

        if ($cancelId > 0) {
            (new OrderService())->cancelUserOrder($cancelId, (int) $user['id']);
        }

        return Response::redirect($request->url('/my-orders'));
    }
}
