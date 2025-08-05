<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['company', 'buyerCompany', 'items.product']);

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

        $orders = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'buyer_company_id' => 'required|exists:companies,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'nullable|array',
            'billing_address' => 'nullable|array',
            'notes' => 'nullable|string'
        ]);

        $orderData = $request->all();
        $orderData['company_id'] = auth()->user()->company_id;

        $order = $this->orderService->createOrder($orderData);

        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order->load(['items.product', 'company', 'buyerCompany'])
        ], 201);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['items.product', 'company', 'buyerCompany', 'invoice']);

        return response()->json($order);
    }

    public function approve(Order $order): JsonResponse
    {
        if (!$this->orderService->approveOrder($order)) {
            return response()->json([
                'message' => 'Order cannot be approved'
            ], 422);
        }

        return response()->json([
            'message' => 'Order approved successfully',
            'order' => $order->fresh(['items.product', 'invoice'])
        ]);
    }

    public function reject(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string'
        ]);

        if (!$this->orderService->rejectOrder($order, $request->reason)) {
            return response()->json([
                'message' => 'Order cannot be rejected'
            ], 422);
        }

        return response()->json([
            'message' => 'Order rejected successfully',
            'order' => $order->fresh()
        ]);
    }

    public function ship(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'tracking_number' => 'required|string',
            'carrier' => 'required|string',
            'estimated_delivery' => 'nullable|date'
        ]);

        $trackingInfo = $request->only(['tracking_number', 'carrier', 'estimated_delivery']);

        if (!$this->orderService->shipOrder($order, $trackingInfo)) {
            return response()->json([
                'message' => 'Order cannot be shipped'
            ], 422);
        }

        return response()->json([
            'message' => 'Order shipped successfully',
            'order' => $order->fresh()
        ]);
    }
}