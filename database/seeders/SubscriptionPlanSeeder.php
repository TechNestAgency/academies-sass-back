<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SubscriptionPlan;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Basic Plan',
                'slug' => 'basic',
                'description' => 'Perfect for small academies just getting started',
                'price' => 29.99,
                'currency' => 'USD',
                'billing_cycle' => 'monthly',
                'max_students' => 50,
                'max_teachers' => 5,
                'features' => [
                    'Basic student management',
                    'Teacher scheduling',
                    'Basic reporting',
                    'Email support'
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Professional Plan',
                'slug' => 'professional',
                'description' => 'Ideal for growing academies with more students',
                'price' => 79.99,
                'currency' => 'USD',
                'billing_cycle' => 'monthly',
                'max_students' => 200,
                'max_teachers' => 15,
                'features' => [
                    'Advanced student management',
                    'Teacher scheduling',
                    'Advanced reporting',
                    'Parent communication',
                    'Priority support'
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Enterprise Plan',
                'slug' => 'enterprise',
                'description' => 'For large academies with unlimited needs',
                'price' => 199.99,
                'currency' => 'USD',
                'billing_cycle' => 'monthly',
                'max_students' => null,
                'max_teachers' => null,
                'features' => [
                    'Unlimited students and teachers',
                    'Advanced analytics',
                    'Custom integrations',
                    'Dedicated support',
                    'API access'
                ],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::firstOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
