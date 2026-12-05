<?php

namespace App\Http\Controllers\PengambilanReport;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Site;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Yajra\DataTables\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PengambilanReportExport;

class PengambilanReportController extends Controller
{
    public function index(Request $request)
    {
        $sites = Site::orderBy('name')->get();
        $statuses = ['DIAMBIL', 'LUNAS', 'PROSES', 'SELESAI', 'MASUK', 'GUDANG A', 'GUDANG B', 'GUDANG C', 'CANCEL', 'GAGAL'];

        $defaultStartDate = Carbon::now()->subDays(7)->format('d-m-Y');
        $defaultEndDate = Carbon::now()->format('d-m-Y');
        $defaultStartDateIso = Carbon::now()->subDays(7)->format('Y-m-d');
        $defaultEndDateIso = Carbon::now()->format('Y-m-d');

        return view('pengambilan-report.index', compact(
            'sites',
            'statuses',
            'defaultStartDate',
            'defaultEndDate',
            'defaultStartDateIso',
            'defaultEndDateIso'
        ));
    }

    public function data(Request $request)
    {
        $status = $request->get('status', 'DIAMBIL');
        $siteId = $request->get('site_id', 'ALL');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $query = Order::with(['customer', 'site'])
            ->where('transaction_type', 0)
            ->whereNotIn('status', ['CANCEL', 'GAGAL']);

        if ($status !== 'ALL' && $status !== '') {
            $query->where('status', $status);
        }

        if ($siteId !== 'ALL' && $siteId !== '') {
            $query->where('site_id', $siteId);
        }

        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();
            $dateColumn = $status === 'DIAMBIL' ? 'picked_at' : 'created_at';
            $query->whereBetween($dateColumn, [$start, $end]);
        }

        return DataTables::of($query)
            ->addColumn('tanggal_pengambilan', function ($order) {
                return $order->picked_at
                    ? Carbon::parse($order->picked_at)->format('d-m-Y H:i')
                    : '-';
            })
            ->addColumn('tanggal_dibuat', function ($order) {
                return $order->created_at
                    ? Carbon::parse($order->created_at)->format('d-m-Y H:i')
                    : '-';
            })
            ->addColumn('nomor_bon', function ($order) {
                return $order->number_ticket ?? '-';
            })
            ->addColumn('total_reparasi', function ($order) {
                return $order->bruto ?? 0;
            })
            ->addColumn('diskon', function ($order) {
                return $order->discount ?? 0;
            })
            ->addColumn('adjustment_1', function ($order) {
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('id', 'asc')
                    ->first();
                if (!$adj) return 0;
                return $adj->payment_type == Payment::TYPE_ADJUSTMENT_IN ? $adj->value : -$adj->value;
            })
            ->addColumn('tanggal_adjustment_1', function ($order) {
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('id', 'asc')
                    ->first();
                return $adj ? Carbon::parse($adj->created_at)->format('d-m-Y H:i') : '-';
            })
            ->addColumn('adjustment_2', function ($order) {
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('id', 'asc')
                    ->skip(1)
                    ->first();
                if (!$adj) return 0;
                return $adj->payment_type == Payment::TYPE_ADJUSTMENT_IN ? $adj->value : -$adj->value;
            })
            ->addColumn('tanggal_adjustment_2', function ($order) {
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('id', 'asc')
                    ->skip(1)
                    ->first();
                return $adj ? Carbon::parse($adj->created_at)->format('d-m-Y H:i') : '-';
            })
            ->addColumn('dp', function ($order) {
                return Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_DP)
                    ->sum('value');
            })
            ->addColumn('dp_split', function ($order) {
                return Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_SPLIT_DP)
                    ->sum('value');
            })
            ->addColumn('tanggal_dp', function ($order) {
                $dp = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_DP)
                    ->orderBy('created_at', 'asc')
                    ->first();
                return $dp ? Carbon::parse($dp->created_at)->format('d-m-Y H:i') : '-';
            })
            ->addColumn('pelunasan', function ($order) {
                return Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_LUNAS)
                    ->sum('value');
            })
            ->addColumn('pelunasan_adj', function ($order) {
                $lunas = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_LUNAS)
                    ->sum('value');
                $adjIn = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_IN)
                    ->sum('value');
                $adjOut = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_OUT)
                    ->sum('value');
                return $lunas + ($adjIn - $adjOut);
            })
            ->addColumn('grand_total', function ($order) {
                $adjIn = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_IN)
                    ->sum('value');
                $adjOut = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_OUT)
                    ->sum('value');
                return ($order->bruto - $order->discount) + ($adjIn - $adjOut);
            })
            ->addColumn('action', function ($order) {
                return '<a href="' . route('orders.show', $order->id) . '" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-eye"></i> Buka</a>';
            })
            ->rawColumns(['action'])
            ->filter(function ($query) use ($request) {
                if ($search = $request->input('search.value')) {
                    $query->where(function ($q) use ($search) {
                        $q->where('number_ticket', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('name', 'like', "%{$search}%");
                            });
                    });
                }
            }, true)
            ->make(true);
    }

    public function exportCsv(Request $request)
    {
        $status = $request->get('status', 'DIAMBIL');
        $siteId = $request->get('site_id', 'ALL');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $orders = Order::with(['customer', 'site'])
            ->where('transaction_type', 0)
            ->whereNotIn('status', ['CANCEL', 'GAGAL'])
            ->when($status !== 'ALL' && $status !== '', function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($siteId !== 'ALL' && $siteId !== '', function ($q) use ($siteId) {
                $q->where('site_id', $siteId);
            })
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate, $status) {
                $start = Carbon::parse($startDate)->startOfDay();
                $end = Carbon::parse($endDate)->endOfDay();
                $dateColumn = $status === 'DIAMBIL' ? 'picked_at' : 'created_at';
                $q->whereBetween($dateColumn, [$start, $end]);
            })
            ->orderBy('id', 'desc')
            ->get();

        $filename = 'laporan-pengambilan-' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'No',
                'Tanggal Pengambilan',
                'Nama Pelanggan',
                'Nomor Bon',
                'Total Reparasi',
                'Diskon',
                'Adjustment 1',
                'Tanggal Adj 1',
                'Adjustment 2',
                'Tanggal Adj 2',
                'Total Akhir',
                'DP',
                'DP Split',
                'Tanggal DP',
                'Pelunasan',
                'Tanggal Pelunasan',
                'Status',
            ]);

            foreach ($orders as $index => $order) {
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

                fputcsv($file, [
                    $index + 1,
                    $order->picked_at ? Carbon::parse($order->picked_at)->format('d-m-Y H:i') : '-',
                    $order->customer->name ?? $order->name ?? '-',
                    $order->number_ticket ?? '-',
                    $order->bruto ?? 0,
                    $order->discount ?? 0,
                    $adj1Val,
                    $adj1 ? Carbon::parse($adj1->created_at)->format('d-m-Y H:i') : '-',
                    $adj2Val,
                    $adj2 ? Carbon::parse($adj2->created_at)->format('d-m-Y H:i') : '-',
                    ($order->bruto - $order->discount) + $adjustment,
                    $dp->value ?? 0,
                    $dpSplit,
                    $dp ? Carbon::parse($dp->created_at)->format('d-m-Y H:i') : '-',
                    $lunas->value ?? 0,
                    $lunas ? Carbon::parse($lunas->created_at)->format('d-m-Y H:i') : '-',
                    $order->status ?? '-',
                ]);
            }

            fclose($file);
        };

        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        return response()->stream($callback, 200, $headers);
    }

    public function exportExcel(Request $request)
    {
        $status = $request->get('status', 'DIAMBIL');
        $siteId = $request->get('site_id', 'ALL');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $orders = Order::with(['customer', 'site'])
            ->where('transaction_type', 0)
            ->whereNotIn('status', ['CANCEL', 'GAGAL'])
            ->when($status !== 'ALL' && $status !== '', function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($siteId !== 'ALL' && $siteId !== '', function ($q) use ($siteId) {
                $q->where('site_id', $siteId);
            })
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate, $status) {
                $start = Carbon::parse($startDate)->startOfDay();
                $end = Carbon::parse($endDate)->endOfDay();
                $dateColumn = $status === 'DIAMBIL' ? 'picked_at' : 'created_at';
                $q->whereBetween($dateColumn, [$start, $end]);
            })
            ->orderBy('id', 'desc')
            ->get();

        $filename = 'laporan-pengambilan-' . date('YmdHis') . '.xlsx';

        return Excel::download(new PengambilanReportExport($orders), $filename);
    }
}
