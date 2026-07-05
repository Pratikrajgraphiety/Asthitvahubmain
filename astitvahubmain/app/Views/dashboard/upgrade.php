<?php
$plans = $plans ?? [];
$subscription = $subscription ?? null;
$payments = $payments ?? [];
$addons = $addons ?? [];
$paidServices = $paidServices ?? [];
$comparisonFeatures = $comparisonFeatures ?? [];
$activePlanId = (int) ($subscription['plan_id'] ?? 0);
$phones = config('app.contact.phones', []);
$email = config('app.contact.email');
$gstRate = (float) ($gstRate ?? 0.18);
$planBillingLabels = [
    'free' => 'Free forever',
    'smart' => 'Lifetime access',
    'premium' => 'Lifetime access',
];
$planMeta = [
    'free' => ['badge' => '', 'audience' => 'Students & beginners'],
    'smart' => ['badge' => 'Best start', 'audience' => 'Shop owners & freelancers'],
    'premium' => ['badge' => 'Best value', 'audience' => 'Professionals & businesses'],
];
$plansBySlug = [];
foreach ($plans as $plan) {
    $plansBySlug[(string) ($plan['slug'] ?? '')] = $plan;
}
$comparisonPlans = [
    'free' => 'Free',
    'smart' => 'Smart',
    'premium' => 'Premium',
];
?>

<section class="container pb-5 upgrade-page">
    <div class="dashboard-header">
        <div>
            <span class="eyebrow">Billing</span>
            <h1 class="h3 mb-0">Upgrade plan</h1>
            <p class="text-secondary mb-0">Choose plans and add-on services, then pay securely with Razorpay.</p>
        </div>
        <a class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" href="<?= h(url('dashboard')) ?>">
            <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
        </a>
    </div>

    <div class="upgrade-status mb-4">
        <div>
            <span>Current plan</span>
            <strong><?= h($subscription['plan_name'] ?? 'Free') ?></strong>
        </div>
        <div>
            <span>Payment mode</span>
            <strong><?= h(ucfirst((string) ($paymentMode ?? 'sandbox'))) ?></strong>
        </div>
        <div>
            <span>GST</span>
            <strong><?= h((string) round($gstRate * 100)) ?>%</strong>
        </div>
    </div>

    <?php if (!$paymentReady): ?>
        <div class="alert alert-warning">
            Razorpay keys are missing. Paid cart checkout will be disabled until keys are added in `.env`.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= h(url('dashboard/upgrade')) ?>" data-upgrade-cart data-payment-ready="<?= $paymentReady ? '1' : '0' ?>" data-gst-rate="<?= h($gstRate) ?>">
        <?= csrf_field() ?>
        <input type="radio" class="visually-hidden" name="plan" value="" data-cart-plan data-name="Keep current plan" data-price="0" data-currency="INR" checked>

        <div class="upgrade-section-head">
            <div>
                <span class="eyebrow">Plans</span>
                <h2>Choose your base plan</h2>
            </div>
            <p>Paid plan features unlock only after Razorpay payment verification.</p>
        </div>

        <div class="row g-3">
            <?php foreach ($plans as $plan): ?>
                <?php
                $features = json_decode((string) ($plan['features_json'] ?? '[]'), true) ?: [];
                $isActive = $activePlanId === (int) $plan['id'];
                $isPaid = (float) $plan['price'] > 0;
                $slug = (string) ($plan['slug'] ?? '');
                $isPopular = $slug === 'premium';
                $billingLabel = $planBillingLabels[$slug] ?? (ucfirst((string) $plan['billing_type']) . ' access');
                $meta = $planMeta[$slug] ?? ['badge' => '', 'audience' => 'Growing digital profiles'];
                ?>
                <div class="col-md-6 col-xl-4">
                    <label class="home-plan upgrade-plan cart-plan-card <?= $isPopular ? 'is-popular' : '' ?> <?= $isActive ? 'is-active' : '' ?>">
                        <input
                            type="radio"
                            name="plan"
                            value="<?= h($plan['slug']) ?>"
                            data-cart-plan
                            data-name="<?= h($plan['name']) ?>"
                            data-price="<?= h((string) (float) $plan['price']) ?>"
                            data-currency="<?= h($plan['currency']) ?>"
                            <?= $isActive ? 'disabled' : '' ?>
                        >
                        <div class="upgrade-plan-head">
                            <div>
                                <?php if ($meta['badge'] !== ''): ?><span class="plan-badge"><?= h($meta['badge']) ?></span><?php endif; ?>
                                <h2><?= h($plan['name']) ?></h2>
                            </div>
                            <?php if ($isActive): ?><span class="active-plan-badge">Active</span><?php endif; ?>
                        </div>
                        <div class="plan-price"><?= h(money((float) $plan['price'], $plan['currency'])) ?></div>
                        <p class="text-secondary"><?= h($meta['audience']) ?> - <?= h($billingLabel) ?></p>
                        <ul>
                            <?php foreach ($features as $feature): ?>
                                <li><i data-lucide="check"></i><span><?= h($feature) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                        <span class="selected-card-mark"><i data-lucide="check"></i><span>In cart</span></span>
                        <span class="btn <?= $isPopular ? 'btn-primary' : 'btn-outline-primary' ?> w-100">
                            <?= $isActive ? 'Active now' : ($isPaid ? 'Select plan' : 'Select free') ?>
                        </span>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="upgrade-section-head mt-4">
            <div>
                <span class="eyebrow">Add-ons</span>
                <h2>Add-on products</h2>
            </div>
            <p>Optional products and services for customers who need extra branding support.</p>
        </div>

        <div class="upgrade-addon-grid">
            <?php foreach ($addons as $addon): ?>
                <?php
                $isOwned = isset($paidServices[$addon['slug']]);
                $billingLabel = (string) ($addon['billing_label'] ?? 'One-time');
                $priceLabel = money((float) $addon['price'], $addon['currency']);
                if ($billingLabel === 'Yearly') {
                    $priceLabel .= '/year';
                } elseif ($billingLabel === 'Starting price') {
                    $priceLabel = 'Starting at ' . $priceLabel;
                }
                ?>
                <label class="pricing-service upgrade-addon <?= $isOwned ? 'is-owned' : '' ?>" aria-label="<?= h($addon['name'] . ' - ' . $addon['description']) ?>">
                    <input
                        type="checkbox"
                        name="addons[]"
                        value="<?= h($addon['slug']) ?>"
                        data-cart-addon
                        data-name="<?= h($addon['name']) ?>"
                        data-price="<?= h((string) (float) $addon['price']) ?>"
                        data-currency="<?= h($addon['currency']) ?>"
                        <?= $isOwned ? 'disabled' : '' ?>
                    >
                    <div class="pricing-service-icon"><i data-lucide="<?= h($addon['icon']) ?>"></i></div>
                    <div>
                        <h3><?= h($addon['name']) ?></h3>
                        <strong><?= h($priceLabel) ?></strong>
                        <?php if ($isOwned): ?><span class="owned-service-badge">Paid</span><?php endif; ?>
                    </div>
                    <span class="addon-plus" aria-hidden="true"><i data-lucide="<?= $isOwned ? 'check' : 'plus' ?>"></i></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="row g-3 mt-2">
            <div class="col-lg-5 order-lg-2">
                <div class="card upgrade-cart-panel" id="billing-cart">
                    <div class="card-body">
                        <div class="upgrade-cart-head">
                            <div>
                                <span class="eyebrow">Cart</span>
                                <h2 class="h5 mt-2 mb-0">Payment summary</h2>
                            </div>
                            <span class="cart-count-pill" data-cart-count-pill>0 items</span>
                        </div>
                        <div class="upgrade-cart-items" data-cart-items>
                            <p class="text-secondary mb-0">Select a plan or add-on service.</p>
                        </div>
                        <div class="upgrade-cart-totals">
                            <div><span>Subtotal</span><strong data-cart-subtotal><?= h(money(0, 'INR')) ?></strong></div>
                            <div><span>GST 18%</span><strong data-cart-gst><?= h(money(0, 'INR')) ?></strong></div>
                            <div class="cart-total"><span>Total</span><strong data-cart-total><?= h(money(0, 'INR')) ?></strong></div>
                        </div>
                        <button class="btn btn-primary w-100 mt-3" type="submit" data-cart-submit disabled>
                            <i data-lucide="credit-card"></i><span data-cart-submit-label>Add item to continue</span>
                        </button>
                        <button class="btn btn-outline-secondary w-100 mt-2" type="button" data-cart-clear disabled>
                            <i data-lucide="trash-2"></i><span>Clear cart</span>
                        </button>
                        <p class="upgrade-cart-note text-secondary mb-0 mt-2">Paid services activate after Razorpay returns a verified successful payment.</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-7 order-lg-1">
                <div class="pricing-subsection pricing-compare-panel mt-0">
                    <div class="upgrade-section-head compact">
                        <div>
                            <span class="eyebrow">Comparison</span>
                            <h2>Pricing comparison</h2>
                        </div>
                    </div>
                    <div class="pricing-compare-wrap" tabindex="0" aria-label="Pricing comparison table">
                        <table class="pricing-compare">
                            <thead>
                            <tr>
                                <th>Feature</th>
                                <?php foreach ($comparisonPlans as $planSlug => $planName): ?>
                                    <?php
                                    $plan = $plansBySlug[$planSlug] ?? null;
                                    $meta = $planMeta[$planSlug] ?? ['badge' => '', 'audience' => 'Growing digital profiles'];
                                    $isPopular = $planSlug === 'premium';
                                    $price = $plan ? money((float) $plan['price'], $plan['currency']) : '';
                                    ?>
                                    <th class="<?= $isPopular ? 'is-popular' : '' ?>">
                                        <span class="compare-plan-name"><?= h($planName) ?></span>
                                        <?php if ($meta['badge'] !== ''): ?><span class="plan-badge"><?= h($meta['badge']) ?></span><?php endif; ?>
                                        <?php if ($price !== ''): ?><strong><?= h($price) ?></strong><?php endif; ?>
                                        <span><?= h($planBillingLabels[$planSlug] ?? '') ?></span>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($comparisonFeatures as $feature): ?>
                                <tr>
                                    <th><?= h($feature[0]) ?></th>
                                    <?php $index = 1; ?>
                                    <?php foreach ($comparisonPlans as $planName): ?>
                                        <?php
                                        $value = $feature[$index];
                                        $cellClass = $value === false ? 'is-no' : 'is-yes';
                                        ?>
                                        <td class="<?= h($cellClass) ?>" data-plan="<?= h($planName) ?>">
                                            <?php if ($value === true): ?>
                                                <i data-lucide="check" aria-hidden="true"></i><span>Yes</span>
                                            <?php elseif ($value === false): ?>
                                                <i data-lucide="x" aria-hidden="true"></i><span>No</span>
                                            <?php else: ?>
                                                <span><?= h($value) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <?php $index++; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="row g-3 mt-2">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Your payment activity</h2>
                    <?php if ($payments): ?>
                        <div class="table-responsive">
                            <table class="table align-middle payment-table">
                                <thead>
                                <tr>
                                    <th>Plan / Services</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Order</th>
                                    <th>Date</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><?= h($payment['plan_name']) ?></td>
                                        <td><?= h(money((float) $payment['amount'], $payment['currency'])) ?></td>
                                        <td><span class="payment-status payment-status-<?= h($payment['status']) ?>"><?= h($payment['status']) ?></span></td>
                                        <td class="text-truncate" style="max-width: 180px"><?= h($payment['transaction_id']) ?></td>
                                        <td><?= h($payment['payment_date'] ?: $payment['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-secondary mb-0">Only your own Razorpay payment activity will appear here after checkout.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100 support-card">
                <div class="card-body">
                    <span class="eyebrow">Need help?</span>
                    <h2 class="h5 mt-2">Contact Graphiety support</h2>
                    <div class="support-list">
                        <?php foreach ($phones as $phone): ?>
                            <a href="tel:<?= h($phone) ?>"><i data-lucide="phone"></i><span><?= h($phone) ?></span></a>
                        <?php endforeach; ?>
                        <a href="mailto:<?= h(strtolower((string) $email)) ?>"><i data-lucide="mail"></i><span><?= h($email) ?></span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
