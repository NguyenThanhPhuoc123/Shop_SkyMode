<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\OrderService;

final class OrderController
{
    public function index(Request $request): Response
    {
        $statusFilter = (string) $request->query('status', '');
        $page = (int) $request->query('page', 1);
        $data = (new OrderService())->adminOrders($statusFilter, $page, 8);

        return View::render('admin/orders', $request, $data);
    }

    public function printOrder(Request $request): Response
    {
        $id = (int) $request->query('id', 0);
        $invoice = (new OrderService())->invoiceData($id);
        if ($invoice['order'] === null) {
            return Response::redirect($request->url('/admin/orders'));
        }

        return View::render('admin/print-order', $request, [
            'id' => $id,
            'o' => $invoice['order'],
            'details' => $invoice['details'],
        ]);
    }

    public function ajax(Request $request): Response
    {
        $action = (string) $request->query('action', '');
        $service = new OrderService();

        if ($action === 'get_detail') {
            $id = (int) $request->query('id', 0);
            return Response::json($service->adminOrderDetail($id));
        }

        if ($action === 'update_status') {
            $id = (int) $request->input('id', 0);
            $status = (string) $request->input('status', '');
            $ok = $service->updateStatus($id, $status);
            return Response::json(['status' => $ok ? 'success' : 'error'], $ok ? 200 : 400);
        }

        return Response::json(['error' => 'Hành động không hợp lệ.'], 400);
    }
}
