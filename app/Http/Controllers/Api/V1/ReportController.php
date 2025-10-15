<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reportService
    ) {}

    /**
     * Get usage report
     */
    public function usage(Request $request): JsonResponse
    {
        $request->validate([
            'academy_id' => 'nullable|exists:academies,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $report = $this->reportService->getUsageReport($request->all());
        
        return response()->json([
            'data' => $report
        ]);
    }

    /**
     * Get billing report
     */
    public function billing(Request $request): JsonResponse
    {
        $request->validate([
            'academy_id' => 'nullable|exists:academies,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $report = $this->reportService->getBillingReport($request->all());
        
        return response()->json([
            'data' => $report
        ]);
    }

    /**
     * Get attendance report
     */
    public function attendance(Request $request): JsonResponse
    {
        $request->validate([
            'academy_id' => 'nullable|exists:academies,id',
            'student_id' => 'nullable|exists:students,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $report = $this->reportService->getAttendanceReport($request->all());
        
        return response()->json([
            'data' => $report
        ]);
    }

    /**
     * Get students report
     */
    public function students(Request $request): JsonResponse
    {
        $request->validate([
            'academy_id' => 'nullable|exists:academies,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $report = $this->reportService->getStudentsReport($request->all());
        
        return response()->json([
            'data' => $report
        ]);
    }
}


