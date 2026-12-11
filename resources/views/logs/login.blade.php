@extends('layouts.AdminLTE.index')

@section('icon_page', 'sign-in')

@section('title', 'Login Log')

@section('menu_pagina')

    <li role="presentation">
        <a href="#" class="link_menu_page">
            <i class="fa fa-sign-in"></i> Login Log
        </a>
    </li>

@endsection

@section('content')

    <div class="box box-primary">
        <div class="box-body">
            <form method="GET" action="{{ route('login.logs') }}" class="form-inline mb-3">
                <div class="form-group" style="margin-right: 10px;">
                    <input type="text" name="search" class="form-control input-sm" placeholder="Cari email / nama / IP" value="{{ request('search') }}">
                </div>
                <div class="form-group" style="margin-right: 10px;">
                    <select name="status" class="form-control input-sm">
                        <option value="">Semua Status</option>
                        <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Success</option>
                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa fa-search"></i> Filter
                </button>
                <a href="{{ route('login.logs') }}" class="btn btn-default btn-sm">
                    <i class="fa fa-refresh"></i> Reset
                </a>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mt-3" id="table-login-log">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th style="width: 170px;">Waktu</th>
                            <th>User</th>
                            <th>Email</th>
                            <th style="width: 100px;">Status</th>
                            <th style="width: 130px;">IP Address</th>
                            <th>User Agent</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>{{ $logs->firstItem() + $loop->index }}</td>
                                <td>{{ $log->created_at ? $log->created_at->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') : 'N/A' }}</td>
                                <td>{{ $log->user ? $log->user->name : '-' }}</td>
                                <td>{{ $log->email }}</td>
                                <td class="text-center">
                                    <span class="btn btn-xs {{ $log->status === 'success' ? 'btn-success' : 'btn-danger' }}">
                                        {{ ucfirst($log->status) }}
                                    </span>
                                </td>
                                <td>{{ $log->ip_address }}</td>
                                <td style="max-width: 300px; font-size: 11px;">{{ $log->user_agent }}</td>
                                <td>{{ $log->reason ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="text-center">
                {{ $logs->links() }}
            </div>
        </div>
    </div>

@endsection

@include('layouts.AdminLTE._includes._data_tables')

@section('scripts')
    <script src="{{ asset('plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            $('#table-login-log').DataTable({
                paging: false,
                info: false,
                order: [[1, 'desc']],
            });
        });
    </script>
@endsection
