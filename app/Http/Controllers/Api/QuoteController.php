<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Services\QuoteService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    protected $quoteService;

    public function __construct(QuoteService $quoteService)
    {
        $this->quoteService = $quoteService;
    }

    public function index(Request $request): JsonResponse
    {
        $query = Quote::with(['company', 'buyerCompany', 'items.product']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Filter expired quotes
        if ($request->has('expired') && $request->expired === 'true') {
            $query->expired();
        }

        $quotes = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json($quotes);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'buyer_company_id' => 'required|exists:companies,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
            'valid_until' => 'required|date|after:today',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string'
        ]);

        $quoteData = $request->all();
        $quoteData['company_id'] = auth()->user()->company_id;

        $quote = $this->quoteService->createQuote($quoteData);

        return response()->json([
            'message' => 'Quote created successfully',
            'quote' => $quote->load(['items.product', 'company', 'buyerCompany'])
        ], 201);
    }

    public function show(Quote $quote): JsonResponse
    {
        $quote->load(['items.product', 'company', 'buyerCompany']);

        return response()->json($quote);
    }

    public function update(Request $request, Quote $quote): JsonResponse
    {
        if ($quote->status !== 'draft') {
            return response()->json([
                'message' => 'Only draft quotes can be updated'
            ], 422);
        }

        $request->validate([
            'items' => 'sometimes|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
            'valid_until' => 'sometimes|date|after:today',
            'notes' => 'sometimes|nullable|string',
            'terms_conditions' => 'sometimes|nullable|string'
        ]);

        $quote = $this->quoteService->updateQuote($quote, $request->all());

        return response()->json([
            'message' => 'Quote updated successfully',
            'quote' => $quote->fresh(['items.product', 'company', 'buyerCompany'])
        ]);
    }

    public function send(Quote $quote): JsonResponse
    {
        if (!$quote->send()) {
            return response()->json([
                'message' => 'Quote cannot be sent'
            ], 422);
        }

        // Send notification to buyer company
        $this->quoteService->notifyQuoteSent($quote);

        return response()->json([
            'message' => 'Quote sent successfully',
            'quote' => $quote->fresh()
        ]);
    }

    public function accept(Quote $quote): JsonResponse
    {
        if (!$quote->accept()) {
            return response()->json([
                'message' => 'Quote cannot be accepted'
            ], 422);
        }

        // Notify supplier company
        $this->quoteService->notifyQuoteAccepted($quote);

        return response()->json([
            'message' => 'Quote accepted successfully',
            'quote' => $quote->fresh()
        ]);
    }

    public function reject(Request $request, Quote $quote): JsonResponse
    {
        $request->validate([
            'reason' => 'nullable|string'
        ]);

        if (!$quote->reject()) {
            return response()->json([
                'message' => 'Quote cannot be rejected'
            ], 422);
        }

        if ($request->filled('reason')) {
            $quote->update(['notes' => $quote->notes . "\n\nRejection reason: " . $request->reason]);
        }

        // Notify supplier company
        $this->quoteService->notifyQuoteRejected($quote, $request->reason);

        return response()->json([
            'message' => 'Quote rejected successfully',
            'quote' => $quote->fresh()
        ]);
    }

    public function convertToOrder(Quote $quote): JsonResponse
    {
        if ($quote->status !== 'accepted') {
            return response()->json([
                'message' => 'Only accepted quotes can be converted to orders'
            ], 422);
        }

        $order = $quote->convertToOrder();

        if (!$order) {
            return response()->json([
                'message' => 'Failed to convert quote to order'
            ], 500);
        }

        return response()->json([
            'message' => 'Quote converted to order successfully',
            'order' => $order->load(['items.product', 'company', 'buyerCompany'])
        ]);
    }

    public function destroy(Quote $quote): JsonResponse
    {
        if ($quote->status !== 'draft') {
            return response()->json([
                'message' => 'Only draft quotes can be deleted'
            ], 422);
        }

        $quote->delete();

        return response()->json([
            'message' => 'Quote deleted successfully'
        ]);
    }
}