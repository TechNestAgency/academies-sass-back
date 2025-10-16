<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AcademyController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SubscriptionPlanController;
use App\Http\Controllers\Api\V1\TeacherController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\LessonController;
use App\Http\Controllers\Api\V1\TimetableLessonController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::prefix('v1')->group(function () {
    // Auth routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    
    // Public academy info
    Route::get('/academies/{slug}', [AcademyController::class, 'showPublic']);
    
    // WhatsApp webhook (public routes)
    Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'webhook']);
    
    // Test endpoint
    Route::get('/test', function () {
        return response()->json(['message' => 'API is working!', 'timestamp' => now()]);
    });
    
    
});

// Protected routes
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    // Add POST route for file uploads with _method=PUT
    Route::post('/user', [AuthController::class, 'updateProfile']);
    
    // Academy management (super_admin, academy_admin)
    Route::middleware(['role:super_admin|academy_admin'])->group(function () {
        // Bulk operations must be defined BEFORE apiResource to prevent route conflicts
        Route::post('/academies/bulk-status', [AcademyController::class, 'bulkUpdateStatus']);
        Route::post('/academies/bulk-delete', [AcademyController::class, 'bulkDelete']);
        Route::get('/academies-statistics', [AcademyController::class, 'statistics']);
        
        Route::apiResource('academies', AcademyController::class);
        // Add POST route for file uploads with _method=PUT
        Route::post('/academies/{academy}', [AcademyController::class, 'update']);
        Route::post('/academies/{academy}/teachers', [AcademyController::class, 'addTeacher']);
        Route::delete('/academies/{academy}/teachers/{teacher}', [AcademyController::class, 'removeTeacher']);
        Route::post('/academies/{academy}/students', [AcademyController::class, 'addStudent']);
        Route::delete('/academies/{academy}/students/{student}', [AcademyController::class, 'removeStudent']);
        
        // Advanced academy management
        Route::put('/academies/{academy}/status', [AcademyController::class, 'updateStatus']);
        Route::put('/academies/{academy}/owner', [AcademyController::class, 'assignOwner']);
    });
    
    // Subscription management
    Route::middleware(['role:super_admin|academy_admin'])->group(function () {
        Route::apiResource('subscriptions', SubscriptionController::class);
        Route::get('/subscription-plans', [SubscriptionController::class, 'plans']);
        Route::post('/subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('/subscriptions/{subscription}/suspend', [SubscriptionController::class, 'suspend']);
        Route::post('/subscriptions/{subscription}/reactivate', [SubscriptionController::class, 'reactivate']);
        Route::get('/subscriptions/{subscription}/billing-history', [SubscriptionController::class, 'billingHistory']);
        Route::get('/subscriptions/{subscription}/payment-history', [SubscriptionController::class, 'paymentHistory']);
        Route::get('/subscriptions/analytics/revenue', [SubscriptionController::class, 'revenueAnalytics']);
        Route::get('/subscriptions/analytics/statistics', [SubscriptionController::class, 'statistics']);
    });
    
    // Subscription Plan management (super_admin only)
    Route::middleware(['role:super_admin'])->group(function () {
        Route::apiResource('subscription-plans', SubscriptionPlanController::class);
        Route::post('/subscription-plans/{plan}/toggle-status', [SubscriptionPlanController::class, 'toggleStatus']);
    });
    
    // Teacher management (academy_admin only)
    Route::middleware(['role:academy_admin'])->group(function () {
        // Bulk operations must be defined BEFORE apiResource to prevent route conflicts
        Route::post('/teachers/bulk-update', [TeacherController::class, 'bulkUpdate']);
        Route::post('/teachers/bulk-delete', [TeacherController::class, 'bulkDelete']);
        Route::get('/teachers-statistics', [TeacherController::class, 'statistics']);
        
        Route::apiResource('teachers', TeacherController::class);
        Route::get('/teachers/{teacher}/schedule', [TeacherController::class, 'schedule']);
        Route::get('/teachers/{teacher}/salary-report', [TeacherController::class, 'salaryReport']);
        Route::get('/teachers/{teacher}/performance-report', [TeacherController::class, 'performanceReport']);
    });
    
    // Teacher routes (for teachers themselves)
    Route::middleware(['role:teacher|academy_admin'])->group(function () {
        Route::get('/teachers/{teacher}/students', [TeacherController::class, 'students']);
        Route::get('/teachers/{teacher}/lessons', [TeacherController::class, 'lessons']);
        Route::post('/teachers/{teacher}/lessons', [TeacherController::class, 'createLesson']);
        Route::put('/teachers/{teacher}/lessons/{lesson}', [TeacherController::class, 'updateLesson']);
        Route::delete('/teachers/{teacher}/lessons/{lesson}', [TeacherController::class, 'deleteLesson']);
        Route::post('/teachers/{teacher}/attendance', [TeacherController::class, 'markAttendance']);
    });
    
    // Teacher-Student assignment routes (academy_admin only)
    Route::middleware(['role:academy_admin'])->group(function () {
        Route::get('/teachers/{teacher}/available-students', [TeacherController::class, 'availableStudents']);
        Route::post('/teachers/{teacher}/assign-students', [TeacherController::class, 'assignStudents']);
        Route::post('/teachers/{teacher}/unassign-students', [TeacherController::class, 'unassignStudents']);
    });
    
    // Student management (academy_admin only)
    Route::middleware(['role:academy_admin'])->group(function () {
        // Bulk operations must be defined BEFORE apiResource to prevent route conflicts
        Route::post('/students/bulk-update', [StudentController::class, 'bulkUpdate']);
        Route::post('/students/bulk-delete', [StudentController::class, 'bulkDelete']);
        Route::get('/students-statistics', [StudentController::class, 'statistics']);
        
        Route::apiResource('students', StudentController::class);
        Route::get('/students/{student}/attendance-report', [StudentController::class, 'attendanceReport']);
        Route::post('/students/{student}/generate-payment-link', [StudentController::class, 'generatePaymentLink']);
        Route::post('/students/{student}/send-payment-reminder', [StudentController::class, 'sendPaymentReminder']);
    });
    
    // Student routes (for students themselves)
    Route::middleware(['role:student|academy_admin'])->group(function () {
        Route::get('/students/{student}/profile', [StudentController::class, 'profile']);
        Route::put('/students/{student}/profile', [StudentController::class, 'updateProfile']);
        Route::get('/students/{student}/attendance', [StudentController::class, 'attendance']);
        Route::get('/students/{student}/lessons', [StudentController::class, 'lessons']);
    });
    
    // Timetable Lesson management (academy_admin, teacher)
    Route::middleware(['role:academy_admin|teacher'])->group(function () {
        // Specific routes must be defined BEFORE apiResource to prevent conflicts
        Route::get('/timetable-lessons/student/{studentId}', [TimetableLessonController::class, 'getByStudent']);
        Route::get('/timetable-lessons/teacher/{teacherId}', [TimetableLessonController::class, 'getByTeacher']);
        Route::get('/timetable-lessons/statistics', [TimetableLessonController::class, 'getStatistics']);
        Route::post('/timetable-lessons/bulk', [TimetableLessonController::class, 'bulkCreate']);
        Route::patch('/timetable-lessons/{id}/status', [TimetableLessonController::class, 'updateStatus']);
        Route::get('/timetable-lessons/date-range', [TimetableLessonController::class, 'getByDateRange']);
        Route::get('/timetable-lessons/today', [TimetableLessonController::class, 'getToday']);
        Route::get('/timetable-lessons/upcoming', [TimetableLessonController::class, 'getUpcoming']);
        Route::get('/timetable-lessons/with-stats', [TimetableLessonController::class, 'getLessonsWithStats']);
        
        // apiResource must be last to avoid conflicts
        Route::apiResource('timetable-lessons', TimetableLessonController::class);
    });
    
    // Lesson management
    Route::middleware(['role:teacher|academy_admin'])->group(function () {
        Route::apiResource('lessons', LessonController::class);
        Route::post('/lessons/{lesson}/students', [LessonController::class, 'addStudent']);
        Route::delete('/lessons/{lesson}/students/{student}', [LessonController::class, 'removeStudent']);
        
        // Lesson materials
        Route::get('/lessons/{lesson}/materials', [LessonController::class, 'getMaterials']);
        Route::post('/lessons/{lesson}/materials', [LessonController::class, 'addMaterials']);
        Route::put('/lessons/{lesson}/materials', [LessonController::class, 'updateMaterials']);
        Route::delete('/lessons/{lesson}/materials/{index}', [LessonController::class, 'deleteMaterial']);
    });
    
    // User management (super_admin only)
    Route::middleware(['role:super_admin'])->group(function () {
        // Bulk operations must be defined BEFORE apiResource to prevent route conflicts
        Route::post('/users/bulk-status', [UserController::class, 'bulkUpdateStatus']);
        Route::post('/users/bulk-delete', [UserController::class, 'bulkDelete']);
        Route::get('/users-statistics', [UserController::class, 'statistics']);
        
        Route::apiResource('users', UserController::class);
        // Add POST route for file uploads with _method=PUT
        Route::post('/users/{user}', [UserController::class, 'update']);
        Route::put('/users/{user}/status', [UserController::class, 'updateStatus']);
        Route::put('/users/{user}/role', [UserController::class, 'assignRole']);
        Route::get('/users/{user}/activity', [UserController::class, 'activity']);
    });
    
    // Reports
    Route::middleware(['role:academy_admin|super_admin'])->group(function () {
        Route::get('/reports/usage', [ReportController::class, 'usage']);
        Route::get('/reports/billing', [ReportController::class, 'billing']);
        Route::get('/reports/attendance', [ReportController::class, 'attendance']);
        Route::get('/reports/students', [ReportController::class, 'students']);
    });
    
    
});


