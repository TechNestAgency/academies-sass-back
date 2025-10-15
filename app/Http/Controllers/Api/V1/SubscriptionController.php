<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SubscriptionResource;
use App\Http\Resources\Api\V1\SubscriptionPlanResource;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService
    ) {}

    /**
     * Display a listing of subscriptions
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'status', 'academy_id', 'subscription_plan_id', 
            'date_from', 'date_to', 'sort_by', 'sort_order', 'per_page'
        ]);

        $subscriptions = $this->subscriptionService->getAll($request->user(), $filters);
        
        return response()->json([
            'data' => SubscriptionResource::collection($subscriptions->items()),
            'pagination' => [
                'current_page' => $subscriptions->currentPage(),
                'last_page' => $subscriptions->lastPage(),
                'per_page' => $subscriptions->perPage(),
                'total' => $subscriptions->total(),
            ]
        ]);
    }

    /**
     * Display the specified subscription
     */
    public function show($id): JsonResponse
    {
        $subscription = $this->subscriptionService->findById($id);
        
        if (!$subscription) {
            return response()->json([
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'data' => new SubscriptionResource($subscription)
        ]);
    }

    /**
     * Get available subscription plans
     */
    public function plans(): JsonResponse
    {
        $plans = $this->subscriptionService->getPlans();
        
        return response()->json([
            'data' => SubscriptionPlanResource::collection($plans)
        ]);
    }

    /**
     * Create a new subscription
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'academy_id' => 'required|exists:academies,id',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'payment_method' => 'required|string',
        ]);

        $subscription = $this->subscriptionService->create($request->all());
        
        return response()->json([
            'message' => 'Subscription created successfully',
            'data' => new SubscriptionResource($subscription)
        ], 201);
    }

    /**
     * Cancel subscription
     */
    public function cancel($id): JsonResponse
    {
        try {
            $subscription = $this->subscriptionService->cancel($id);
            
            if (!$subscription) {
                return response()->json([
                    'message' => 'Subscription not found'
                ], 404);
            }

            return response()->json([
                'message' => 'Subscription cancelled successfully',
                'data' => new SubscriptionResource($subscription)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Suspend subscription
     */
    public function suspend($id): JsonResponse
    {
        try {
            $subscription = $this->subscriptionService->suspend($id);
            
            if (!$subscription) {
                return response()->json([
                    'message' => 'Subscription not found'
                ], 404);
            }

            return response()->json([
                'message' => 'Subscription suspended successfully',
                'data' => new SubscriptionResource($subscription)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to suspend subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reactivate subscription
     */
    public function reactivate($id): JsonResponse
    {
        try {
            $subscription = $this->subscriptionService->reactivate($id);
            
            if (!$subscription) {
                return response()->json([
                    'message' => 'Subscription not found'
                ], 404);
            }

            return response()->json([
                'message' => 'Subscription reactivated successfully',
                'data' => new SubscriptionResource($subscription)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to reactivate subscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get billing history for a subscription
     */
    public function billingHistory($id, Request $request): JsonResponse
    {
        $filters = $request->only([
            'status', 'date_from', 'date_to', 'sort_by', 'sort_order', 'per_page'
        ]);

        $billingHistory = $this->subscriptionService->getBillingHistory($id, $filters);
        
        return response()->json([
            'data' => $billingHistory->items(),
            'pagination' => [
                'current_page' => $billingHistory->currentPage(),
                'last_page' => $billingHistory->lastPage(),
                'per_page' => $billingHistory->perPage(),
                'total' => $billingHistory->total(),
            ]
        ]);
    }

    /**
     * Get payment history for a subscription
     */
    public function paymentHistory($id, Request $request): JsonResponse
    {
        $filters = $request->only([
            'status', 'date_from', 'date_to', 'sort_by', 'sort_order', 'per_page'
        ]);

        $paymentHistory = $this->subscriptionService->getPaymentHistory($id, $filters);
        
        return response()->json([
            'data' => $paymentHistory->items(),
            'pagination' => [
                'current_page' => $paymentHistory->currentPage(),
                'last_page' => $paymentHistory->lastPage(),
                'per_page' => $paymentHistory->perPage(),
                'total' => $paymentHistory->total(),
            ]
        ]);
    }

    /**
     * Get revenue analytics
     */
    public function revenueAnalytics(Request $request): JsonResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'academy_id']);
        
        $analytics = $this->subscriptionService->getRevenueAnalytics($filters);
        
        return response()->json([
            'data' => $analytics
        ]);
    }

    /**
     * Get subscription statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'academy_id']);
        
        $statistics = $this->subscriptionService->getSubscriptionStatistics($filters);
        
        return response()->json([
            'data' => $statistics
        ]);
    }
}


