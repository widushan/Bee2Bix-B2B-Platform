<x-filament-panels::page>
    @php
        $metrics = $this->getSummaryMetrics();
        $topProducts = $this->getTopProducts();
        $creditShops = $this->getOutstandingCreditShops();
        $unpaidGrns = $this->getUnpaidSupplierGrns();
        $lowStock = $this->getLowStockProducts();
    @endphp

    <style>
        .bee-report-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .bee-report-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 0.875rem; padding: 1.15rem 1.25rem; box-shadow: 0 2px 8px -4px rgba(20,43,59,0.08); }
        .bee-report-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; }
        .bee-report-val { font-family: 'Saira', sans-serif; font-size: 1.55rem; font-weight: 800; color: #142B3B; margin-top: 0.35rem; }
        .bee-export-bar { display: flex; flex-wrap: wrap; gap: 0.65rem; margin-bottom: 1.5rem; }
        .bee-export-btn { display: inline-flex; align-items: center; gap: 0.45rem; background: #142B3B; color: #fff; padding: 0.55rem 1rem; border-radius: 0.625rem; font-family: 'Saira', sans-serif; font-size: 0.82rem; font-weight: 700; text-decoration: none; border: none; cursor: pointer; }
        .bee-export-btn:hover { background: #1E3F56; }
        .bee-export-btn-honey { background: #F5B942; color: #0D1E2A; }
        .bee-export-btn-honey:hover { background: #F8CB6E; }
        .bee-report-section { background: #fff; border: 1px solid #e2e8f0; border-radius: 0.875rem; overflow: hidden; margin-bottom: 1.5rem; }
        .bee-report-section-head { padding: 0.9rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
        .bee-report-section-title { font-family: 'Saira', sans-serif; font-weight: 700; font-size: 0.98rem; color: #142B3B; }
        .bee-report-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        .bee-report-table th { text-align: left; padding: 0.75rem 1.25rem; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; border-bottom: 1px solid #e2e8f0; }
        .bee-report-table td { padding: 0.75rem 1.25rem; border-bottom: 1px solid #f1f5f9; color: #142B3B; }
        @media print { .bee-export-bar, .fi-sidebar, .fi-topbar { display: none !important; } }
    </style>

    {{-- Export Actions --}}
    <div class="bee-export-bar">
        <a href="{{ route('distributor.reports.export', ['type' => 'sales']) }}" class="bee-export-btn">
            Download Sales Report (CSV/Excel)
        </a>
        <a href="{{ route('distributor.reports.export', ['type' => 'outstanding-credit']) }}" class="bee-export-btn">
            Download Outstanding Credit (CSV/Excel)
        </a>
        <a href="{{ route('distributor.reports.export', ['type' => 'stock']) }}" class="bee-export-btn">
            Download Stock Report (CSV/Excel)
        </a>
        <button type="button" onclick="window.print()" class="bee-export-btn bee-export-btn-honey">
            Print / Save as PDF
        </button>
    </div>

    {{-- Summary KPIs --}}
    <div class="bee-report-grid">
        <div class="bee-report-card">
            <div class="bee-report-label">Today's Sales</div>
            <div class="bee-report-val">LKR {{ number_format($metrics['today_sales'], 2) }}</div>
        </div>
        <div class="bee-report-card">
            <div class="bee-report-label">Total Wholesale Sales</div>
            <div class="bee-report-val">LKR {{ number_format($metrics['total_sales'], 2) }}</div>
        </div>
        <div class="bee-report-card">
            <div class="bee-report-label">Outstanding Shop Credit</div>
            <div class="bee-report-val" style="color: #b45309;">LKR {{ number_format($metrics['outstanding_credit'], 2) }}</div>
        </div>
        <div class="bee-report-card">
            <div class="bee-report-label">Payable to Suppliers</div>
            <div class="bee-report-val" style="color: #be123c;">LKR {{ number_format($metrics['supplier_payables'], 2) }}</div>
        </div>
        <div class="bee-report-card">
            <div class="bee-report-label">Current Stock Valuation</div>
            <div class="bee-report-val" style="color: #047857;">LKR {{ number_format($metrics['stock_valuation'], 2) }}</div>
        </div>
    </div>

    {{-- Outstanding Credit Report --}}
    <div class="bee-report-section">
        <div class="bee-report-section-head">
            <div class="bee-report-section-title">Outstanding Credit by Retail Shop</div>
        </div>
        <table class="bee-report-table">
            <thead>
                <tr>
                    <th>Shop Name</th>
                    <th>Owner / Contact</th>
                    <th>Credit Limit</th>
                    <th>Outstanding Balance</th>
                    <th>Available Credit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($creditShops as $shop)
                    <tr>
                        <td style="font-weight: 600;">{{ $shop->shop_name }}</td>
                        <td>{{ $shop->owner_name }} • {{ $shop->contact_no }}</td>
                        <td>LKR {{ number_format((float) $shop->credit_limit, 2) }}</td>
                        <td style="font-weight: 700; color: {{ (float) $shop->credit_balance > 0 ? '#b45309' : '#047857' }};">
                            LKR {{ number_format((float) $shop->credit_balance, 2) }}
                        </td>
                        <td>LKR {{ number_format($shop->available_credit, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center; color:#64748b;">No retail shops registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Supplier Payables (Unpaid / Partial GRNs) --}}
    <div class="bee-report-section">
        <div class="bee-report-section-head">
            <div class="bee-report-section-title">Supplier Payables (Unpaid &amp; Partial GRNs)</div>
        </div>
        <table class="bee-report-table">
            <thead>
                <tr>
                    <th>GRN Invoice</th>
                    <th>Supplier</th>
                    <th>Received Date</th>
                    <th>GRN Total</th>
                    <th>Paid</th>
                    <th>Balance Due</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($unpaidGrns as $grn)
                    <tr>
                        <td style="font-weight: 600;">{{ $grn->grn_invoice_no }}</td>
                        <td>{{ $grn->supplier?->name }}</td>
                        <td>{{ $grn->received_date?->format('M d, Y') }}</td>
                        <td>LKR {{ number_format((float) $grn->total_amount, 2) }}</td>
                        <td style="color: #047857;">LKR {{ number_format((float) $grn->paid_amount, 2) }}</td>
                        <td style="font-weight: 700; color: #be123c;">LKR {{ number_format($grn->balance_due, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; color:#047857;">All supplier GRNs are fully paid.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Top-Selling Products --}}
    <div class="bee-report-section">
        <div class="bee-report-section-head">
            <div class="bee-report-section-title">Top-Selling Products</div>
        </div>
        <table class="bee-report-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Total Units Sold</th>
                    <th>Total Revenue</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topProducts as $item)
                    <tr>
                        <td style="font-weight: 600;">{{ $item->product_name }}</td>
                        <td>{{ rtrim(rtrim(number_format((float) $item->total_qty, 2), '0'), '.') }}</td>
                        <td style="font-weight: 700;">LKR {{ number_format((float) $item->total_revenue, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center; color:#64748b;">No sales data recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Low Stock Alerts --}}
    <div class="bee-report-section">
        <div class="bee-report-section-head">
            <div class="bee-report-section-title">Low Stock Alert Products</div>
        </div>
        <table class="bee-report-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Code / Barcode</th>
                    <th>Available Stock</th>
                    <th>Reorder Level</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lowStock as $prod)
                    <tr>
                        <td style="font-weight: 600;">{{ $prod->name }}</td>
                        <td>{{ $prod->product_code ?: $prod->barcode }}</td>
                        <td style="font-weight: 700; color: #be123c;">
                            {{ rtrim(rtrim(number_format((float) $prod->stock_quantity, 2), '0'), '.') }} {{ $prod->measurement?->symbol }}
                        </td>
                        <td>{{ rtrim(rtrim(number_format((float) $prod->reorder_level, 2), '0'), '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center; color:#047857;">All products are above reorder levels.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
