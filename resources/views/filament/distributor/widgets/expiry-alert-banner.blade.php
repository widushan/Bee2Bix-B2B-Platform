@php
    $data = $this->getExpiryData();
    $s = $data['summary'];
    $trackerUrl = $data['tracker_url'];
    $isCritical = ($s['critical_count'] ?? 0) > 0;
    $isSalesRep = \App\Support\DistributorContext::isSalesRep();
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp

<x-filament-widgets::widget>
    <div style="background: {{ $isCritical ? 'linear-gradient(135deg, #142B3B 0%, #3b1322 100%)' : 'linear-gradient(135deg, #142B3B 0%, #1E3F56 100%)' }}; color:#fff; border:2px solid {{ $isCritical ? '#f43f5e' : '#F5B942' }}; border-radius:1rem; padding:1.15rem 1.35rem; box-shadow:0 12px 28px -12px rgba(13,30,42,0.45); font-family:'Lexend',system-ui,sans-serif;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.85rem;">
            <div>
                <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                    <span style="display:inline-flex; align-items:center; gap:0.35rem; background:{{ $isCritical ? '#e11d48' : '#F5B942' }}; color:{{ $isCritical ? '#fff' : '#0D1E2A' }}; padding:0.2rem 0.65rem; border-radius:999px; font-family:'Saira',sans-serif; font-size:0.7rem; font-weight:800; letter-spacing:0.06em; text-transform:uppercase;">
                        ⚠ Stock Expiry Alert
                    </span>
                    <span style="font-size:0.76rem; color:#cbd5e1;">
                        {{ $s['total_alert_count'] }} in-stock batch(es) expiring within 2 months
                        @if ($isSalesRep)
                            &bull; <strong style="color:#F5B942;">Prioritize earliest-expiring stock on deliveries</strong>
                        @else
                            &bull; At-Risk Value: <strong style="color:#F5B942;">LKR {{ number_format($s['at_risk_value'], 2) }}</strong>
                        @endif
                    </span>
                </div>
                <div style="margin-top:0.55rem; display:flex; flex-wrap:wrap; gap:0.45rem;">
                    @if ($s['expired_count'] > 0)
                        <a href="{{ $trackerUrl }}?bucket=expired" style="text-decoration:none; background:rgba(244,63,94,0.22); border:1px solid #fb7185; color:#ffe4e6; padding:0.25rem 0.65rem; border-radius:0.55rem; font-size:0.73rem; font-weight:700;">
                            Expired: {{ $s['expired_count'] }}
                        </a>
                    @endif
                    @if ($s['within_1_week'] > 0)
                        <a href="{{ $trackerUrl }}?bucket=1_week" style="text-decoration:none; background:rgba(225,29,72,0.22); border:1px solid #fda4af; color:#ffe4e6; padding:0.25rem 0.65rem; border-radius:0.55rem; font-size:0.73rem; font-weight:700;">
                            ≤ 1 Week: {{ $s['within_1_week'] }}
                        </a>
                    @endif
                    @if ($s['within_2_weeks'] > 0)
                        <a href="{{ $trackerUrl }}?bucket=2_weeks" style="text-decoration:none; background:rgba(234,88,12,0.24); border:1px solid #fdba74; color:#ffedd5; padding:0.25rem 0.65rem; border-radius:0.55rem; font-size:0.73rem; font-weight:700;">
                            ≤ 2 Weeks: {{ $s['within_2_weeks'] }}
                        </a>
                    @endif
                    @if ($s['within_1_month'] > 0)
                        <a href="{{ $trackerUrl }}?bucket=1_month" style="text-decoration:none; background:rgba(245,185,66,0.2); border:1px solid #F5B942; color:#fef3c7; padding:0.25rem 0.65rem; border-radius:0.55rem; font-size:0.73rem; font-weight:700;">
                            ≤ 1 Month: {{ $s['within_1_month'] }}
                        </a>
                    @endif
                    @if ($s['within_2_months'] > 0)
                        <a href="{{ $trackerUrl }}?bucket=2_months" style="text-decoration:none; background:rgba(56,189,248,0.18); border:1px solid #7dd3fc; color:#e0f2fe; padding:0.25rem 0.65rem; border-radius:0.55rem; font-size:0.73rem; font-weight:700;">
                            ≤ 2 Months: {{ $s['within_2_months'] }}
                        </a>
                    @endif
                </div>
            </div>

            <a href="{{ $trackerUrl }}" style="display:inline-flex; align-items:center; gap:0.4rem; background:#F5B942; color:#0D1E2A; padding:0.55rem 1.05rem; border-radius:0.7rem; font-family:'Saira',sans-serif; font-size:0.8rem; font-weight:800; text-decoration:none; white-space:nowrap;">
                Open Expiry Tracker &rarr;
            </a>
        </div>

        @if (! empty($s['urgent_batches']))
            <div style="margin-top:0.85rem; padding-top:0.75rem; border-top:1px solid rgba(255,255,255,0.14); display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.55rem;">
                @foreach (array_slice($s['urgent_batches'], 0, 4) as $item)
                    <div style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.14); border-radius:0.65rem; padding:0.55rem 0.75rem; font-size:0.74rem;">
                        <div style="font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $item['product_name'] }}</div>
                        <div style="color:#cbd5e1; font-size:0.69rem; margin-top:2px;">
                            {{ $item['grn_invoice_no'] }} &bull; Qty: <strong>{{ $fmtQty($item['remaining_quantity']) }}</strong>
                        </div>
                        <div style="margin-top:4px; font-weight:700; color:{{ in_array($item['bucket'], ['expired', '1_week'], true) ? '#fda4af' : ($item['bucket'] === '2_weeks' ? '#fdba74' : '#F5B942') }};">
                            Exp: {{ $item['expiry_date'] }} ({{ $item['label'] }})
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
