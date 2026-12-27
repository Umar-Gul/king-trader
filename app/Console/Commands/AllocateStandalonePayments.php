<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Supplier;
use App\Services\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** One-time backfill: applies past standalone receipts and payments to the oldest open invoices. */
class AllocateStandalonePayments extends Command
{
    protected $signature = 'payments:allocate-existing {--dry-run : Show the result without saving}';

    protected $description = 'Apply past receipts and supplier payments that were not tied to an invoice to the oldest open invoices.';

    public function handle(PaymentService $payments): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $list = Payment::where('status', 'posted')
            ->whereNull('reference_id')
            ->whereDoesntHave('allocations')
            ->orderBy('payment_date')->orderBy('id')
            ->get();

        if ($list->isEmpty()) {
            $this->info('Nothing to allocate. Every standalone payment is already applied.');

            return self::SUCCESS;
        }

        DB::beginTransaction();
        try {
            foreach ($list as $payment) {
                $party = $payment->isReceipt()
                    ? Customer::find($payment->customer_id)
                    : Supplier::find($payment->supplier_id);
                if (! $party) {
                    $this->warn("{$payment->voucher_no}: party not found, skipped.");
                    continue;
                }

                $applied = $payments->allocate($payment, $party, (float) $payment->amount);
                $left = round((float) $payment->amount - $applied, 2);
                $this->line(sprintf('%s  amount %s  applied %s  not applied %s',
                    $payment->voucher_no, number_format((float) $payment->amount, 2),
                    number_format($applied, 2), number_format($left, 2)));
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Failed, nothing was saved: ' . $e->getMessage());

            return self::FAILURE;
        }

        if ($dryRun) {
            DB::rollBack();
            $this->info('Dry run: nothing was saved. Run again without --dry-run to apply.');
        } else {
            DB::commit();
            $this->info('Done. ' . $list->count() . ' payment(s) processed.');
        }

        return self::SUCCESS;
    }
}
