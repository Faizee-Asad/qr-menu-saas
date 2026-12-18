<?php
declare(strict_types=1);

/**
 * Owner Billing, Razorpay Checkout, Webhook & GST Invoice Controller
 */
final class BillingController extends Controller
{
    public function index(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $subState    = Restaurant::subscriptionState($restaurant);
        $currentPlan = PlanGuard::currentPlan($restaurantId);
        $plans       = array_values(array_filter(Plan::allActive(), static fn (array $p): bool => (float) $p['price_monthly'] > 0));
        $payments    = Payment::listForRestaurant($restaurantId);
        $usage       = Restaurant::getDashboardSummary($restaurantId);
        $gstPercent  = $this->getGstPercent();
        $razorpay    = RazorpayService::credentials();

        $this->render('dashboard/billing', [
            'title'       => 'Billing & Plans — ' . config('app.name', 'MenuQR SaaS'),
            'headerTitle' => 'Billing & Subscription',
            'activeNav'   => 'billing',
            'restaurant'  => $restaurant,
            'subState'    => $subState,
            'currentPlan' => $currentPlan,
            'plans'       => $plans,
            'payments'    => $payments,
            'usage'       => $usage,
            'gstPercent'  => $gstPercent,
            'razorpay'    => $razorpay,
        ], 'layouts/dashboard');
    }

    public function createOrder(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $restaurant   = Restaurant::findById($restaurantId);
        $user         = Auth::user();

        if (!$restaurant || !$user) {
            $this->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
        }

        $input        = json_input() ?: $_POST;
        $planId       = (int) ($input['plan_id'] ?? 0);
        $billingCycle = ($input['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';

        $plan = Plan::findById($planId);
        if (!$plan || empty($plan['is_active']) || (float) $plan['price_monthly'] <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid subscription plan selected.'], 422);
        }

        $baseAmount = $billingCycle === 'yearly' && (float) $plan['price_yearly'] > 0
            ? (float) $plan['price_yearly']
            : (float) $plan['price_monthly'];

        $gstPercent  = $this->getGstPercent();
        $tax         = round($baseAmount * ($gstPercent / 100), 2);
        $total       = round($baseAmount + $tax, 2);
        $amountPaise = (int) round($total * 100);

        if ($amountPaise < 100) {
            $this->json(['ok' => false, 'error' => 'Invalid payable amount.'], 422);
        }

        try {
            $receipt = 'rcpt_' . $restaurantId . '_' . time();
            $order   = RazorpayService::createOrder($amountPaise, $receipt, [
                'restaurant_id' => (string) $restaurantId,
                'plan_id'       => (string) $planId,
                'billing_cycle' => $billingCycle,
            ]);

            $created = Payment::createPendingWithSubscription(
                $restaurantId,
                $planId,
                $billingCycle,
                $total,
                $tax,
                'razorpay',
                (string) $order['id']
            );

            $creds = RazorpayService::credentials();
            $this->json([
                'ok'              => true,
                'key_id'          => $creds['key_id'],
                'order_id'        => $order['id'],
                'amount_paise'    => $amountPaise,
                'currency'        => 'INR',
                'payment_id'      => $created['payment_id'],
                'plan_name'       => $plan['name'] . ' (' . ucfirst($billingCycle) . ')',
                'restaurant_name' => $restaurant['name'],
                'user_name'       => $user['name'],
                'user_email'      => $user['email'],
                'user_phone'      => $user['phone'] ?? ($restaurant['phone'] ?? ''),
            ]);
        } catch (Throwable $e) {
            app_log('error', 'Razorpay order creation failed', ['restaurant_id' => $restaurantId, 'error' => $e->getMessage()]);
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function verify(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $input        = json_input() ?: $_POST;

        $paymentId    = (int) ($input['payment_id'] ?? 0);
        $orderId      = trim((string) ($input['razorpay_order_id'] ?? ''));
        $rzpPaymentId = trim((string) ($input['razorpay_payment_id'] ?? ''));
        $signature    = trim((string) ($input['razorpay_signature'] ?? ''));

        $payment = Payment::findForRestaurant($paymentId, $restaurantId);
        if (!$payment) {
            $this->json(['ok' => false, 'error' => 'Payment record not found.'], 404);
        }

        if ($payment['status'] === 'paid') {
            $this->json(['ok' => true, 'message' => 'Plan already activated.']);
        }

        if ($payment['gateway_ref'] !== $orderId) {
            $this->json(['ok' => false, 'error' => 'Order reference mismatch.'], 422);
        }

        if (!RazorpayService::verifyPaymentSignature($orderId, $rzpPaymentId, $signature)) {
            $this->json(['ok' => false, 'error' => 'Payment signature verification failed.'], 400);
        }

        Payment::markPaidAndActivate($paymentId, $rzpPaymentId);
        AuditLog::record('billing.razorpay_verified', Auth::id(), $restaurantId, [
            'payment_id'          => $paymentId,
            'razorpay_payment_id' => $rzpPaymentId,
        ]);

        $this->json(['ok' => true, 'message' => 'Payment verified and subscription activated!']);
    }

    /**
     * Public Razorpay Webhook Endpoint (Signature verified, idempotent).
     */
    public function webhook(array $params = []): void
    {
        $rawBody   = (string) file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');

        if (!RazorpayService::verifyWebhookSignature($rawBody, $signature)) {
            app_log('warning', 'Invalid Razorpay webhook signature');
            $this->json(['ok' => false, 'error' => 'Invalid webhook signature.'], 400);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            $this->json(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        if (!in_array($event, ['payment.captured', 'order.paid'], true)) {
            $this->json(['ok' => true, 'ignored' => $event]);
        }

        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $orderEntity   = $payload['payload']['order']['entity'] ?? [];

        $orderId      = (string) ($paymentEntity['order_id'] ?? ($orderEntity['id'] ?? ''));
        $rzpPaymentId = (string) ($paymentEntity['id'] ?? '');

        if ($orderId === '' && $rzpPaymentId === '') {
            $this->json(['ok' => true, 'note' => 'No order reference in webhook']);
        }

        $payment = $orderId !== '' ? Payment::findByGatewayRef($orderId) : null;
        if (!$payment && $rzpPaymentId !== '') {
            $payment = Payment::findByGatewayRef($rzpPaymentId);
        }

        if ($payment) {
            Payment::markPaidAndActivate((int) $payment['id'], $rzpPaymentId !== '' ? $rzpPaymentId : $orderId);
            AuditLog::record('billing.webhook_activated', null, (int) $payment['restaurant_id'], [
                'event'      => $event,
                'payment_id' => (int) $payment['id'],
            ]);
        }

        $this->json(['ok' => true]);
    }

    public function submitManual(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $planId       = (int) ($_POST['plan_id'] ?? 0);
        $billingCycle = ($_POST['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
        $utrRef       = trim((string) ($_POST['utr_ref'] ?? ''));

        $plan = Plan::findById($planId);
        if (!$plan || empty($plan['is_active']) || (float) $plan['price_monthly'] <= 0) {
            Flash::error('Please select a valid paid plan.');
            $this->redirect('/app/billing');
        }

        $validator = $this->validate(['utr_ref' => $utrRef], ['utr_ref' => 'required|min:6|max:120'], ['utr_ref' => 'UTR / Reference']);
        if ($validator->fails()) {
            Flash::error($validator->firstError() ?? 'Invalid payment reference.');
            $this->redirect('/app/billing');
        }

        if (Payment::findByGatewayRef($utrRef) !== null) {
            Flash::error('This transaction reference has already been submitted.');
            $this->redirect('/app/billing');
        }

        $baseAmount = $billingCycle === 'yearly' && (float) $plan['price_yearly'] > 0
            ? (float) $plan['price_yearly']
            : (float) $plan['price_monthly'];
        $tax   = round($baseAmount * ($this->getGstPercent() / 100), 2);
        $total = round($baseAmount + $tax, 2);

        $created = Payment::createPendingWithSubscription(
            $restaurantId,
            $planId,
            $billingCycle,
            $total,
            $tax,
            'manual_upi',
            $utrRef
        );

        AuditLog::record('billing.manual_submitted', Auth::id(), $restaurantId, [
            'payment_id' => $created['payment_id'],
            'utr_ref'    => $utrRef,
        ]);

        Flash::success('Payment reference submitted! Super Admin will verify and activate your plan shortly.');
        $this->redirect('/app/billing');
    }

    public function invoice(array $params = []): void
    {
        $restaurantId = (int) Auth::restaurantId();
        $paymentId    = (int) ($params['id'] ?? 0);

        $restaurant = Restaurant::findById($restaurantId);
        $payment    = Payment::findForRestaurant($paymentId, $restaurantId);

        if (!$restaurant || !$payment || $payment['status'] !== 'paid') {
            abort(404, 'Invoice not found.');
        }

        $siteName     = $this->setting('site_name', config('app.name', 'MenuQR SaaS'));
        $supportEmail = $this->setting('support_email', 'support@example.com');

        $this->render('dashboard/invoice', [
            'restaurant'   => $restaurant,
            'payment'      => $payment,
            'siteName'     => $siteName,
            'supportEmail' => $supportEmail,
        ], null);
    }

    private function getGstPercent(): float
    {
        $val = $this->setting('gst_percent', '18');
        return is_numeric($val) ? max(0, (float) $val) : 18.0;
    }

    private function setting(string $key, string $default = ''): string
    {
        try {
            $val = Database::fetchColumn('SELECT value FROM settings WHERE `key` = :k LIMIT 1', [':k' => $key]);
            return is_string($val) && $val !== '' ? $val : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }
}
