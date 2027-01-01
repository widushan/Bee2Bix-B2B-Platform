<x-filament-panels::page>
    @php
        $data = $this->getTrackerData();
        $s = $data['summary'];
        $rows = $data['rows'];
        $isSalesRep = \App\Support\DistributorContext::isSalesRep();
        $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    @endphp

    <style>
        .bee-exp-wrap { font-family: 'Lexend', ui-sans-serif, system-ui, sans-serif; color: #142B3B; display: flex; flex-direction: column; gap: 1.15rem; }
        .bee-exp-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; }
        .bee-exp-card { background: #fff; border: 1.5px solid #e2e8f0; border-radius: 0.9rem; padding: 0.9rem 1rem; text-align: left; cursor: pointer; transition: all 0.15s; box-shadow: 0 2px 8px -4px rgba(20,43,59,0.08); }
        .bee-exp-card:hover { border-color: #F5B942; transform: translateY(-1px); }
        .bee-exp-card.active { border-color: #142B3B; background: #142B3B; color: #fff; box-shadow: 0 8px 20px -10px rgba(20,43,59,0.45); }
        .bee-exp-card.active .bee-exp-lbl { color: #F5B942; }
        .bee-exp-card.active .bee-exp-sub { color: #cbd5e1; }
        .bee-exp-lbl { font-family: 'Saira', sans-serif; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; }
        .bee-exp-val { font-family: 'Saira', sans-serif; font-size: 1.55rem; font-weight: 800; margin-top: 0.25rem; line-height: 1.1; }
        .bee-exp-sub { font-size: 0.7rem; color: #64748b; margin-top: 0.2rem; }
        .bee-exp-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .bee-exp-table-card { background: #fff; border: 1px solid #dce5ea; border-radius: 1rem; overflow: hidden; box-shadow: 0 3px 14px -8px rgba(20,43,59,0.12); }
        .bee-exp-table-wrap { overflow-x: auto; }
        .bee-exp-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .bee-exp-table th { background: #142B3B; color: #fff; text-align: left; padding: 0.75rem 1rem; font-family: 'Saira', sans-serif; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; white-space: nowrap; }
        .bee-exp-table td { padding: 0.78rem 1rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .bee-exp-table tr:hover td { background: #fafbfd; }
        .bee-exp-badge { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.2rem 0.6rem; border-radius: 999px; font-family: 'Saira', sans-serif; font-size: 0.7rem; font-weight: 800; white-space: nowrap; }
        .b-expired { background: #ffe4e6; color: #9f1239; border: 1px solid #fda4af; }
        .b-1w { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .b-2w { background: #ffedd5; color: #c2410c; border: 1px solid #fed7aa; }
        .b-1m { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .b-2m { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .b-safe { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .b-none { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .bee-exp-action { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.32rem 0.65rem; border-radius: 0.5rem; font-family: 'Saira', sans-serif; font-size: 0.72rem; font-weight: 700; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #142B3B; cursor: pointer; white-space: nowrap; }
        .bee-exp-action:hover { border-color: #F5B942; background: #fffbeb; }
        .bee-exp-modal-bg { position: fixed; inset: 0; background: rgba(13,30,42,0.58); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .bee-exp-modal { background: #fff; border-radius: 1rem; max-width: 420px; width: 100%; overflow: hidden; box-shadow: 0 24px 50px -12px rgba(13,30,42,0.45); }
    </style>

    <div class="bee-exp-wrap">
        {{-- Interactive Expiry Tier Cards (Only counting batches STILL IN STOCK) --}}
        <div class="bee-exp-kpi-grid">
            <button type="button" wire:click="setBucket('expiring')" class="bee-exp-card {{ $this->bucket === 'expiring' ? 'active' : '' }}">
                <div class="bee-exp-lbl">Expiring ≤ 2 Months</div>
                <div class="bee-exp-val" style="{{ $this->bucket === 'expiring' ? 'color:#F5B942;' : 'color:#142B3B;' }}">{{ $s['total_alert_count'] }}</div>
                <div class="bee-exp-sub">
                    {{ $isSalesRep ? 'Prioritize FEFO stock' : 'LKR ' . number_format($s['at_risk_value'], 2) . ' at risk' }}
                </div>
            </button>

            <button type="button" wire:click="setBucket('expired')" class="bee-exp-card {{ $this->bucket === 'expired' ? 'active' : '' }}">
                <div class="bee-exp-lbl">Expired</div>
                <div class="bee-exp-val" style="color: {{ $this->bucket === 'expired' ? '#fda4af' : '#be123c' }};">{{ $s['expired_count'] }}</div>
                <div class="bee-exp-sub">Immediate removal</div>
            </button>

            <button type="button" wire:click="setBucket('1_week')" class="bee-exp-card {{ $this->bucket === '1_week' ? 'active' : '' }}">
                <div class="bee-exp-lbl">Within 1 Week</div>
                <div class="bee-exp-val" style="color: {{ $this->bucket === '1_week' ? '#fda4af' : '#e11d48' }};">{{ $s['within_1_week'] }}</div>
                <div class="bee-exp-sub">0 – 7 days left</div>
            </button>

            <button type="button" wire:click="setBucket('2_weeks')" class="bee-exp-card {{ $this->bucket === '2_weeks' ? 'active' : '' }}">
                <div class="bee-exp-lbl">Within 2 Weeks</div>
                <div class="bee-exp-val" style="color: {{ $this->bucket === '2_weeks' ? '#fdba74' : '#ea580c' }};">{{ $s['within_2_weeks'] }}</div>
                <div class="bee-exp-sub">8 – 14 days left</div>
            </button>

            <button type="button" wire:click="setBucket('1_month')" class="bee-exp-card {{ $this->bucket === '1_month' ? 'active' : '' }}">
                <div class="bee-exp-lbl">Within 1 Month</div>
                <div class="bee-exp-val" style="color: {{ $this->bucket === '1_month' ? '#fde68a' : '#d97706' }};">{{ $s['within_1_month'] }}</div>
                <div class="bee-exp-sub">15 – 30 days left</div>
            </button>

            <button type="button" wire:click="setBucket('2_months')" class="bee-exp-card {{ $this->bucket === '2_months' ? 'active' : '' }}">
                <div class="bee-exp-lbl">Within 2 Months</div>
                <div class="bee-exp-val" style="color: {{ $this->bucket === '2_months' ? '#7dd3fc' : '#0284c7' }};">{{ $s['within_2_months'] }}</div>
                <div class="bee-exp-sub">31 – 60 days left</div>
            </button>

            <button type="button" wire:click="setBucket('all')" class="bee-exp-card {{ $this->bucket === 'all' ? 'active' : '' }}">
                <div class="bee-exp-lbl">All Batches</div>
                <div class="bee-exp-val" style="{{ $this->bucket === 'all' ? 'color:#F5B942;' : 'color:#047857;' }}">{{ $data['total_in_stock_batches'] }}</div>
                <div class="bee-exp-sub">Safe &amp; expiring</div>
            </button>
        </div>

        {{-- Barcode-Ready Search Bar Above Table --}}
        @include('filament.distributor.partials.product-barcode-search-bar')

        {{-- Secondary Controls --}}
        <div class="bee-exp-toolbar">
            <div style="font-size: 0.78rem; color: #475569;">
                Showing <strong>{{ $rows->count() }}</strong> batch(es)
                @if (filled($this->searchQuery))
                    matching <strong style="color:#142B3B;">"{{ $this->searchQuery }}"</strong>
                @endif
            </div>
            <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; font-weight: 600; color: #334155; cursor: pointer;">
                <input type="checkbox" wire:model.live="includeDepleted" style="accent-color: #142B3B;" />
                <span>Include Sold-Out Batches (Qty 0)</span>
            </label>
        </div>

        {{-- Batch Expiry Table --}}
        <div class="bee-exp-table-card">
            <div class="bee-exp-table-wrap">
                <table class="bee-exp-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>GRN / Batch No</th>
                            @if (! $isSalesRep)
                                <th>Supplier</th>
                            @endif
                            <th>Received</th>
                            <th>Expiry Date</th>
                            <th>Expiry Alert</th>
                            <th style="text-align:right;">Remaining Qty</th>
                            @if (! $isSalesRep)
                                <th style="text-align:right;">At-Risk Value</th>
                            @endif
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php
                                $badgeClass = match ($row['bucket']) {
                                    'expired' => 'b-expired',
                                    '1_week' => 'b-1w',
                                    '2_weeks' => 'b-2w',
                                    '1_month' => 'b-1m',
                                    '2_months' => 'b-2m',
                                    'safe' => 'b-safe',
                                    default => 'b-none',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: #142B3B;">{{ $row['product_name'] }}</div>
                                    <div style="font-size: 0.71rem; color: #64748b; margin-top: 2px;">
                                        @if ($row['product_code']) Code: <strong>{{ $row['product_code'] }}</strong> @endif
                                        @if ($row['product_code'] && $row['barcode']) &bull; @endif
                                        @if ($row['barcode']) Barcode: <span style="font-family: monospace;">{{ $row['barcode'] }}</span> @endif
                                    </div>
                                </td>
                                <td>
                                    <span style="display:inline-block; background:#eef2ff; color:#1e3a8a; font-family:monospace; font-weight:700; font-size:0.74rem; padding:0.18rem 0.5rem; border-radius:0.4rem;">
                                        {{ $row['grn_invoice_no'] }}
                                    </span>
                                </td>
                                @if (! $isSalesRep)
                                    <td style="color:#334155;">{{ $row['supplier_name'] }}</td>
                                @endif
                                <td style="white-space:nowrap; color:#475569;">{{ $row['received_date'] }}</td>
                                <td style="white-space:nowrap; font-weight:700;">
                                    {{ $row['expiry_date'] ?? '—' }}
                                </td>
                                <td>
                                    <span class="bee-exp-badge {{ $badgeClass }}">
                                        {{ $row['status_label'] }}
                                    </span>
                                </td>
                                <td style="text-align:right; font-weight:800; color: {{ $row['remaining_quantity'] > 0 ? '#047857' : '#94a3b8' }};">
                                    {{ $fmtQty($row['remaining_quantity']) }}
                                    <div style="font-size:0.68rem; font-weight:500; color:#64748b;">of {{ $fmtQty($row['received_quantity']) }}</div>
                                </td>
                                @if (! $isSalesRep)
                                    <td style="text-align:right; font-weight:700; white-space:nowrap;">
                                        LKR {{ number_format($row['remaining_value'], 2) }}
                                    </td>
                                @endif
                                <td style="text-align:right; white-space:nowrap;">
                                    <div style="display:inline-flex; gap:0.35rem;">
                                        @if (! $isSalesRep)
                                            <button type="button" wire:click="openEditExpiry({{ $row['id'] }})" class="bee-exp-action">
                                                📅 Edit Expiry
                                            </button>
                                        @endif
                                        <a href="{{ \App\Filament\Distributor\Resources\StockResource::getUrl('view', ['record' => $row['product_id']]) }}" class="bee-exp-action">
                                            Stock
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isSalesRep ? 7 : 9 }}" style="text-align:center; padding: 2.5rem 1rem; color:#64748b;">
                                    <div style="font-family:'Saira',sans-serif; font-size:0.95rem; font-weight:700; color:#142B3B;">
                                        No stock batches in this expiry category
                                    </div>
                                    <div style="font-size:0.78rem; margin-top:4px;">
                                        Try selecting "All Batches" or searching/scanning a product barcode above.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Edit Expiry Date Modal --}}
    @if ($this->editingBatchId)
        <div class="bee-exp-modal-bg">
            <div class="bee-exp-modal">
                <div style="background:#142B3B; color:#fff; padding:0.95rem 1.2rem; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <div style="font-family:'Saira',sans-serif; font-size:0.95rem; font-weight:800;">Update Batch Expiry Date</div>
                        <div style="font-size:0.72rem; color:#F5B942; margin-top:2px;">{{ $this->editingBatchLabel }}</div>
                    </div>
                    <button type="button" wire:click="closeEditExpiry" style="background:transparent; border:none; color:#cbd5e1; font-size:1.3rem; cursor:pointer;">&times;</button>
                </div>
                <div style="padding:1.2rem; display:flex; flex-direction:column; gap:1rem;">
                    <div>
                        <label style="display:block; font-size:0.76rem; font-weight:700; color:#142B3B; margin-bottom:0.35rem;">
                            Expiry Date
                        </label>
                        <input
                            type="date"
                            wire:model="editingExpiryDate"
                            style="width:100%; border:1px solid #cbd5e1; border-radius:0.65rem; padding:0.55rem 0.75rem; font-size:0.88rem; color:#142B3B;"
                        />
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                        <button type="button" wire:click="closeEditExpiry" class="bee-exp-action">Cancel</button>
                        <button
                            type="button"
                            wire:click="saveEditExpiry"
                            style="padding:0.45rem 1rem; border-radius:0.55rem; border:none; background:#142B3B; color:#F5B942; font-family:'Saira',sans-serif; font-size:0.78rem; font-weight:800; cursor:pointer;"
                        >
                            Save Expiry Date
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
