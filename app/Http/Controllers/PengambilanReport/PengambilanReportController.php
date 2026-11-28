<?php

namespace App\Http\Controllers\PengambilanReport;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Site;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Yajra\DataTables\DataTables;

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
            ->addColumn('nama_pelanggan', function ($order) {
                return $order->customer->name ?? $order->name ?? '-';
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
            ->addColumn('adjustment', function ($order) {
                $adjIn = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_IN)
                    ->sum('value');
                $adjOut = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_OUT)
                    ->sum('value');
                return $adjIn - $adjOut;
            })
            ->addColumn('tanggal_adjustment', function ($order) {
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('created_at', 'desc')
                    ->first();
                return $adj ? Carbon::parse($adj->created_at)->format('d-m-Y H:i') : '-';
            })
            ->addColumn('total_akhir', function ($order) {
                $adjIn = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_IN)
                    ->sum('value');
                $adjOut = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_OUT)
                    ->sum('value');
                return ($order->bruto - $order->discount) + ($adjIn - $adjOut);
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
            ->addColumn('tanggal_pelunasan', function ($order) {
                $lunas = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_LUNAS)
                    ->orderBy('created_at', 'asc')
                    ->first();
                return $lunas ? Carbon::parse($lunas->created_at)->format('d-m-Y H:i') : '-';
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
                'Adjustment',
                'Tanggal Adjustment',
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
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('created_at', 'desc')
                    ->first();

                fputcsv($file, [
                    $index + 1,
                    $order->picked_at ? Carbon::parse($order->picked_at)->format('d-m-Y H:i') : '-',
                    $order->customer->name ?? $order->name ?? '-',
                    $order->number_ticket ?? '-',
                    $order->bruto ?? 0,
                    $order->discount ?? 0,
                    $adjustment,
                    $adj ? Carbon::parse($adj->created_at)->format('d-m-Y H:i') : '-',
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

        $filename = 'laporan-pengambilan-' . date('YmdHis') . '.xls';

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta charset="UTF-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Laporan Pengambilan</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head>';
            echo '<body><table border="1">';
            echo '<tr>';
            echo '<th>No</th>';
            echo '<th>Tanggal Pengambilan</th>';
            echo '<th>Nama Pelanggan</th>';
            echo '<th>Nomor Bon</th>';
            echo '<th>Total Reparasi</th>';
            echo '<th>Diskon</th>';
            echo '<th>Adjustment</th>';
            echo '<th>Tanggal Adjustment</th>';
            echo '<th>Total Akhir</th>';
            echo '<th>DP</th>';
            echo '<th>DP Split</th>';
            echo '<th>Tanggal DP</th>';
            echo '<th>Pelunasan</th>';
            echo '<th>Tanggal Pelunasan</th>';
            echo '<th>Status</th>';
            echo '</tr>';

            foreach ($orders as $index => $order) {
                $adjIn = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_IN)
                    ->sum('value');
                $adjOut = Payment::where('order_id', $order->id)
                    ->where('payment_type', Payment::TYPE_ADJUSTMENT_OUT)
                    ->sum('value');
                $adjustment = $adjIn - $adjOut;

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
                $adj = Payment::where('order_id', $order->id)
                    ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                    ->orderBy('created_at', 'desc')
                    ->first();

                echo '<tr>';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . ($order->picked_at ? Carbon::parse($order->picked_at)->format('d-m-Y H:i') : '-') . '</td>';
                echo '<td>' . htmlspecialchars($order->customer->name ?? $order->name ?? '-') . '</td>';
                echo '<td>' . htmlspecialchars($order->number_ticket ?? '-') . '</td>';
                echo '<td>' . ($order->bruto ?? 0) . '</td>';
                echo '<td>' . ($order->discount ?? 0) . '</td>';
                echo '<td>' . $adjustment . '</td>';
                echo '<td>' . ($adj ? Carbon::parse($adj->created_at)->format('d-m-Y H:i') : '-') . '</td>';
                echo '<td>' . (($order->bruto - $order->discount) + $adjustment) . '</td>';
                echo '<td>' . ($dp->value ?? 0) . '</td>';
                echo '<td>' . $dpSplit . '</td>';
                echo '<td>' . ($dp ? Carbon::parse($dp->created_at)->format('d-m-Y H:i') : '-') . '</td>';
                echo '<td>' . ($lunas->value ?? 0) . '</td>';
                echo '<td>' . ($lunas ? Carbon::parse($lunas->created_at)->format('d-m-Y H:i') : '-') . '</td>';
                echo '<td>' . htmlspecialchars($order->status ?? '-') . '</td>';
                echo '</tr>';
            }

            echo '</table></body></html>';
        };

        return response()->stream($callback, 200, $headers);
    }
}
