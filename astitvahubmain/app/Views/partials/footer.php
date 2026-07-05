<?php
$phones = config('app.contact.phones', []);
$email = config('app.contact.email');
?>

<footer class="app-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="footer-brand" href="<?= h(url('/')) ?>">
                    <img class="brand-logo" src="<?= h(asset('images/Logo.png')) ?>" alt="<?= h(config('app.name')) ?>">
                </a>
                <p><?= h(config('app.tagline')) ?></p>
            </div>
            <div>
                <span class="footer-label">Phone</span>
                <div class="footer-links">
                    <?php foreach ($phones as $phone): ?>
                        <a href="tel:<?= h($phone) ?>"><?= h($phone) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <span class="footer-label">Email</span>
                <div class="footer-links">
                    <a href="mailto:<?= h(strtolower((string) $email)) ?>"><?= h($email) ?></a>
                </div>
            </div>
            <div>
                <span class="footer-label">Policies</span>
                <div class="footer-links">
                    <a href="<?= h(url('terms-and-conditions')) ?>">Terms</a>
                    <a href="<?= h(url('privacy-policy')) ?>">Privacy Policy</a>
                    <a href="<?= h(url('disclaimer')) ?>">Disclaimer</a>
                    <a href="<?= h(url('refund-cancellation-policy')) ?>">Refunds</a>
                    <a href="<?= h(url('contact-us')) ?>">Contact Us</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> AstitvaHub. Powered by Graphiety.</span>
            <span>Secure payments via Razorpay</span>
        </div>
    </div>
</footer>
