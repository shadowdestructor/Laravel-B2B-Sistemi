<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['invoice.order']);

        // Filter by invoice
        if ($request->has('invoice_id')) {
            $query->where('invoice_id', $request->invoice_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by payment method
        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        $payments = $query->orderBy('payment_date', 'desc')->paginate(15);

        return response()->json($payments);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank_transfer,credit_card,check,other',
            'reference_number' => 'nullable|string|max:255',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $invoice = Invoice::findOrFail($request->invoice_id);

        // Check if payment amount doesn't exceed remaining amount
        $remainingAmount = $invoice->remaining_amount;
        if ($request->amount > $remainingAmount) {
            return response()->json([
                'message' => 'Payment amount cannot exceed remaining invoice amount',
                'remaining_amount' => $remainingAmount
            ], 422);
        }

        $payment = $this->paymentService->recordPayment($invoice, $request->all());

        return response()->json([
            'message' => 'Payment recorded successfully',
            'payment' => $payment->load('invoice')
        ], 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->load(['invoice.order']);

        return response()->json($payment);
    }

    public function update(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->status === 'confirmed') {
            return response()->json([
                'message' => 'Confirmed payments cannot be updated'
            ], 422);
        }

        $request->validate([
            'amount' => 'sometimes|numeric|min:0.01',
            'payment_method' => 'sometimes|in:cash,bank_transfer,credit_card,check,other',
            'reference_number' => 'sometimes|nullable|string|max:255',
            'payment_date' => 'sometimes|date',
            'notes' => 'sometimes|nullable|string'
        ]);

        $payment->update($request->only([
            'amount',
            'payment_method',
            'reference_number',
            'payment_date',
            'notes'
        ]));

        return response()->json([
            'message' => 'Payment updated successfully',
            'payment' => $payment->fresh('invoice')
        ]);
    }

    public function confirm(Payment $payment): JsonResponse
    {
        if ($payment->status === 'confirmed') {
            return response()->json([
                'message' => 'Payment is already confirmed'
            ], 422);
        }

        $payment->confirm();

        return response()->json([
            'message' => 'Payment confirmed successfully',
            'payment' => $payment->fresh('invoice')
        ]);
    }

    public function fail(Payment $payment): JsonResponse
    {
        if ($payment->status === 'confirmed') {
            return response()->json([
                'message' => 'Confirmed payments cannot be marked as failed'
            ], 422);
        }

        $payment->fail();

        return response()->json([
            'message' => 'Payment marked as failed',
            'payment' => $payment->fresh('invoice')
        ]);
    }

    public function destroy(Payment $payment): JsonResponse
    {
        if ($payment->status === 'confirmed') {
            return response()->json([
                'message' => 'Confirmed payments cannot be deleted'
            ], 422);
        }

        $payment->delete();

        return response()->json([
            'message' => 'Payment deleted successfully'
        ]);
    }
}