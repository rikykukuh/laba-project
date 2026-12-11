@extends('layouts.AdminLTE.index')

@section('icon_page', 'handshake-o')

@section('title', 'Laporan Pengambilan')

@section('menu_pagina')
    <li role="presentation">
        <a href="{{ route('orders.create') }}" class="link_menu_page">
            <i class="fa fa-plus"></i> Tambah Reparasi
        </a>
    </li>
@endsection

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">Filter Laporan Pengambilan</h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
        </div>
        <div class="box-body">
            <form class="form-inline" id="form-filter">
                <input type="hidden" name="start_date" id="start_date" value="{{ $defaultStartDateIso }}">
                <input type="hidden" name="end_date" id="end_date" value="{{ $defaultEndDateIso }}">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Status:</label>
                            <select class="form-control" id="status" name="status" style="width: 100%;">
                                <option value="DIAMBIL" selected>DIAMBIL</option>
                                <option value="ALL">Semua Status</option>
                                @foreach ($statuses as $st)
                                    @if ($st !== 'DIAMBIL')
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Tanggal:</label>
                            <div class="input-group">
                                <div class="input-group-addon">
                                    <i class="fa fa-calendar"></i>
                                </div>
                                <input type="text" class="form-control pull-right" id="date-range" value="{{ $defaultStartDate }} - {{ $defaultEndDate }}">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Cabang:</label>
                            <select class="form-control" id="site_id" name="site_id" style="width: 100%;">
                                <option value="ALL">Semua Cabang</option>
                                @foreach ($sites as $site)
                                    <option value="{{ $site->id }}">{{ $site->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3" style="margin-top: 24px;">
                        <div class="form-group">
                            <button type="submit" class="btn btn-sm bg-navy">
                                <i class="fa fa-filter"></i> Filter
                            </button>
                            <button type="button" class="btn btn-sm btn-success" onclick="exportExcel()">
                                <i class="fa fa-file-excel-o"></i> Excel
                            </button>
                            <button type="button" class="btn btn-sm btn-primary" onclick="exportCsv()">
                                <i class="fa fa-file-text-o"></i> CSV
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Data Pengambilan</h3>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table id="pengambilan-table" class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID</th>
                            <th>Tgl Pengambilan</th>
                            <th>Tgl Dibuat</th>
                            <th>No Bon</th>
                            <th>Total Reparasi</th>
                            <th>Diskon</th>
                            <th>Adjustment 1</th>
                            <th>Tgl Adj 1</th>
                            <th>Adjustment 2</th>
                            <th>Tgl Adj 2</th>
                            <th>Grand Total</th>
                            <th>DP</th>
                            <th>DP Split</th>
                            <th>Tgl DP</th>
                            <th>Pelunasan</th>
                            <th>Pelunasan + Adj</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        var table;

        function formatRupiah(angka) {
            if (!angka && angka !== 0) return '-';
            var reverse = angka.toString().split('').reverse().join('');
            var ribuan = reverse.match(/\d{1,3}/g);
            ribuan = ribuan.join('.').split('').reverse().join('');
            return 'Rp ' + ribuan;
        }

        function initPage() {
            // Date range picker
            if (typeof $.fn.daterangepicker === 'function') {
                $('#date-range').daterangepicker({
                    startDate: '{{ $defaultStartDate }}',
                    endDate: '{{ $defaultEndDate }}',
                    locale: {
                        format: 'DD-MM-YYYY',
                        cancelLabel: 'Clear'
                    }
                });

                $('#date-range').on('apply.daterangepicker', function(ev, picker) {
                    $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
                    $('#start_date').val(picker.startDate.format('YYYY-MM-DD'));
                    $('#end_date').val(picker.endDate.format('YYYY-MM-DD'));
                });

                $('#date-range').on('cancel.daterangepicker', function(ev, picker) {
                    $(this).val('');
                    $('#start_date').val('');
                    $('#end_date').val('');
                });
            }

            // DataTable
            if (typeof $.fn.DataTable === 'function') {
                table = $('#pengambilan-table').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: '{{ route("laporan.pengambilan-data") }}',
                        type: 'GET',
                        data: function (d) {
                            d.status = $('#status').val();
                            d.site_id = $('#site_id').val();
                            d.start_date = $('#start_date').val();
                            d.end_date = $('#end_date').val();
                        },
                        error: function(xhr, error, thrown) {
                            console.log('DataTables error:', error, thrown);
                            console.log('Response:', xhr.responseText);
                        }
                    },
                    columns: [
                        { data: null, defaultContent: '' },
                        { data: 'id', name: 'id', visible: false },
                        { data: 'tanggal_pengambilan', name: 'picked_at' },
                        { data: 'tanggal_dibuat', name: 'created_at' },
                        { data: 'nomor_bon', name: 'number_ticket' },
                        {
                            data: 'total_reparasi',
                            name: 'bruto',
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        {
                            data: 'diskon',
                            name: 'discount',
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        {
                            data: 'adjustment_1',
                            name: 'adjustment_1',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                if (data > 0) {
                                    return '<span class="text-green">+' + formatRupiah(data) + '</span>';
                                } else if (data < 0) {
                                    return '<span class="text-red">' + formatRupiah(data) + '</span>';
                                }
                                return '-';
                            }
                        },
                        { data: 'tanggal_adjustment_1', name: 'tanggal_adjustment_1', orderable: false, searchable: false },
                        {
                            data: 'adjustment_2',
                            name: 'adjustment_2',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                if (data > 0) {
                                    return '<span class="text-green">+' + formatRupiah(data) + '</span>';
                                } else if (data < 0) {
                                    return '<span class="text-red">' + formatRupiah(data) + '</span>';
                                }
                                return '-';
                            }
                        },
                        { data: 'tanggal_adjustment_2', name: 'tanggal_adjustment_2', orderable: false, searchable: false },
                        {
                            data: 'grand_total',
                            name: 'grand_total',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        {
                            data: 'dp',
                            name: 'dp',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        {
                            data: 'dp_split',
                            name: 'dp_split',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        { data: 'tanggal_dp', name: 'tanggal_dp', orderable: false, searchable: false },
                        {
                            data: 'pelunasan',
                            name: 'pelunasan',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        {
                            data: 'pelunasan_adj',
                            name: 'pelunasan_adj',
                            orderable: false,
                            searchable: false,
                            render: function (data) {
                                return formatRupiah(data);
                            }
                        },
                        {
                            data: 'status',
                            name: 'status',
                            render: function (data) {
                                var badgeClass = 'label-default';
                                if (data === 'DIAMBIL') badgeClass = 'label-success';
                                else if (data === 'LUNAS') badgeClass = 'label-info';
                                else if (data === 'PROSES') badgeClass = 'label-warning';
                                else if (data === 'SELESAI') badgeClass = 'bg-purple';
                                else if (data === 'MASUK') badgeClass = 'bg-navy';
                                return '<span class="label ' + badgeClass + '">' + (data || '-') + '</span>';
                            }
                        },
                        { data: 'action', name: 'action', orderable: false, searchable: false },
                    ],
                    columnDefs: [
                        {
                            targets: 0,
                            render: function (data, type, row, meta) {
                                return meta.row + 1 + meta.settings._iDisplayStart;
                            },
                            orderable: false,
                            searchable: false,
                            className: 'text-center',
                        }
                    ],
                    order: [[1, 'desc']],
                    pageLength: 25,
                });

                $('#form-filter').on('submit', function (e) {
                    e.preventDefault();
                    table.ajax.reload();
                });

                $('#status, #site_id').on('change', function () {
                    table.ajax.reload();
                });
            }
        }

        // Wait for all deferred scripts to load
        $(document).ready(function() {
            // Check if daterangepicker is available (loaded via defer)
            var checkAndInit = function() {
                if (typeof $.fn.daterangepicker === 'function' && typeof $.fn.DataTable === 'function') {
                    initPage();
                } else {
                    setTimeout(checkAndInit, 100);
                }
            };
            checkAndInit();
        });

        function getFilterParams() {
            return 'status=' + encodeURIComponent($('#status').val()) +
                '&site_id=' + encodeURIComponent($('#site_id').val()) +
                '&start_date=' + encodeURIComponent($('#start_date').val()) +
                '&end_date=' + encodeURIComponent($('#end_date').val());
        }

        function exportExcel() {
            window.open('{{ route("laporan.pengambilan-export-excel") }}?' + getFilterParams(), '_blank');
        }

        function exportCsv() {
            window.open('{{ route("laporan.pengambilan-export-csv") }}?' + getFilterParams(), '_blank');
        }
    </script>
@endsection
