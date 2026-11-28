<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Console\Command;

class FixPaymentSummary extends Command
{
    protected $signature = 'fix:payment-summary {--dry-run : Tampilkan saja tanpa mengubah data}';
    protected $description = 'Perbaiki tipe payment, uang_muka, dan sisa_pembayaran pada order lama';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $orders = Order::all();
        $updated = 0;

        foreach ($orders as $order) {
            $payments = Payment::where('order_id', $order->id)
                ->orderBy('id', 'asc')
                ->get();

            // Perbaiki tipe payment jika ada 2 payment dengan tipe LUNAS
            // (kasus split payment yang dibuat sebelum perbaikan)
            $lunasPayments = $payments->where('payment_type', Payment::TYPE_LUNAS);
            if ($lunasPayments->count() >= 2 && $order->status != 'DIAMBIL' && $order->status != 'LUNAS') {
                $firstLunas = $lunasPayments->first();
                $secondLunas = $lunasPayments->skip(1)->first();

                $this->info("Order #{$order->id} ({$order->name}): perbaiki tipe payment split");
                $this->line("  payment #{$firstLunas->id}: LUNAS -> DP");
                $this->line("  payment #{$secondLunas->id}: LUNAS -> SPLIT_DP");

                if (!$dryRun) {
                    $firstLunas->update(['payment_type' => Payment::TYPE_DP]);
                    $secondLunas->update(['payment_type' => Payment::TYPE_SPLIT_DP]);
                }

                $payments = Payment::where('order_id', $order->id)
                    ->orderBy('id', 'asc')
                    ->get();
            }

            $totalPaid = $payments
                ->whereIn('payment_type', [Payment::TYPE_DP, Payment::TYPE_SPLIT_DP, Payment::TYPE_LUNAS])
                ->sum('value');

            $sisa = max(0, $order->netto - $totalPaid);

            if ($order->uang_muka != $totalPaid || $order->sisa_pembayaran != $sisa) {
                $this->info("Order #{$order->id} ({$order->name}):");
                $this->line("  uang_muka: {$order->uang_muka} -> {$totalPaid}");
                $this->line("  sisa_pembayaran: {$order->sisa_pembayaran} -> {$sisa}");

                if (!$dryRun) {
                    $order->update([
                        'uang_muka' => $totalPaid,
                        'sisa_pembayaran' => $sisa,
                    ]);
                }

                $updated++;
            }
        }

        if ($dryRun) {
            $this->info("\n[DRY RUN] {$updated} order akan diperbaiki.");
        } else {
            $this->info("\nSelesai! {$updated} order berhasil diperbaiki.");
        }

        return 0;
    }
}
