<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SubscriptionPlanResource;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    /**
     * Display a listing of subscription plans
     */
    public function index(Request $request): JsonResponse
    {
        $query = SubscriptionPlan::query();

        // Filter by active status if requested
        if ($request->has('active_only') && $request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Apply pagination
        $perPage = $request->get('per_page', 15);
        $plans = $query->paginate($perPage);

        return response()->json([
            'data' => SubscriptionPlanResource::collection($plans->items()),
            'pagination' => [
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
                'per_page' => $plans->perPage(),
                'total' => $plans->total(),
            ]
        ]);
    }

    /**
     * Store a newly created subscription plan
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:subscription_plans,slug',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'billing_cycle' => 'required|in:monthly,yearly',
            'max_students' => 'required|integer|min:0',
            'max_teachers' => 'required|integer|min:0',
            'features' => 'nullable|array',
            'is_active' => 'boolean',
            'stripe_price_id' => 'nullable|string|max:255',
        ]);

        $plan = SubscriptionPlan::create($request->all());

        return response()->json([
            'message' => 'Subscription plan created successfully',
            'data' => new SubscriptionPlanResource($plan)
        ], 201);
    }

    /**
     * Display the specified subscription plan
     */
    public function show($id): JsonResponse
    {
        $plan = SubscriptionPlan::find($id);

        if (!$plan) {
            return response()->json([
                'message' => 'Subscription plan not found'
            ], 404);
        }

        return response()->json([
            'data' => new SubscriptionPlanResource($plan)
        ]);
    }

    /**
     * Update the specified subscription plan
     */
    public function update(Request $request, $id): JsonResponse
    {
        $plan = SubscriptionPlan::find($id);

        if (!$plan) {
            return response()->json([
                'message' => 'Subscription plan not found'
            ], 404);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => ['sometimes', 'string', 'max:255', Rule::unique('subscription_plans', 'slug')->ignore($id)],
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
            'billing_cycle' => 'sometimes|in:monthly,yearly',
            'max_students' => 'sometimes|integer|min:0',
            'max_teachers' => 'sometimes|integer|min:0',
            'features' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
            'stripe_price_id' => 'nullable|string|max:255',
        ]);

        $plan->update($request->all());

        return response()->json([
            'message' => 'Subscription plan updated successfully',
            'data' => new SubscriptionPlanResource($plan->fresh())
        ]);
    }

    /**
     * Remove the specified subscription plan
     */
    public function destroy($id): JsonResponse
    {
        $plan = SubscriptionPlan::find($id);

        if (!$plan) {
            return response()->json([
                'message' => 'Subscription plan not found'
            ], 404);
        }

        // Check if plan has active subscriptions
        if ($plan->subscriptions()->where('status', 'active')->exists()) {
            return response()->json([
                'message' => 'Cannot delete subscription plan with active subscriptions'
            ], 422);
        }

        $plan->delete();

        return response()->json([
            'message' => 'Subscription plan deleted successfully'
        ]);
    }

    /**
     * Toggle plan active status
     */
    public function toggleStatus($id): JsonResponse
    {
        $plan = SubscriptionPlan::find($id);

        if (!$plan) {
            return response()->json([
                'message' => 'Subscription plan not found'
            ], 404);
        }

        $plan->update(['is_active' => !$plan->is_active]);

        return response()->json([
            'message' => 'Subscription plan status updated successfully',
            'data' => new SubscriptionPlanResource($plan->fresh())
        ]);
    }
}
