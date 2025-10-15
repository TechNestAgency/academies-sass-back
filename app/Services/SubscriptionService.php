<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Academy;
use App\Models\BillingHistory;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SubscriptionService
{
    public function __construct(
        private StripeService $stripeService
    ) {}

    /**
     * Get all subscriptions for a user with pagination and filters
     */
    public function getAll($user, array $filters = [])
    {
        $query = Subscription::with(['academy', 'subscriptionPlan', 'billingHistories', 'payments']);

        if ($user->hasRole('super_admin')) {
            // Super admin can see all subscriptions
        } else {
            // For academy admins, get subscriptions for their academies
            $academyIds = Academy::where('owner_id', $user->id)->pluck('id');
            $query->whereIn('academy_id', $academyIds);
        }

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['academy_id'])) {
            $query->where('academy_id', $filters['academy_id']);
        }

        if (isset($filters['subscription_plan_id'])) {
            $query->where('subscription_plan_id', $filters['subscription_plan_id']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        // Apply pagination
        $perPage = $filters['per_page'] ?? 15;
        return $query->paginate($perPage);
    }

    /**
     * Find subscription by ID
     */
    public function findById($id)
    {
        return Subscription::with([
            'academy', 
            'subscriptionPlan', 
            'billingHistories' => function($query) {
                $query->orderBy('billing_date', 'desc');
            },
            'payments' => function($query) {
                $query->orderBy('processed_at', 'desc');
            }
        ])->find($id);
    }

    /**
     * Get available subscription plans
     */
    public function getPlans()
    {
        return SubscriptionPlan::where('is_active', true)->get();
    }

    /**
     * Create a new subscription
     */
    public function create(array $data)
    {
        $data['status'] = 'active';
        $data['starts_at'] = now();
        
        // Set end date based on billing cycle
        $plan = SubscriptionPlan::find($data['subscription_plan_id']);
        if ($plan->billing_cycle === 'monthly') {
            $data['ends_at'] = now()->addMonth();
        } else {
            $data['ends_at'] = now()->addYear();
        }

        return Subscription::create($data);
    }

    /**
     * Cancel subscription
     */
    public function cancel($id)
    {
        $subscription = Subscription::find($id);
        
        if (!$subscription) {
            return null;
        }

        // Cancel in Stripe if exists and Stripe is configured
        if ($subscription->stripe_subscription_id && $this->stripeService->isConfigured()) {
            $result = $this->stripeService->cancelSubscription($subscription->stripe_subscription_id);
            if (!$result['success']) {
                throw new \Exception('Failed to cancel subscription in Stripe: ' . $result['error']);
            }
        }

        $subscription->update([
            'status' => 'cancelled',
            'ends_at' => now()
        ]);
        
        return $subscription->fresh();
    }

    /**
     * Suspend subscription
     */
    public function suspend($id)
    {
        $subscription = Subscription::find($id);
        
        if (!$subscription) {
            return null;
        }

        // Update in Stripe if exists and Stripe is configured
        if ($subscription->stripe_subscription_id && $this->stripeService->isConfigured()) {
            $result = $this->stripeService->updateSubscriptionStatus($subscription->stripe_subscription_id, 'suspended');
            if (!$result['success']) {
                throw new \Exception('Failed to suspend subscription in Stripe: ' . $result['error']);
            }
        }

        $subscription->update([
            'status' => 'suspended'
        ]);
        
        return $subscription->fresh();
    }

    /**
     * Reactivate subscription
     */
    public function reactivate($id)
    {
        $subscription = Subscription::find($id);
        
        if (!$subscription) {
            return null;
        }

        // Update in Stripe if exists and Stripe is configured
        if ($subscription->stripe_subscription_id && $this->stripeService->isConfigured()) {
            $result = $this->stripeService->updateSubscriptionStatus($subscription->stripe_subscription_id, 'active');
            if (!$result['success']) {
                throw new \Exception('Failed to reactivate subscription in Stripe: ' . $result['error']);
            }
        }

        $subscription->update([
            'status' => 'active'
        ]);
        
        return $subscription->fresh();
    }

    /**
     * Get billing history for a subscription
     */
    public function getBillingHistory($subscriptionId, array $filters = [])
    {
        $query = BillingHistory::where('subscription_id', $subscriptionId)
            ->with(['payments']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('billing_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('billing_date', '<=', $filters['date_to']);
        }

        $sortBy = $filters['sort_by'] ?? 'billing_date';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $filters['per_page'] ?? 15;
        return $query->paginate($perPage);
    }

    /**
     * Get payment history for a subscription
     */
    public function getPaymentHistory($subscriptionId, array $filters = [])
    {
        $query = Payment::where('subscription_id', $subscriptionId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('processed_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('processed_at', '<=', $filters['date_to']);
        }

        $sortBy = $filters['sort_by'] ?? 'processed_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $filters['per_page'] ?? 15;
        return $query->paginate($perPage);
    }

    /**
     * Get revenue analytics
     */
    public function getRevenueAnalytics(array $filters = [])
    {
        $dateFrom = $filters['date_from'] ?? now()->subYear();
        $dateTo = $filters['date_to'] ?? now();

        $query = Payment::where('status', 'succeeded')
            ->whereBetween('processed_at', [$dateFrom, $dateTo]);

        if (isset($filters['academy_id'])) {
            $query->whereHas('subscription', function($q) use ($filters) {
                $q->where('academy_id', $filters['academy_id']);
            });
        }

        // Total revenue
        $totalRevenue = $query->sum('amount');

        // Monthly revenue
        $monthlyRevenue = $query->selectRaw('
                DATE_FORMAT(processed_at, "%Y-%m") as month,
                SUM(amount) as revenue,
                COUNT(*) as payment_count
            ')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Revenue by subscription plan
        $revenueByPlan = $query->join('subscriptions', 'payments.subscription_id', '=', 'subscriptions.id')
            ->join('subscription_plans', 'subscriptions.subscription_plan_id', '=', 'subscription_plans.id')
            ->selectRaw('
                subscription_plans.name as plan_name,
                SUM(payments.amount) as revenue,
                COUNT(payments.id) as payment_count
            ')
            ->groupBy('subscription_plans.id', 'subscription_plans.name')
            ->orderBy('revenue', 'desc')
            ->get();

        // Revenue by academy
        $revenueByAcademy = $query->join('subscriptions', 'payments.subscription_id', '=', 'subscriptions.id')
            ->join('academies', 'subscriptions.academy_id', '=', 'academies.id')
            ->selectRaw('
                academies.name as academy_name,
                SUM(payments.amount) as revenue,
                COUNT(payments.id) as payment_count
            ')
            ->groupBy('academies.id', 'academies.name')
            ->orderBy('revenue', 'desc')
            ->get();

        // Payment status distribution
        $paymentStatusDistribution = Payment::whereBetween('processed_at', [$dateFrom, $dateTo])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        // Subscription status distribution
        $subscriptionStatusDistribution = Subscription::whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        return [
            'total_revenue' => $totalRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'revenue_by_plan' => $revenueByPlan,
            'revenue_by_academy' => $revenueByAcademy,
            'payment_status_distribution' => $paymentStatusDistribution,
            'subscription_status_distribution' => $subscriptionStatusDistribution,
            'date_range' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
        ];
    }

    /**
     * Get subscription statistics
     */
    public function getSubscriptionStatistics(array $filters = [])
    {
        $dateFrom = $filters['date_from'] ?? now()->subYear();
        $dateTo = $filters['date_to'] ?? now();

        $query = Subscription::whereBetween('created_at', [$dateFrom, $dateTo]);

        if (isset($filters['academy_id'])) {
            $query->where('academy_id', $filters['academy_id']);
        }

        $totalSubscriptions = $query->count();
        $activeSubscriptions = $query->clone()->where('status', 'active')->count();
        $cancelledSubscriptions = $query->clone()->where('status', 'cancelled')->count();
        $suspendedSubscriptions = $query->clone()->where('status', 'suspended')->count();

        // Monthly subscription growth
        $monthlyGrowth = $query->clone()
            ->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as month,
                COUNT(*) as new_subscriptions
            ')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'total_subscriptions' => $totalSubscriptions,
            'active_subscriptions' => $activeSubscriptions,
            'cancelled_subscriptions' => $cancelledSubscriptions,
            'suspended_subscriptions' => $suspendedSubscriptions,
            'monthly_growth' => $monthlyGrowth,
            'date_range' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
        ];
    }
}


