@php
    $isOwner = \App\Support\DistributorContext::isDistributorOwner();
@endphp

@if ($isOwner)
    <div
        id="bee2bix-order-alert-toast"
        style="display:none; position:fixed; right:20px; bottom:20px; z-index:9999; max-width:360px; width:calc(100vw - 32px); background:#142B3B; color:#ffffff; border:2px solid #F5B942; border-radius:16px; box-shadow:0 20px 40px -12px rgba(13,30,42,0.45); overflow:hidden; font-family:'Lexend',system-ui,sans-serif;"
        role="alert"
    >
        <div style="display:flex; align-items:center; justify-content:space-between; background:#0D1E2A; padding:10px 14px; border-bottom:1px solid rgba(245,185,66,0.25);">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="display:inline-block; width:9px; height:9px; border-radius:999px; background:#F5B942; box-shadow:0 0 0 4px rgba(245,185,66,0.25);"></span>
                <span style="font-family:'Saira',sans-serif; font-size:12px; font-weight:800; letter-spacing:0.05em; color:#F5B942; text-transform:uppercase;">
                    New Wholesale Order
                </span>
            </div>
            <button
                type="button"
                id="bee2bix-order-alert-close"
                style="background:transparent; border:none; color:#94a3b8; cursor:pointer; font-size:18px; line-height:1; padding:0 4px;"
                aria-label="Dismiss alert"
            >&times;</button>
        </div>
        <div style="padding:13px 15px;">
            <div id="bee2bix-order-alert-shop" style="font-family:'Saira',sans-serif; font-size:15px; font-weight:800; color:#ffffff;"></div>
            <div id="bee2bix-order-alert-meta" style="margin-top:3px; font-size:12px; color:#cbd5e1;"></div>
            <div style="margin-top:12px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                <a
                    id="bee2bix-order-alert-link"
                    href="{{ url('/distributor/orders') }}"
                    style="display:inline-flex; align-items:center; gap:6px; background:#F5B942; color:#0D1E2A; padding:7px 13px; border-radius:9px; font-family:'Saira',sans-serif; font-size:12px; font-weight:800; text-decoration:none;"
                >
                    Review &amp; Accept &rarr;
                </a>
                <button
                    type="button"
                    id="bee2bix-order-alert-mute"
                    style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.16); color:#e2e8f0; border-radius:8px; padding:6px 10px; font-size:11px; font-weight:600; cursor:pointer;"
                >
                    Sound: ON
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__bee2bixOrderPollerStarted) return;
            window.__bee2bixOrderPollerStarted = true;

            const pulseUrl = @json(route('distributor.orders.pulse'));
            const storageKey = 'bee2bix_last_seen_order_id';
            const muteKey = 'bee2bix_order_sound_muted';

            const toast = document.getElementById('bee2bix-order-alert-toast');
            const shopEl = document.getElementById('bee2bix-order-alert-shop');
            const metaEl = document.getElementById('bee2bix-order-alert-meta');
            const linkEl = document.getElementById('bee2bix-order-alert-link');
            const closeBtn = document.getElementById('bee2bix-order-alert-close');
            const muteBtn = document.getElementById('bee2bix-order-alert-mute');

            const isMuted = () => localStorage.getItem(muteKey) === '1';
            const syncMuteBtn = () => {
                if (muteBtn) muteBtn.textContent = isMuted() ? 'Sound: OFF' : 'Sound: ON';
            };
            syncMuteBtn();

            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    if (toast) toast.style.display = 'none';
                });
            }
            if (muteBtn) {
                muteBtn.addEventListener('click', () => {
                    localStorage.setItem(muteKey, isMuted() ? '0' : '1');
                    syncMuteBtn();
                });
            }

            function playChime() {
                if (isMuted()) return;
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const now = ctx.currentTime;
                    const notes = [880, 1174.66, 1318.51];
                    notes.forEach((freq, idx) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now + idx * 0.13);
                        gain.gain.setValueAtTime(0.001, now + idx * 0.13);
                        gain.gain.exponentialRampToValueAtTime(0.16, now + idx * 0.13 + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.13 + 0.28);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + idx * 0.13);
                        osc.stop(now + idx * 0.13 + 0.3);
                    });
                } catch (_) {
                    // Browser autoplay policy may silence until first click
                }
            }

            async function poll(isInitial) {
                try {
                    const res = await fetch(pulseUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data || !data.ok || !data.latest_order) return;

                    const latestId = Number(data.latest_order.id || 0);
                    const storedId = Number(sessionStorage.getItem(storageKey) || 0);

                    if (isInitial && storedId === 0) {
                        sessionStorage.setItem(storageKey, String(latestId));
                        return;
                    }

                    if (latestId > storedId) {
                        sessionStorage.setItem(storageKey, String(latestId));
                        if (shopEl) shopEl.textContent = data.latest_order.shop_name + ' placed an order!';
                        if (metaEl) {
                            const amt = Number(data.latest_order.total_amount || 0).toLocaleString('en-LK', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2,
                            });
                            metaEl.textContent =
                                data.latest_order.order_number +
                                ' • LKR ' + amt +
                                ' • ' + String(data.latest_order.payment_method || '').toUpperCase();
                        }
                        if (linkEl && data.latest_order.url) {
                            linkEl.setAttribute('href', data.latest_order.url);
                        }
                        if (toast) toast.style.display = 'block';
                        playChime();
                    }
                } catch (_) {
                    // Silent retry on transient network error
                }
            }

            poll(true);
            setInterval(() => poll(false), 15000);
        })();
    </script>
@endif
