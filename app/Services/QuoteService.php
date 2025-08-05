<?php

namespace App\Services;

use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\QuoteStatusChanged;

class QuoteService
{
    public function createQuote(array $data): Quote
    {
        return DB::transaction(function () use ($data) {
            $quote = Quote::create([
                'company_id' => $data['company_id'],
                'buyer_company_id' => $data['buyer_company_id'],
                'status' => 'draft',
                'valid_until' => $data['valid_until'],
                'notes' => $data['notes'] ?? null,
                'terms_conditions' => $data['terms_conditions'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                QuoteItem::create([
                    'quote_id' => $quote->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            $quote->calculateTotals();

            return $quote;
        });
    }

    public function updateQuote(Quote $quote, array $data): Quote
    {
        return DB::transaction(function () use ($quote, $data) {
            // Update quote details
            $quote->update([
                'valid_until' => $data['valid_until'] ?? $quote->valid_until,
                'notes' => $data['notes'] ?? $quote->notes,
                'terms_conditions' => $data['terms_conditions'] ?? $quote->terms_conditions,
            ]);

            // Update items if provided
            if (isset($data['items'])) {
                // Delete existing items
                $quote->items()->delete();

                // Create new items
                foreach ($data['items'] as $item) {
                    QuoteItem::create([
                        'quote_id' => $quote->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'notes' => $item['notes'] ?? null,
                    ]);
                }

                $quote->calculateTotals();
            }

            return $quote;
        });
    }

    public function notifyQuoteSent(Quote $quote): void
    {
        // Notify buyer company users
        $buyerUsers = $quote->buyerCompany->users;
        Notification::send($buyerUsers, new QuoteStatusChanged($quote, 'sent'));
    }

    public function notifyQuoteAccepted(Quote $quote): void
    {
        // Notify supplier company users
        $supplierUsers = $quote->company->users;
        Notification::send($supplierUsers, new QuoteStatusChanged($quote, 'accepted'));
    }

    public function notifyQuoteRejected(Quote $quote, ?string $reason = null): void
    {
        // Notify supplier company users
        $supplierUsers = $quote->company->users;
        Notification::send($supplierUsers, new QuoteStatusChanged($quote, 'rejected', $reason));
    }

    public function markExpiredQuotes(): int
    {
        $expiredCount = Quote::expired()->update([
            'status' => 'expired'
        ]);

        return $expiredCount;
    }
}