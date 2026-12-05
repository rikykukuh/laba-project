<?php

namespace App\Exports;

use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PengambilanReportExport implements FromCollection, WithHeadings, WithTitle
{
    private $orders;

    public function __construct($orders)
    {
        $this->orders = $orders;
    }

    public function title(): string
    {
        return 'Laporan Pengambilan';
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Pengambilan',
            'Tgl Dibuat',
            'Nomor Bon',
            'Total Reparasi',
            'Diskon',
            'Adjustment 1',
            'Tanggal Adj 1',
            'Adjustment 2',
            'Tanggal Adj 2',
            'DP',
            'DP Split',
            'Tanggal DP',
            'Pelunasan',
            'Pelunasan + adj',
            'Grand Total',
            'Status',
        ];
    }

    public function collection()
    {
        $rows = [];

        foreach ($this->orders as $index => $order) {
            $adjIn = Payment::where('order_id', $order->id)
                ->where('payment_type', Payment::TYPE_ADJUSTMENT_IN)
                ->sum('value');
            $adjOut = Payment::where('order_id', $order->id)
                ->where('payment_type', Payment::TYPE_ADJUSTMENT_OUT)
                ->sum('value');
            $adjustment = $adjIn - $adjOut;

            $adjPayments = Payment::where('order_id', $order->id)
                ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                ->orderBy('id', 'asc')
                ->get();
            $adj1 = $adjPayments->get(0);
            $adj2 = $adjPayments->get(1);
            $adj1Val = $adj1 ? ($adj1->payment_type == Payment::TYPE_ADJUSTMENT_IN ? $adj1->value : -$adj1->value) : 0;
            $adj2Val = $adj2 ? ($adj2->payment_type == Payment::TYPE_ADJUSTMENT_IN ? $adj2->value : -$adj2->value) : 0;

            $dp = Payment::where('order_id', $order->id)
                ->where('payment_type', Payment::TYPE_DP)
                ->orderBy('created_at', 'asc')
                ->first();
            $dpSplit = Payment::where('order_id', $order->id)
                ->where('payment_type', Payment::TYPE_SPLIT_DP)
                ->sum('value');
            $lunas = Payment::where('order_id', $order->id)
                ->where('payment_type', Payment::TYPE_LUNAS)
                ->orderBy('created_at', 'asc')
                ->first();

            $rows[] = [
                $index + 1,
                $order->picked_at ? Carbon::parse($order->picked_at)->format('d-m-Y H:i') : '-',
                $order->created_at ? Carbon::parse($order->created_at)->format('d-m-Y H:i') : '-',
                $order->number_ticket ?? '-',
                $order->bruto ?? 0,
                $order->discount ?? 0,
                $adj1Val,
                $adj1 ? Carbon::parse($adj1->created_at)->format('d-m-Y H:i') : '-',
                $adj2Val,
                $adj2 ? Carbon::parse($adj2->created_at)->format('d-m-Y H:i') : '-',
                $dp->value ?? 0,
                $dpSplit,
                $dp ? Carbon::parse($dp->created_at)->format('d-m-Y H:i') : '-',
                $lunas->value ?? 0,
                ($lunas->value ?? 0) + $adjustment,
                ($order->bruto - $order->discount) + $adjustment,
                $order->status ?? '-',
            ];
        }

        return collect($rows);
    }
}
