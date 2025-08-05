<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function salesReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'group_by' => 'sometimes|in:day,week,month,year'
        ]);

        $companyId = auth()->user()->company_id;
        $report = $this->reportService->generateSalesReport(
            $companyId,
            $request->from_date,
            $request->to_date,
            $request->get('group_by', 'day')
        );

        return response()->json($report);
    }

    public function financialReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date'
        ]);

        $companyId = auth()->user()->company_id;
        $report = $this->reportService->generateFinancialReport(
            $companyId,
            $request->from_date,
            $request->to_date
        );

        return response()->json($report);
    }

    public function orderReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'status' => 'sometimes|string'
        ]);

        $companyId = auth()->user()->company_id;
        $report = $this->reportService->generateOrderReport(
            $companyId,
            $request->from_date,
            $request->to_date,
            $request->get('status')
        );

        return response()->json($report);
    }

    public function productReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'category_id' => 'sometimes|exists:categories,id'
        ]);

        $companyId = auth()->user()->company_id;
        $report = $this->reportService->generateProductReport(
            $companyId,
            $request->from_date,
            $request->to_date,
            $request->get('category_id')
        );

        return response()->json($report);
    }

    public function customerReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date'
        ]);

        $companyId = auth()->user()->company_id;
        $report = $this->reportService->generateCustomerReport(
            $companyId,
            $request->from_date,
            $request->to_date
        );

        return response()->json($report);
    }

    public function paymentReport(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'payment_method' => 'sometimes|string'
        ]);

        $companyId = auth()->user()->company_id;
        $report = $this->reportService->generatePaymentReport(
            $companyId,
            $request->from_date,
            $request->to_date,
            $request->get('payment_method')
        );

        return response()->json($report);
    }

    public function exportReport(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $request->validate([
            'type' => 'required|in:sales,financial,orders,products,customers,payments',
            'format' => 'required|in:excel,pdf',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date'
        ]);

        $companyId = auth()->user()->company_id;
        $filePath = $this->reportService->exportReport(
            $request->type,
            $request->format,
            $companyId,
            $request->from_date,
            $request->to_date,
            $request->except(['type', 'format', 'from_date', 'to_date'])
        );

        $fileName = $request->type . '_report_' . now()->format('Y-m-d_H-i-s') . '.' . $request->format;

        return response()->download($filePath, $fileName)->deleteFileAfterSend();
    }

    public function dashboardStats(): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $stats = $this->reportService->getDashboardStats($companyId);

        return response()->json($stats);
    }
}