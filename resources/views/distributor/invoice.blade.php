<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->invoice_number ?? $order->order_number }} — {{ $distributor->business_name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700&family=Saira:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Lexend', sans-serif; color: #142B3B; background: #f4f7f9; margin: 0; padding: 24px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #dce5ea; border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px rgba(20,43,59,0.08); }
        .top-bar { height: 6px; background: linear-gradient(90deg, #142B3B, #F5B942, #142B3B); }
        .content { padding: 32px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #EAF0F3; padding-bottom: 20px; gap: 20px; }
        h1, h2, h3 { font-family: 'Saira', sans-serif; margin: 0; }
        .meta { text-align: right; font-size: 13px; line-height: 1.6; }
        .badge { display: inline-block; background: #F5B942; color: #0D1E2A; font-family: 'Saira', sans-serif; font-weight: 800; padding: 4px 12px; border-radius: 999px; font-size: 12px; margin-bottom: 6px; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 22px 0; font-size: 13px; background: #f8fafc; padding: 16px; border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        th { background: #142B3B; color: #fff; text-align: left; padding: 10px 12px; font-family: 'Saira', sans-serif; font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; }
        td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
        .num { text-align: right; }
        .totals { margin-top: 18px; margin-left: auto; width: 280px; font-size: 13px; }
        .totals-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #e2e8f0; }
        .totals-grand { font-family: 'Saira', sans-serif; font-size: 18px; font-weight: 800; border-top: 2px solid #142B3B; border-bottom: none; padding-top: 10px; }
        .actions { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; }
        .btn { background: #142B3B; color: #fff; border: none; padding: 10px 18px; border-radius: 8px; font-family: 'Saira', sans-serif; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 13px; }
        .btn-gold { background: #F5B942; color: #0D1E2A; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } .sheet { border: none; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button class="btn btn-gold" onclick="window.print()">Print / Save PDF Invoice</button>
    </div>

    <div class="sheet">
        <div class="top-bar"></div>
        <div class="content">
            <div class="header">
                <div>
                    <h1 style="font-size: 24px;">{{ $distributor->business_name }}</h1>
                    <div style="font-size: 12px; color: #475569; margin-top: 4px; line-height: 1.5;">
                        {{ $distributor->location_address }}<br>
                        Tel: {{ $distributor->business_contact }} • {{ $distributor->business_email }}
                    </div>
                </div>
                <div class="meta">
                    <span class="badge">WHOLESALE TAX / DELIVERY INVOICE</span><br>
                    <strong>Invoice No:</strong> {{ $order->invoice_number ?? 'DRAFT' }}<br>
                    <strong>Order No:</strong> {{ $order->order_number }}<br>
                    <strong>Date:</strong> {{ ($order->ready_at ?? $order->created_at)->format('M d, Y h:i A') }}
                </div>
            </div>

            <div class="parties">
                <div>
                    <strong style="font-family: 'Saira', sans-serif; text-transform: uppercase; font-size: 11px; color: #64748b;">Bill &amp; Deliver To</strong>
                    <div style="font-weight: 700; font-size: 15px; margin-top: 4px;">{{ $order->shop?->shop_name }}</div>
                    <div>Owner: {{ $order->shop?->owner_name }}</div>
                    <div>{{ $order->shop?->location }}</div>
                    <div>Tel: {{ $order->shop?->contact_no }}</div>
                </div>
                <div>
                    <strong style="font-family: 'Saira', sans-serif; text-transform: uppercase; font-size: 11px; color: #64748b;">Delivery &amp; Payment</strong>
                    <div style="margin-top: 4px;"><strong>Payment Method:</strong> {{ $order->payment_method === 'credit' ? 'Credit Account' : 'Cash on Delivery (COD)' }}</div>
                    <div><strong>Payment Status:</strong> {{ ucfirst($order->payment_status) }}</div>
                    <div><strong>Sales Rep / Driver:</strong> {{ $order->salesRep?->name ?? 'Assigned at Dispatch' }}</div>
                    @if ($order->delivery_otp)
                        <div><strong>Delivery OTP:</strong> {{ $order->delivery_otp }}</div>
                    @endif
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th class="num">Unit Price (LKR)</th>
                        <th class="num">Disc %</th>
                        <th class="num">Qty</th>
                        <th class="num">Line Total (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td style="font-weight: 600;">{{ $item->product_name }}</td>
                            <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="num">{{ number_format((float) $item->discount_percentage, 2) }}%</td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                            <td class="num" style="font-weight: 600;">{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals">
                <div class="totals-row">
                    <span>Subtotal</span>
                    <span>LKR {{ number_format((float) $order->subtotal, 2) }}</span>
                </div>
                <div class="totals-row">
                    <span>Discounts</span>
                    <span>- LKR {{ number_format((float) $order->discount_total, 2) }}</span>
                </div>
                <div class="totals-row totals-grand">
                    <span>Total Payable</span>
                    <span>LKR {{ number_format((float) $order->total_amount, 2) }}</span>
                </div>
            </div>

            <div style="margin-top: 42px; display: flex; justify-content: space-between; font-size: 12px; color: #64748b;">
                <div style="border-top: 1px solid #94a3b8; width: 200px; padding-top: 6px; text-align: center;">Prepared &amp; Dispatched By</div>
                <div style="border-top: 1px solid #94a3b8; width: 200px; padding-top: 6px; text-align: center;">Shop Owner Signature &amp; Stamp</div>
            </div>
        </div>
    </div>
</body>
</html>
