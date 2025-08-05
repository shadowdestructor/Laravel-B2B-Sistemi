<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Invoice;

class Dashboard extends Component
{
    public $stats = [];

    public function mount()
    {
        $this->loadStats();
    }

    public function loadStats()
    {
        $company = auth()->user()->company;

        $this->stats = [
            'total_orders' => $company->orders()->count(),
            'pending_orders' => $company->orders()->where('status', 'pending')->count(),
            'approved_orders' => $company->orders()->where('status', 'approved')->count(),
            'total_products' => $company->products()->count(),
            'low_stock_products' => $company->products()
                ->whereRaw('stock <= min_stock')
                ->count(),
            'monthly_revenue' => $company->orders()
                ->where('status', 'approved')
                ->whereMonth('created_at', now()->month)
                ->sum('total_amount'),
            'overdue_invoices' => Invoice::whereHas('order', function ($query) use ($company) {
                $query->where('company_id', $company->id);
            })->where('status', '!=', 'paid')
                ->where('due_date', '<', now())
                ->count()
        ];
    }

    public function render()
    {
        return view('livewire.dashboard')->layout('layouts.app');
    }
}