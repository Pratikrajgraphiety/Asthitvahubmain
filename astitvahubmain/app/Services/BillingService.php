<?php

namespace App\Services;

use App\Core\Database;

final class BillingService
{
    public const GST_RATE = 0.18;

    public static function ensureSchema(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        Database::execute(
            'CREATE TABLE IF NOT EXISTS user_services (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                service_slug VARCHAR(120) NOT NULL,
                service_name VARCHAR(160) NOT NULL,
                payment_id BIGINT UNSIGNED NULL,
                status ENUM("active","cancelled","refunded") NOT NULL DEFAULT "active",
                starts_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ends_at DATETIME NULL,
                metadata_json JSON NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT user_services_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT user_services_payment_fk FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
                UNIQUE KEY user_services_user_slug_payment_unique (user_id, service_slug, payment_id),
                KEY user_services_user_status_index (user_id, status),
                KEY user_services_slug_index (service_slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $ready = true;
    }

    public static function addOns(): array
    {
        return [
            'nfc-card' => [
                'slug' => 'nfc-card',
                'name' => 'Additional NFC Card',
                'description' => 'Extra tap-to-share NFC business card.',
                'price' => 599.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'credit-card',
            ],
            'qr-table-standee' => [
                'slug' => 'qr-table-standee',
                'name' => 'QR Table Standee',
                'description' => 'Printed QR display for counter, desk, or shop table.',
                'price' => 299.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'scan-line',
            ],
            'premium-business-logo' => [
                'slug' => 'premium-business-logo',
                'name' => 'Premium Business Logo',
                'description' => 'Logo design support for your public profile.',
                'price' => 599.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'badge-check',
            ],
            'social-media-kit' => [
                'slug' => 'social-media-kit',
                'name' => 'Social Media Kit',
                'description' => 'Profile-ready banners, icons and launch creatives.',
                'price' => 1499.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'palette',
            ],
            'profile-content-writing' => [
                'slug' => 'profile-content-writing',
                'name' => 'Profile Content Writing',
                'description' => 'Bio, service copy and CTA text written for conversions.',
                'price' => 799.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'pen-line',
            ],
            'custom-domain-setup' => [
                'slug' => 'custom-domain-setup',
                'name' => 'Custom Domain Setup',
                'description' => 'Domain connection setup for your AstitvaHub profile.',
                'price' => 999.00,
                'currency' => 'INR',
                'billing_label' => 'Yearly',
                'icon' => 'globe-2',
            ],
            'website-development' => [
                'slug' => 'website-development',
                'name' => 'Website Development',
                'description' => 'Website development advance payment.',
                'price' => 9999.00,
                'currency' => 'INR',
                'billing_label' => 'Starting price',
                'icon' => 'monitor-smartphone',
            ],
            'business-catalog-design' => [
                'slug' => 'business-catalog-design',
                'name' => 'Business Catalog Design',
                'description' => 'A polished PDF catalog linked from your digital profile.',
                'price' => 2499.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'book-open',
            ],
            'local-seo-boost' => [
                'slug' => 'local-seo-boost',
                'name' => 'Local SEO Boost',
                'description' => 'Keyword, profile and listing improvements for discovery.',
                'price' => 2999.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'search-check',
            ],
            'google-business-profile-setup' => [
                'slug' => 'google-business-profile-setup',
                'name' => 'Google Business Profile Setup',
                'description' => 'Setup help for Google Business Profile presence.',
                'price' => 1999.00,
                'currency' => 'INR',
                'billing_label' => 'One-time',
                'icon' => 'map-pin',
            ],
        ];
    }

    public static function addOnList(): array
    {
        return array_values(self::addOns());
    }

    public static function comparisonFeatures(): array
    {
        return [
            ['Digital Business Card', true, true, true],
            ['QR Code', true, true, true],
            ['One-Click Save Contact', true, true, true],
            ['Social Links', '5', 'Unlimited', 'Unlimited'],
            ['Gallery Images', '3', '25', 'Unlimited'],
            ['Portfolio Sections', false, true, true],
            ['Products & Services', false, true, true],
            ['Resume / Professional Details', false, true, true],
            ['Visitor Analytics', false, true, true],
            ['Custom Themes', false, true, true],
            ['AstitvaHub Branding', 'Included', 'Removed', 'Removed'],
            ['Custom Domain', false, false, true],
            ['Priority Support', false, false, true],
        ];
    }

    public static function buildCheckout(?array $plan, array $addonSlugs): array
    {
        $items = [];
        $currency = strtoupper((string) ($plan['currency'] ?? 'INR'));
        $planAction = 'none';

        if ($plan) {
            $price = (float) $plan['price'];
            $planAction = $price > 0 ? 'paid_plan' : 'free_plan';
            $items[] = [
                'type' => 'plan',
                'slug' => (string) $plan['slug'],
                'name' => (string) $plan['name'],
                'plan_id' => (int) $plan['id'],
                'amount' => round($price, 2),
                'currency' => strtoupper((string) $plan['currency']),
                'billing_label' => ucfirst((string) $plan['billing_type']),
            ];
        }

        $catalog = self::addOns();
        $seen = [];
        foreach ($addonSlugs as $slug) {
            $slug = strtolower(trim((string) $slug));
            if ($slug === '' || isset($seen[$slug]) || !isset($catalog[$slug])) {
                continue;
            }

            $seen[$slug] = true;
            $addon = $catalog[$slug];
            $currency = strtoupper((string) $addon['currency']);
            $items[] = [
                'type' => 'addon',
                'slug' => $addon['slug'],
                'name' => $addon['name'],
                'amount' => round((float) $addon['price'], 2),
                'currency' => $currency,
                'billing_label' => $addon['billing_label'],
            ];
        }

        $paidItems = array_values(array_filter($items, static fn (array $item): bool => (float) $item['amount'] > 0));
        $subtotal = round(array_sum(array_map(static fn (array $item): float => (float) $item['amount'], $paidItems)), 2);
        $gst = round($subtotal * self::GST_RATE, 2);
        $total = round($subtotal + $gst, 2);
        $names = array_map(static fn (array $item): string => (string) $item['name'], $items);

        return [
            'items' => $items,
            'paid_items' => $paidItems,
            'plan_action' => $planAction,
            'plan_id' => $plan ? (int) $plan['id'] : null,
            'plan_slug' => $plan['slug'] ?? null,
            'plan_name' => $plan['name'] ?? null,
            'subtotal' => $subtotal,
            'gst_rate' => self::GST_RATE,
            'gst_amount' => $gst,
            'total' => $total,
            'currency' => $currency,
            'summary_name' => $names ? implode(' + ', $names) : 'AstitvaHub services',
        ];
    }

    public static function activeSubscription(int $userId, bool $verifiedOnly = true): ?array
    {
        $rows = Database::fetchAll(
            'SELECT s.*, p.name AS plan_name, p.slug AS plan_slug, p.price, p.currency, p.billing_type,
                    p.max_links, p.max_gallery_items, p.analytics_enabled, p.custom_themes_enabled,
                    p.remove_branding_enabled, p.custom_domain_enabled
             FROM subscriptions s
             JOIN plans p ON p.id = s.plan_id
             WHERE s.user_id = ? AND s.status = "active"
             ORDER BY s.id DESC',
            [$userId]
        );

        foreach ($rows as $row) {
            if (!$verifiedOnly || self::planPaymentIsVerified($userId, (int) $row['plan_id'], (float) $row['price'])) {
                return $row;
            }
        }

        return $verifiedOnly ? self::freeSubscriptionFallback($userId) : ($rows[0] ?? null);
    }

    public static function accessForUser(int $userId): array
    {
        self::ensureSchema();

        $subscription = self::activeSubscription($userId, true);
        $planSlug = (string) ($subscription['plan_slug'] ?? 'free');
        $paidPlan = $subscription && (float) ($subscription['price'] ?? 0) > 0;
        $services = self::paidServices($userId);
        $maxLinks = isset($subscription['max_links']) && $subscription['max_links'] !== null ? (int) $subscription['max_links'] : null;
        $maxGallery = isset($subscription['max_gallery_items']) && $subscription['max_gallery_items'] !== null ? (int) $subscription['max_gallery_items'] : null;

        return [
            'subscription' => $subscription,
            'plan_slug' => $planSlug,
            'paid_plan_verified' => $paidPlan,
            'paid_services' => $services,
            'max_links' => $maxLinks,
            'max_gallery_items' => $maxGallery,
            'analytics_enabled' => !empty($subscription['analytics_enabled']) && $paidPlan,
            'custom_themes_enabled' => !empty($subscription['custom_themes_enabled']) && $paidPlan,
            'remove_branding_enabled' => !empty($subscription['remove_branding_enabled']) && $paidPlan,
            'custom_domain_enabled' => (!empty($subscription['custom_domain_enabled']) && $paidPlan) || isset($services['custom-domain-setup']),
            'rich_sections_enabled' => $paidPlan,
            'is_free' => $planSlug === 'free' || !$paidPlan,
        ];
    }

    public static function paidServices(int $userId): array
    {
        self::ensureSchema();

        $rows = Database::fetchAll(
            'SELECT * FROM user_services
             WHERE user_id = ? AND status = "active" AND (ends_at IS NULL OR ends_at > NOW())
             ORDER BY id DESC',
            [$userId]
        );

        $services = [];
        foreach ($rows as $row) {
            $services[(string) $row['service_slug']] = $row;
        }

        return $services;
    }

    public static function grantService(int $userId, string $slug, string $name, int $paymentId, array $metadata = []): void
    {
        self::ensureSchema();

        Database::execute(
            'INSERT INTO user_services (user_id, service_slug, service_name, payment_id, status, starts_at, metadata_json, created_at, updated_at)
             VALUES (?, ?, ?, ?, "active", NOW(), ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE service_name = VALUES(service_name), status = "active", metadata_json = VALUES(metadata_json), updated_at = NOW()',
            [
                $userId,
                strtolower(trim($slug)),
                $name,
                $paymentId,
                json_encode($metadata, JSON_THROW_ON_ERROR),
            ]
        );
    }

    public static function filterProfileLists(array $lists, array $access): array
    {
        $maxLinks = $access['max_links'];
        if ($maxLinks !== null && isset($lists['social_links'])) {
            $lists['social_links'] = array_slice($lists['social_links'], 0, max(0, (int) $maxLinks));
        }

        $maxGallery = $access['max_gallery_items'];
        if ($maxGallery !== null && isset($lists['gallery'])) {
            $lists['gallery'] = array_slice($lists['gallery'], 0, max(0, (int) $maxGallery));
        }

        if (empty($access['rich_sections_enabled'])) {
            foreach (['services', 'products', 'portfolios', 'videos', 'testimonials'] as $section) {
                $lists[$section] = [];
            }
        }

        return $lists;
    }

    public static function planPaymentIsVerified(int $userId, int $planId, float $planPrice): bool
    {
        if ($planPrice <= 0) {
            return true;
        }

        return (bool) Database::fetch(
            'SELECT id FROM payments
             WHERE user_id = ? AND plan_id = ? AND status = "paid"
             LIMIT 1',
            [$userId, $planId]
        );
    }

    private static function freeSubscriptionFallback(int $userId): ?array
    {
        $freePlan = Database::fetch('SELECT * FROM plans WHERE slug = "free" AND is_active = 1 LIMIT 1');
        if (!$freePlan) {
            return null;
        }

        return [
            'id' => null,
            'user_id' => $userId,
            'plan_id' => (int) $freePlan['id'],
            'status' => 'active',
            'plan_name' => $freePlan['name'],
            'plan_slug' => $freePlan['slug'],
            'price' => $freePlan['price'],
            'currency' => $freePlan['currency'],
            'billing_type' => $freePlan['billing_type'],
            'max_links' => $freePlan['max_links'],
            'max_gallery_items' => $freePlan['max_gallery_items'],
            'analytics_enabled' => $freePlan['analytics_enabled'],
            'custom_themes_enabled' => $freePlan['custom_themes_enabled'],
            'remove_branding_enabled' => $freePlan['remove_branding_enabled'],
            'custom_domain_enabled' => $freePlan['custom_domain_enabled'],
        ];
    }
}
