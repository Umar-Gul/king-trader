<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Money in from customers (receipt) and money out to suppliers (payment).
 * Customer balance = what they owe us. Supplier balance = what we owe them.
 */
class PaymentService
{
    public function record(
        string $type,
        Model $party,
        float $amount,
        string $method,
        $date,
        ?string $notes = null,
        ?Model $reference = null,
        bool $limitToBalance = false,
    ): Payment {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new BusinessException('Amount must be greater than zero.');
        }

        return DB::transaction(function () use ($type, $party, $amount, $method, $date, $notes, $reference, $limitToBalance) {
            $locked = $party::whereKey($party->getKey())->lockForUpdate()->firstOrFail();

            if ($limitToBalance && $amount > round((float) $locked->balance, 2)) {
                throw new BusinessException('Amount is more than the outstanding balance of ' . config('kingtrader.currency') . ' ' . number_format((float) $locked->balance, 2) . '.');
            }

            $payment = Payment::create([
                'type' => $type,
                'customer_id' => $locked instanceof Customer ? $locked->id : null,
                'supplier_id' => $locked instanceof Supplier ? $locked->id : null,
                'amount' => $amount,
                'method' => $method,
                'payment_date' => $date,
                'notes' => $notes,
                'status' => 'posted',
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'user_id' => auth()->id(),
            ]);
            $payment->update(['voucher_no' => ($type === 'receipt' ? 'RCT-' : 'PAY-') . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

            $locked->decrement('balance', $amount);

            return $payment;
        });
    }

    /**
     * Reverse a payment. Payments taken with an invoice can only be reversed by cancelling that invoice.
     */
    public function void(Payment $payment, string $reason, bool $viaInvoice = false): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $viaInvoice) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'posted') {
                throw new BusinessException('This payment is already cancelled.');
            }
            if ($locked->reference_id && ! $viaInvoice) {
                throw new BusinessException('This payment was taken with an invoice. Cancel the invoice to reverse it.');
            }

            $party = $locked->isReceipt() ? Customer::class : Supplier::class;
            $partyId = $locked->isReceipt() ? $locked->customer_id : $locked->supplier_id;
            $party::whereKey($partyId)->lockForUpdate()->firstOrFail()->increment('balance', (float) $locked->amount);

            $locked->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now()]);

            return $locked;
        });
    }
}
