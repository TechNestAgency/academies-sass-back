<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\BillingHistory;
use App\Models\Payment;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;
use Illuminate\Support\Facades\Log;

class StripeService
{
    private ?StripeClient $stripe = null;
    private bool $isConfigured = false;

    public function __construct()
    {
        $secretKey = config('services.stripe.secret_key');
        if ($secretKey && !empty($secretKey)) {
            try {
                $this->stripe = new StripeClient($secretKey);
                $this->isConfigured = true;
            } catch (\Exception $e) {
                Log::warning('Stripe configuration failed', ['error' => $e->getMessage()]);
                $this->isConfigured = false;
            }
        }
    }

    /**
     * Check if Stripe is properly configured
     */
    public function isConfigured(): bool
    {
        return $this->isConfigured;
    }

    /**
     * Create a customer in Stripe
     */
    public function createCustomer(array $data): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $customer = $this->stripe->customers->create([
                'email' => $data['email'],
                'name' => $data['name'],
                'metadata' => $data['metadata'] ?? [],
            ]);

            return [
                'success' => true,
                'customer_id' => $customer->id,
                'data' => $customer->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe customer creation failed', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a subscription in Stripe
     */
    public function createSubscription(array $data): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $subscription = $this->stripe->subscriptions->create([
                'customer' => $data['customer_id'],
                'items' => [
                    ['price' => $data['price_id']],
                ],
                'payment_behavior' => 'default_incomplete',
                'payment_settings' => ['save_default_payment_method' => 'on_subscription'],
                'expand' => ['latest_invoice.payment_intent'],
                'metadata' => $data['metadata'] ?? [],
            ]);

            return [
                'success' => true,
                'subscription_id' => $subscription->id,
                'client_secret' => $subscription->latest_invoice->payment_intent->client_secret,
                'data' => $subscription->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe subscription creation failed', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cancel a subscription in Stripe
     */
    public function cancelSubscription(string $subscriptionId): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $subscription = $this->stripe->subscriptions->cancel($subscriptionId);

            return [
                'success' => true,
                'data' => $subscription->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe subscription cancellation failed', [
                'error' => $e->getMessage(),
                'subscription_id' => $subscriptionId,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update subscription status
     */
    public function updateSubscriptionStatus(string $subscriptionId, string $status): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $updateData = [];
            
            if ($status === 'suspended') {
                $updateData['pause_collection'] = [
                    'behavior' => 'void',
                    'resumes_at' => null,
                ];
            } elseif ($status === 'active') {
                $updateData['pause_collection'] = null;
            }

            $subscription = $this->stripe->subscriptions->update($subscriptionId, $updateData);

            return [
                'success' => true,
                'data' => $subscription->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe subscription status update failed', [
                'error' => $e->getMessage(),
                'subscription_id' => $subscriptionId,
                'status' => $status,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a payment intent
     */
    public function createPaymentIntent(array $data): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount' => $data['amount'] * 100, // Convert to cents
                'currency' => $data['currency'] ?? 'usd',
                'customer' => $data['customer_id'],
                'metadata' => $data['metadata'] ?? [],
            ]);

            return [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'data' => $paymentIntent->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe payment intent creation failed', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve a payment intent
     */
    public function retrievePaymentIntent(string $paymentIntentId): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $paymentIntent = $this->stripe->paymentIntents->retrieve($paymentIntentId);

            return [
                'success' => true,
                'data' => $paymentIntent->toArray(),
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe payment intent retrieval failed', [
                'error' => $e->getMessage(),
                'payment_intent_id' => $paymentIntentId,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle webhook events
     */
    public function handleWebhook(string $payload, string $signature): array
    {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set up your Stripe API keys.',
            ];
        }

        try {
            $webhookSecret = config('services.stripe.webhook_secret');
            if (!$webhookSecret) {
                return [
                    'success' => false,
                    'error' => 'Stripe webhook secret is not configured.',
                ];
            }

            $event = \Stripe\Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );

            switch ($event->type) {
                case 'invoice.payment_succeeded':
                    return $this->handleInvoicePaymentSucceeded($event->data->object);
                case 'invoice.payment_failed':
                    return $this->handleInvoicePaymentFailed($event->data->object);
                case 'customer.subscription.updated':
                    return $this->handleSubscriptionUpdated($event->data->object);
                case 'customer.subscription.deleted':
                    return $this->handleSubscriptionDeleted($event->data->object);
                default:
                    Log::info('Unhandled Stripe webhook event', ['type' => $event->type]);
                    return ['success' => true, 'message' => 'Event not handled'];
            }
        } catch (\Exception $e) {
            Log::error('Stripe webhook handling failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle successful invoice payment
     */
    private function handleInvoicePaymentSucceeded($invoice): array
    {
        try {
            $subscription = Subscription::where('stripe_subscription_id', $invoice->subscription)->first();
            
            if (!$subscription) {
                Log::warning('Subscription not found for invoice payment', [
                    'stripe_subscription_id' => $invoice->subscription,
                    'invoice_id' => $invoice->id,
                ]);
                return ['success' => false, 'error' => 'Subscription not found'];
            }

            // Create or update billing history
            $billingHistory = BillingHistory::updateOrCreate(
                ['stripe_invoice_id' => $invoice->id],
                [
                    'subscription_id' => $subscription->id,
                    'stripe_payment_intent_id' => $invoice->payment_intent,
                    'amount' => $invoice->amount_paid / 100,
                    'currency' => strtoupper($invoice->currency),
                    'status' => 'paid',
                    'billing_date' => now(),
                    'paid_at' => now(),
                    'invoice_data' => $invoice->toArray(),
                ]
            );

            // Create payment record
            if ($invoice->payment_intent) {
                Payment::updateOrCreate(
                    ['stripe_payment_intent_id' => $invoice->payment_intent],
                    [
                        'subscription_id' => $subscription->id,
                        'billing_history_id' => $billingHistory->id,
                        'stripe_charge_id' => $invoice->charge,
                        'amount' => $invoice->amount_paid / 100,
                        'currency' => strtoupper($invoice->currency),
                        'status' => 'succeeded',
                        'payment_method' => 'card',
                        'processed_at' => now(),
                        'payment_details' => $invoice->toArray(),
                    ]
                );
            }

            return ['success' => true, 'message' => 'Payment processed successfully'];
        } catch (\Exception $e) {
            Log::error('Failed to handle invoice payment succeeded', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoice->id,
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Handle failed invoice payment
     */
    private function handleInvoicePaymentFailed($invoice): array
    {
        try {
            $subscription = Subscription::where('stripe_subscription_id', $invoice->subscription)->first();
            
            if (!$subscription) {
                return ['success' => false, 'error' => 'Subscription not found'];
            }

            // Update billing history
            BillingHistory::updateOrCreate(
                ['stripe_invoice_id' => $invoice->id],
                [
                    'subscription_id' => $subscription->id,
                    'stripe_payment_intent_id' => $invoice->payment_intent,
                    'amount' => $invoice->amount_due / 100,
                    'currency' => strtoupper($invoice->currency),
                    'status' => 'failed',
                    'billing_date' => now(),
                    'invoice_data' => $invoice->toArray(),
                ]
            );

            return ['success' => true, 'message' => 'Payment failure recorded'];
        } catch (\Exception $e) {
            Log::error('Failed to handle invoice payment failed', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoice->id,
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Handle subscription updated
     */
    private function handleSubscriptionUpdated($stripeSubscription): array
    {
        try {
            $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription->id)->first();
            
            if (!$subscription) {
                return ['success' => false, 'error' => 'Subscription not found'];
            }

            $status = $stripeSubscription->status;
            $mappedStatus = $this->mapStripeStatus($status);

            $subscription->update([
                'status' => $mappedStatus,
                'ends_at' => $stripeSubscription->current_period_end ? 
                    \Carbon\Carbon::createFromTimestamp($stripeSubscription->current_period_end) : null,
            ]);

            return ['success' => true, 'message' => 'Subscription updated'];
        } catch (\Exception $e) {
            Log::error('Failed to handle subscription updated', [
                'error' => $e->getMessage(),
                'subscription_id' => $stripeSubscription->id,
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Handle subscription deleted
     */
    private function handleSubscriptionDeleted($stripeSubscription): array
    {
        try {
            $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription->id)->first();
            
            if (!$subscription) {
                return ['success' => false, 'error' => 'Subscription not found'];
            }

            $subscription->update([
                'status' => 'cancelled',
                'ends_at' => now(),
            ]);

            return ['success' => true, 'message' => 'Subscription cancelled'];
        } catch (\Exception $e) {
            Log::error('Failed to handle subscription deleted', [
                'error' => $e->getMessage(),
                'subscription_id' => $stripeSubscription->id,
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Map Stripe status to our status
     */
    private function mapStripeStatus(string $stripeStatus): string
    {
        return match ($stripeStatus) {
            'active' => 'active',
            'canceled', 'cancelled' => 'cancelled',
            'past_due', 'unpaid' => 'suspended',
            'incomplete', 'incomplete_expired' => 'suspended',
            'trialing' => 'active',
            default => 'suspended',
        };
    }
}
