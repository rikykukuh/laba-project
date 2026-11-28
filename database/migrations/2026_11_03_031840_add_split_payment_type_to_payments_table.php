<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSplitPaymentTypeToPaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Payment type: 0=DP, 1=Pelunasan, 2=Split DP
        // Update data lama: DP ke-2 per order (type 0, urutan ke-2) diubah jadi type 2 (split)
        $ordersWithMultipleDp = DB::table('payments')
            ->where('payment_type', 0)
            ->whereNull('deleted_at')
            ->select('order_id', DB::raw('MIN(id) as first_id'))
            ->groupBy('order_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($ordersWithMultipleDp as $row) {
            // Ubah semua DP type 0 SELAIN yang pertama jadi type 2 (split)
            DB::table('payments')
                ->where('order_id', $row->order_id)
                ->where('payment_type', 0)
                ->where('id', '>', $row->first_id)
                ->whereNull('deleted_at')
                ->update(['payment_type' => 2]);
        }
    }

    public function down()
    {
        // Kembalikan type 2 (split) jadi type 0 (DP)
        DB::table('payments')
            ->where('payment_type', 2)
            ->whereNull('deleted_at')
            ->update(['payment_type' => 0]);
    }
}
