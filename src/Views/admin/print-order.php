<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>In hóa đơn <?= (int) $id ?></title>
    <link rel="icon" type="image/jpeg" href="<?= $e($uploadUrl('logo.jpg')) ?>?v=20261122">
    <style>
        @media print { .btn-print { display: none; } }
        body { font-family: 'Times New Roman', Times, serif; padding: 50px; background: #fff; }
        .invoice-box { border: 1px solid #eee; padding: 40px; border-radius: 20px; max-width: 800px; margin: auto; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 30px; }
        th, td { border: 1px solid #eee; padding: 15px; text-align: left; }
        th { background: #f9f9f9; }
        .total { text-align: right; margin-top: 30px; font-size: 1.5rem; font-weight: bold; color: #075fb8; }
    </style>
    <link rel="stylesheet" href="<?= $e($asset('css/admin-refresh.css?v=20260706fashion1')) ?>">
</head>
<body onload="window.print()">
    <div class="invoice-box">
        <div class="head">
            <div>
                <h1 style="margin:0">SKYMODE</h1>
                <p>Thời trang cao cấp 2026</p>
            </div>
            <div style="text-align:right">
                <h4 style="margin:0">MÃ ĐƠN: <?= (int) $id ?></h4>
                <p><?= $e($o['created_at']) ?></p>
            </div>
        </div>
        <div style="margin-top:30px">
            <p><strong>Khách hàng:</strong> <?= $e($o['full_name'] ?: ($o['account_full_name'] ?? '')) ?></p>
            <p><strong>Số điện thoại:</strong> <?= $e($o['phone']) ?></p>
            <p><strong>Địa chỉ:</strong> <?= $e($o['address']) ?></p>
            <p><strong>Phương thức thanh toán:</strong> <?= $e(\App\Models\Order::paymentMethodLabel($o['payment_method'] ?? 'cod')) ?></p>
        </div>
        <table>
            <thead>
                <tr><th>Sản phẩm</th><th>Giá</th><th>SL</th><th>Thành tiền</th></tr>
            </thead>
            <tbody>
                <?php foreach ($details as $d): ?>
                <tr>
                    <td>
                        <?= $e($d['name']) ?>
                        <?php if (!empty($d['selected_size']) || !empty($d['selected_color'])): ?>
                            <div style="font-size:0.85rem;color:#666;">
                                <?= $e(implode(' • ', array_filter([!empty($d['selected_size']) ? 'Size ' . $d['selected_size'] : '', (string) ($d['selected_color'] ?? '')]))) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format((float) $d['price']) ?></td>
                    <td><?= (int) $d['quantity'] ?></td>
                    <td><?= number_format((float) $d['price'] * (int) $d['quantity']) ?>đ</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!empty($o['coupon_code']) && (float) ($o['discount_amount'] ?? 0) > 0): ?>
        <div style="text-align:right;margin-top:15px;color:#079455;font-weight:bold;">
            Giảm giá (<?= $e($o['coupon_code']) ?>): -<?= number_format((float) $o['discount_amount']) ?>đ
        </div>
        <?php endif; ?>
        <div class="total">Tổng cộng: <?= number_format((float) $o['total_amount']) ?>đ</div>
    </div>
</body>
</html>
