<?php
$page = $page ?? 'terms';
$appName = config('app.name');
$businessName = config('app.business.legal_name', 'Graphiety');
$businessAddress = config('app.business.address', 'India');
$phones = config('app.contact.phones', []);
$email = config('app.contact.email');
$updatedAt = '28 June 2026';

$pages = [
    'terms' => [
        'eyebrow' => 'Legal',
        'title' => 'Terms and Conditions',
        'intro' => 'These terms explain how customers may use AstitvaHub digital profile, QR, portfolio and analytics services.',
        'sections' => [
            ['Use of service', 'You may create and manage a public digital profile, QR code, social links, media sections and related account features. You are responsible for keeping your account details accurate and lawful.'],
            ['Plans and billing', 'Free and paid plans are displayed on the pricing page before checkout. Paid upgrades are processed securely through Razorpay. AstitvaHub does not store card, UPI, net banking or wallet credentials.'],
            ['Customer content', 'You must not upload illegal, misleading, abusive, infringing or unsafe content. We may remove content or suspend accounts that violate these terms or payment gateway requirements.'],
            ['Availability', 'We aim to keep the platform available, but maintenance, hosting issues or third-party service interruptions may occur. Critical account or billing issues can be reported through the contact details on this page.'],
            ['Changes', 'We may update these terms when features, pricing, compliance requirements or laws change. The latest version will be published on this website.'],
        ],
    ],
    'privacy' => [
        'eyebrow' => 'Privacy',
        'title' => 'Privacy Policy',
        'intro' => 'This policy explains what information is collected and how it is used to operate AstitvaHub.',
        'sections' => [
            ['Information we collect', 'We collect account details such as name, email, phone, profile content, uploaded media, public links and basic usage activity needed to provide the service.'],
            ['Payment data', 'Payments are handled by Razorpay. We store order status, amount, currency, gateway reference and verification payloads for billing support, but we do not store complete card, UPI, net banking or wallet credentials.'],
            ['Analytics and logs', 'We may record profile views, QR scans, link clicks, device details, IP address and browser information to provide analytics, security checks and abuse prevention.'],
            ['Data sharing', 'We share data only with service providers required for hosting, payments, email, analytics or legal compliance. We do not sell customer personal information.'],
            ['Data requests', 'You can contact us to request account correction, export or deletion, subject to billing, fraud prevention and legal retention requirements.'],
        ],
    ],
    'disclaimer' => [
        'eyebrow' => 'Notice',
        'title' => 'Disclaimer',
        'intro' => 'This disclaimer explains the limits of responsibility for information, public profiles and third-party services used on AstitvaHub.',
        'sections' => [
            ['General information', 'AstitvaHub provides tools for creating digital profiles, QR codes, contact cards, portfolio pages and related online identity features. Information shown on user profiles is provided by the respective account holder.'],
            ['No professional advice', 'Content on this website or on user-created profiles should not be treated as legal, financial, medical or professional advice unless clearly provided by a qualified professional on their own responsibility.'],
            ['Third-party links', 'Profiles may contain links to external websites, social platforms, videos, maps, payment pages or documents. We are not responsible for the content, availability or policies of third-party websites.'],
            ['Payment gateway', 'Online payments are processed by Razorpay. Payment availability, bank authorization, refunds to the original method and settlement timelines may depend on Razorpay, banks, UPI, card networks and other payment partners.'],
            ['Service availability', 'We try to keep the service reliable, but hosting, internet, browser, device or third-party service issues may affect access. Report urgent issues through the contact page.'],
        ],
    ],
    'refund' => [
        'eyebrow' => 'Billing',
        'title' => 'Refund and Cancellation Policy',
        'intro' => 'This policy explains how refund and cancellation requests are handled for paid AstitvaHub plans.',
        'sections' => [
            ['Refund window', 'Refund requests may be raised within 7 days of payment for duplicate payments, failed service activation, incorrect charges or if the purchased digital service was not delivered.'],
            ['Non-refundable cases', 'Refunds may be declined if the paid plan has been substantially used, if the account violates platform rules, or if the request is raised after the refund window.'],
            ['Processing time', 'Approved refunds are initiated to the original payment method through Razorpay or the relevant payment channel. Bank and payment network timelines may vary, usually taking 5 to 7 business days after approval.'],
            ['Cancellation', 'Customers can request cancellation or downgrade support by email. Lifetime digital plan purchases remain active unless refunded, suspended for policy reasons or otherwise stated on the plan page.'],
            ['How to request', 'Email the order ID, account email, payment date and reason for the request to the support email listed below.'],
        ],
    ],
    'contact' => [
        'eyebrow' => 'Support',
        'title' => 'Contact Us',
        'intro' => 'Use these details for billing, refunds, account support, payment verification and general service questions.',
        'sections' => [
            ['Business name', $businessName],
            ['Address', $businessAddress],
            ['Email support', strtolower((string) $email)],
            ['Phone support', implode(', ', $phones)],
            ['Support hours', 'Monday to Saturday, 10:00 AM to 6:00 PM IST.'],
        ],
    ],
];

$content = $pages[$page] ?? $pages['terms'];
?>

<section class="container py-5 legal-page">
    <div class="legal-header">
        <span class="eyebrow"><?= h($content['eyebrow']) ?></span>
        <h1><?= h($content['title']) ?></h1>
        <p><?= h($content['intro']) ?></p>
        <span class="legal-updated">Last updated: <?= h($updatedAt) ?></span>
    </div>

    <div class="legal-grid">
        <aside class="legal-nav" aria-label="Legal pages">
            <a class="<?= $page === 'terms' ? 'active' : '' ?>" href="<?= h(url('terms-and-conditions')) ?>">Terms</a>
            <a class="<?= $page === 'privacy' ? 'active' : '' ?>" href="<?= h(url('privacy-policy')) ?>">Privacy</a>
            <a class="<?= $page === 'disclaimer' ? 'active' : '' ?>" href="<?= h(url('disclaimer')) ?>">Disclaimer</a>
            <a class="<?= $page === 'refund' ? 'active' : '' ?>" href="<?= h(url('refund-cancellation-policy')) ?>">Refunds</a>
            <a class="<?= $page === 'contact' ? 'active' : '' ?>" href="<?= h(url('contact-us')) ?>">Contact</a>
        </aside>

        <div class="legal-content">
            <?php foreach ($content['sections'] as $section): ?>
                <section>
                    <h2><?= h($section[0]) ?></h2>
                    <p><?= h($section[1]) ?></p>
                </section>
            <?php endforeach; ?>

            <?php if ($page !== 'contact'): ?>
                <section>
                    <h2>Contact for this policy</h2>
                    <p>
                        Email <?= h(strtolower((string) $email)) ?>
                        <?php if ($phones): ?>
                            or call <?= h(implode(', ', $phones)) ?>
                        <?php endif; ?>
                        for support related to <?= h(strtolower((string) $content['title'])) ?>.
                    </p>
                </section>
            <?php endif; ?>
        </div>
    </div>
</section>
