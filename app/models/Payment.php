<?php
declare(strict_types=1);

/**
 * Payment & Subscription Activation Model
 */
final class Payment extends Model
{
    protected string $table = 'payments';

    public static function listForRestaurant(int $restaurantId): array
    {
        return Database::fetchAll(
            'SELECT p.*, s.billing_cycle, pl.name AS plan_name
             FROM payments p
             LEFT JOIN subscriptions s ON s.id = p.subscription_id
             LEFT JOIN plans pl ON pl.id = s.plan_id
             WHERE p.restaurant_id = :rid
             ORDER BY p.id DESC',
            [':rid' => $restaurantId]
        );
    }

    public static function findForRestaurant(int $paymentId, int $restaurantId): ?array
    {
        return Database::fetch(
            'SELECT p.*, s.billing_cycle, s.starts_at, s.ends_at, pl.name AS plan_name
             FROM payments p
             LEFT JOIN subscriptions s ON s.id = p.subscription_id
             LEFT JOIN plans pl ON pl.id = s.plan_id
             WHERE p.id = :id AND p.restaurant_id = :rid
             LIMIT 1',
            [':id' => $paymentId, ':rid' => $restaurantId]
        );
    }

    public static function findByGatewayRef(string $gatewayRef): ?array
    {
        return Database::fetch(
            'SELECT * FROM payments WHERE gateway_ref = :ref LIMIT 1',
            [':ref' => $gatewayRef]
        );
    }

    /**
     * Create a pending subscription + payment pair so both checkout verification
     * and webhooks know which plan & billing cycle to activate.
     *
     * @return array{payment_id: int, subscription_id: int}
     */
    public static function createPendingWithSubscription(
        int $restaurantId,
        int $planId,
        string $billingCycle,
        float $amount,
        float $tax,
        string $method,
        ?string $gatewayRef = null
    ): array {
        Database::beginTransaction();
        try {
            $subId = Database::insert(
                "INSERT INTO subscriptions (restaurant_id, plan_id, starts_at, ends_at, status, billing_cycle)
                 VALUES (:rid, :plan_id, NOW(), NOW(), 'pending', :cycle)",
                [
                    ':rid'     => $restaurantId,
                    ':plan_id' => $planId,
                    ':cycle'   => $billingCycle,
                ]
            );

            $paymentId = Database::insert(
                "INSERT INTO payments (restaurant_id, subscription_id, amount, tax, method, gateway_ref, status)
                 VALUES (:rid, :sub_id, :amount, :tax, :method, :ref, 'pending')",
                [
                    ':rid'    => $restaurantId,
                    ':sub_id' => $subId,
                    ':amount' => number_format($amount, 2, '.', ''),
                    ':tax'    => number_format($tax, 2, '.', ''),
                    ':method' => $method,
                    ':ref'    => $gatewayRef,
                ]
            );

            Database::commit();
            return ['payment_id' => $paymentId, 'subscription_id' => $subId];
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Idempotently mark a payment as paid, generate an invoice number,
     * activate the linked subscription, and restore the restaurant to 'active'.
     */
    public static function markPaidAndActivate(int $paymentId, ?string $finalGatewayRef = null): bool
    {
        Database::beginTransaction();
        try {
            $payment = Database::fetch(
                'SELECT * FROM payments WHERE id = :id FOR UPDATE',
                [':id' => $paymentId]
            );

            if (!$payment) {
                Database::rollBack();
                return false;
            }

            // Idempotent guard: already processed
            if ($payment['status'] === 'paid') {
                Database::commit();
                return true;
            }

            $restaurantId = (int) $payment['restaurant_id'];
            $invoiceNo    = $payment['invoice_no'] ?: ('INV-' . date('Ym') . '-' . str_pad((string) $paymentId, 6, '0', STR_PAD_LEFT));
            $gatewayRef   = $finalGatewayRef ?: $payment['gateway_ref'];

            Database::execute(
                "UPDATE payments
                 SET status = 'paid',
                     gateway_ref = :ref,
                     invoice_no = :inv,
                     paid_at = NOW()
                 WHERE id = :id",
                [
                    ':id'  => $paymentId,
                    ':ref' => $gatewayRef,
                    ':inv' => $invoiceNo,
                ]
            );

            if (!empty($payment['subscription_id'])) {
                $sub = Database::fetch(
                    'SELECT * FROM subscriptions WHERE id = :id LIMIT 1',
                    [':id' => (int) $payment['subscription_id']]
                );

                if ($sub) {
                    $cycle    = $sub['billing_cycle'] === 'yearly' ? 'yearly' : 'monthly';
                    $interval = $cycle === 'yearly' ? '+1 year' : '+1 month';

                    // Extend from existing active end date if renewing early, otherwise from NOW()
                    $currentActive = Database::fetch(
                        "SELECT ends_at FROM subscriptions
                         WHERE restaurant_id = :rid AND status = 'active' AND ends_at > NOW()
                         ORDER BY ends_at DESC LIMIT 1",
                        [':rid' => $restaurantId]
                    );
                    $startTs = $currentActive ? strtotime((string) $currentActive['ends_at']) : time();
                    $endsAt  = date('Y-m-d H:i:s', strtotime($interval, $startTs));

                    // Mark previous active subscriptions as expired so only one active subscription remains
                    Database::execute(
                        "UPDATE subscriptions SET status = 'expired'
                         WHERE restaurant_id = :rid AND status = 'active' AND id != :sid",
                        [':rid' => $restaurantId, ':sid' => (int) $sub['id']]
                    );

                    Database::execute(
                        "UPDATE subscriptions
                         SET status = 'active', starts_at = NOW(), ends_at = :ends_at
                         WHERE id = :id",
                        [':id' => (int) $sub['id'], ':ends_at' => $endsAt]
                    );
                }
            }

            Database::execute(
                "UPDATE restaurants SET status = 'active' WHERE id = :rid",
                [':rid' => $restaurantId]
            );

            Database::commit();
            MenuCache::forget($restaurantId);
            return true;
        } catch (Throwable $e) {
            if (Database::connection()->inTransaction()) {
                Database::rollBack();
            }
            throw $e;
        }
    }
}
