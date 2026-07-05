<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\BillingService;
use App\Services\RazorpayPaymentService;

final class PaymentController extends Controller
{
    public function return(): void
    {
        $orderId = trim((string) $this->request->input('order_id'));
        if ($orderId === '') {
            http_response_code(400);
            $this->view('dashboard/payment_result', [
                'title' => 'Payment Status',
                'status' => 'failed',
                'message' => 'Missing Razorpay order ID.',
                'payment' => null,
                'order' => null,
            ]);
            return;
        }

        $user = $this->requireAuth();
        $payment = Database::fetch(
            'SELECT * FROM payments WHERE gateway = "razorpay" AND transaction_id = ? AND user_id = ? LIMIT 1',
            [$orderId, (int) $user['id']]
        );
        if (!$payment) {
            http_response_code(404);
            $this->view('dashboard/payment_result', [
                'title' => 'Payment Status',
                'status' => 'failed',
                'message' => 'We could not find this payment request.',
                'payment' => null,
                'order' => null,
            ]);
            return;
        }

        $service = new RazorpayPaymentService();
        try {
            $order = $service->fetchOrder($orderId);
        } catch (\Throwable $exception) {
            $this->view('dashboard/payment_result', [
                'title' => 'Payment Status',
                'status' => 'pending',
                'message' => 'Payment verification is still pending. Please retry from your dashboard in a moment.',
                'payment' => $payment,
                'order' => ['error' => $exception->getMessage()],
            ]);
            return;
        }

        $status = $this->syncRazorpayPayment($payment, $order, 'return');
        $message = $this->messageForStatus($status);
        flash($status === 'paid' ? 'success' : ($status === 'failed' ? 'error' : 'info'), $message);

        $this->redirect('dashboard/upgrade');
    }

    public function verify(): void
    {
        $user = $this->requireAuth();
        $orderId = trim((string) $this->request->input('razorpay_order_id'));
        $paymentId = trim((string) $this->request->input('razorpay_payment_id'));
        $signature = trim((string) $this->request->input('razorpay_signature'));

        if ($orderId === '' || $paymentId === '' || $signature === '') {
            $this->json(['ok' => false, 'message' => 'Missing Razorpay verification details.'], 422);
        }

        $payment = Database::fetch(
            'SELECT * FROM payments WHERE gateway = "razorpay" AND transaction_id = ? AND user_id = ? LIMIT 1',
            [$orderId, (int) $user['id']]
        );
        if (!$payment) {
            $this->json(['ok' => false, 'message' => 'We could not find this payment request.'], 404);
        }

        $service = new RazorpayPaymentService();
        if (!$service->verifyPaymentSignature($orderId, $paymentId, $signature)) {
            $this->markPaymentFailed($payment, [
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'signature_verified' => false,
                'checked_at' => date(DATE_ATOM),
            ]);
            flash('error', 'Payment verification failed. Please try again or contact support.');
            $this->json(['ok' => false, 'message' => 'Payment verification failed.', 'redirect_url' => url('dashboard/upgrade')], 422);
        }

        $order = ['id' => $orderId, 'status' => 'paid'];
        $verification = [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'signature_verified' => true,
            'checked_at' => date(DATE_ATOM),
        ];

        try {
            $order = $service->fetchOrder($orderId);
        } catch (\Throwable $exception) {
            $verification['order_fetch_error'] = $exception->getMessage();
        }

        try {
            $verification['payment'] = $service->fetchPayment($paymentId);
        } catch (\Throwable $exception) {
            $verification['payment_fetch_error'] = $exception->getMessage();
        }

        $status = $this->syncRazorpayPayment($payment, $order, 'verify', $verification);
        $message = $this->messageForStatus($status);
        flash($status === 'paid' ? 'success' : ($status === 'failed' ? 'error' : 'info'), $message);

        $this->json([
            'ok' => $status === 'paid',
            'status' => $status,
            'message' => $message,
            'redirect_url' => url('dashboard/upgrade'),
        ], $status === 'failed' ? 422 : 200);
    }

    private function syncRazorpayPayment(array $payment, array $order, string $source, array $sourcePayload = []): string
    {
        $status = $this->statusFromRazorpay($order, $sourcePayload);
        $payload = $this->storedPayload($payment);
        $payload['last_razorpay_source'] = $source;
        $payload['last_razorpay_checked_at'] = date(DATE_ATOM);
        $payload['last_razorpay_order'] = $order;

        if ($sourcePayload !== []) {
            $payload['last_razorpay_verification'] = $sourcePayload;
        }

        Database::execute(
            'UPDATE payments
             SET status = ?, payload_json = ?,
                 payment_date = CASE WHEN ? = "paid" AND payment_date IS NULL THEN NOW() ELSE payment_date END,
                 updated_at = NOW()
             WHERE id = ?',
            [
                $status,
                json_encode($payload, JSON_THROW_ON_ERROR),
                $status,
                (int) $payment['id'],
            ]
        );

        if ($status === 'paid') {
            $this->activatePaidPurchase($payment, $payload);
        }

        return $status;
    }

    private function statusFromRazorpay(array $order, array $payload = []): string
    {
        if (!empty($payload['signature_verified'])) {
            $payment = isset($payload['payment']) && is_array($payload['payment']) ? $payload['payment'] : [];
            $paymentStatus = strtolower((string) ($payment['status'] ?? ''));
            if ($paymentStatus === 'failed') {
                return 'failed';
            }
            if ($paymentStatus === 'refunded') {
                return 'refunded';
            }
            return 'paid';
        }

        foreach ([$order['status'] ?? null, $order['order_status'] ?? null] as $candidate) {
            $status = strtolower((string) $candidate);
            if ($status === '') {
                continue;
            }

            if (in_array($status, ['paid', 'captured', 'success', 'successful'], true)) {
                return 'paid';
            }

            if (in_array($status, ['failed', 'cancelled', 'canceled', 'expired'], true)) {
                return 'failed';
            }

            if (in_array($status, ['refunded', 'refund'], true)) {
                return 'refunded';
            }
        }

        return 'pending';
    }

    private function markPaymentFailed(array $payment, array $verification): void
    {
        $payload = $this->storedPayload($payment);
        $payload['last_razorpay_verification'] = $verification;

        Database::execute(
            'UPDATE payments SET status = "failed", payload_json = ?, updated_at = NOW() WHERE id = ?',
            [json_encode($payload, JSON_THROW_ON_ERROR), (int) $payment['id']]
        );
    }

    private function storedPayload(array $payment): array
    {
        $payload = json_decode((string) ($payment['payload_json'] ?? '{}'), true);
        return is_array($payload) ? $payload : [];
    }

    private function messageForStatus(string $status): string
    {
        if ($status === 'paid') {
            return 'Payment received. Your selected plan and services are active now.';
        }

        if ($status === 'failed') {
            return 'Payment was not completed. You can try again from the upgrade page.';
        }

        if ($status === 'refunded') {
            return 'Payment was refunded. Contact support if you need help.';
        }

        return 'Payment is still pending. We will show the latest status here.';
    }

    private function activatePaidPurchase(array $payment, array $payload): void
    {
        BillingService::ensureSchema();

        $userId = (int) $payment['user_id'];
        $paymentId = (int) $payment['id'];
        $checkout = isset($payload['checkout']) && is_array($payload['checkout']) ? $payload['checkout'] : [];
        $items = isset($checkout['items']) && is_array($checkout['items']) ? $checkout['items'] : [];
        $planId = null;

        foreach ($items as $item) {
            if (($item['type'] ?? '') === 'plan' && !empty($item['plan_id'])) {
                $planId = (int) $item['plan_id'];
                break;
            }
        }

        if (!$items && !empty($payment['plan_id'])) {
            $planId = (int) $payment['plan_id'];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($planId) {
                $existing = Database::fetch(
                    'SELECT id FROM subscriptions WHERE user_id = ? AND plan_id = ? AND status = "active" LIMIT 1',
                    [$userId, $planId]
                );
                if (!$existing) {
                    Database::execute(
                        'UPDATE subscriptions SET status = "cancelled", updated_at = NOW() WHERE user_id = ? AND status = "active"',
                        [$userId]
                    );
                    Database::execute(
                        'INSERT INTO subscriptions (user_id, plan_id, status, starts_at, is_lifetime, created_at, updated_at)
                         VALUES (?, ?, "active", NOW(), 1, NOW(), NOW())',
                        [$userId, $planId]
                    );
                }
            }

            foreach ($items as $item) {
                if (($item['type'] ?? '') !== 'addon') {
                    continue;
                }

                BillingService::grantService(
                    $userId,
                    (string) ($item['slug'] ?? ''),
                    (string) ($item['name'] ?? 'Paid service'),
                    $paymentId,
                    [
                        'amount' => $item['amount'] ?? null,
                        'currency' => $item['currency'] ?? $payment['currency'],
                        'transaction_id' => $payment['transaction_id'],
                    ]
                );
            }

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}
