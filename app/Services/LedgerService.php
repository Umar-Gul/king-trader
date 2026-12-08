<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\PurchaseReturn;
use App\Models\SaleReturn;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Builds a running-balance statement for a customer or supplier.
 * "increase" raises the balance (what they owe us / what we owe them), "decrease" lowers it.
 * The final running balance equals the party's stored balance.
 */
class LedgerService
{
    /** @return Collection<int, array{date:\Illuminate\Support\Carbon, ts:int, ref:string, text:string, url:?string, increase:float, decrease:float, balance:float}> */
    public function statement(Model $party): Collection
    {
        $isCustomer = $party instanceof Customer;
        $rows = collect();

        $rows->push($this->row(now()->setDate(1970, 1, 1), 0, 'Opening', 'Opening balance', null, (float) $party->opening_balance, 0));

        if ($isCustomer) {
            foreach (Sale::where('customer_id', $party->id)->where('status', 'posted')->get() as $s) {
                $rows->push($this->row($s->invoice_date, $s->created_at->timestamp, $s->invoice_no, 'Sales invoice', route('sales.show', $s), (float) $s->total, 0));
            }
            foreach (Payment::where('customer_id', $party->id)->where('status', 'posted')->get() as $p) {
                $rows->push($this->row($p->payment_date, $p->created_at->timestamp, $p->voucher_no, 'Receipt (' . $p->method_label . ')', route('payments.show', $p), 0, (float) $p->amount));
            }
            foreach (SaleReturn::where('customer_id', $party->id)->get() as $r) {
                $rows->push($this->row($r->return_date, $r->created_at->timestamp, $r->return_no, 'Sales return', route('sale-returns.show', $r), (float) $r->refund_amount, (float) $r->total));
            }
        } else {
            foreach (Purchase::where('supplier_id', $party->id)->where('status', 'posted')->get() as $s) {
                $rows->push($this->row($s->invoice_date, $s->created_at->timestamp, $s->invoice_no, 'Purchase invoice', route('purchases.show', $s), (float) $s->total, 0));
            }
            foreach (Payment::where('supplier_id', $party->id)->where('status', 'posted')->get() as $p) {
                $rows->push($this->row($p->payment_date, $p->created_at->timestamp, $p->voucher_no, 'Payment (' . $p->method_label . ')', route('payments.show', $p), 0, (float) $p->amount));
            }
            foreach (PurchaseReturn::where('supplier_id', $party->id)->get() as $r) {
                $rows->push($this->row($r->return_date, $r->created_at->timestamp, $r->return_no, 'Purchase return', route('purchase-returns.show', $r), (float) $r->refund_amount, (float) $r->total));
            }
        }

        $running = 0.0;

        return $rows->sortBy([['date', 'asc'], ['ts', 'asc']])->values()->map(function ($row) use (&$running) {
            $running = round($running + $row['increase'] - $row['decrease'], 2);
            $row['balance'] = $running;

            return $row;
        });
    }

    private function row($date, int $ts, ?string $ref, string $text, ?string $url, float $increase, float $decrease): array
    {
        return [
            'date' => $date->copy()->startOfDay(), 'ts' => $ts, 'ref' => (string) $ref, 'text' => $text,
            'url' => $url, 'increase' => $increase, 'decrease' => $decrease, 'balance' => 0.0,
        ];
    }
}
