<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportService
{
    public function generateSalesReport(int $companyId, string $fromDate, string $toDate, string $groupBy = 'day'): array
    {
        $query = Order::where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$fromDate, $toDate]);

        // Group by time period
        $groupByClause = match ($groupBy) {
            'day' => "DATE(created_at)",
            'week' => "YEARWEEK(created_at)",
            'month' => "DATE_FORMAT(created_at, '%Y-%m')",
            'year' => "YEAR(created_at)",
            default => "DATE(created_at)"
        };

        $salesData = $query
            ->select(
                DB::raw("{$groupByClause} as period"),
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total_amount) as total_sales'),
                DB::raw('AVG(total_amount) as average_order_value')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $totalSales = $query->sum('total_amount');
        $totalOrders = $query->count();
        $averageOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        return [
            'summary' => [
                'total_sales' => $totalSales,
                'total_orders' => $totalOrders,
                'average_order_value' => $averageOrderValue,
                'period' => $fromDate . ' to ' . $toDate
            ],
            'data' => $salesData,
            'chart_data' => [
                'labels' => $salesData->pluck('period'),
                'sales' => $salesData->pluck('total_sales'),
                'orders' => $salesData->pluck('order_count')
            ]
        ];
    }

    public function generateFinancialReport(int $companyId, string $fromDate, string $toDate): array
    {
        // Revenue (from orders)
        $revenue = Order::where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->sum('total_amount');

        // Payments received
        $paymentsReceived = Payment::whereHas('invoice.order', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', 'confirmed')
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->sum('amount');

        // Outstanding invoices
        $outstandingAmount = Invoice::whereHas('order', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', '!=', 'paid')
            ->sum('total_amount');

        // Overdue invoices
        $overdueAmount = Invoice::whereHas('order', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now())
            ->sum('total_amount');

        // Monthly breakdown
        $monthlyData = Order::where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'summary' => [
                'total_revenue' => $revenue,
                'payments_received' => $paymentsReceived,
                'outstanding_amount' => $outstandingAmount,
                'overdue_amount' => $overdueAmount,
                'collection_rate' => $revenue > 0 ? ($paymentsReceived / $revenue) * 100 : 0
            ],
            'monthly_breakdown' => $monthlyData,
            'chart_data' => [
                'labels' => $monthlyData->pluck('month'),
                'revenue' => $monthlyData->pluck('revenue')
            ]
        ];
    }

    public function generateOrderReport(int $companyId, string $fromDate, string $toDate, ?string $status = null): array
    {
        $query = Order::where('company_id', $companyId)
            ->whereBetween('created_at', [$fromDate, $toDate]);

        if ($status) {
            $query->where('status', $status);
        }

        $orders = $query->with(['buyerCompany', 'items.product'])->get();

        // Status breakdown
        $statusBreakdown = Order::where('company_id', $companyId)
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(total_amount) as total'))
            ->groupBy('status')
            ->get();

        // Top customers
        $topCustomers = Order::where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->select('buyer_company_id', DB::raw('COUNT(*) as order_count'), DB::raw('SUM(total_amount) as total_spent'))
            ->groupBy('buyer_company_id')
            ->orderBy('total_spent', 'desc')
            ->limit(10)
            ->with('buyerCompany:id,name')
            ->get();

        return [
            'summary' => [
                'total_orders' => $orders->count(),
                'total_value' => $orders->sum('total_amount'),
                'average_order_value' => $orders->count() > 0 ? $orders->avg('total_amount') : 0
            ],
            'status_breakdown' => $statusBreakdown,
            'top_customers' => $topCustomers,
            'orders' => $orders
        ];
    }

    public function generateProductReport(int $companyId, string $fromDate, string $toDate, ?int $categoryId = null): array
    {
        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('orders.company_id', $companyId)
            ->where('orders.status', 'approved')
            ->whereBetween('orders.created_at', [$fromDate, $toDate]);

        if ($categoryId) {
            $query->where('products.category_id', $categoryId);
        }

        $productSales = $query
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('SUM(order_items.quantity) as total_quantity'),
                DB::raw('SUM(order_items.total_price) as total_revenue'),
                DB::raw('COUNT(DISTINCT orders.id) as order_count')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_revenue', 'desc')
            ->get();

        // Low stock products
        $lowStockProducts = Product::where('company_id', $companyId)
            ->whereRaw('stock <= min_stock')
            ->select('id', 'name', 'sku', 'stock', 'min_stock')
            ->get();

        return [
            'summary' => [
                'total_products_sold' => $productSales->sum('total_quantity'),
                'total_revenue' => $productSales->sum('total_revenue'),
                'unique_products' => $productSales->count()
            ],
            'top_products' => $productSales->take(20),
            'low_stock_products' => $lowStockProducts,
            'chart_data' => [
                'labels' => $productSales->take(10)->pluck('name'),
                'revenue' => $productSales->take(10)->pluck('total_revenue'),
                'quantity' => $productSales->take(10)->pluck('total_quantity')
            ]
        ];
    }

    public function generateCustomerReport(int $companyId, string $fromDate, string $toDate): array
    {
        $customerData = Order::where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->select(
                'buyer_company_id',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as average_order_value'),
                DB::raw('MAX(created_at) as last_order_date')
            )
            ->groupBy('buyer_company_id')
            ->with('buyerCompany:id,name,email,type')
            ->orderBy('total_spent', 'desc')
            ->get();

        // New vs returning customers
        $newCustomers = Order::where('company_id', $companyId)
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->whereNotExists(function ($query) use ($fromDate) {
                $query->select(DB::raw(1))
                    ->from('orders as o2')
                    ->whereRaw('o2.buyer_company_id = orders.buyer_company_id')
                    ->where('o2.created_at', '<', $fromDate);
            })
            ->distinct('buyer_company_id')
            ->count();

        return [
            'summary' => [
                'total_customers' => $customerData->count(),
                'new_customers' => $newCustomers,
                'returning_customers' => $customerData->count() - $newCustomers,
                'total_revenue' => $customerData->sum('total_spent'),
                'average_customer_value' => $customerData->count() > 0 ? $customerData->avg('total_spent') : 0
            ],
            'customers' => $customerData,
            'chart_data' => [
                'labels' => $customerData->take(10)->pluck('buyerCompany.name'),
                'revenue' => $customerData->take(10)->pluck('total_spent')
            ]
        ];
    }

    public function generatePaymentReport(int $companyId, string $fromDate, string $toDate, ?string $paymentMethod = null): array
    {
        $query = Payment::whereHas('invoice.order', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', 'confirmed')
            ->whereBetween('payment_date', [$fromDate, $toDate]);

        if ($paymentMethod) {
            $query->where('payment_method', $paymentMethod);
        }

        $payments = $query->with(['invoice.order.buyerCompany'])->get();

        // Payment method breakdown
        $methodBreakdown = Payment::whereHas('invoice.order', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', 'confirmed')
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->get();

        return [
            'summary' => [
                'total_payments' => $payments->count(),
                'total_amount' => $payments->sum('amount'),
                'average_payment' => $payments->count() > 0 ? $payments->avg('amount') : 0
            ],
            'method_breakdown' => $methodBreakdown,
            'payments' => $payments,
            'chart_data' => [
                'labels' => $methodBreakdown->pluck('payment_method'),
                'amounts' => $methodBreakdown->pluck('total')
            ]
        ];
    }

    public function getDashboardStats(int $companyId): array
    {
        $today = now()->startOfDay();
        $thisMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();

        return [
            'orders' => [
                'total' => Order::where('company_id', $companyId)->count(),
                'pending' => Order::where('company_id', $companyId)->where('status', 'pending')->count(),
                'today' => Order::where('company_id', $companyId)->whereDate('created_at', $today)->count(),
                'this_month' => Order::where('company_id', $companyId)->whereDate('created_at', '>=', $thisMonth)->count()
            ],
            'revenue' => [
                'total' => Order::where('company_id', $companyId)->where('status', 'approved')->sum('total_amount'),
                'this_month' => Order::where('company_id', $companyId)
                    ->where('status', 'approved')
                    ->whereDate('created_at', '>=', $thisMonth)
                    ->sum('total_amount'),
                'last_month' => Order::where('company_id', $companyId)
                    ->where('status', 'approved')
                    ->whereBetween('created_at', [$lastMonth, $thisMonth])
                    ->sum('total_amount')
            ],
            'products' => [
                'total' => Product::where('company_id', $companyId)->count(),
                'active' => Product::where('company_id', $companyId)->where('status', 'active')->count(),
                'low_stock' => Product::where('company_id', $companyId)->whereRaw('stock <= min_stock')->count()
            ],
            'payments' => [
                'overdue' => Invoice::whereHas('order', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                })->where('status', '!=', 'paid')->where('due_date', '<', now())->count(),
                'this_month' => Payment::whereHas('invoice.order', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                })->where('status', 'confirmed')->whereDate('payment_date', '>=', $thisMonth)->sum('amount')
            ]
        ];
    }

    public function exportReport(string $type, string $format, int $companyId, string $fromDate, string $toDate, array $filters = []): string
    {
        // This would integrate with Laravel Excel or similar package
        // For now, return a placeholder path
        $fileName = "{$type}_report_" . now()->format('Y-m-d_H-i-s') . ".{$format}";
        $filePath = storage_path("app/exports/{$fileName}");

        // Create directory if it doesn't exist
        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }

        // Generate report data based on type
        $data = match ($type) {
            'sales' => $this->generateSalesReport($companyId, $fromDate, $toDate),
            'financial' => $this->generateFinancialReport($companyId, $fromDate, $toDate),
            'orders' => $this->generateOrderReport($companyId, $fromDate, $toDate),
            'products' => $this->generateProductReport($companyId, $fromDate, $toDate),
            'customers' => $this->generateCustomerReport($companyId, $fromDate, $toDate),
            'payments' => $this->generatePaymentReport($companyId, $fromDate, $toDate),
            default => []
        };

        // For demo purposes, create a simple CSV file
        if ($format === 'excel') {
            $csv = fopen($filePath, 'w');
            fputcsv($csv, ['Report Type', $type]);
            fputcsv($csv, ['Date Range', $fromDate . ' to ' . $toDate]);
            fputcsv($csv, ['Generated At', now()->format('Y-m-d H:i:s')]);
            fputcsv($csv, []); // Empty row

            // Add summary data
            if (isset($data['summary'])) {
                fputcsv($csv, ['Summary']);
                foreach ($data['summary'] as $key => $value) {
                    fputcsv($csv, [ucfirst(str_replace('_', ' ', $key)), $value]);
                }
            }

            fclose($csv);
        }

        return $filePath;
    }
}