@php
    $lencoScriptUrl = app(\App\Services\LencoPaymentService::class)->getWidgetScriptUrl();
@endphp

<script src="{{ $lencoScriptUrl }}" defer></script>

<div
    id="livcci-pay-modal"
    style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 1rem;"
    onclick="if (event.target === this) window.closeMakePaymentModal();"
>
    <div style="width: 100%; max-width: 31rem; background: var(--livcci-surface, #fff); border: 1px solid var(--livcci-border, #e2e8f0); border-radius: 1rem; overflow: hidden;">
        <!-- Header -->
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.1rem 1.35rem; border-bottom: 1px solid var(--livcci-border, #e2e8f0); background: var(--livcci-subtle, #f8fafc);">
            <div>
                <h3 style="font-size: 1rem; font-weight: 800; line-height: 1.2;">Make Payment</h3>
                <p id="liv-pay-subtitle" style="font-size: 0.76rem; color: #64748b; margin-top: 0.2rem;"></p>
            </div>
            <button
                type="button"
                onclick="window.closeMakePaymentModal()"
                style="border: 1px solid var(--livcci-border, #e2e8f0); background: transparent; border-radius: 0.5rem; width: 2rem; height: 2rem; cursor: pointer; font-size: 1rem; color: #64748b;"
            >
                ✕
            </button>
        </div>

        <!-- Error / Status Box -->
        <div id="liv-pay-alert" style="display: none; margin: 1rem 1.35rem 0; padding: 0.7rem 0.9rem; border-radius: 0.65rem; font-size: 0.78rem; font-weight: 600;"></div>

        <!-- Step 1: Choose Payment Method -->
        <div id="liv-pay-step-choose" style="padding: 1.25rem 1.35rem; display: flex; flex-direction: column; gap: 0.85rem;">
            <p style="font-size: 0.8rem; color: #64748b;">Choose how you would like to settle your dues:</p>

            <button
                type="button"
                id="liv-pay-online-btn"
                onclick="window.livcciShowOnlineComingSoon()"
                style="width: 100%; text-align: left; padding: 1rem 1.1rem; border-radius: 0.85rem; border: 1px dashed var(--livcci-border, #cbd5e1); background: var(--livcci-subtle, #f8fafc); cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; opacity: 0.88;"
            >
                <div>
                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem;">
                        <span id="liv-pay-online-label" style="font-size: 0.92rem; font-weight: 800; color: #475569;">Pay Online (Mobile Money / Card)</span>
                        <span style="display: inline-flex; align-items: center; padding: 0.12rem 0.5rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;">Coming Soon</span>
                    </div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem;">
                        Online payments are coming soon. Please use Bank Deposit for now.
                    </div>
                </div>
                <span style="font-weight: 700; color: #94a3b8; font-size: 0.95rem;">ℹ</span>
            </button>

            <button
                type="button"
                onclick="window.livcciShowBankDetails()"
                style="width: 100%; text-align: left; padding: 1rem 1.1rem; border-radius: 0.85rem; border: 1.5px solid #1876c3; background: #eff6ff; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;"
            >
                <div>
                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem;">
                        <span style="font-size: 0.92rem; font-weight: 800; color: #1d2a68;">Bank Deposit</span>
                        <span style="display: inline-flex; align-items: center; padding: 0.12rem 0.5rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; background: #dcfce7; color: #166534; border: 1px solid #86efac;">Available Now</span>
                    </div>
                    <div style="font-size: 0.75rem; color: #475569; margin-top: 0.2rem;">
                        View LivCCI bank account details, make your deposit, then upload Proof of Payment
                    </div>
                </div>
                <span style="font-weight: 800; color: #1876c3; font-size: 1.1rem;">→</span>
            </button>
        </div>

        <!-- Step 2A: Compact Modern Bank Details -->
        <div id="liv-pay-step-bank-details" style="display: none; padding: 1rem 1.25rem 1.15rem; flex-direction: column; gap: 0.85rem;">
            <div style="border-radius: 0.8rem; border: 1px solid var(--livcci-border, #e2e8f0); overflow: hidden; background: var(--livcci-surface, #fff);">
                <!-- Compact Tinted Header -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.9rem; background: #eff6ff; border-bottom: 1px solid #dbeafe;">
                    <div style="display: flex; align-items: center; gap: 0.45rem;">
                        <span style="display: inline-flex; width: 1.5rem; height: 1.5rem; border-radius: 0.4rem; background: #1d2a68; color: #fff; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 800;">Z</span>
                        <span style="font-size: 0.8rem; font-weight: 800; color: #1d2a68;">Zanaco Bank</span>
                    </div>
                    <span style="font-size: 0.7rem; font-weight: 600; color: #1876c3;">Livingstone Main Branch</span>
                </div>

                <!-- Compact Details Body -->
                <div style="padding: 0.8rem 0.9rem; display: flex; flex-direction: column; gap: 0.65rem;">
                    <div>
                        <div style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8;">Account Name</div>
                        <div style="font-size: 0.82rem; font-weight: 700; margin-top: 0.1rem;">Livingstone Chamber of Commerce and Industry</div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; padding-top: 0.55rem; border-top: 1px solid var(--livcci-border, #e2e8f0);">
                        <div style="padding: 0.5rem 0.65rem; border-radius: 0.55rem; background: var(--livcci-subtle, #f8fafc); border: 1px solid var(--livcci-border, #e2e8f0);">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.25rem;">
                                <span style="font-size: 0.64rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #94a3b8;">Account No.</span>
                                <button type="button" onclick="window.livcciCopyText('1234567890', this)" style="border: 0; background: transparent; color: #1876c3; font-size: 0.66rem; font-weight: 700; cursor: pointer; padding: 0;">Copy</button>
                            </div>
                            <div style="font-size: 0.88rem; font-weight: 800; color: #1876c3; font-variant-numeric: tabular-nums; margin-top: 0.12rem;">1234567890</div>
                        </div>

                        <div style="padding: 0.5rem 0.65rem; border-radius: 0.55rem; background: var(--livcci-subtle, #f8fafc); border: 1px solid var(--livcci-border, #e2e8f0);">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.25rem;">
                                <span style="font-size: 0.64rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #94a3b8;">Reference</span>
                                <button type="button" onclick="window.livcciCopyText(document.getElementById('liv-bank-ref-hint').innerText, this)" style="border: 0; background: transparent; color: #1876c3; font-size: 0.66rem; font-weight: 700; cursor: pointer; padding: 0;">Copy</button>
                            </div>
                            <div id="liv-bank-ref-hint" style="font-size: 0.85rem; font-weight: 800; color: #1d2a68; font-variant-numeric: tabular-nums; margin-top: 0.12rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">INV-2026-003</div>
                        </div>
                    </div>
                </div>
            </div>

            <div style="font-size: 0.74rem; color: #64748b; line-height: 1.45; display: flex; align-items: center; gap: 0.45rem; padding: 0.5rem 0.75rem; border-radius: 0.55rem; background: var(--livcci-subtle, #f8fafc); border: 1px solid var(--livcci-border, #e2e8f0);">
                <span>ℹ</span>
                <span>Deposit using the reference above, then upload your Proof of Payment for verification.</span>
            </div>

            <div style="display: flex; gap: 0.55rem;">
                <button type="button" onclick="window.livcciShowMethodChooser()" class="liv-btn-secondary" style="flex: 0 0 auto; padding: 0.55rem 0.9rem; cursor: pointer; white-space: nowrap;">
                    ← Back
                </button>
                <button type="button" onclick="window.livcciShowBankUpload()" class="liv-btn-primary" style="flex: 1; border: 0; padding: 0.55rem 1rem; cursor: pointer; white-space: nowrap;">
                    Upload Proof of Payment →
                </button>
            </div>
        </div>

        <!-- Step 2B: Bank Deposit POP Upload Form -->
        <form id="liv-pay-step-bank-upload" onsubmit="window.livcciSubmitBankDeposit(event)" style="display: none; padding: 1.25rem 1.35rem; flex-direction: column; gap: 0.85rem;">
            <p style="font-size: 0.78rem; color: #64748b;">
                Enter your deposit details and attach your Proof of Payment slip (PDF, JPG, or PNG).
            </p>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                <div>
                    <label style="display: block; font-size: 0.74rem; font-weight: 700; margin-bottom: 0.25rem;">Amount Deposited (ZMW)</label>
                    <input id="liv-bank-amount" type="number" step="0.01" min="1" required style="width: 100%; padding: 0.5rem 0.65rem; border-radius: 0.55rem; border: 1px solid var(--livcci-border, #e2e8f0); font-size: 0.82rem; background: transparent;" />
                </div>
                <div>
                    <label style="display: block; font-size: 0.74rem; font-weight: 700; margin-bottom: 0.25rem;">Deposit Date</label>
                    <input id="liv-bank-date" type="date" required value="{{ now()->toDateString() }}" style="width: 100%; padding: 0.5rem 0.65rem; border-radius: 0.55rem; border: 1px solid var(--livcci-border, #e2e8f0); font-size: 0.82rem; background: transparent;" />
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 0.74rem; font-weight: 700; margin-bottom: 0.25rem;">Bank Deposit / Transaction Reference</label>
                <input id="liv-bank-ref" type="text" required placeholder="e.g. ZNC-2026-88412" style="width: 100%; padding: 0.5rem 0.65rem; border-radius: 0.55rem; border: 1px solid var(--livcci-border, #e2e8f0); font-size: 0.82rem; background: transparent;" />
            </div>

            <div>
                <label style="display: block; font-size: 0.74rem; font-weight: 700; margin-bottom: 0.25rem;">Upload Proof of Payment (PDF, JPG, PNG)</label>
                <input id="liv-bank-file" type="file" accept=".pdf,.jpg,.jpeg,.png" required style="width: 100%; font-size: 0.78rem;" />
            </div>

            <div style="display: flex; gap: 0.6rem; padding-top: 0.35rem;">
                <button type="button" onclick="window.livcciShowBankDetails()" class="liv-btn-secondary" style="cursor: pointer;">
                    ← Bank Details
                </button>
                <button id="liv-bank-submit" type="submit" class="liv-btn-primary" style="border: 0; cursor: pointer;">
                    Submit Proof of Payment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
window.__livPayContext = null;

window.livcciCopyText = function (text, btn) {
    if (!text) return;
    navigator.clipboard?.writeText(String(text).trim());
    if (btn) {
        const prev = btn.innerText;
        btn.innerText = 'Copied ✓';
        setTimeout(() => { btn.innerText = prev; }, 1400);
    }
};

window.livcciSetPayAlert = function (message, type = 'error') {
    const box = document.getElementById('liv-pay-alert');
    if (!box) return;
    if (!message) {
        box.style.display = 'none';
        return;
    }
    box.style.display = 'block';
    box.innerText = message;
    if (type === 'success') {
        box.style.background = '#ecfdf5';
        box.style.color = '#065f46';
        box.style.border = '1px solid #a7f3d0';
    } else if (type === 'info') {
        box.style.background = '#fffbeb';
        box.style.color = '#92400e';
        box.style.border = '1px solid #fcd34d';
    } else {
        box.style.background = '#fef2f2';
        box.style.color = '#991b1b';
        box.style.border = '1px solid #fecaca';
    }
};

window.livcciShowOnlineComingSoon = function () {
    window.livcciSetPayAlert('Online payments (Mobile Money & Card) are coming soon. For now, please select Bank Deposit below to make your payment and upload your Proof of Payment.', 'info');
};

window.livcciHideAllPaySteps = function () {
    ['liv-pay-step-choose', 'liv-pay-step-bank-details', 'liv-pay-step-bank-upload'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
};

window.livcciShowMethodChooser = function () {
    window.livcciHideAllPaySteps();
    document.getElementById('liv-pay-step-choose').style.display = 'flex';
    window.livcciSetPayAlert('');
};

window.livcciShowBankDetails = function () {
    window.livcciHideAllPaySteps();
    document.getElementById('liv-pay-step-bank-details').style.display = 'flex';
    window.livcciSetPayAlert('');
};

window.livcciShowBankUpload = function () {
    window.livcciHideAllPaySteps();
    document.getElementById('liv-pay-step-bank-upload').style.display = 'flex';
    window.livcciSetPayAlert('');
};

window.openMakePaymentFromEl = function (el) {
    if (!el) return;
    window.openMakePaymentModal({
        profileId: Number(el.dataset.profileId),
        invoiceId: el.dataset.invoiceId ? Number(el.dataset.invoiceId) : null,
        amount: el.dataset.amount ? Number(el.dataset.amount) : 0,
        businessName: el.dataset.businessName || 'Membership Dues',
        invoiceNumber: el.dataset.invoiceNumber || '',
    });
};

window.openMakePaymentModal = function (ctx) {
    window.__livPayContext = ctx || {};
    const modal = document.getElementById('livcci-pay-modal');
    const sub = document.getElementById('liv-pay-subtitle');
    const refHint = document.getElementById('liv-bank-ref-hint');
    const amtInput = document.getElementById('liv-bank-amount');
    const amountNum = Number(ctx?.amount || 0);

    sub.innerText = (ctx?.businessName ? ctx.businessName + ' · ' : '') + 'ZMW ' + amountNum.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (refHint) {
        refHint.innerText = ctx?.invoiceNumber || ctx?.businessName || 'Business Name / Invoice #';
    }
    if (amtInput) amtInput.value = amountNum > 0 ? amountNum.toFixed(2) : '';

    window.livcciShowMethodChooser();
    modal.style.display = 'flex';
};

window.closeMakePaymentModal = function () {
    const modal = document.getElementById('livcci-pay-modal');
    if (modal) modal.style.display = 'none';
};

window.livcciEnsureLencoLoaded = function () {
    return new Promise((resolve) => {
        if (typeof window.LencoPay !== 'undefined') return resolve(true);
        const script = document.createElement('script');
        script.src = '{{ $lencoScriptUrl }}';
        script.onload = () => resolve(typeof window.LencoPay !== 'undefined');
        script.onerror = () => resolve(false);
        document.head.appendChild(script);
    });
};

window.livcciStartOnlineCheckout = async function () {
    const ctx = window.__livPayContext || {};
    const btn = document.getElementById('liv-pay-online-btn');
    const label = document.getElementById('liv-pay-online-label');
    window.livcciSetPayAlert('');
    if (btn) btn.disabled = true;
    if (label) label.innerText = 'Connecting to Lenco Checkout...';

    try {
        const loaded = await window.livcciEnsureLencoLoaded();
        if (!loaded) {
            window.livcciSetPayAlert('Could not load Lenco Checkout script ({{ $lencoScriptUrl }}). Check your internet connection or SSL/date settings, or use Bank Deposit.');
            return;
        }

        const res = await fetch('{{ route('payments.lenco.initiate') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({
                profile_id: ctx.profileId,
                invoice_id: ctx.invoiceId || null,
                amount: ctx.amount || null,
            }),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
            window.livcciSetPayAlert(data.message || 'Unable to start Lenco checkout.');
            return;
        }

        // Remove any stale Lenco iframes from prior failed attempts
        ['lenco-pay-bg', 'lenco-pay-iframe'].forEach((id) => {
            const stale = document.getElementById(id);
            if (stale) stale.remove();
        });

        window.closeMakePaymentModal();

        let lencoPaid = false;
        window.LencoPay.getPaid({
            key: data.key,
            reference: data.reference,
            email: data.email,
            amount: Number(data.amount),
            currency: data.currency || 'ZMW',
            channels: data.channels || ['card', 'mobile-money'],
            customer: data.customer || {},
            onSuccess: async function (response) {
                lencoPaid = true;
                const vRes = await fetch('{{ route('payments.lenco.verify') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ reference: response?.reference || data.reference }),
                });
                const vData = await vRes.json();
                if (vData.ok && vData.receipt_url) {
                    alert('Payment confirmed by Lenco. Your official receipt will download now and has been emailed to you.');
                    // The download keeps this page; reload afterwards to show the updated balance.
                    window.location.href = vData.receipt_url;
                    setTimeout(() => window.location.reload(), 2500);
                    return;
                }
                alert(vData.message || 'Your payment is being confirmed with Lenco. Your receipt will appear under My Payments.');
                window.location.reload();
            },
            onConfirmationPending: function () {
                lencoPaid = true;
                alert('Approve the payment on your phone. It is confirmed automatically within a few minutes; refresh this page to see your receipt.');
            },
            onClose: function () {
                if (lencoPaid) return;
                // Checkout closed without paying: hide it from the payments list. A late success is still
                // picked up by the scheduled check with Lenco.
                fetch('{{ route('payments.lenco.abandon') }}', {
                    method: 'POST',
                    keepalive: true,
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ reference: data.reference }),
                }).catch(() => {});
            },
        });
    } catch (err) {
        window.livcciSetPayAlert('Online checkout error: ' + (err?.message || 'Unexpected error'));
    } finally {
        if (btn) btn.disabled = false;
        if (label) label.innerText = 'Pay Online (Mobile Money / Card)';
    }
};

window.livcciSubmitBankDeposit = async function (event) {
    event.preventDefault();
    const ctx = window.__livPayContext || {};
    const submitBtn = document.getElementById('liv-bank-submit');
    const fileInput = document.getElementById('liv-bank-file');

    if (!fileInput?.files?.length) {
        window.livcciSetPayAlert('Please select a Proof of Payment file.');
        return;
    }

    const formData = new FormData();
    formData.append('profile_id', ctx.profileId);
    if (ctx.invoiceId) formData.append('invoice_id', ctx.invoiceId);
    formData.append('amount', document.getElementById('liv-bank-amount').value);
    formData.append('payment_date', document.getElementById('liv-bank-date').value);
    formData.append('reference', document.getElementById('liv-bank-ref').value);
    formData.append('proof_of_payment', fileInput.files[0]);

    submitBtn.disabled = true;
    submitBtn.innerText = 'Submitting...';
    window.livcciSetPayAlert('');

    try {
        const res = await fetch('{{ route('payments.bank-deposit') }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: formData,
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            window.livcciSetPayAlert(data.message || 'Could not submit bank deposit.');
            return;
        }
        window.livcciSetPayAlert(data.message, 'success');
        setTimeout(() => window.location.reload(), 1200);
    } catch (err) {
        window.livcciSetPayAlert('Upload failed: ' + (err?.message || 'Unexpected error'));
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerText = 'Submit Proof of Payment';
    }
};
</script>
