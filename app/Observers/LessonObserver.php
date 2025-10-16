<?php

namespace App\Observers;

use App\Models\Lesson;
use App\Services\BillingService;
use Illuminate\Support\Facades\Log;

class LessonObserver
{
    protected $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    /**
     * Handle the Lesson "updated" event.
     */
    public function updated(Lesson $lesson): void
    {
        // Check if lesson status changed to 'completed'
        if ($lesson->isDirty('status') && $lesson->status === 'completed') {
            $this->handleLessonCompleted($lesson);
        }
    }

    /**
     * Handle the Lesson "created" event.
     */
    public function created(Lesson $lesson): void
    {
        // If lesson is created with completed status
        if ($lesson->status === 'completed') {
            $this->handleLessonCompleted($lesson);
        }
    }

    /**
     * Handle lesson completion - generate billing
     */
    private function handleLessonCompleted(Lesson $lesson): void
    {
        try {
            // Get student associated with this lesson
            $student = $lesson->student;
            
            if (!$student) {
                Log::warning('Lesson completed but no student found', [
                    'lesson_id' => $lesson->id,
                    'academy_id' => $lesson->academy_id
                ]);
                return;
            }

            // Generate billing for the student
            $billing = $this->billingService->generateBillingFromLesson(
                $lesson,
                $student,
                [
                    'amount' => $student->hour_rate ?? 0,
                    'due_date' => now()->addDays(7), // Due in 7 days
                    'send_whatsapp' => false, // Don't auto-send WhatsApp
                    'notes' => "Auto-generated from completed lesson: {$lesson->subject}"
                ]
            );

            Log::info('Billing generated from completed lesson', [
                'lesson_id' => $lesson->id,
                'student_id' => $student->id,
                'billing_id' => $billing->id,
                'amount' => $billing->amount
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate billing from completed lesson', [
                'lesson_id' => $lesson->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}