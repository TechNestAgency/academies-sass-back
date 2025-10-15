<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Academy;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\BillingHistory;
use App\Models\Payment;
use Carbon\Carbon;

class SubscriptionDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get subscription plans
        $basicPlan = SubscriptionPlan::where('slug', 'basic')->first();
        $professionalPlan = SubscriptionPlan::where('slug', 'professional')->first();
        $enterprisePlan = SubscriptionPlan::where('slug', 'enterprise')->first();

        if (!$basicPlan || !$professionalPlan || !$enterprisePlan) {
            $this->command->error('Subscription plans not found. Please run SubscriptionPlanSeeder first.');
            return;
        }

        // Create academy owners
        $academyOwners = [
            [
                'name' => 'أحمد محمد',
                'email' => 'ahmed@academy1.com',
                'role' => 'academy_admin'
            ],
            [
                'name' => 'فاطمة علي',
                'email' => 'fatima@academy2.com',
                'role' => 'academy_admin'
            ],
            [
                'name' => 'محمد حسن',
                'email' => 'mohamed@academy3.com',
                'role' => 'academy_admin'
            ],
            [
                'name' => 'نور الدين',
                'email' => 'nour@academy4.com',
                'role' => 'academy_admin'
            ],
            [
                'name' => 'سارة أحمد',
                'email' => 'sara@academy5.com',
                'role' => 'academy_admin'
            ]
        ];

        $createdUsers = [];
        foreach ($academyOwners as $ownerData) {
            $user = User::firstOrCreate(
                ['email' => $ownerData['email']],
                [
                    'name' => $ownerData['name'],
                    'email' => $ownerData['email'],
                    'password' => bcrypt('password123'),
                    'email_verified_at' => now(),
                ]
            );
            $user->assignRole($ownerData['role']);
            $createdUsers[] = $user;
        }

        // Create academies
        $academies = [
            [
                'name' => 'أكاديمية النجاح للتعليم',
                'slug' => 'academy-al-najah',
                'email' => 'info@academy1.com',
                'phone' => '+966501234567',
                'address' => 'الرياض، المملكة العربية السعودية',
                'website' => 'https://academy1.com',
                'description' => 'أكاديمية متخصصة في التعليم الحديث',
                'owner_id' => $createdUsers[0]->id,
                'is_active' => true
            ],
            [
                'name' => 'معهد التميز الأكاديمي',
                'slug' => 'institute-al-tamayuz',
                'email' => 'info@academy2.com',
                'phone' => '+966502345678',
                'address' => 'جدة، المملكة العربية السعودية',
                'website' => 'https://academy2.com',
                'description' => 'معهد رائد في التعليم التقني',
                'owner_id' => $createdUsers[1]->id,
                'is_active' => true
            ],
            [
                'name' => 'مركز الإبداع التعليمي',
                'slug' => 'center-al-ibdaa',
                'email' => 'info@academy3.com',
                'phone' => '+966503456789',
                'address' => 'الدمام، المملكة العربية السعودية',
                'website' => 'https://academy3.com',
                'description' => 'مركز متخصص في التعليم الإبداعي',
                'owner_id' => $createdUsers[2]->id,
                'is_active' => true
            ],
            [
                'name' => 'أكاديمية المستقبل',
                'slug' => 'academy-al-mustaqbal',
                'email' => 'info@academy4.com',
                'phone' => '+966504567890',
                'address' => 'الخبر، المملكة العربية السعودية',
                'website' => 'https://academy4.com',
                'description' => 'أكاديمية تكنولوجيا المستقبل',
                'owner_id' => $createdUsers[3]->id,
                'is_active' => true
            ],
            [
                'name' => 'معهد العلوم المتقدمة',
                'slug' => 'institute-al-uloom',
                'email' => 'info@academy5.com',
                'phone' => '+966505678901',
                'address' => 'الطائف، المملكة العربية السعودية',
                'website' => 'https://academy5.com',
                'description' => 'معهد متخصص في العلوم والرياضيات',
                'owner_id' => $createdUsers[4]->id,
                'is_active' => true
            ]
        ];

        $createdAcademies = [];
        foreach ($academies as $academyData) {
            $academy = Academy::create($academyData);
            $createdAcademies[] = $academy;
        }

        // Create subscriptions with different statuses
        $subscriptions = [
            [
                'academy_id' => $createdAcademies[0]->id,
                'subscription_plan_id' => $professionalPlan->id,
                'status' => 'active',
                'starts_at' => Carbon::now()->subMonths(3),
                'ends_at' => Carbon::now()->addMonth(),
                'stripe_subscription_id' => 'sub_test_' . uniqid(),
            ],
            [
                'academy_id' => $createdAcademies[1]->id,
                'subscription_plan_id' => $enterprisePlan->id,
                'status' => 'active',
                'starts_at' => Carbon::now()->subMonths(6),
                'ends_at' => Carbon::now()->addMonths(6),
                'stripe_subscription_id' => 'sub_test_' . uniqid(),
            ],
            [
                'academy_id' => $createdAcademies[2]->id,
                'subscription_plan_id' => $basicPlan->id,
                'status' => 'suspended',
                'starts_at' => Carbon::now()->subMonths(2),
                'ends_at' => Carbon::now()->subDays(10),
                'stripe_subscription_id' => 'sub_test_' . uniqid(),
            ],
            [
                'academy_id' => $createdAcademies[3]->id,
                'subscription_plan_id' => $professionalPlan->id,
                'status' => 'cancelled',
                'starts_at' => Carbon::now()->subMonths(4),
                'ends_at' => Carbon::now()->subMonth(),
                'stripe_subscription_id' => 'sub_test_' . uniqid(),
            ],
            [
                'academy_id' => $createdAcademies[4]->id,
                'subscription_plan_id' => $basicPlan->id,
                'status' => 'past_due',
                'starts_at' => Carbon::now()->subMonths(1),
                'ends_at' => Carbon::now()->subDays(5),
                'stripe_subscription_id' => 'sub_test_' . uniqid(),
            ]
        ];

        $createdSubscriptions = [];
        foreach ($subscriptions as $subscriptionData) {
            $subscription = Subscription::create($subscriptionData);
            $createdSubscriptions[] = $subscription;
        }

        // Create billing history for active subscriptions
        foreach ($createdSubscriptions as $subscription) {
            if (in_array($subscription->status, ['active', 'past_due'])) {
                // Create multiple billing records
                for ($i = 0; $i < 3; $i++) {
                    $billingDate = Carbon::now()->subMonths($i + 1);
                    $status = $i === 0 && $subscription->status === 'past_due' ? 'failed' : 'paid';
                    
                    $billingHistory = BillingHistory::create([
                        'subscription_id' => $subscription->id,
                        'stripe_invoice_id' => 'inv_test_' . uniqid(),
                        'stripe_payment_intent_id' => 'pi_test_' . uniqid(),
                        'amount' => $subscription->subscriptionPlan->price,
                        'currency' => $subscription->subscriptionPlan->currency,
                        'status' => $status,
                        'billing_date' => $billingDate,
                        'paid_at' => $status === 'paid' ? $billingDate->addDays(2) : null,
                        'invoice_data' => [
                            'invoice_number' => 'INV-' . str_pad($subscription->id . $i, 6, '0', STR_PAD_LEFT),
                            'description' => 'Monthly subscription fee for ' . $subscription->subscriptionPlan->name,
                        ]
                    ]);

                    // Create payment record for paid bills
                    if ($status === 'paid') {
                        Payment::create([
                            'subscription_id' => $subscription->id,
                            'billing_history_id' => $billingHistory->id,
                            'stripe_payment_intent_id' => $billingHistory->stripe_payment_intent_id,
                            'stripe_charge_id' => 'ch_test_' . uniqid(),
                            'amount' => $billingHistory->amount,
                            'currency' => $billingHistory->currency,
                            'status' => 'succeeded',
                            'payment_method' => 'card',
                            'processed_at' => $billingHistory->paid_at,
                            'payment_details' => [
                                'card_last4' => '4242',
                                'card_brand' => 'visa',
                                'payment_method_id' => 'pm_test_' . uniqid(),
                            ]
                        ]);
                    }
                }
            }
        }

        $this->command->info('Subscription data seeded successfully!');
        $this->command->info('Created:');
        $this->command->info('- ' . count($createdUsers) . ' academy owners');
        $this->command->info('- ' . count($createdAcademies) . ' academies');
        $this->command->info('- ' . count($createdSubscriptions) . ' subscriptions');
        $this->command->info('- ' . BillingHistory::count() . ' billing records');
        $this->command->info('- ' . Payment::count() . ' payment records');
    }
}
