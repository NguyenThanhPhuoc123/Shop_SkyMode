<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\CouponService;

final class CouponController
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $page = (int) $request->query('page', 1);
        $data = (new CouponService())->adminList($search, $page, 10);
        $data['msg'] = (string) Session::pull('success', '');

        return View::render('admin/coupons', $request, $data);
    }

    public function save(Request $request): Response
    {
        (new CouponService())->adminSave([
            'id' => $request->input('id', 0),
            'code' => $request->input('code', ''),
            'discount_type' => $request->input('discount_type', 'percent'),
            'discount_value' => $request->input('discount_value', '0'),
            'min_order_amount' => $request->input('min_order_amount', '0'),
            'max_uses' => $request->input('max_uses', ''),
            'expires_at' => $request->input('expires_at', ''),
            'is_active' => $request->input('is_active', 0),
        ]);

        return Response::redirect($request->url('/admin/coupons'));
    }

    public function delete(Request $request): Response
    {
        $id = (int) $request->query('delete', 0);
        if ($id > 0) {
            (new CouponService())->delete($id);
        }

        return Response::redirect($request->url('/admin/coupons'));
    }
}
