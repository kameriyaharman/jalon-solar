<?php

final class Store
{
    public static function product(string $slugOrId): ?array
    {
        $col = ctype_digit($slugOrId) ? 'p.id' : 'p.slug';
        return DB::one("SELECT p.*, c.slug AS category_slug, c.name_en AS category_en, c.name_hi AS category_hi FROM products p JOIN categories c ON c.id = p.category_id WHERE $col = ? AND p.is_active = 1", [$slugOrId]);
    }

    /** Filters: category, q, volt[], cap (upto4|4to7|above7), min, max, sub, sort */
    public static function products(array $f = []): array
    {
        $where = ['p.is_active = 1'];
        $args = [];
        if (!empty($f['category'])) {
            $where[] = 'c.slug = ?';
            $args[] = $f['category'];
        }
        if (!empty($f['q'])) {
            $where[] = '(p.name_en LIKE ? OR p.name_hi LIKE ? OR p.model LIKE ? OR p.tagline_en LIKE ? OR c.name_en LIKE ?)';
            $q = '%' . $f['q'] . '%';
            array_push($args, $q, $q, $q, $q, $q);
        }
        if (!empty($f['volt'])) {
            $v = array_values(array_filter((array)$f['volt']));
            if ($v) {
                $where[] = 'p.volt IN (' . implode(',', array_fill(0, count($v), '?')) . ')';
                array_push($args, ...$v);
            }
        }
        if (!empty($f['ip'])) {
            // ip=65 → IP65 outdoor models, ip=21 → the rest (indoor IP21)
            $where[] = ($f['ip'] === '65' ? '' : 'NOT ') . "(p.name_en LIKE '%IP65%' OR COALESCE(p.badge, '') = 'IP65')";
        }
        if (!empty($f['sub'])) {
            $where[] = 'p.sub_group = ?';
            $args[] = $f['sub'];
        }
        if (!empty($f['cap'])) {
            $caps = (array)$f['cap'];
            $or = [];
            foreach ($caps as $c) {
                $or[] = match ($c) {
                    'upto4' => 'CAST(p.capacity AS DECIMAL(6,2)) <= 4',
                    '4to7' => '(CAST(p.capacity AS DECIMAL(6,2)) > 4 AND CAST(p.capacity AS DECIMAL(6,2)) <= 7)',
                    'above7' => 'CAST(p.capacity AS DECIMAL(6,2)) > 7',
                    default => '1=1',
                };
            }
            $where[] = '(' . implode(' OR ', $or) . ')';
        }
        if (isset($f['min']) && $f['min'] !== '') {
            $where[] = '(p.price IS NULL OR p.price >= ?)';
            $args[] = (float)$f['min'];
        }
        if (isset($f['max']) && $f['max'] !== '') {
            $where[] = '(p.price IS NULL OR p.price <= ?)';
            $args[] = (float)$f['max'];
        }
        if (!empty($f['bestseller'])) {
            $where[] = 'p.is_bestseller = 1';
        }
        $order = match ($f['sort'] ?? '') {
            'price_asc' => 'p.price IS NULL, p.price ASC',
            'price_desc' => 'p.price DESC',
            'new' => 'p.id DESC',
            default => 'p.sort ASC, p.id ASC',
        };
        $limit = isset($f['limit']) ? ' LIMIT ' . (int)$f['limit'] : '';
        return DB::all('SELECT p.*, c.slug AS category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where) . " ORDER BY $order$limit", $args);
    }

    public static function priceFor(array $p, ?array $user): ?float
    {
        if ($user && $user['role'] === 'dealer' && $p['dealer_price'] !== null) {
            return (float)$p['dealer_price'];
        }
        if ($p['price_on_request']) {
            return null;
        }
        return $p['price'] !== null ? (float)$p['price'] : null;
    }

    public static function toApi(array $p, ?array $user = null): array
    {
        $lang = I18n::lang();
        return [
            'id' => (int)$p['id'],
            'slug' => $p['slug'],
            'category' => $p['category_slug'] ?? null,
            'sub_group' => $p['sub_group'],
            'name' => $p['name_en'],
            'name_hi' => $p['name_hi'] ?: $p['name_en'],
            'model' => $p['model'],
            'capacity' => $p['capacity'],
            'volt' => $p['volt'],
            'tagline' => $p['tagline_en'],
            'tagline_hi' => $p['tagline_hi'],
            'price' => $p['price_on_request'] ? null : ($p['price'] !== null ? (float)$p['price'] : null),
            'mrp' => $p['mrp'] !== null ? (float)$p['mrp'] : null,
            'dealer_price' => ($user && $user['role'] === 'dealer') ? (float)$p['dealer_price'] : null,
            'your_price' => self::priceFor($p, $user),
            'price_on_request' => (bool)$p['price_on_request'],
            'unit' => $p['unit'],
            'warranty_months' => (int)$p['warranty_months'],
            'battery_type' => $p['battery_type'],
            'best_for' => $p['best_for'],
            'badge' => $p['badge'],
            'is_bestseller' => (bool)$p['is_bestseller'],
            'image' => $p['image'] ? product_img($p['image'], true) : null,
            'photos' => array_map(fn($x) => product_img($x, true), product_photos($p)),
            'specs' => $p['specs'] ? json_decode($p['specs'], true) : new stdClass(),
            'features' => $p['features'] ? json_decode($p['features'], true) : [],
            'in_stock' => (int)$p['stock'] > 0,
            'url' => url('/product/' . $p['slug']),
        ];
    }

    public static function deliveryCharge(float $subtotal, bool $dealer = false): float
    {
        if ($dealer) return 0;
        $free = (float)setting('delivery_free_above', 25000);
        return $subtotal >= $free ? 0 : (float)setting('delivery_charge', 350);
    }

    /**
     * Creates an order. $items = [[product_id, qty], ...]. Prices are always taken from the DB.
     */
    public static function createOrder(array $user, array $items, array $ship, string $payment, ?string $gstin = null, ?string $notes = null): array
    {
        $isDealer = $user['role'] === 'dealer';
        $allowed = ['upi', 'card', 'netbanking', 'emi', 'cod'];
        if ($isDealer) $allowed[] = 'credit';
        if (!in_array($payment, $allowed, true)) {
            throw new InvalidArgumentException('Choose a payment method');
        }
        if (!$items) {
            throw new InvalidArgumentException('Cart is empty');
        }
        foreach (['name', 'line', 'pincode'] as $f) {
            if (empty($ship[$f])) throw new InvalidArgumentException('Delivery address is incomplete');
        }
        $lines = [];
        $subtotal = 0;
        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? $it[0] ?? 0);
            $qty = max(1, min(1000, (int)($it['qty'] ?? $it[1] ?? 1)));
            $p = DB::one('SELECT * FROM products WHERE id = ? AND is_active = 1', [$pid]);
            if (!$p) continue;
            $price = self::priceFor($p, $user);
            if ($price === null) {
                throw new InvalidArgumentException($p['name_en'] . ' is price on request — please ask for a quote');
            }
            $lt = $price * $qty;
            $subtotal += $lt;
            $lines[] = ['product_id' => $pid, 'name' => $p['name_en'], 'hsn' => $p['hsn'], 'gst_rate' => $p['gst_rate'], 'unit_price' => $price, 'qty' => $qty, 'line_total' => $lt];
        }
        if (!$lines) {
            throw new InvalidArgumentException('Cart is empty');
        }
        $delivery = self::deliveryCharge($subtotal, $isDealer);
        return DB::tx(function () use ($user, $lines, $subtotal, $delivery, $ship, $payment, $gstin, $notes, $isDealer) {
            $orderNo = next_number('JSE', 'orders', 'order_no', 4);
            $id = DB::insert('orders', [
                'order_no' => $orderNo,
                'user_id' => $user['id'],
                'is_dealer_order' => $isDealer ? 1 : 0,
                'payment_method' => $payment,
                'subtotal' => $subtotal,
                'delivery_charge' => $delivery,
                'total' => $subtotal + $delivery,
                'gstin' => $gstin ? strtoupper(substr($gstin, 0, 20)) : null,
                'ship_name' => mb_substr($ship['name'], 0, 120),
                'ship_mobile' => clean_mobile($ship['mobile'] ?? $user['mobile']),
                'ship_address' => mb_substr($ship['line'] . (!empty($ship['city']) ? ', ' . $ship['city'] : ''), 0, 255),
                'ship_pincode' => preg_replace('/\D/', '', $ship['pincode']),
                'expected_delivery' => date('d M', strtotime('+3 days')) . ' – ' . date('d M', strtotime('+5 days')),
                'notes' => $notes,
            ]);
            foreach ($lines as $l) {
                DB::insert('order_items', $l + ['order_id' => $id]);
            }
            DB::insert('order_events', ['order_id' => $id, 'status' => 'placed', 'note' => 'Order placed']);
            if ($isDealer && $user['dealer_id']) {
                // Dealer orders on credit go to the ledger when invoiced (admin marks packed) — see admin orders.
            }
            return self::order($id);
        });
    }

    public static function order(int $id): ?array
    {
        $o = DB::one('SELECT * FROM orders WHERE id = ?', [$id]);
        if (!$o) return null;
        $o['items'] = DB::all('SELECT * FROM order_items WHERE order_id = ?', [$id]);
        $o['events'] = DB::all('SELECT status, note, created_at FROM order_events WHERE order_id = ? ORDER BY id', [$id]);
        return $o;
    }

    /** Invoice number assigned when the order is packed / paid. Financial year format JSE/26-27/0001 */
    public static function assignInvoice(int $orderId): string
    {
        $o = DB::one('SELECT invoice_no FROM orders WHERE id = ?', [$orderId]);
        if ($o['invoice_no']) return $o['invoice_no'];
        $y = (int)date('y');
        $fy = (int)date('n') >= 4 ? sprintf('%02d-%02d', $y, $y + 1) : sprintf('%02d-%02d', $y - 1, $y);
        $prefix = 'JSE/' . $fy . '/';
        $last = DB::val('SELECT invoice_no FROM orders WHERE invoice_no LIKE ? ORDER BY id DESC LIMIT 1', [$prefix . '%']);
        $n = $last ? (int)substr($last, strlen($prefix)) + 1 : 1;
        $inv = $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
        DB::run('UPDATE orders SET invoice_no = ? WHERE id = ?', [$inv, $orderId]);
        return $inv;
    }

    public static function orderToApi(array $o): array
    {
        $labels = ['placed' => 'Order placed', 'packed' => 'Packed', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
        return [
            'id' => (int)$o['id'],
            'order_no' => $o['order_no'],
            'invoice_no' => $o['invoice_no'],
            'status' => $o['status'],
            'status_label' => $labels[$o['status']] ?? $o['status'],
            'payment_method' => $o['payment_method'],
            'payment_status' => $o['payment_status'],
            'subtotal' => (float)$o['subtotal'],
            'delivery_charge' => (float)$o['delivery_charge'],
            'total' => (float)$o['total'],
            'gstin' => $o['gstin'],
            'ship_name' => $o['ship_name'],
            'ship_address' => $o['ship_address'],
            'ship_pincode' => $o['ship_pincode'],
            'awb' => $o['awb'],
            'expected_delivery' => $o['expected_delivery'],
            'installation_slot' => $o['installation_slot'],
            'created_at' => $o['created_at'],
            'items' => array_map(fn($i) => ['name' => $i['name'], 'qty' => (int)$i['qty'], 'unit_price' => (float)$i['unit_price'], 'line_total' => (float)$i['line_total']], $o['items'] ?? []),
            'events' => $o['events'] ?? [],
            'invoice_url' => $o['invoice_no'] ? url('/invoice/' . $o['order_no']) : null,
        ];
    }

    /** Solar load calculator — shared by website and app. */
    public static function calculate(array $appliances): array
    {
        $total = 0;
        foreach ($appliances as $a) {
            $total += max(0, (int)($a['watts'] ?? 0)) * max(0, (int)($a['qty'] ?? 0));
        }
        $needed = $total * 1.3;
        $inverters = DB::all("SELECT p.*, c.slug AS category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE c.slug = 'inverters' AND p.is_active = 1 AND p.price IS NOT NULL ORDER BY CAST(p.capacity AS DECIMAL(6,2)) ASC, p.price ASC");
        $pick = null;
        foreach ($inverters as $p) {
            if ((float)$p['capacity'] * 1000 >= $needed) {
                $pick = $p;
                break;
            }
        }
        $pick = $pick ?: end($inverters) ?: null;
        $volt = $pick['volt'] ?? '24V';
        $batteries = match ($volt) { '12V' => '12V bank (1 × 12V 150Ah)', '48V' => '48V bank (4 × 12V 150Ah)', default => '24V bank (2 × 12V 150Ah)' };
        $panelsKw = max(1, round($total / 1000));
        $saving = [round($panelsKw * 600 / 100) * 100, round($panelsKw * 733 / 100) * 100];
        return [
            'total_load' => $total,
            'with_margin' => (int)round($needed),
            'recommended' => $pick ? self::toApi($pick) : null,
            'battery' => $batteries,
            'panels' => "approx. {$panelsKw} kW",
            'backup' => '3–4 hrs at half load',
            'saving' => '₹' . number_format($saving[0]) . ' – ₹' . number_format($saving[1]) . ' / month (est.)',
            'note' => 'Estimate only — final after site survey.',
        ];
    }

    public static function savings(float $monthlyBill, float $roofSqft): array
    {
        $kw = max(1, min(round($roofSqft / 100, 1), round($monthlyBill / 800, 1)));
        $kw = round($kw);
        $saveLow = round($monthlyBill * 0.72 / 100) * 100;
        $saveHigh = round($monthlyBill * 0.88 / 100) * 100;
        $yearly = $monthlyBill * 12;
        $with = max(0, $yearly - ($saveLow + $saveHigh) / 2 * 12);
        $cost = $kw * 55000;
        $payback = $saveHigh > 0 ? $cost / ((($saveLow + $saveHigh) / 2) * 12) : 0;
        return [
            'suggested_kw' => $kw,
            'saving_month' => '₹' . number_format($saveLow) . ' – ₹' . number_format($saveHigh) . ' (est.)',
            'payback' => '~' . max(1, floor($payback)) . '–' . max(2, ceil($payback)) . ' years (est.)',
            'without_solar_year' => '₹' . number_format($yearly) . ' / yr',
            'with_solar_year' => '₹' . number_format(round($with / 1000) * 1000) . ' / yr (est.)',
            'note' => 'Estimate only — actual depends on sunlight, usage and tariff.',
        ];
    }
}
