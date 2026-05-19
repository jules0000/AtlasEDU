<?php

declare(strict_types=1);

class StripeService
{
    private static function request(string $method, string $path, array $params = []): ?array
    {
        $key = (string) env('STRIPE_SECRET_KEY', '');
        if ($key === '') {
            return null;
        }
        $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_USERPWD => $key . ':',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
        ]);
        if ($params) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }
        $body = curl_exec($ch);
        curl_close($ch);
        if ($body === false) {
            return null;
        }
        return json_decode($body, true);
    }

    public static function createCheckoutSession(
        PDO $dbh,
        int $tenantId,
        string $priceId,
        string $successUrl,
        string $cancelUrl,
        ?string $planCode = null
    ): ?string {
        $tenant = $dbh->prepare('SELECT * FROM tenants WHERE id = :id');
        $tenant->execute([':id' => $tenantId]);
        $t = $tenant->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            return null;
        }

        $sub = PlanLimits::getSubscription($dbh, $tenantId);
        $customerId = $sub['stripe_customer_id'] ?? null;
        if (!$customerId) {
            $admin = $dbh->prepare('SELECT email, name FROM users WHERE tenant_id = :tid AND role = :role LIMIT 1');
            $admin->execute([':tid' => $tenantId, ':role' => Auth::ROLE_SCHOOL_ADMIN]);
            $adminRow = $admin->fetch(PDO::FETCH_ASSOC);
            $customer = self::request('POST', 'customers', [
                'email' => $adminRow['email'] ?? 'billing@' . $t['slug'] . '.AtlasEDU.local',
                'name' => $t['name'],
                'metadata[tenant_id]' => $tenantId,
            ]);
            if (!$customer || empty($customer['id'])) {
                return null;
            }
            $customerId = $customer['id'];
            $dbh->prepare('UPDATE tenant_subscriptions SET stripe_customer_id = :cid WHERE tenant_id = :tid')
                ->execute([':cid' => $customerId, ':tid' => $tenantId]);
        }

        $params = [
            'mode' => 'subscription',
            'customer' => $customerId,
            'line_items[0][price]' => $priceId,
            'line_items[0][quantity]' => 1,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata[tenant_id]' => $tenantId,
        ];
        if ($planCode !== null && $planCode !== '') {
            $params['metadata[plan_code]'] = $planCode;
        }

        $session = self::request('POST', 'checkout/sessions', $params);
        return $session['url'] ?? null;
    }

    public static function handleWebhook(PDO $dbh, string $payload, string $sigHeader): bool
    {
        $secret = (string) env('STRIPE_WEBHOOK_SECRET', '');
        if ($secret === '') {
            return false;
        }
        $event = json_decode($payload, true);
        if (!$event || empty($event['type'])) {
            return false;
        }
        $type = $event['type'];
        $obj = $event['data']['object'] ?? [];

        if ($type === 'checkout.session.completed') {
            $tenantId = (int) ($obj['metadata']['tenant_id'] ?? 0);
            $subId = $obj['subscription'] ?? null;
            $planCode = $obj['metadata']['plan_code'] ?? null;
            if ($tenantId && $subId) {
                self::activateSubscription($dbh, $tenantId, (string) $subId, is_string($planCode) ? $planCode : null, null);
            }
        }

        if (in_array($type, ['customer.subscription.updated', 'customer.subscription.created'], true)) {
            $subId = $obj['id'] ?? '';
            $customerId = $obj['customer'] ?? null;
            $priceId = self::extractPriceIdFromSubscription($obj);
            $planCode = $obj['metadata']['plan_code'] ?? null;
            if ($subId && $customerId) {
                $tenantId = self::tenantIdByStripeCustomer($dbh, (string) $customerId, (string) $subId);
                if ($tenantId) {
                    $status = $obj['status'] ?? 'active';
                    $mapped = self::mapStripeStatus((string) $status);
                    self::activateSubscription(
                        $dbh,
                        $tenantId,
                        (string) $subId,
                        is_string($planCode) ? $planCode : null,
                        $priceId,
                        $mapped
                    );
                }
            }
        }

        if ($type === 'customer.subscription.deleted') {
            $subId = $obj['id'] ?? '';
            $dbh->prepare('UPDATE tenant_subscriptions SET status = :st WHERE stripe_subscription_id = :sid')
                ->execute([':st' => 'canceled', ':sid' => $subId]);
        }

        return true;
    }

    private static function extractPriceIdFromSubscription(array $obj): ?string
    {
        $items = $obj['items']['data'] ?? [];
        if (isset($items[0]['price']['id'])) {
            return (string) $items[0]['price']['id'];
        }
        if (isset($obj['plan']['id'])) {
            return (string) $obj['plan']['id'];
        }
        return null;
    }

    private static function mapStripeStatus(string $status): string
    {
        return match ($status) {
            'trialing' => 'trialing',
            'active' => 'active',
            'past_due' => 'past_due',
            'canceled', 'unpaid' => 'canceled',
            default => 'active',
        };
    }

    private static function tenantIdByStripeCustomer(PDO $dbh, string $customerId, string $subscriptionId): int
    {
        $stmt = $dbh->prepare(
            'SELECT tenant_id FROM tenant_subscriptions WHERE stripe_customer_id = :cid OR stripe_subscription_id = :sid LIMIT 1'
        );
        $stmt->execute([':cid' => $customerId, ':sid' => $subscriptionId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    private static function activateSubscription(
        PDO $dbh,
        int $tenantId,
        string $stripeSubscriptionId,
        ?string $planCode,
        ?string $stripePriceId,
        ?string $status = null
    ): void {
        $planId = self::resolvePlanId($dbh, $planCode, $stripePriceId);
        $status = $status ?? 'active';

        if ($planId) {
            $dbh->prepare(
                'UPDATE tenant_subscriptions SET status = :st, stripe_subscription_id = :sid, plan_id = :pid WHERE tenant_id = :tid'
            )->execute([':st' => $status, ':sid' => $stripeSubscriptionId, ':pid' => $planId, ':tid' => $tenantId]);
        } else {
            $dbh->prepare(
                'UPDATE tenant_subscriptions SET status = :st, stripe_subscription_id = :sid WHERE tenant_id = :tid'
            )->execute([':st' => $status, ':sid' => $stripeSubscriptionId, ':tid' => $tenantId]);
        }

        $dbh->prepare('UPDATE tenants SET status = :st WHERE id = :id')
            ->execute([':st' => 'active', ':id' => $tenantId]);
    }

    public static function resolvePlanId(PDO $dbh, ?string $planCode, ?string $stripePriceId): ?int
    {
        if ($planCode !== null && $planCode !== '') {
            $stmt = $dbh->prepare('SELECT id FROM subscription_plans WHERE code = :c LIMIT 1');
            $stmt->execute([':c' => $planCode]);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int) $id;
            }
        }

        if ($stripePriceId !== null && $stripePriceId !== '') {
            $stmt = $dbh->prepare('SELECT id FROM subscription_plans WHERE stripe_price_id = :p LIMIT 1');
            $stmt->execute([':p' => $stripePriceId]);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int) $id;
            }

            foreach (['starter', 'standard', 'pro'] as $code) {
                $envPrice = (string) env('STRIPE_PRICE_' . strtoupper($code), '');
                if ($envPrice !== '' && $envPrice === $stripePriceId) {
                    $stmt = $dbh->prepare('SELECT id FROM subscription_plans WHERE code = :c LIMIT 1');
                    $stmt->execute([':c' => $code]);
                    $id = $stmt->fetchColumn();
                    if ($id) {
                        return (int) $id;
                    }
                }
            }
        }

        return null;
    }
}
