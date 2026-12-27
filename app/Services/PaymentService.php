<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Money in from customers (receipt) and money out to suppliers (payment).
 * Customer balance = what they owe us. Supplier balance = what we owe them.
 *
 * A payment taken with an invoice is already counted on that invoice. A payment taken without one
 * is applied to the oldest open invoices, so each invoice's paid and due amounts stay correct.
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

            if ($reference === null) {
                $this->allocate($payment, $locked, $amount);
            }

            return $payment;
        });
    }

    /**
     * Applies a payment to the oldest open invoices of the party, first to last. Each invoice's paid figure
     * goes up by the amount applied. Any amount left over (no open invoice) stays on the party balance only.
     * Returns the amount that was applied to invoices.
     */
    public function allocate(Payment $payment, Model $party, float $amount): float
    {
        $isReceipt = $payment->isReceipt();
        $query = $isReceipt
            ? Sale::where('customer_id', $party->getKey())
            : Purchase::where('supplier_id', $party->getKey());
        $invoices = $query->where('status', 'posted')
            ->lockForUpdate()->orderBy('invoice_date')->orderBy('id')->get();

        $remaining = round($amount, 2);
        foreach ($invoices as $invoice) {
            if ($remaining <= 0) {
                break;
            }
            $due = round((float) $invoice->total - (float) $invoice->returned - ((float) $invoice->paid - (float) $invoice->refunded), 2);
            if ($due <= 0) {
                continue;
            }

            $apply = min($due, $remaining);
            $invoice->update(['paid' => round((float) $invoice->paid + $apply, 2)]);
            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'sale_id' => $isReceipt ? $invoice->id : null,
                'purchase_id' => $isReceipt ? null : $invoice->id,
                'amount' => $apply,
            ]);
            $remaining = round($remaining - $apply, 2);
        }

        return round($amount - $remaining, 2);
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

            $this->reverseAllocations($locked);

            $locked->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now()]);

            return $locked;
        });
    }

    /** Takes the payment's amounts back off the invoices it was applied to. */
    private function reverseAllocations(Payment $payment): void
    {
        foreach (PaymentAllocation::where('payment_id', $payment->id)->get() as $allocation) {
            if ($allocation->sale_id) {
                $invoice = Sale::whereKey($allocation->sale_id)->lockForUpdate()->firstOrFail();
            } else {
                $invoice = Purchase::whereKey($allocation->purchase_id)->lockForUpdate()->firstOrFail();
            }
            $invoice->update(['paid' => round((float) $invoice->paid - (float) $allocation->amount, 2)]);
        }

        PaymentAllocation::where('payment_id', $payment->id)->delete();
    }
}
