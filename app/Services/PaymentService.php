<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\PaymentReceived;
use App\Notifications\PaymentOverdueReminder;

class PaymentService
{
    public function recordPayment(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'status' => 'confirmed' // Auto-confirm for now
            ]);

            // Update invoice payment status
            $invoice->updatePaymentStatus();

            // Send notification
            $this->notifyPaymentReceived($payment);

            return $payment;
        });
    }

    public function sendOverdueReminders(): int
    {
        $overdueInvoices = Invoice::overdue()
            ->with(['order.buyerCompany.users'])
            ->get();

        $reminderCount = 0;

        foreach ($overdueInvoices as $invoice) {
            $users = $invoice->order->buyerCompany->users;

            if ($users->count() > 0) {
                Notification::send($users, new PaymentOverdueReminder($invoice));
                $reminderCount++;
            }
        }

        return $reminderCount;
    }

    public function generatePaymentSchedule(Invoice $invoice, int $installments): array
    {
        if ($installments < 2) {
            throw new \InvalidArgumentException('Installments must be at least 2');
        }

        $installmentAmount = $invoice->total_amount / $installments;
        $schedule = [];

        for ($i = 1; $i <= $installments; $i++) {
            $dueDate = $invoice->due_date->addMonths($i - 1);

            // Last installment gets any remaining amount due to rounding
            $amount = ($i === $installments)
                ? $invoice->total_amount - (($installments - 1) * $installmentAmount)
                : $installmentAmount;

            $schedule[] = [
                'installment_number' => $i,
                'amount' => round($amount, 2),
                'due_date' => $dueDate->format('Y-m-d'),
                'status' => 'pending'
            ];
        }

        return $schedule;
    }

    public function getPaymentSummary(int $companyId, ?string $period = null): array
    {
        $query = Payment::whereHas('invoice.order', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->where('status', 'confirmed');

        // Apply period filter
        switch ($period) {
            case 'today':
                $query->whereDate('payment_date', today());
                break;
            case 'week':
                $query->whereBetween('payment_date', [now()->startOfWeek(), now()->endOfWeek()]);
                break;
            case 'month':
                $query->whereMonth('payment_date', now()->month)
                    ->whereYear('payment_date', now()->year);
                break;
            case 'year':
                $query->whereYear('payment_date', now()->year);
                break;
        }

        $payments = $query->get();

        return [
            'total_amount' => $payments->sum('amount'),
            'payment_count' => $payments->count(),
            'by_method' => $payments->groupBy('payment_method')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'amount' => $group->sum('amount')
                ];
            }),
            'average_payment' => $payments->count() > 0 ? $payments->avg('amount') : 0
        ];
    }

    private function notifyPaymentReceived(Payment $payment): void
    {
        // Notify supplier company users
        $supplierUsers = $payment->invoice->order->company->users;
        Notification::send($supplierUsers, new PaymentReceived($payment));
    }
}