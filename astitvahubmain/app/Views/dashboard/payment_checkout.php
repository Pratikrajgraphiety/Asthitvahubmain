<?php
$razorpayOrder = $razorpayOrder ?? [];
$checkout = $checkout ?? ['items' => [], 'subtotal' => (float) ($plan['price'] ?? 0), 'gst_amount' => 0, 'total' => (float) ($plan['price'] ?? 0), 'currency' => $plan['currency'] ?? 'INR'];
$user = $user ?? [];
$checkoutAmount = (int) ($razorpayOrder['amount'] ?? round((float) $checkout['total'] * 100));
$checkoutCurrency = strtoupper((string) ($razorpayOrder['currency'] ?? $checkout['currency']));
$customerPhone = preg_replace('/\D+/', '', (string) ($user['phone'] ?? ''));
$items = $checkout['items'] ?? [];
?>

<section class="container py-5 checkout-page">
    <div class="checkout-panel">
        <div class="checkout-icon"><i data-lucide="shield-check"></i></div>
        <span class="eyebrow">Secure checkout</span>
        <h1>Opening Razorpay</h1>
        <p class="text-secondary" data-checkout-status>
            We are redirecting you to Razorpay to complete payment for your selected AstitvaHub services.
        </p>

        <div class="checkout-cart">
            <?php foreach ($items as $item): ?>
                <div class="checkout-cart-row">
                    <span><?= h($item['name']) ?></span>
                    <strong><?= h(money((float) $item['amount'], $item['currency'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="checkout-cart-row">
                <span>Subtotal</span>
                <strong><?= h(money((float) $checkout['subtotal'], $checkout['currency'])) ?></strong>
            </div>
            <div class="checkout-cart-row">
                <span>GST 18%</span>
                <strong><?= h(money((float) $checkout['gst_amount'], $checkout['currency'])) ?></strong>
            </div>
            <div class="checkout-cart-row checkout-cart-total">
                <span>Total</span>
                <strong><?= h(money((float) $checkout['total'], $checkout['currency'])) ?></strong>
            </div>
            <div class="checkout-cart-row">
                <span>Order ID</span>
                <strong><?= h($orderId) ?></strong>
            </div>
        </div>

        <button class="btn btn-primary btn-lg mt-4" type="button" data-open-razorpay>
            <i data-lucide="credit-card"></i><span>Open Checkout</span>
        </button>
        <a class="btn btn-outline-secondary mt-2" href="<?= h(url('dashboard/upgrade')) ?>">Back to plans</a>
    </div>
</section>

<script src="<?= h($razorpayCheckoutUrl) ?>"></script>
<script>
(function () {
    const csrf = <?= json_encode(csrf_token(), JSON_THROW_ON_ERROR) ?>;
    const verifyUrl = <?= json_encode(url('payment/verify'), JSON_THROW_ON_ERROR) ?>;
    const fallbackUrl = <?= json_encode(url('dashboard/upgrade'), JSON_THROW_ON_ERROR) ?>;
    const status = document.querySelector('[data-checkout-status]');
    const button = document.querySelector('[data-open-razorpay]');

    const options = {
        key: <?= json_encode($razorpayKeyId, JSON_THROW_ON_ERROR) ?>,
        amount: <?= json_encode($checkoutAmount, JSON_THROW_ON_ERROR) ?>,
        currency: <?= json_encode($checkoutCurrency, JSON_THROW_ON_ERROR) ?>,
        name: <?= json_encode(config('app.name'), JSON_THROW_ON_ERROR) ?>,
        description: <?= json_encode((string) ($checkout['summary_name'] ?? 'AstitvaHub services'), JSON_THROW_ON_ERROR) ?>,
        order_id: <?= json_encode($orderId, JSON_THROW_ON_ERROR) ?>,
        prefill: {
            name: <?= json_encode((string) ($user['name'] ?? ''), JSON_THROW_ON_ERROR) ?>,
            email: <?= json_encode((string) ($user['email'] ?? ''), JSON_THROW_ON_ERROR) ?>,
            contact: <?= json_encode($customerPhone, JSON_THROW_ON_ERROR) ?>
        },
        notes: {
            cart: <?= json_encode((string) ($checkout['summary_name'] ?? 'AstitvaHub services'), JSON_THROW_ON_ERROR) ?>
        },
        theme: {
            color: '#7c3aed'
        },
        modal: {
            ondismiss: function () {
                setStatus('Checkout was closed. You can reopen it or go back to plans.');
                if (button) button.disabled = false;
            }
        },
        handler: function (response) {
            verifyPayment(response);
        }
    };

    const setStatus = (message) => {
        if (status) status.textContent = message;
    };

    const verifyPayment = async (response) => {
        setStatus('Verifying your Razorpay payment...');
        if (button) button.disabled = true;

        const payload = new URLSearchParams();
        payload.set('_csrf', csrf);
        payload.set('razorpay_order_id', response.razorpay_order_id || options.order_id);
        payload.set('razorpay_payment_id', response.razorpay_payment_id || '');
        payload.set('razorpay_signature', response.razorpay_signature || '');

        try {
            const result = await fetch(verifyUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-CSRF-TOKEN': csrf
                },
                body: payload.toString()
            });
            const data = await result.json();
            setStatus(data.message || 'Payment status updated.');
            window.location.href = data.redirect_url || fallbackUrl;
        } catch (error) {
            setStatus('Payment was received but verification could not finish. Please open billing again.');
            if (button) button.disabled = false;
        }
    };

    const openCheckout = () => {
        if (!window.Razorpay) {
            setStatus('Razorpay checkout could not load. Please check your connection and try again.');
            return;
        }

        setStatus('Razorpay checkout is opening now...');
        if (button) button.disabled = true;
        const checkout = new window.Razorpay(options);
        checkout.open();
    };

    button?.addEventListener('click', openCheckout);
    window.setTimeout(openCheckout, 650);
})();
</script>
