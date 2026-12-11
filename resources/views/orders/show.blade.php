@php
    $userAgent = request()->header('User-Agent');
@endphp
@extends('layouts.AdminLTE.index')

@section('icon_page', 'shopping-basket')

@section('title', 'Reparasi')

@section('menu_pagina')

    <li role="presentation">
        <a href="{{ route('orders.create') }}" class="link_menu_page">
            <i class="fa fa-plus"></i> Tambah Reparasi
        </a>
    </li>

@endsection


{{-- @section('content') --}}

{{--    <div class="col-md-6 col-md-offset-3"> --}}

{{--        <div class="box box-primary"> --}}
{{--            <div class="box-header with-border"> --}}
{{--                <h3 class="box-title">Detail Order</h3> --}}
{{--            </div> --}}

{{--            <div class="box-body"> --}}
{{--                <strong><i class="fa fa-book margin-r-5"></i> Name</strong> --}}
{{--                <p>{{ $order->name }}</p> --}}
{{--                <hr> --}}
{{--                <strong><i class="fa fa-user-circle-o margin-r-5"></i> Customer Name</strong> --}}
{{--                <p>{{ $order->customer->name }}</p> --}}
{{--                <hr> --}}
{{--                <strong><i class="fa fa-file-text-o margin-r-5"></i> Status</strong> --}}
{{--                <p>{{ $statuses[$order->status] }}</p> --}}
{{--                <hr> --}}
{{--                <strong><i class="fa fa-calendar-o margin-r-5"></i> Status</strong> --}}
{{--                <p>{{ $order->due_date }}</p> --}}
{{--                <hr> --}}
{{--                <img src="{{ $order }}" alt=""> --}}
{{--            </div> --}}

{{--            <div class="box-footer with-border"> --}}
{{--                <a href="{{ route('orders.index') }}" class="btn btn-default pull-left" style="margin-right: 10px;">Back to Orders</a> --}}
{{--                <a href="{{ route('orders.edit', $order->id) }}" class="btn btn-warning pull-left" style="margin-right: 10px;">Edit Order</a> --}}
{{--                <form onsubmit="return confirm('Apakah Anda benar-benar ingin MENGHAPUS?');" action="{{ route('orders.destroy', $order->id) }}" method="post" style="display: inline-block"> --}}
{{--                    @csrf --}}
{{--                    @method('DELETE') --}}
{{--                    <button type="submit" class="btn btn-danger pull-left" style="margin-right: 10px;">Delete Order</button> --}}
{{--                </form> --}}
{{--            </div> --}}

{{--        </div> --}}

{{--    </div> --}}

{{-- @endsection --}}

@section('layout_css')
    <link href="{{ asset('plugins/jquery-image-viewer/dist/jquery.magnify.css') }}" rel="stylesheet">
    <style>
        #cameraContainer,
        #photoContainer {
            display: none;
        }

        #video {
            width: 100%;
            height: auto;
        }

        #canvas {
            display: none;
        }
    </style>
@endsection

@section('content')

    <div class="row">
        <div class="col-md-12" id="alert-container"></div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label for="customer">Pelanggan: <small class="text-danger">*</small></label>
                        <select class="form-control" id="customer" name="customer" required></select>
                    </div>
                </div>
                <div class="col-md-4">
                    <!-- Trigger the modal with a button -->
                    <button type="button" class="btn btn-info" id="btn-add-customer" data-toggle="modal"
                        data-target="#modal-add-customer" style="margin: 25px auto;border-left: 1px solid #ccc;">Tambah
                        Pelanggan</button>
                    <!-- Modal -->
                    <div id="modal-add-customer" class="modal fade" role="dialog" data-keyboard="false"
                        data-backdrop="static">
                        <div class="modal-dialog modal-md">
                            <!-- Modal content-->
                            <form id="add-customer-form" action="{{ route('customers.store') }}" method="post"
                                onsubmit="saveCustomer(event)" autocomplete="off">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        <h4 class="modal-title">Tambah Pelanggan</h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="form-group">
                                            <label for="name">Name: <small class="text-danger">*</small></label>
                                            <input type="text" class="form-control" id="name" name="name"
                                                required>
                                        </div>
                                        <div class="form-group">
                                            <label for="phone">Phone: <small class="text-danger">*</small></label>
                                            <input type="text" class="form-control" id="phone" name="phone"
                                                required>
                                        </div>
                                        <div class="form-group">
                                            <label for="address">Address:</label>
                                            <textarea class="form-control" id="address" name="address"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="reset" class="btn btn-danger pull-left"
                                            onclick="document.getElementById('add-customer-form').reset();document.querySelector('#add-customer-form #name').focus()">Reset</button>
                                        <button type="button" class="btn btn-default" data-dismiss="modal"
                                            onclick="document.getElementById('add-customer-form').reset();document.querySelector('#add-customer-form #name').focus()"
                                            style="margin-right: 15px;">Batalkan</button>
                                        <button type="submit" class="btn btn-primary">Simpan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label for="site_id">Cabang: <small class="text-danger">*</small></label>
                <select class="form-control" id="site_id" name="site_id" required>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" {{ $order->site_id === $site->id ? 'selected' : '' }}>
                            {{ $site->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Detail Customer -->
        <div class="col-md-6">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Detail Pelanggan</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="box-body" id="detail-user">
                    <p class="text-muted well well-sm no-shadow margin-b-10">
                        <strong>Nama:</strong> {{ $order->customer->name ?? '-' }}
                        <br>
                        <strong>Alamat:</strong> {{ $order->customer->address ?? '-' }}
                        <br>
                        <strong>Telepon:</strong> {{ $order->customer->phone_number ?? '-' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Status Customer -->
        <div class="col-md-6">
            <div class="box box-danger">
                <div class="box-header with-border">
                    <h3 class="box-title">Status</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse"><i
                                class="fa fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="box-body" id="status-customer">
                    <p class="text-center margin-b-10"><b id="status">{{ $order->status }}</b></p>
                    <p class="text-center margin-b-2"><b>No: </b> <span
                            id="oleh">{{ $order->number_ticket ?? '-' }}</span></p>
                    <p class="text-center margin-b-2"><b>Oleh: </b> <span
                            id="oleh">{{ $order->picked_by ?? '-' }}</span></p>
                    <p class="text-center margin-b-2"><b>Pada: </b> <span
                            id="pada">{{ $order->picked_at ?? '-' }}</span></p>
                    <p class="text-center margin-b-2"><b>Tanggal Transaksi: </b> <span
                            id="oleh">{{ $order->created_at ?? '-' }}</span></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12" id="items">
            <div class="box">
                <div class="box-header">
                    <h3 class="box-title">Barang:</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse"><i
                                class="fa fa-minus"></i>
                        </button>
                    </div>
                </div>

                <div class="box-body">
                    <div class="table-responsive no-padding">
                        <table class="table table-hover table-bordered" style="border: 1px solid #ddd !important;"
                            id="table-items">
                            <thead class="bg-navy">
                                <tr>
                                    <th class="text-center">Urutan</th>
                                    <th class="text-center">Kode Bon Item</th>
                                    <th class="text-center">Jenis</th>
                                    <th class="text-center">Keterangan</th>
                                    <th class="text-center">Foto</th>
                                    <th class="text-center">Biaya</th>
                                    <th class="text-center">Discount</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">State</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->orderItems as $orderItem)
                                    @php
                                        $itemSequence = \App\Models\OrderItem::sequenceLabel($loop->iteration);
                                        $itemImportCode = $order->itemImportCode($loop->iteration);
                                        $infoDiscount =
                                            (int) $orderItem->discount > 100
                                                ? (int) $orderItem->discount
                                                : (int) $orderItem->bruto * ((int) $orderItem->discount / 100);
                                        $stateLabels = [
                                            'masuk' => 'Masuk',
                                            'proses' => 'Proses',
                                            'selesai' => 'Selesai',
                                            'gudang A' => 'Gudang A',
                                            'gudang B' => 'Gudang B',
                                            'gudang C' => 'Gudang C',
                                            'cancel' => 'Cancel',
                                        ];
                                        $stateClasses = [
                                            'masuk' => 'label-info',
                                            'proses' => 'label-warning',
                                            'selesai' => 'label-success',
                                            'gudang A' => 'label-primary',
                                            'gudang B' => 'label-primary',
                                            'gudang C' => 'label-primary',
                                            'cancel' => 'label-danger',
                                        ];
                                        $stateButtonClasses = [
                                            'masuk' => 'btn-info',
                                            'proses' => 'btn-warning',
                                            'selesai' => 'btn-success',
                                            'gudang A' => 'btn-primary',
                                            'gudang B' => 'btn-primary',
                                            'gudang C' => 'btn-primary',
                                            'cancel' => 'btn-danger',
                                        ];
                                        $itemState = $orderItem->state;
                                    @endphp
                                    <tr>
                                        <th class="text-center">{{ $itemSequence }}</th>
                                        <td class="text-center"><strong>{{ $itemImportCode }}</strong></td>
                                        <td class="text-center">{{ $products->find($orderItem->product_id)->name }}</td>
                                        <td class="text-center">{{ $orderItem->note }}</td>
                                        <td class="text-center">
                                            <!--
                                                        <img src="${imageSource}" alt="Foto Barang" class="img-thumbnail" style="height:50px">
                                                        -->
                                            <span class="btn btn-info btn-xs" style="margin-right: 15px;"
                                                data-toggle="modal" data-target="#modal-show-image-item"
                                                onclick="showImageAsTable({{ $loop->iteration - 1 }})">
                                                <i class="fa fa-image margin-r-5"></i>
                                                <span>Tampilkan Foto</span>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <b>{{ number_format($orderItem->bruto, null, ',', '.') }}</b>
                                        </td>
                                        <td class="text-center">
                                            <b>{{ number_format($orderItem->discount, null, ',', '.') }}{{ $orderItem->discount > 100 ? '' : '%' }}
                                                {{ $orderItem->discount > 100 ? '' : '(' . number_format($orderItem->bruto * ((int) $orderItem->discount / 100), null, ',', '.') . ')' }}</b>
                                        </td>
                                        <td class="text-center">
                                            <b>{{ number_format($orderItem->bruto - $infoDiscount, null, ',', '.') }}</b>
                                        </td>
                                        <td class="text-center">
                                            <span class="label {{ $stateClasses[$itemState] ?? 'label-default' }} item-state-label"
                                                id="item-state-{{ $loop->iteration - 1 }}">
                                                {{ $stateLabels[$itemState] ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-warning btn-xs margin-r-5 btn-edit"
                                                data-toggle="modal" data-target="#modal-edit-item"
                                                onclick="showEditItemForm({{ $loop->iteration - 1 }})">Edit</button>
                                            <button type="button"
                                                class="btn {{ $stateButtonClasses[$itemState] ?? 'btn-default' }} btn-xs item-state-button"
                                                id="item-state-button-{{ $loop->iteration - 1 }}"
                                                onclick="toggleItemState({{ $loop->iteration - 1 }})">
                                                State
                                            </button>
                                            <a href="{{ route('orders.items.print-task', $orderItem->id) }}"
                                                target="_blank" class="btn bg-navy btn-xs margin-r-5">
                                                <i class="fa fa-print"></i> Print Tugas
                                            </a>
                                            {{-- <button type="button" class="btn btn-danger btn-xs margin-r-5 btn-remove" onclick="removeItem(event, this, {{ $loop->iteration - 1 }})">Remove</button> --}}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Modal Edit Item -->
                    <div class="modal fade" id="modal-edit-item" role="dialog" data-keyboard="false"
                        data-backdrop="static">
                        <div class="modal-dialog">
                            <!-- Modal content-->
                            <form id="edit-item-form" action="" method="get" onsubmit="editItem(event)"
                                enctype="multipart/form-data" autocomplete="off">
                                <input type="hidden" name="item_element" id="item_element" value="">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        <h4 class="modal-title">Edit Barang</h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="form-group" style="display:none;">
                                            <label for="type_edit">Jenis Produk: <small
                                                    class="text-danger">*</small></label>
                                            <select id="type_edit" class="form-control" name="type_edit" required>
                                                @foreach ($products as $product)
                                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="keterangan_edit">Keterangan: <small
                                                    class="text-danger">*</small></label>
                                            <textarea class="form-control" id="keterangan_edit" name="keterangan_edit"></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label for="biaya_edit">Biaya: <small class="text-danger">*</small></label>
                                            <input type="text" class="form-control" id="biaya_edit"
                                                name="biaya_edit">
                                        </div>
                                        <div class="form-group">
                                            <label for="discount_item_edit">Discount:</label>
                                            <input type="text" class="form-control" id="discount_item_edit"
                                                name="discount_item_edit">
                                        </div>
                                        <div class="form-group" style="display: none;">
                                            <label for="total_after_discount_edit">Discount Amount: </label>
                                            <span id="total_after_discount_edit"></span>
                                        </div>
                                        <div class="form-group">
                                            <label for="total_item_edit">Total: <small
                                                    class="text-danger">*</small></label>
                                            <input readonly type="text" class="form-control" id="total_item_edit"
                                                name="total_item_edit">
                                        </div>
                                        <div>
                                            <label for="teknisi1">Teknisi 1</label>
                                            <select id="teknisi1_edit" class="form-control" name="type">
                                                <option value="">-- Pilih Teknisi --</option>
                                                @foreach ($users_teknisi as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="teknisi2">Teknisi 2</label>
                                            <select id="teknisi2_edit" class="form-control" name="type">
                                                <option value="">-- Pilih Teknisi --</option>
                                                @foreach ($users_teknisi as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="teknisi3">Teknisi 3</label>
                                            <select id="teknisi3_edit" class="form-control" name="type">
                                                <option value="">-- Pilih Teknisi --</option>
                                                @foreach ($users_teknisi as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="qc">QC</label>
                                            <select id="qc_edit" class="form-control" name="type">
                                                <option value="">-- Pilih QC --</option>
                                                @foreach ($users_qc as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="state_edit">Status</label>
                                            <select id="state_edit" class="form-control" name="state">
                                                <option value="">-- Kosong --</option>
                                                <option value="masuk">Masuk</option>
                                                <option value="proses">Proses</option>
                                                <option value="selesai">Selesai</option>
                                                <option value="gudang A">Gudang A</option>
                                                <option value="gudang B">Gudang B</option>
                                                <option value="gudang C">Gudang C</option>
                                                <option value="cancel">Cancel</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="gambar_edit">Foto: <small class="text-danger">*</small></label>
                                            <input type="file" class="form-control-file" id="gambar_edit"
                                                name="gambar_edit" accept=".jpg,.jpeg,.png" capture="environment"
                                                multiple onchange="handleEditImageUpload(this)">
                                        </div>
                                        <!-- <p>OR</p> -->
                                        <div class="webcam-container"></div>
                                        <hr>
                                        <table role="presentation"
                                            class="table table-striped table-bordered table-hover list-image">
                                            <thead>
                                                <tr>
                                                    <th class="text-center" width="300">#</th>
                                                    <th class="text-center" width="300">Foto</th>
                                                </tr>
                                            </thead>
                                            <tbody class="content-image"></tbody>
                                        </table>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default margin-r-5"
                                            data-dismiss="modal">Batalkan</button>
                                        <button type="submit" class="btn btn-warning">Simpan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Modal Show Image Item -->
                    <div class="modal fade" id="modal-show-image-item" role="dialog" data-keyboard="false"
                        data-backdrop="static">
                        <div class="modal-dialog">
                            <!-- Modal content-->
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    <h4 class="modal-title">Item Foto</h4>
                                </div>
                                <div class="modal-body">
                                    <table role="presentation"
                                        class="table table-striped table-bordered table-hover list-image">
                                        <thead>
                                            <tr>
                                                <th class="text-center" width="300">#</th>
                                                <th class="text-center" width="300">Foto</th>
                                                <th class="text-center" width="300">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="content-image"></tbody>
                                    </table>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default margin-r-5"
                                        data-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12" style="margin-bottom: 15px;">
            <button type="button" class="btn btn-success" id="btn-add-item" style="margin-right: 15px;display: none;"
                data-toggle="modal" data-target="#modal-add-item">
                <i class="glyphicon glyphicon-plus"></i>
                <span>Add item</span>
            </button>
            <!-- Modal Add Item -->
            <div class="modal fade" id="modal-add-item" role="dialog" data-keyboard="false" data-backdrop="static">
                <div class="modal-dialog">
                    <!-- Modal content-->
                    <form id="add-item-form" action="" method="get" onsubmit="saveItem(event)"
                        enctype="multipart/form-data" autocomplete="off">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                <h4 class="modal-title">Add Item</h4>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="type">Jenis Produk: <small class="text-danger">*</small></label>
                                    <select id="type" class="form-control" name="type" required>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="keterangan">Keterangan: <small class="text-danger">*</small></label>
                                    <textarea class="form-control" id="keterangan" name="keterangan" required></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="biaya">Biaya: <small class="text-danger">*</small></label>
                                    <input type="text" class="form-control" id="biaya" name="biaya" required>
                                </div>
                                <div class="form-group">
                                    <label for="gambar">Foto: <small class="text-danger">*</small></label>
                                    <input type="file" class="form-control-file" id="gambar" name="gambar"
                                        accept=".jpg, .jpeg, .png" capture="environment" multiple
                                        onchange="handleImageUpload(this)" required>
                                </div>
                                <hr>
                                <table role="presentation"
                                    class="table table-striped table-bordered table-hover list-image">
                                    <thead>
                                        <tr>
                                            <th class="text-center" width="300">#</th>
                                            <th class="text-center" width="300">Image</th>
                                        </tr>
                                    </thead>
                                    <tbody id="list-image"></tbody>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default margin-r-5"
                                    data-dismiss="modal">Tutup</button>
                                <button type="submit" class="btn btn-success">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 total-items">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">Estimasi</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Order">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="form-group" style="display:none;">
                        <label>Estimasi Selesai Reparasi:</label>
                        <div class="input-group date">
                            <div class="input-group-addon">
                                <i class="fa fa-calendar"></i>
                            </div>
                            <input type="text" class="form-control pull-right" id="estimate_service_done"
                                value="{{ $order->estimate_service_done }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Estimasi Pengambilan Barang:</label>
                        <div class="input-group date">
                            <div class="input-group-addon">
                                <i class="fa fa-calendar"></i>
                            </div>
                            <input type="text" class="form-control pull-right" id="estimate_take_item">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12 total-items">
            <div class="box box-info">
                <div class="box-header">
                    <h3 class="box-title">Catatan</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Order">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        {{-- <label for="note">Keterangan:</label> --}}
                        <textarea name="note" id="note" class="form-control">{{ $order->note }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-12 total-items">
            <div class="box box-danger">
                <div class="box-header">
                    <h3 class="box-title">Complain</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Order">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <textarea name="complain" id="complain" class="form-control">{{ $order->complain }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-12 total-items">
            <div class="box box-warning">
                <div class="box-header">
                    <h3 class="box-title">Delivery</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse">
                            <i class="fa fa-minus"></i>
                        </button>
                    </div>
                </div>

                <div class="box-body">

                    <!-- Checkbox / Radio -->
                    <div class="form-group">
                        <label>
                            <input type="checkbox"
                                id="is_delivery"
                                name="is_delivery"
                                value="1"
                                {{ $order->is_delivery ? 'checked' : '' }}>
                            Delivery
                        </label>
                    </div>

                    <!-- Field yang di-hide -->
                    <div id="delivery-fields"
                        style="{{ $order->is_delivery ? '' : 'display:none;' }}">

                        <div class="form-group">
                            <label>Address</label>
                            <input type="text"
                                name="address_order"
                                id="address_order"
                                class="form-control"
                                value="{{ $order->address }}">
                        </div>

                        <div class="form-group">
                            <label>Link Google Maps</label>
                            <input type="text"
                                name="link_map_address"
                                id="link_map_address"
                                class="form-control"
                                value="{{ $order->link_map_address }}">
                        </div>

                        <div class="form-group">
                            <label>Driver</label>
                            <select name="driver_id" id="driver_id" class="form-control">
                                <option value="">-- Pilih Driver --</option>

                                @foreach($users_driver as $user)
                                    <option value="{{ $user->id }}"
                                        {{ $order->driver_id == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                </div>
            </div>
        </div>


        @if ($order->uang_muka != 0)
            <div class="col-md-12 total-items">
                <div class="box box-info">
                    <div class="box-header">
                        <h3 class="box-title">Pembayaran pertama</h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                                title="" data-original-title="Collapse Form Order">
                                <i class="fa fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            @if ($payment1)
                                <input type="hidden" name="first_payment_id" id="first_payment_id" value="{{ optional($payment1)->id }}">
                            @endif

                            <label for="payment_method">Metode Pembayaran: <small class="text-danger">*</small></label>
                            <select class="form-control" id="payment_method_first" name="payment_method_first">
                                @foreach ($payment_methods as $payment_method)
                                    <option value="{{ $payment_method->id }}"
                                        @if ($payment1 && $payment_method->id == $payment1->payment_method_id)
                                            selected
                                        @endif>
                                        {{ $payment_method->name }}
                                    </option>
                                @endforeach
                            </select>
                            
                            <label for="payment_merchant">Penyedia Pembayaran: <small class="text-danger"></small></label>
                            <select class="form-control" id="payment_merchant_first" name="payment_merchant_first">
                                <option value="">Tidak ada penyedia / pilih opsional</option>
                                @foreach ($payment_merchants->where('payment_method_id', optional($payment1)->payment_method_id) as $payment_merchant)
                                    <option value="{{ $payment_merchant->id }}"
                                        {{ $payment_merchant->id == optional($payment1)->payment_merchant_id ? 'selected' : '' }}>
                                        {{ $payment_merchant->name }}
                                    </option>
                                @endforeach
                            </select>
                            <label for="Nominal">Nominal: <small class="text-danger"></small></label>
                                <input type="text"  @cannot('root-dev') readonly @endcannot id="nominal1" value="{{ number_format(optional($payment1)->value, null, ',', '.') }}" name="nominal1" class="form-control">
                            <p></p>
                        </div>
                    </div>
                </div>
            </div>
            @if($splitPayment)
            <div class="col-md-12 total-items">
                <div class="box box-info">
                    <div class="box-header">
                        <h3 class="box-title">Pembayaran pertama (split)</h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                                title="" data-original-title="Collapse Form Order">
                                <i class="fa fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            @if ($splitPayment)
                                <input type="hidden" name="first_split_payment_id" id="first_split_payment_id" value="{{ $splitPayment->id }}">
                            @endif

                            <label for="payment_method">Metode Pembayaran: <small class="text-danger">*</small></label>
                            <select class="form-control" id="split_payment_method_first" name="split_payment_method_first">
                                @foreach ($payment_methods as $payment_method)
                                    <option value="{{ $payment_method->id }}"
                                        @if ($splitPayment && $payment_method->id == $splitPayment->payment_method_id)
                                            selected
                                        @endif>
                                        {{ $payment_method->name }}
                                    </option>
                                @endforeach
                            </select>

                            <label for="payment_merchant">Penyedia Pembayaran: <small class="text-danger"></small></label>
                            <select class="form-control" id="split_payment_merchant_first" name="split_payment_merchant_first">
                                <option value="">Tidak ada penyedia / pilih opsional</option>
                                @foreach ($payment_merchants->where('payment_method_id', optional($splitPayment)->payment_method_id) as $payment_merchant)
                                    <option value="{{ $payment_merchant->id }}"
                                        {{ $payment_merchant->id == optional($splitPayment)->payment_merchant_id ? 'selected' : '' }}>
                                        {{ $payment_merchant->name }}
                                    </option>
                                @endforeach
                            </select>

                            <label for="Nominal">Nominal: <small class="text-danger"></small></label>
                                    <input type="text"  @cannot('root-dev') readonly @endcannot id="nominal2" value="{{ number_format($splitPayment->value, null, ',', '.') }}" name="nominal2" class="form-control" style="display: inline">
                            <p></p>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        @endif

        @if (in_array($order->status, ['DIAMBIL', 'LUNAS']) && $second_payment)
        <div class="col-md-12 total-items">
            <div class="box box-info">
                <div class="box-header">
                    <h3 class="box-title">Pembayaran kedua</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Order">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <input type="hidden" name="second_payment_id" id="second_payment_id" value="{{ optional($second_payment)->id }}">
                        <label for="payment_method">Metode Pembayaran: <small
                                class="text-danger">*</small></label>
                        <select class="form-control" id="payment_method_second" name="payment_method_second">
                            @foreach ($payment_methods as $payment_method)
                                <option value="{{ $payment_method->id }}"
                                {{ $payment_method->id == optional($second_payment)->payment_method_id ? 'selected' : '' }}>
                                {{ $payment_method->name }}
                                </option>
                            @endforeach
                        </select>

                        <label for="payment_merchant">Penyedia Pembayaran: <small
                                class="text-danger"></small></label>
                        <select class="form-control" id="payment_merchant_second" name="payment_merchant_second">
                            <option value="">Tidak ada penyedia / pilih opsional</option>
                            @foreach ($payment_merchants->where('payment_method_id', optional($second_payment)->payment_method_id) as $payment_merchant)
                                <option value="{{ $payment_merchant->id }}"
                                {{ $payment_merchant->id == optional($second_payment)->payment_merchant_id ? 'selected' : '' }}>
                                {{ $payment_merchant->name }}
                                </option>
                            @endforeach
                        </select>

                        <label for="Nominal">Nominal: <small class="text-danger"></small></label>
                        <input type="text" @cannot('root-dev') readonly @endcannot id="nominal_second" value="{{ number_format($second_payment->value, null, ',', '.') }}" name="nominal_second" class="form-control">
                        <p></p>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @php
            $adjustmentPayments = $payments->whereIn('payment_type', [3, 4]);
            $adjustmentCount = $adjustmentPayments->count();
        @endphp
        @foreach ($adjustmentPayments as $adjPayment)
        <div class="col-md-12 total-items">
            <div class="box {{ $adjPayment->payment_type == 3 ? 'box-success' : 'box-danger' }}">
                <div class="box-header">
                    <h3 class="box-title">{{ $adjPayment->payment_type == 3 ? 'Adjustment In (Biaya Tambah)' : 'Adjustment Out (Pengurangan Harga)' }}</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Adjustment">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="form-group">
                        <input type="hidden" name="adjustment_payment_ids[]" value="{{ $adjPayment->id }}">

                        <label>Tipe Adjustment: <small class="text-danger">*</small></label>
                        <select class="form-control adjustment-type-select" name="adjustment_types[]" data-payment-id="{{ $adjPayment->id }}">
                            <option value="in" {{ $adjPayment->payment_type == 3 ? 'selected' : '' }}>Biaya Tambah (+)</option>
                            <option value="out" {{ $adjPayment->payment_type == 4 ? 'selected' : '' }}>Pengurangan Harga (-)</option>
                        </select>

                        <label>Metode Pembayaran: <small class="text-danger">*</small></label>
                        <select class="form-control adjustment-method-select" name="adjustment_methods[]" data-payment-id="{{ $adjPayment->id }}">
                            @foreach ($payment_methods as $payment_method)
                                <option value="{{ $payment_method->id }}"
                                    {{ $payment_method->id == $adjPayment->payment_method_id ? 'selected' : '' }}>
                                    {{ $payment_method->name }}
                                </option>
                            @endforeach
                        </select>

                        <label>Penyedia Pembayaran: <small class="text-danger"></small></label>
                        <select class="form-control adjustment-merchant-select" name="adjustment_merchants[]" data-payment-id="{{ $adjPayment->id }}">
                            <option value="">Tidak ada penyedia / pilih opsional</option>
                            @foreach ($payment_merchants->where('payment_method_id', $adjPayment->payment_method_id) as $payment_merchant)
                                <option value="{{ $payment_merchant->id }}"
                                    {{ $payment_merchant->id == $adjPayment->payment_merchant_id ? 'selected' : '' }}>
                                    {{ $payment_merchant->name }}
                                </option>
                            @endforeach
                        </select>

                        <label>Nominal: <small class="text-danger">*</small></label>
                        <input type="text" class="form-control adjustment-amount-input"
                            name="adjustment_amounts[]"
                            value="{{ number_format($adjPayment->value, null, ',', '.') }}"
                            onkeyup="formatRupiah(this)"
                            data-payment-id="{{ $adjPayment->id }}">
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        @if($adjustmentCount == 0 && $order->status != 'DIAMBIL')
        <div class="col-md-12 total-items">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">Tambahan (Adjustment Sementara)</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Tambahan">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tipe Adjustment</label>
                                <select class="form-control" id="temp_adjustment_type">
                                    <option value="in" {{ $order->temp_adjustment >= 0 ? 'selected' : '' }}>Biaya Tambah (+)</option>
                                    <option value="out" {{ $order->temp_adjustment < 0 ? 'selected' : '' }}>Pengurangan Harga (-)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nominal</label>
                                <input type="text" class="form-control" id="temp_adjustment_amount"
                                    value="{{ $order->temp_adjustment != 0 ? number_format(abs($order->temp_adjustment), null, ',', '.') : '' }}"
                                    placeholder="0"
                                    oninput="formatRupiah(this)">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <input type="text" class="form-control" id="temp_adjustment_remarks"
                                    value="{{ $order->remarks_adjustment ?? '' }}"
                                    placeholder="Alasan adjustment (opsional)">
                            </div>
                        </div>
                    </div>
                    <small class="text-muted">
                        <i class="fa fa-info-circle"></i> Akan otomatis tersimpan saat klik tombol Simpan / Ambil. Setelah adjustment dibayar sebagai payment, blok ini hanya menampilkan keterangan.
                    </small>
                </div>
            </div>
        </div>
        @elseif($adjustmentCount > 0 && !empty($order->remarks_adjustment))
        <div class="col-md-12 total-items">
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title">Tambahan</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Tambahan">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <p class="margin-b-0"><b>Keterangan: </b>{{ $order->remarks_adjustment }}</p>
                </div>
            </div>
        </div>
        @endif

        <div class="col-md-12 total-items">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Nilai</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip"
                            title="" data-original-title="Collapse Form Order">
                            <i class="fa fa-minus"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <form id="fileupload" action="{{ route('orders.store') }}" method="post"
                        enctype="multipart/form-data" autocomplete="off">
                        <input type="hidden" name="customer_id" id="customer_id" value="{{ $order->customer->id }}">
                        {{ csrf_field() }}
                        <p class="margin-b-2"><b>Sub total: </b><span id="sub_total"></span></p>
                        <p class="margin-b-2"><b>Discount: </b><input type="text" readonly id="discount"
                                name="discount"
                                value="{{ $order->discount == 0 ? '' : number_format($order->discount, null, ',', '.') }}"
                                class="form-control" style="display: inline"></p>
                        <p class="margin-b-2"><i>INCLUDED PPN: </i><span id="tax">{{ $config->vat }}%</span></p>
                        <p class="margin-b-2"><b>Total: </b><span
                                id="pembayaran">{{ $order->status == 'DIAMBIL' ? number_format($order->sisa_pembayaran, null, ',', '.') : null }}</span>
                        </p>
                        <p class="margin-b-2"><b>Kekurangan: </b><span
                                id="kekurangan">{{ number_format($order->sisa_pembayaran, null, ',', '.') }}</span></p>
                        @php
                            $adjIn = $payments->where('payment_type', \App\Models\Payment::TYPE_ADJUSTMENT_IN)->sum('value');
                            $adjOut = $payments->where('payment_type', \App\Models\Payment::TYPE_ADJUSTMENT_OUT)->sum('value');
                            $adjTotal = $adjIn - $adjOut;
                            $dpWithAdj = $order->uang_muka + $adjTotal;
                        @endphp
                        @if($adjIn > 0 || $adjOut > 0)
                        <p class="margin-b-2"><b>Adjustment: </b><span
                                id="adjustment-summary" style="color: {{ $adjTotal >= 0 ? '#00a65a' : '#dd4b39' }};">{{ $adjTotal >= 0 ? '+' : '-' }}{{ number_format(abs($adjTotal), null, ',', '.') }}</span></p>
                        @endif
                        <p class="margin-b-2"><b>Pembayaran diterima: </b><span
                                id="dp">{{ number_format($dpWithAdj, null, ',', '.') }}</span></p>
                        <input type="hidden" id="dp-base" value="{{ $order->uang_muka }}">
                        @php
                            $grandTotal = ($order->status == 'DIAMBIL' ? $order->sisa_pembayaran : ($order->total - $order->discount)) + $adjTotal;
                        @endphp
                        <p class="margin-b-2"><b>Grand Total: </b><span
                                id="grand-total" style="color: #3c8dbc;">{{ number_format($grandTotal, null, ',', '.') }}</span></p>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if (strpos($userAgent, 'Android') !== false || strpos($userAgent, 'iPad') !== false)
        <div class="row">
            <div class="col-md-12 total-items">
                <!-- Action Buttons Row 1 -->
                <div style="margin-bottom: 8px;">
                    <button type="button" class="btn bg-purple btn-flat" id="btn-pickup" data-toggle="modal"
                        data-target="#modal-pickup-item" style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="fa fa-fw fa-save"></i>
                        <span>Ambil</span>
                    </button>
                    <button type="button" class="btn bg-green btn-flat" id="btn-lunas"
                        {{ $order->status == 'LUNAS' ? 'disabled' : '' }} data-toggle="modal"
                        data-target="#modal-lunas-item" style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="glyphicon glyphicon-ok"></i> Lunas
                    </button>
                    @canany(['root-dev','edit-reparasi'])
                    <button type="button" class="btn bg-olive btn-flat" id="btn-simpan"
                        onclick="pickUpItemForm(event)" style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="glyphicon glyphicon-file"></i>
                        <span>Simpan</span>
                    </button>
                    @endcanany
                    <button type="button" class="btn bg-yellow btn-flat" id="btn-adjustment" data-toggle="modal"
                        data-target="#modal-adjustment" style="margin-right: 4px; margin-bottom: 4px;"
                        {{ $adjustmentCount >= 2 ? 'disabled' : '' }}>
                        <i class="glyphicon glyphicon-pencil"></i> Adjustment
                    </button>
                    <button type="button" class="btn bg-orange btn-flat" id="btn-cancel" onclick="setStatus('cancel')"
                        style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="glyphicon glyphicon-remove"></i> Cancel
                    </button>
                    <button type="button" class="btn bg-maroon btn-flat" id="btn-failed" onclick="setStatus('gagal')"
                        style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="glyphicon glyphicon-ban-circle"></i> Gagal
                    </button>
                    <button type="button" class="btn btn-primary btn-flat" id="btn-ready"
                        {{ $order->status == 'READY' ? 'disabled' : '' }} onclick="setStatus('ready')" style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="glyphicon glyphicon-save-file"></i> Ready
                    </button>
                </div>

                <!-- Action Buttons Row 2 -->
                <div style="margin-bottom: 8px;">
                    <div class="btn-group dropup" role="group" style="margin-right: 4px; margin-bottom: 4px;">
                        <button type="button" class="btn bg-navy btn-flat dropdown-toggle" data-toggle="dropdown"
                            aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-fw fa-print"></i> Print <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('orders.print', $order->id) }}?type=customer" target="_blank">Customer</a></li>
                            <li><a href="{{ route('orders.print', $order->id) }}?type=cashier" target="_blank">Cashier</a></li>
                            <li><a href="{{ route('orders.print', $order->id) }}?type=reparation" target="_blank">Reparation</a></li>
                            <li role="separator" class="divider"></li>
                            <li><a href="{{ route('orders.print-all', $order->id) }}" target="_blank"><i class="fa fa-fw fa-print"></i> Print Semua (3 Halaman)</a></li>
                        </ul>
                    </div>
                    <button type="button" class="btn btn-success btn-flat"
                        data-toggle="modal" data-target="#modal-send-whatsapp-bon" style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="fa fa-whatsapp"></i> Kirim WhatsApp
                    </button>
                    <a href="{{ route('orders.print-tasks', $order->id) }}" target="_blank"
                        class="btn bg-purple btn-flat" style="margin-right: 4px; margin-bottom: 4px;">
                        <i class="fa fa-tags"></i> Print Tugas Semua
                    </a>
                </div>

                <!-- Modal -->
                @php
                    $originalInvoice = $order->bruto - $order->discount;
                    $adjInTotal = $adjustmentPayments->where('payment_type', 3)->sum('value');
                    $adjOutTotal = $adjustmentPayments->where('payment_type', 4)->sum('value');
                    $adjNetTotal = $adjInTotal - $adjOutTotal;
                    if ($adjustmentCount == 0 && $order->temp_adjustment != 0) {
                        $adjNetTotal = $order->temp_adjustment;
                    }
                    $finalInvoice = $originalInvoice + $adjNetTotal;
                    $dpTotal = $payments->whereIn('payment_type', [0, 2])->sum('value');
                    $lunasTotal = $payments->where('payment_type', 1)->sum('value');
                    $totalPaid = $dpTotal + $lunasTotal;
                    $kekurangan = $finalInvoice - $totalPaid;
                @endphp
                <div id="modal-pickup-item" class="modal fade" role="dialog" data-keyboard="false"
                    data-backdrop="static">
                    <div class="modal-dialog modal-md">
                        <!-- Modal content-->
                        <form id="pickup-item-form" action="{{ route('orders.update', $order->id) }}" method="post"
                            onsubmit="pickUpItemForm(event)" autocomplete="off">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    <h4 class="modal-title">Form Ambil Barang</h4>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Original Invoice:</label>
                                        <input type="text" class="form-control" id="pickup-original-invoice"
                                            value="Rp. {{ number_format($originalInvoice, null, ',', '.') }}"
                                            data-value="{{ $originalInvoice }}"
                                            readonly>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Adjustment Type:</label>
                                                <input type="text" class="form-control" id="adjustment_type_display"
                                                    value="{{ $adjNetTotal > 0 ? 'Biaya Tambah (+)' : ($adjNetTotal < 0 ? 'Pengurangan Harga (-)' : '-') }}"
                                                    readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Adjustment Amount:</label>
                                                <input type="text" class="form-control" id="adjustment_amount_display"
                                                    value="{{ $adjNetTotal != 0 ? number_format(abs($adjNetTotal), null, ',', '.') : '0' }}"
                                                    data-value="{{ abs($adjNetTotal) }}"
                                                    readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Final Invoice:</label>
                                        <input type="text" class="form-control text-bold" id="pickup-final-invoice"
                                            value="Rp. {{ number_format($finalInvoice, null, ',', '.') }}"
                                            readonly>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Sudah Dibayar:</label>
                                                <input type="text" class="form-control" id="pickup-total-paid"
                                                    value="Rp. {{ number_format($totalPaid, null, ',', '.') }}"
                                                    data-value="{{ $totalPaid }}"
                                                    readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Kekurangan Pembayaran (yang harus dibayar): <small class="text-danger">*</small></label>
                                                <input type="text" class="form-control text-bold text-red" id="kekurangan-sisa"
                                                    name="kekurangan"
                                                    value="{{ number_format($kekurangan, null, ',', '.') }}"
                                                    readonly required>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="form-group">
                                        <label for="payment_method">Metode Pembayaran: <small
                                                class="text-danger">*</small></label>
                                        <select class="form-control" id="payment_method" name="payment_method" required>
                                            @foreach ($payment_methods as $payment_method)
                                                <option value="{{ $payment_method->id }}">{{ $payment_method->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="payment_merchant">Penyedia Pembayaran: <small
                                                class="text-danger">*</small></label>
                                        <select class="form-control" id="payment_merchant" name="payment_merchant"
                                            required>
                                            @foreach ($payment_merchants as $payment_merchant)
                                                <option value="{{ $payment_merchant->id }}">{{ $payment_merchant->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="diambil">Diambil oleh: <small class="text-danger">*</small></label>
                                        <input type="text" class="form-control" id="diambil" name="diambil"
                                            required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Batalkan</button>
                                    <button type="submit" class="btn bg-purple" id="btn-ambil">Ambil</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Back Button -->
                <div style="margin-top: 8px;">
                    <a href="{{ route('orders.index') }}" class="btn btn-default btn-flat">
                        <i class="fa fa-fw fa-arrow-left"></i> Back to Page Order
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="row">
            <div class="col-md-12 total-items" style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                <button type="button" class="btn bg-purple" id="btn-pickup" data-toggle="modal"
                    data-target="#modal-pickup-item">
                    <i class="fa fa-fw fa-save"></i>
                    <span>Ambil</span>
                </button>
                <button type="button" class="btn bg-green" id="btn-lunas"
                    {{ $order->status == 'LUNAS' ? 'disabled' : '' }}
                    data-toggle="modal" data-target="#modal-lunas-item">
                    <i class="glyphicon glyphicon-ok"></i>
                    <span>Lunas</span>
                </button>
                @canany(['root-dev','edit-reparasi'])
                <button type="button" class="btn bg-olive" id="btn-simpan"
                    onclick="pickUpItemForm(event)">
                    <i class="glyphicon glyphicon-file"></i>
                    <span>Simpan</span>
                </button>
                @endcanany
                <div class="vl"
                    style="border-left: 1px solid black; height: 28px; margin: 0 5px;"></div>

                <button type="button" class="btn bg-yellow" id="btn-adjustment-desktop"
                    data-toggle="modal" data-target="#modal-adjustment"
                    {{ $adjustmentCount >= 2 ? 'disabled' : '' }}>
                    <i class="glyphicon glyphicon-pencil"></i>
                    <span>Adjustment</span>
                </button>
                <button type="button" class="btn bg-orange" id="btn-cancel"
                    onclick="setStatus('cancel')">
                    <i class="glyphicon glyphicon-remove"></i>
                    <span>Cancel</span>
                </button>
                <button type="button" class="btn bg-maroon" id="btn-failed"
                    onclick="setStatus('gagal')">
                    <i class="glyphicon glyphicon-ban-circle"></i>
                    <span>Gagal</span>
                </button>
                <button type="button" class="btn btn-primary" id="btn-ready"
                    {{ $order->status == 'READY' ? 'disabled' : '' }}
                    onclick="setStatus('ready')">
                    <i class="glyphicon glyphicon-save-file"></i>
                    <span>Ready</span>
                </button>
                <div class="btn-group dropup">
                    <button type="button" class="btn bg-navy dropdown-toggle" data-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-fw fa-print"></i> Print <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="{{ route('orders.print', $order->id) }}?type=customer" target="_blank">Customer</a></li>
                        <li><a href="{{ route('orders.print', $order->id) }}?type=cashier" target="_blank">Cashier</a></li>
                        <li><a href="{{ route('orders.print', $order->id) }}?type=reparation" target="_blank">Reparation</a></li>
                        <li role="separator" class="divider"></li>
                        <li><a href="{{ route('orders.print-all', $order->id) }}" target="_blank"><i class="fa fa-fw fa-print"></i> Print Semua (3 Halaman)</a></li>
                    </ul>
                </div>
                <button type="button" class="btn btn-success"
                    data-toggle="modal" data-target="#modal-send-whatsapp-bon">
                    <i class="fa fa-whatsapp"></i>
                    <span>Kirim WhatsApp</span>
                </button>
                <a href="{{ route('orders.print-tasks', $order->id) }}" target="_blank"
                    class="btn bg-purple">
                    <i class="fa fa-tags"></i> Print Tugas Semua
                </a>
                <a href="{{ route('orders.index') }}" class="btn btn-default" style="margin-left: auto;">
                    <i class="fa fa-fw fa-arrow-left"></i> Back to Page Order
                </a>
            </div>
        </div>

        <!-- Modal Pickup Item -->
        @php
            $originalInvoice = $order->bruto - $order->discount;
            $adjInTotal = $adjustmentPayments->where('payment_type', 3)->sum('value');
            $adjOutTotal = $adjustmentPayments->where('payment_type', 4)->sum('value');
            $adjNetTotal = $adjInTotal - $adjOutTotal;
            if ($adjustmentCount == 0 && $order->temp_adjustment != 0) {
                $adjNetTotal = $order->temp_adjustment;
            }
            $finalInvoice = $originalInvoice + $adjNetTotal;
            $dpTotal = $payments->whereIn('payment_type', [0, 2])->sum('value');
            $lunasTotal = $payments->where('payment_type', 1)->sum('value');
            $totalPaid = $dpTotal + $lunasTotal;
            $kekurangan = $finalInvoice - $totalPaid;
        @endphp
        <div id="modal-pickup-item" class="modal fade" role="dialog" data-keyboard="false"
            data-backdrop="static">
                    <div class="modal-dialog modal-md">
                        <!-- Modal content-->
                        <form id="pickup-item-form" action="{{ route('orders.update', $order->id) }}" method="post"
                            onsubmit="pickUpItemForm(event)" autocomplete="off">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    <h4 class="modal-title">Form Ambil Barang</h4>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Original Invoice:</label>
                                        <input type="text" class="form-control" id="pickup-original-invoice"
                                            value="Rp. {{ number_format($originalInvoice, null, ',', '.') }}"
                                            data-value="{{ $originalInvoice }}"
                                            readonly>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Adjustment Type:</label>
                                                <input type="text" class="form-control" id="adjustment_type_display"
                                                    value="{{ $adjNetTotal > 0 ? 'Biaya Tambah (+)' : ($adjNetTotal < 0 ? 'Pengurangan Harga (-)' : '-') }}"
                                                    readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Adjustment Amount:</label>
                                                <input type="text" class="form-control" id="adjustment_amount_display"
                                                    value="{{ $adjNetTotal != 0 ? number_format(abs($adjNetTotal), null, ',', '.') : '0' }}"
                                                    data-value="{{ abs($adjNetTotal) }}"
                                                    readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Final Invoice:</label>
                                        <input type="text" class="form-control text-bold" id="pickup-final-invoice"
                                            value="Rp. {{ number_format($finalInvoice, null, ',', '.') }}"
                                            readonly>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Sudah Dibayar:</label>
                                                <input type="text" class="form-control" id="pickup-total-paid"
                                                    value="Rp. {{ number_format($totalPaid, null, ',', '.') }}"
                                                    data-value="{{ $totalPaid }}"
                                                    readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Kekurangan Pembayaran (yang harus dibayar): <small class="text-danger">*</small></label>
                                                <input type="text" class="form-control text-bold text-red" id="kekurangan-sisa"
                                                    name="kekurangan"
                                                    value="{{ number_format($kekurangan, null, ',', '.') }}"
                                                    readonly required>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="form-group">
                                        <label for="payment_method">Metode Pembayaran: <small
                                                class="text-danger">*</small></label>
                                        <select class="form-control" id="payment_method" name="payment_method" required>
                                            @foreach ($payment_methods as $payment_method)
                                                <option value="{{ $payment_method->id }}">{{ $payment_method->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="payment_merchant">Penyedia Pembayaran: <small
                                                class="text-danger">*</small></label>
                                        <select class="form-control" id="payment_merchant" name="payment_merchant"
                                            required>
                                            @foreach ($payment_merchants as $payment_merchant)
                                                <option value="{{ $payment_merchant->id }}">{{ $payment_merchant->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="diambil">Diambil oleh: <small class="text-danger">*</small></label>
                                        <input type="text" class="form-control" id="diambil" name="diambil"
                                            required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default margin-r-5"
                                        data-dismiss="modal">Batalkan</button>
                                    <button type="submit" class="btn bg-purple" id="btn-ambil">Ambil</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
    @endif

    <div id="modal-send-whatsapp-bon" class="modal fade" role="dialog" data-keyboard="false">        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('orders.send-whatsapp', $order->id) }}">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">
                            <i class="fa fa-whatsapp text-green"></i> Kirim Link Bon via WhatsApp
                        </h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Penerima</label>
                            <input type="text" class="form-control"
                                value="{{ optional($order->customer)->name ?: '-' }} ({{ optional($order->customer)->phone_number ?: 'Nomor belum tersedia' }})"
                                readonly>
                        </div>
                        <div class="form-group {{ $errors->has('whatsapp_sender') ? 'has-error' : '' }}">
                            <label for="whatsapp-sender">Kirim Menggunakan Device</label>
                            <select id="whatsapp-sender" name="whatsapp_sender" class="form-control" required>
                                <option value="">-- Pilih Device WhatsApp --</option>
                                @foreach ($whatsappSenders as $sender)
                                    <option value="{{ $sender['value'] }}" {{ old('whatsapp_sender') === $sender['value'] ? 'selected' : '' }}>
                                        {{ $sender['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($errors->has('whatsapp_sender'))
                                <span class="help-block">{{ $errors->first('whatsapp_sender') }}</span>
                            @elseif ($whatsappSenders->isEmpty())
                                <span class="help-block text-red">Belum ada device Fonnte atau APIWA yang terhubung.</span>
                            @else
                                <span class="help-block">Device ditampilkan sebagai Nama Device (Fonnte) atau Nama Device (APIWA).</span>
                            @endif
                            @foreach ($whatsappSenderErrors as $senderError)
                                <span class="help-block text-yellow"><i class="fa fa-warning"></i> {{ $senderError }}</span>
                            @endforeach
                        </div>
                        <div class="form-group">
                            <label for="whatsapp-message-template">Template Pesan</label>
                            <select id="whatsapp-message-template" name="message_template" class="form-control">
                                <option value="bon">Bon Reparasi Pelanggan</option>
                                <option value="pickup_reminder">Reminder Pengambilan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Preview Pesan</label>
                            <textarea id="whatsapp-message-preview" class="form-control" rows="12" readonly>{{ $whatsappMessages['bon'] }}</textarea>
                            <p id="whatsapp-link-help" class="help-block">Link bon hanya dapat digunakan jika tidak diubah.</p>
                        </div>
                        @if ($whatsappSentCount > 0)
                            <div class="alert alert-success">
                                <i class="fa fa-check-circle"></i>
                                Pesan WhatsApp untuk bon ini sudah pernah dikirim
                                <strong>{{ $whatsappSentCount }} kali</strong>.
                                @if ($lastWhatsAppSentAt)
                                    Pengiriman terakhir:
                                    <strong>{{ \Carbon\Carbon::parse($lastWhatsAppSentAt)->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</strong>.
                                @endif
                            </div>
                        @else
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i>
                                Pesan WhatsApp untuk bon ini belum pernah dikirim.
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success"
                            {{ optional($order->customer)->phone_number && $whatsappSenders->isNotEmpty() ? '' : 'disabled' }}>
                            <i class="fa fa-whatsapp"></i> Kirim Pesan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var messages = @json($whatsappMessages);
            var select = document.getElementById('whatsapp-message-template');
            var preview = document.getElementById('whatsapp-message-preview');
            var linkHelp = document.getElementById('whatsapp-link-help');
            if (!select || !preview) {
                return;
            }
            select.addEventListener('change', function () {
                preview.value = messages[this.value] || '';
                if (linkHelp) {
                    linkHelp.style.display = this.value === 'bon' ? '' : 'none';
                }
            });

            @if ($errors->has('whatsapp_sender'))
                $('#modal-send-whatsapp-bon').modal('show');
            @endif
        })();
    </script>

    <div id="modal-lunas-item" class="modal fade" role="dialog" data-keyboard="false" data-backdrop="static">
        <div class="modal-dialog modal-sm">
            <form id="lunas-item-form" action="{{ route('orders.lunas', $order->id) }}" method="post"
                onsubmit="lunasItemForm(event)" autocomplete="off">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Form Pelunasan</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="payment_method_lunas">Metode Pembayaran: <small
                                    class="text-danger">*</small></label>
                            <select class="form-control" id="payment_method_lunas" name="payment_method_lunas" required>
                                @foreach ($payment_methods as $payment_method)
                                    <option value="{{ $payment_method->id }}">{{ $payment_method->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="payment_merchant_lunas">Penyedia Pembayaran:</label>
                            <select class="form-control" id="payment_merchant_lunas" name="payment_merchant_lunas">
                                @foreach ($payment_merchants as $payment_merchant)
                                    <option value="{{ $payment_merchant->id }}">{{ $payment_merchant->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="nominal_pelunasan">Nominal Pelunasan: <small
                                    class="text-danger">*</small></label>
                            <input type="text" class="form-control" id="nominal_pelunasan" name="nominal_pelunasan"
                                value="{{ number_format($order->sisa_pembayaran, null, ',', '.') }}" required>
                            <p class="help-block">Sisa pembayaran: Rp
                                {{ number_format($order->sisa_pembayaran, null, ',', '.') }}</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default margin-r-5" data-dismiss="modal">Batalkan</button>
                        <button type="submit" class="btn bg-green" id="btn-submit-lunas">Lunas</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-adjustment" class="modal fade" role="dialog" data-keyboard="false" data-backdrop="static">
        @php
            $modalAdjCount = 0;
            foreach ($payments as $p) {
                if ($p->payment_type == 3 || $p->payment_type == 4) {
                    $modalAdjCount++;
                }
            }
            $hasTempAdj = !is_null($order->temp_adjustment) && floatval($order->temp_adjustment) != 0;
            $prefillAdj = $modalAdjCount == 0 && $hasTempAdj;
        @endphp
        <div class="modal-dialog modal-md">
            <form id="adjustment-form" action="{{ route('orders.adjustment.store', $order->id) }}" method="post"
                onsubmit="adjustmentFormSubmit(event)" autocomplete="off">
                {{ csrf_field() }}
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Form Adjustment</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="adj_adjustment_type">Tipe Adjustment: <small
                                            class="text-danger">*</small></label>
                                    <select class="form-control" id="adj_adjustment_type" name="adjustment_type" required>
                                        <option value="">- Pilih -</option>
                                        <option value="in"
                                            {{ $prefillAdj && $order->temp_adjustment > 0 ? 'selected' : '' }}>
                                            Biaya Tambah (+)</option>
                                        <option value="out"
                                            {{ $prefillAdj && $order->temp_adjustment < 0 ? 'selected' : '' }}>
                                            Pengurangan Harga (-)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="adj_adjustment_amount">Nominal Adjustment: <small
                                            class="text-danger">*</small></label>
                                    <input type="text" class="form-control" id="adj_adjustment_amount"
                                        name="adjustment_amount" placeholder="0" oninput="formatRupiah(this)" required
                                        value="{{ $prefillAdj ? number_format(abs($order->temp_adjustment), null, ',', '.') : '' }}">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="adj_payment_method">Metode Pembayaran: <small
                                    class="text-danger">*</small></label>
                            <select class="form-control" id="adj_payment_method" name="payment_method_id" required>
                                @foreach ($payment_methods as $payment_method)
                                    <option value="{{ $payment_method->id }}">{{ $payment_method->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="adj_payment_merchant">Penyedia Pembayaran:</label>
                            <select class="form-control" id="adj_payment_merchant" name="payment_merchant_id">
                                <option value="">Tidak ada penyedia / pilih opsional</option>
                                @foreach ($payment_merchants->where('payment_method_id', $payment_methods->first()->id) as $payment_merchant)
                                    <option value="{{ $payment_merchant->id }}">{{ $payment_merchant->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <p class="help-block">Maksimal 2 adjustment per order.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default margin-r-5" data-dismiss="modal">Batalkan</button>
                        <button type="submit" class="btn bg-purple" id="btn-submit-adjustment">Simpan Adjustment</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

@endsection

@section('layout_js')
    <script type="text/javascript" src="{{ asset('plugins/jquery-image-viewer/dist/jquery.magnify.js') }}"></script>
    <script>
        $('#items').show();
        $('.total-items').show();
        $('.list-image').hide();
        $('.list-image').show();
        $('#btn-ambil').attr('disabled', true);
        const products = @json($products);
        let dataFile = [];
        let items = [];
        let editItemSelected = null;
        let allItem = {
            id: null,
            type: '',
            keterangan: '',
            biaya: 0,
            gambar: []
        };

        const orderItems = <?= $order->orderItems->toJson() ?>;
        const itemStates = [
            { value: '', label: '-' },
            { value: 'masuk', label: 'Masuk' },
            { value: 'proses', label: 'Proses' },
            { value: 'selesai', label: 'Selesai' },
            { value: 'gudang A', label: 'Gudang A' },
            { value: 'gudang B', label: 'Gudang B' },
            { value: 'gudang C', label: 'Gudang C' },
            { value: 'cancel', label: 'Cancel' },
        ];

        const cameraContent = `
           <div class="form-group" style="margin-top: 15px;">
                <a href="javascript:void(0)" id="startCamera" class="btn btn-primary"><i class="fa fa-camera fa-fw"></i> Access Camera</a>
            </div>
            <div id="cameraContainer" class="form-group" style="margin-top: 15px;">
                <div class="text-center">
                    <label for="cameraSelect">Select Camera:</label>
                    <select id="cameraSelect" class="form-control mb-3"></select>
                    <video id="video" class="img-thumbnail" playsinline autoplay style="margin-top: 25px;"></video>
                    <div class="form-group" style="margin-top: 15px;">
                        <a href="javascript:void(0)" id="takePhoto" class="btn btn-success" style="margin-right: 10px;"><i class="fa fa-check fa-fw"></i> Take Photo</a>
                        <a href="javascript:void(0)" id="closeCamera" class="btn btn-danger"><i class="fa fa-close fa-fw"></i> Close Camera</a>
                    </div>
                </div>
            </div>
            <div id="photoContainer" class="form-group" style="margin-top: 25px;">
                <div class="text-center">
                    <canvas id="canvas"></canvas>
                    <img id="photo" class="img-thumbnail"/>
                    <div class="form-group" style="margin-top: 15px;">
                        <a href="javascript:void(0)" id="retakePhoto" class="btn bg-navy"><i class="fa fa-camera fa-fw"></i> Retake Photo</a>
                    </div>
                </div>
            </div>
        `;

        function initializeCamera() {
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const photo = document.getElementById('photo');
            const cameraContainer = $('#cameraContainer');
            const photoContainer = $('#photoContainer');
            const cameraSelect = $('#cameraSelect');
            let stream = null;

            $(document).on('click', '#startCamera', function() {
                cameraContainer.show();
                $('#startCamera').hide();
                navigator.mediaDevices.enumerateDevices()
                    .then(devices => {
                        devices.forEach(device => {
                            if (device.kind === 'videoinput') {
                                const option = document.createElement('option');
                                option.value = device.deviceId;
                                option.text = device.label || `Camera ${cameraSelect.length + 1}`;
                                cameraSelect.append(option);
                            }
                        });
                        return startCamera(cameraSelect.val());
                    })
                    .catch(function(err) {
                        console.log("An error occurred: " + err);
                    });
            });

            $(document).on('change', '#cameraSelect', function() {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                startCamera(cameraSelect.val());
            });

            function startCamera(deviceId) {
                navigator.mediaDevices.getUserMedia({
                        video: {
                            deviceId: deviceId ? {
                                exact: deviceId
                            } : undefined
                        }
                    })
                    .then(function(mediaStream) {
                        stream = mediaStream;
                        video.srcObject = stream;
                        video.play();
                    })
                    .catch(function(err) {
                        console.log("An error occurred: " + err);
                    });
            }

            $(document).on('click', '#takePhoto', function() {
                const context = canvas.getContext('2d');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                photo.src = canvas.toDataURL('image/png');
                dataFile.push(photo.src);
                setTimeout(() => {
                    const contentImage = $('.content-image');
                    contentImage.empty();

                    dataFile.forEach(function(image, index) {
                        const row = `
                                <tr>
                                    <th>
                                        ${index + 1}
                                    </th>
                                    <td class="text-center">
                                        <img src="${image}" alt="Foto Barang ${index + 1}" title="Foto Barang ${index + 1}" class="img-thumbnail" style="height:100px" data-magnify="gallery" data-caption="Foto Barang ${index + 1}" data-src="${image}" style="cursor: pointer;">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-xs margin-r-5" onclick="removeImage(${editItemSelected}, ${index}, '${image}')">Hapus foto</button>
                                    </td>
                                </tr>
                            `;
                        contentImage.append(row);
                    });
                }, 0);
                setTimeout(function() {
                    $('#retakePhoto').trigger('click');
                }, 0)
                photoContainer.show();
                cameraContainer.hide();
                canvas.show();
            });

            $(document).on('click', '#closeCamera', function() {
                if (stream) {
                    stream.getTracks().forEach(function(track) {
                        track.stop();
                    });
                }
                cameraContainer.hide();
                $('#startCamera').show();
                cameraSelect.empty();
            });

            $(document).on('click', '#retakePhoto', function() {
                photoContainer.hide();
                cameraContainer.show();
            });

            $(document).on('click', '#cancelPhoto', function() {
                photo.src = "";
                canvas.hide();
                photoContainer.hide();
                $('#startCamera').show();
                if (stream) {
                    stream.getTracks().forEach(function(track) {
                        track.stop();
                    });
                }
                cameraContainer.hide();
                cameraSelect.empty();
            });
        }

        for (let i = 0; i < orderItems.length; i++) {
            const orderItemPhotos = orderItems[i].order_item_photos;


            allItem.id = orderItems[i].id;
            allItem.type = orderItems[i].product_id;
            allItem.keterangan = orderItems[i].note;
            allItem.complain = orderItems[i].complain;
            allItem.bruto = orderItems[i].bruto.toLocaleString('id-ID');
            allItem.discount = orderItems[i].discount.toLocaleString('id-ID');
            allItem.netto = orderItems[i].netto.toLocaleString('id-ID');
            allItem.vat = orderItems[i].vat.toLocaleString('id-ID');
            allItem.total = orderItems[i].total.toLocaleString('id-ID');
            allItem.teknisi1_id = orderItems[i].teknisi1_id;
            allItem.teknisi2_id = orderItems[i].teknisi2_id; 
            allItem.teknisi3_id = orderItems[i].teknisi3_id; 
            allItem.qc_id = orderItems[i].qc_id;             
            allItem.state = orderItems[i].state;

            for (let j = 0; j < orderItemPhotos.length; j++) {
                allItem.gambar.push(
                    `${window.location.origin}/storage/${orderItemPhotos[j].thumbnail_url}`
                );
            }

            items.push(allItem);

            allItem = {
                id: null,
                type: '',
                keterangan: '',
                bruto: 0,
                discount: 0,
                nett: 0,
                vat: 0,
                total: 0,
                gambar: [],
                teknisi1_id: null, 
                teknisi2_id: null, 
                teknisi3_id: null, 
                qc_id: null,       
                state: ''  
            };
        }

        console.log('items', items);

        let paymentMerchantsLoading = 0;

        getPaymentMerchant();
        syncPaymentMerchant('#payment_method_first', '#payment_merchant_first');
        syncPaymentMerchant('#split_payment_method_first', '#split_payment_merchant_first');
        syncPaymentMerchant('#payment_method_second', '#payment_merchant_second');

        sumTotalItem();

        function updateTeknisiOptions() {
            // ambil semua value yang sudah dipilih
            let selectedValues = [];

            $('#teknisi1_edit, #teknisi2_edit, #teknisi3_edit').each(function () {
                let val = $(this).val();
                if (val) {
                    selectedValues.push(val);
                }
            });

            // reset semua option dulu
            $('#teknisi1_edit option, #teknisi2_edit option, #teknisi3_edit option')
                .prop('disabled', false);

            // disable yang sudah dipilih di dropdown lain
            selectedValues.forEach(function (val) {
                $('#teknisi1_edit option[value="' + val + '"],' +
                '#teknisi2_edit option[value="' + val + '"],' +
                '#teknisi3_edit option[value="' + val + '"]')
                .not(':selected')
                .prop('disabled', true);
            });
        }

        // trigger saat berubah
        $('#teknisi1_edit, #teknisi2_edit, #teknisi3_edit').on('change', function () {
            updateTeknisiOptions();
        });

        // jalankan saat pertama load
        $(document).ready(function () {
            updateTeknisiOptions();
            toggleDelivery();
        });

        $('#modal-pickup-item').on('show.bs.modal', function() {
            const tempAdjType = $('#temp_adjustment_type').val();
            const tempAdjAmountStr = ($('#temp_adjustment_amount').val() || '').replace(/\./g, '');
            const tempAdjAmount = parseFloat(tempAdjAmountStr) || 0;

            if (tempAdjAmount > 0 && tempAdjType) {
                const adjNet = tempAdjType === 'in' ? tempAdjAmount : -tempAdjAmount;
                $('#adjustment_type_display').val(tempAdjType === 'in' ? 'Biaya Tambah (+)' : 'Pengurangan Harga (-)');
                $('#adjustment_amount_display').val(tempAdjAmount.toLocaleString('id-ID'));
                $('#adjustment_amount_display').data('value', tempAdjAmount);
            }

            setTimeout(function() {
                updatePickupFinal();
                const diambilVal = $('#diambil').val().trim();
                const kekuranganVal = $('#kekurangan-sisa').val();
                const kekuranganNum = parseInt(kekuranganVal.replace(/\./g, '')) || 0;
                if (diambilVal !== '' && kekuranganNum >= 0) {
                    $('#btn-ambil').removeAttr('disabled');
                }
            }, 50);
        });

        const status = "{{ $order->status }}";
        if (status.toLowerCase() === 'diambil') {
            $('#btn-add-customer, #btn-add-item, #customer, #site_id, #btn-pickup, .btn-remove, #btn-lunas')
                .attr("disabled", true);
        }

        function getPaymentMethodById(nameKey, myArray) {
            for (let i = 0; i < myArray.length; i++) {
                if (myArray[i].id === parseFloat(nameKey, 10)) {
                    return myArray[i];
                }
            }
        }

        function formatRupiah(input) {
            let value = input.value.replace(/[^0-9]/g, '');
            if (value === '') {
                input.value = '';
                return;
            }
            input.value = parseInt(value, 10).toLocaleString('id-ID');
        }

        function updatePickupFinal() {
            const original = parseFloat($('#pickup-original-invoice').data('value')) || 0;
            const totalPaid = parseFloat($('#pickup-total-paid').data('value')) || 0;
            const adjAmount = parseFloat($('#adjustment_amount_display').data('value')) || 0;
            const adjTypeText = $('#adjustment_type_display').val();

            let adjValue = 0;
            if (adjTypeText && adjTypeText.indexOf('Biaya Tambah') !== -1) adjValue = adjAmount;
            else if (adjTypeText && adjTypeText.indexOf('Pengurangan') !== -1) adjValue = -adjAmount;

            const finalInvoice = original + adjValue;
            const kekurangan = finalInvoice - totalPaid;

            $('#pickup-final-invoice').val('Rp. ' + finalInvoice.toLocaleString('id-ID'));
            $('#kekurangan-sisa').val(kekurangan.toLocaleString('id-ID'));

            const diambilVal = $('#diambil').val().trim();
            if (diambilVal !== '' && kekurangan >= 0) {
                $('#btn-ambil').removeAttr('disabled');
            } else if (diambilVal === '') {
                $('#btn-ambil').attr('disabled', true);
            }
        }

        function getTypeById(nameKey, myArray) {
            for (let i = 0; i < myArray.length; i++) {
                if (myArray[i].id === parseFloat(nameKey, 10)) {
                    return myArray[i];
                }
            }
        }

        $('#payment_method').on('change', function() {
            getPaymentMerchant();
        });

        $('#payment_method_lunas').on('change', function() {
            getPaymentMerchantLunas();
        });

        $('#payment_method_first').on('change', function() {
            syncPaymentMerchant('#payment_method_first', '#payment_merchant_first');
        });

        $('#split_payment_method_first').on('change', function() {
            syncPaymentMerchant('#split_payment_method_first', '#split_payment_merchant_first');
        });

        $('#payment_method_second').on('change', function() {
            syncPaymentMerchant('#payment_method_second', '#payment_merchant_second');
        });

        $('#adj_payment_method').on('change', function() {
            syncPaymentMerchant('#adj_payment_method', '#adj_payment_merchant');
        });

        $(document).on('change', '.adjustment-method-select', function() {
            const paymentId = $(this).data('payment-id');
            syncPaymentMerchant(
                `.adjustment-method-select[data-payment-id="${paymentId}"]`,
                `.adjustment-merchant-select[data-payment-id="${paymentId}"]`
            );
        });

        function syncPaymentMerchant(methodSelector, merchantSelector) {
            const method = $(methodSelector).val();
            const merchantSelect = $(merchantSelector);
            const selectedMerchant = merchantSelect.val();

            if (!method || !merchantSelect.length) {
                return;
            }

            merchantSelect.prop('disabled', true);
            paymentMerchantsLoading++;
            $('#btn-simpan').prop('disabled', true);
            $.ajax({
                url: '{{ route('order.merchant_by_payment') }}',
                type: 'GET',
                dataType: 'json',
                data: { payment_method: method },
                success: function(response) {
                    merchantSelect.empty();
                    merchantSelect.append($('<option>', {
                        value: '',
                        text: 'Tidak ada penyedia / pilih opsional'
                    }));

                    let selectedExists = false;
                    $.each(response, function(index, paymentMerchant) {
                        const option = $('<option>', {
                            value: paymentMerchant.id,
                            text: paymentMerchant.name
                        });
                        if (String(paymentMerchant.id) === String(selectedMerchant)) {
                            option.prop('selected', true);
                            selectedExists = true;
                        }
                        merchantSelect.append(option);
                    });

                    if (!selectedExists && response.length > 0) {
                        merchantSelect.val(String(response[0].id));
                    } else if (!selectedExists) {
                        merchantSelect.val('');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Gagal memuat penyedia pembayaran:', error);
                },
                complete: function() {
                    merchantSelect.prop('disabled', false);
                    paymentMerchantsLoading--;
                    $('#btn-simpan').prop('disabled', paymentMerchantsLoading > 0);
                }
            });
        }

        function getPaymentMerchant() {
            $.ajax({
                url: '{{ route('order.merchant_by_payment') }}',
                type: 'GET',
                dataType: 'json',
                data: {
                    payment_method: $('#payment_method').val()
                },
                success: function(response) {
                    $('#payment_merchant').empty();
                    $.each(response, function(index, paymentMerchant) {
                        $('#payment_merchant').append('<option value="' + paymentMerchant.id + '">' +
                            paymentMerchant.name + '</option>');
                    });
                },
                error: function(xhr, status, error) {
                    console.error(error);
                }
            });
        }

        function getPaymentMerchantLunas() {
            $.ajax({
                url: '{{ route('order.merchant_by_payment') }}',
                type: 'GET',
                dataType: 'json',
                data: {
                    payment_method: $('#payment_method_lunas').val()
                },
                success: function(response) {
                    $('#payment_merchant_lunas').empty();
                    $.each(response, function(index, paymentMerchant) {
                        $('#payment_merchant_lunas').append('<option value="' + paymentMerchant.id + '">' +
                            paymentMerchant.name + '</option>');
                    });
                },
                error: function(xhr, status, error) {
                    console.error(error);
                }
            });
        }

        function uuid() {
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                let r = Math.random() * 16 | 0,
                    v = c == 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        }

        function handleImageUpload(element) {
            const files = $(element)[0].files;
            if (files.length === 0) return;

            console.log(files);
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const ext = file.name.split('.').pop().toLowerCase();
                if ($.inArray(ext, ['png', 'jpg', 'jpeg']) !== -1) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        // Mengakses data URL base64 dari file
                        const base64Data = e.target.result;
                        // Memasukkan data URL base64 ke dalam array
                        dataFile.push(base64Data);
                    };
                    // Membaca file sebagai data URL
                    reader.readAsDataURL(file);
                }
            }

            setTimeout(() => {
                renderListImage();
            }, 500);
        }

        function handleEditImageUpload(element) {
            const files = $(element)[0].files;
            if (files.length === 0) return;

            // console.log(files);
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const ext = file.name.split('.').pop().toLowerCase();
                if ($.inArray(ext, ['png', 'jpg', 'jpeg']) !== -1) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        // Mengakses data URL base64 dari file
                        const base64Data = e.target.result;
                        // Memasukkan data URL base64 ke dalam array
                        dataFile.push(base64Data);
                    };
                    // Membaca file sebagai data URL
                    reader.readAsDataURL(file);
                }
            }

            setTimeout(() => {
                const contentImage = $('.content-image');
                contentImage.empty();

                dataFile.forEach(function(image, index) {
                    const row = `
                    <tr>
                        <th>
                            ${index + 1}
                        </th>
                        <td class="text-center">
                            <img src="${image}" alt="Foto Barang ${index + 1}" title="Foto Barang ${index + 1}" class="img-thumbnail" style="height:100px" data-magnify="gallery" data-caption="Foto Barang ${index + 1}" data-src="${image}" style="cursor: pointer;">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-xs margin-r-5" onclick="removeImage(${editItemSelected}, ${index}, '${image}')">Hapus foto</button>
                        </td>
                    </tr>
                `;
                    contentImage.append(row);
                });
            }, 500);

            if ($('#closeCamera').length > 0) {
                $('#closeCamera').trigger('click');
            }
        }

        function renderListImage() {
            console.log(dataFile);
            const listImage = $('#list-image');
            $('.list-image').hide();
            $('.list-image').show();
            listImage.empty();
            for (let i = 0; i < dataFile.length; i++) {
                listImage.append(`
                    <tr>
                        <th>
                            ${i + 1}
                        </th>
                        <td class="text-center">
                            <img src="${dataFile[i]}" alt="Foto Barang ${i + 1}" title="Foto Barang ${i + 1}" class="img-thumbnail" style="height:100px;cursor:pointer;" data-magnify="gallery" data-caption="Foto Barang ${i + 1}" data-src="${dataFile[i]}">
                        </td>
                    </tr>
                `);
            }
        }

        function removeImage(itemIndex, imageIndex, imageUrl = null) {
            if (confirm("Apakah Anda yakin ingin MENGHAPUS foto ini?") === true) {

                dataFile.splice(imageIndex, 1);
                items[itemIndex]['gambar'].splice(imageIndex, 1);

                setTimeout(() => {
                    // renderListImage(itemIndex);

                    const contentImage = $('.content-image');
                    contentImage.empty();

                    dataFile.forEach(function(image, imageIndex) {
                        const row = `
                            <tr>
                                <th>
                                    ${imageIndex + 1}
                                </th>
                                <td class="text-center">
                                    <img src="${image}" alt="Foto Barang ${imageIndex + 1}" title="Foto Barang ${imageIndex + 1}" class="img-thumbnail" style="height:100px;cursor:pointer;" data-magnify="gallery" data-caption="Foto Barang ${imageIndex + 1}" data-src="${image}">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-xs margin-r-5" onclick="removeImage(${itemIndex}, ${imageIndex}, '${image}')">Hapus foto</button>
                                </td>
                            </tr>
                        `;
                        contentImage.append(row);
                    });

                    if (dataFile.length === 0) {
                        $('.list-image').hide();
                        $('#gambar').val(null);
                    }

                    if (imageUrl !== null) {
                        if (isValidURL(imageUrl)) {
                            const url = new URL(imageUrl);
                            const pathname = url.pathname;
                            const thumbnailPath = pathname.replace('/storage/', '');

                            console.log(thumbnailPath);

                            deleteItemPhoto(thumbnailPath);
                        }
                    }
                }, 500);
            }
        }

        function isValidURL(urlString) {
            const url = new URL(urlString);
            const pathname = url.pathname;
            return pathname.includes('/storage/');
            // try {
            //     new URL(urlString);
            //     return true;
            // } catch (error) {
            //     return false;
            // }
        }

        function removeEditImage(e, el, itemIndex, imageIndex, imageId = null) {
            if (confirm("Apakah Anda yakin ingin MENGHAPUS foto ini?") === true) {
                items[itemIndex]['gambar'].splice(imageIndex, 1);

                const message = 'Foto berhasil dihapus';
                $('.top-right').notify({
                    message: {
                        text: `Sukses! ${message}`
                    }
                }).show();

                if (imageId !== null) {
                    deleteItemPhoto(imageId);
                }

                setTimeout(() => {
                    showImageAsTable(itemIndex);
                    if (dataFile.length === 0) {
                        $('.list-image').hide();
                        $('#gambar_edit').val(null);
                    }
                }, 500);
            }
        }

        function deleteItemPhoto(thumbnail_url) {
            $.ajax({
                url: "{{ route('orders.index') }}/item/photo/",
                type: 'DELETE',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    thumbnail_url
                },
                success: function(result) {
                    // Tindakan setelah request berhasil
                    console.log(result);
                    const message = 'Foto Pesanan Reparasi berhasil dihapus!';
                    $('.top-right').notify({
                        message: {
                            text: `Sukses! ${message}`
                        }
                    }).show();
                },
                error: function(xhr, status, error) {
                    // Tindakan jika terjadi kesalahan
                    const message = 'Foto Pesanan Reparasi tidak berhasil dihapus!';
                    $('.top-right').notify({
                        message: {
                            text: `Sukses! ${message}`
                        },
                        type: 'danger'
                    }).show();
                    console.log(error);
                }
            });
        }

        function showEditItemForm(index) {
            showImageAsTable(index);
            $('#item_element').val(index);

            const dataItem = items[index];
            editItemSelected = index;

            dataFile = dataItem.gambar;

            $(`#type_edit option[value='${dataItem.type}']`).prop('selected', true);
            $(`#teknisi1_edit option[value='${dataItem.teknisi1_id}']`).prop('selected', true);
            $(`#teknisi2_edit option[value='${dataItem.teknisi2_id}']`).prop('selected', true);
            $(`#teknisi3_edit option[value='${dataItem.teknisi3_id}']`).prop('selected', true);
            $(`#qc_edit option[value='${dataItem.qc_id}']`).prop('selected', true);
            $('#state_edit').val(dataItem.state || '');
            // const type = $('#type_edit').val();
            const keterangan = $('#keterangan_edit').val(dataItem.keterangan);
            const biaya = $('#biaya_edit').val(parseInt(dataItem.bruto, 10).toLocaleString('id-ID'));
            const discount = $('#discount_item_edit').val(parseInt(dataItem.discount, 10).toLocaleString('id-ID'));
            $('#discount_item_edit').trigger('input');
        }

        function showImageAsTable(itemIndex) {
            const contentImage = $('.content-image');
            contentImage.empty();

            items[itemIndex].gambar.forEach(function(image, imageIndex) {
                const row = `
                    <tr>
                        <th>
                            ${imageIndex + 1}
                        </th>
                        <td class="text-center">
                            <img src="${image}" alt="Foto Barang ${imageIndex + 1}" title="Foto Barang ${imageIndex + 1}" class="img-thumbnail" style="height:100px;cursor:pointer;" data-magnify="gallery" data-caption="Foto Barang ${imageIndex + 1}" data-src="${image}">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-xs margin-r-5" onclick="removeImage(${itemIndex}, ${imageIndex}, '${image}')">Hapus foto</button>
                        </td>
                    </tr>
                `;
                contentImage.append(row);
                dataFile.push(image);
            });
        }

        function removeItem(e, el, index) {
            if (confirm("Are you sure you want to DELETE this item?") === true) {

                items.splice(index, 1);
                renderItems();

                if (items && !items.length) {
                    $('#items').hide();
                    $('.total-items').hide();
                }

                const message = 'Barang berhasil dihapus!';
                $('.top-right').notify({
                    message: {
                        text: `Sukses! ${message}`
                    }
                }).show();

            }
        }

        function saveCustomer(event) {
            event.preventDefault();
            $.ajax({
                url: $('#add-customer-form').attr('action'),
                method: 'POST',
                data: $('#add-customer-form').serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    // Handle response
                    console.log(response);
                    const user_id = response.id;
                    const type = 'success';
                    const message = 'Pelanggan berhasil disimpan!'
                    const alert = `
                        <div class="alert alert-${type} alert-dismissible">
                          <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                          <strong>Sukses!</strong> ${message}
                        </div>
                    `;
                    $('#alert-container').html(
                        alert
                    ); // Ganti '#alert-container' dengan ID dari elemen tempat Anda ingin menampilkan alert

                    // Tutup alert setelah 3 detik
                    setTimeout(() => {
                        $('.alert').alert('close');
                    }, 3000);

                    // Tutup modal setelah selesai menyimpan data
                    $('#modal-add-customer').modal('hide');

                    // Reset form
                    $('#add-customer-form').trigger("reset");

                    $('#customer').val(user_id).trigger("change");
                },
                error: function(xhr, status, error) {
                    // Handle errors
                    console.error(error);
                    const type = 'danger';
                    const message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Data order tidak berhasil disimpan!';
                    const alert = `
                        <div class="alert alert-${type} alert-dismissible">
                          <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                          <strong>Oops!</strong> ${message}
                        </div>
                    `;
                    $('#alert-container').html(
                        alert
                    ); // Ganti '#alert-container' dengan ID dari elemen tempat Anda ingin menampilkan alert

                    // Tutup modal setelah selesai menyimpan data
                    $('#modal-add-customer').modal('hide');
                }
            });
        }

        function setStatus(status) {
            const newStatus = status.toUpperCase();
            if (confirm("Apakah Anda yakin ingin merubah status menjadi " + newStatus + "?") === true) {
                const estimate_service_done = $('#estimate_service_done').val();
                const estimate_take_item = $('#estimate_take_item').val();
                const data = {
                    status: newStatus,
                    estimate_service_done,
                    estimate_take_item
                };

                $('#btn-cancel, #btn-failed, #btn-ready').attr('disabled', true);

                $.ajax({
                    url: "{{ route('orders.status', $order->id) }}",
                    method: 'PUT',
                    data,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        console.log(response);
                        const type = 'success';
                        const message = `Status berubah menjadi ${newStatus}!`
                        const alert = `
                            <div class="alert alert-${type} alert-dismissible">
                              <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                              <strong>Sukses!</strong> ${message}
                            </div>
                        `;
                        $('#alert-container').html(alert);

                        setTimeout(() => {
                            $('.alert').alert('close');
                            window.location.reload();
                        }, 3000);
                    },
                    error: function(xhr, status, error) {
                        console.error(error);
                        const type = 'danger';
                        const message = 'Status tidak berubah!'
                        const alert = `
                            <div class="alert alert-${type} alert-dismissible">
                              <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                              <strong>Oops!</strong> ${message}
                            </div>
                        `;
                        $('#alert-container').html(alert);
                        $('#btn-cancel, #btn-failed, #btn-ready').removeAttr('disabled');
                    }
                });

                $('html, body').animate({
                    scrollTop: $("#alert-container").offset().top - 125
                }, 1000);
            }
        }

        $(document).ready(function() {
            function prefillAdjustmentModal() {
                const tempAdjAmount = $('#temp_adjustment_amount').val() || '';
                const tempAdjType = $('#temp_adjustment_type').val() || 'in';
                const tempAdjRaw = parseInt(tempAdjAmount.replace(/\./g, ''), 10) || 0;

                if (tempAdjRaw > 0) {
                    $('#adj_adjustment_type').val(tempAdjType).trigger('change');
                    $('#adj_adjustment_amount').val(tempAdjRaw.toLocaleString('id-ID'));
                }
            }

            $('#modal-adjustment').on('shown.bs.modal', function() {
                prefillAdjustmentModal();
            });

            $('#btn-adjustment, #btn-adjustment-desktop').on('click', function() {
                setTimeout(prefillAdjustmentModal, 50);
                setTimeout(prefillAdjustmentModal, 200);
            });
        });

        function adjustmentFormSubmit(event) {
            event.preventDefault();

            const adjustmentType = $('#adj_adjustment_type').val();
            const adjustmentAmount = $('#adj_adjustment_amount').val();
            const paymentMethodId = $('#adj_payment_method').val();
            const paymentMerchantId = $('#adj_payment_merchant').val();

            if (!adjustmentType) {
                showAlert('danger', 'Pilih tipe adjustment terlebih dahulu.');
                return;
            }

            const amountInt = parseInt((adjustmentAmount || '').replace(/\./g, ''), 10) || 0;
            if (amountInt <= 0) {
                showAlert('danger', 'Nominal adjustment harus lebih dari 0.');
                return;
            }

            const data = {
                adjustment_type: adjustmentType,
                adjustment_amount: adjustmentAmount,
                payment_method_id: paymentMethodId,
                payment_merchant_id: paymentMerchantId,
                _token: $('meta[name="csrf-token"]').attr('content'),
            };

            $('#btn-submit-adjustment').attr('disabled', true).text('Menyimpan...');

            $.ajax({
                url: $('#adjustment-form').attr('action'),
                method: 'POST',
                data,
                success: function(response) {
                    showAlert('success', response.message || 'Adjustment berhasil disimpan!');
                    $('#modal-adjustment').modal('hide');

                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                },
                error: function(xhr) {
                    const message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Adjustment tidak berhasil disimpan.';
                    showAlert('danger', message);
                    $('#btn-submit-adjustment').removeAttr('disabled').text('Simpan Adjustment');
                }
            });

            $('html, body').animate({
                scrollTop: $("#alert-container").offset().top - 125
            }, 1000);
        }

        function showAlert(type, message) {
            const alert = `
                <div class="alert alert-${type} alert-dismissible">
                  <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                  <strong>${type === 'success' ? 'Sukses!' : 'Oops!'}</strong> ${message}
                </div>
            `;
            $('#alert-container').html(alert);
        }

        function lunasItemForm(event) {
            event.preventDefault();

            const expectedNominal = {{ (int) $order->sisa_pembayaran }};
            const nominalPelunasan = parseInt(($('#nominal_pelunasan').val() || '').replace(/\./g, ''), 10) || 0;

            if (nominalPelunasan !== expectedNominal) {
                const message = `Nominal pelunasan harus sama dengan sisa pembayaran Rp ${expectedNominal.toLocaleString('id-ID')}.`;
                const alert = `
                    <div class="alert alert-danger alert-dismissible">
                      <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                      <strong>Oops!</strong> ${message}
                    </div>
                `;
                $('#alert-container').html(alert);
                $('html, body').animate({
                    scrollTop: $("#alert-container").offset().top - 125
                }, 1000);
                return;
            }

            if (confirm("Pastikan nominal pelunasan Rp " + nominalPelunasan.toLocaleString('id-ID') + " sudah benar. Lanjutkan?") !== true) {
                return;
            }

            $('#btn-submit-lunas').attr('disabled', true).text('Memproses...');

            $.ajax({
                url: $('#lunas-item-form').attr('action'),
                method: 'PUT',
                data: {
                    payment_method: $('#payment_method_lunas').val(),
                    payment_merchant: $('#payment_merchant_lunas').val(),
                    nominal_pelunasan: nominalPelunasan
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    const alert = `
                        <div class="alert alert-success alert-dismissible">
                          <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                          <strong>Sukses!</strong> Reparasi berhasil dilunasi.
                        </div>
                    `;
                    $('#alert-container').html(alert);
                    $('#modal-lunas-item').modal('hide');
                    $('#status').text('LUNAS');
                    $('#btn-lunas, #btn-pickup').attr('disabled', true);

                    setTimeout(() => {
                        $('.alert').alert('close');
                        window.location.reload();
                    }, 3000);
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    const message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Pelunasan tidak berhasil disimpan!';
                    const alert = `
                        <div class="alert alert-danger alert-dismissible">
                          <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                          <strong>Oops!</strong> ${message}
                        </div>
                    `;
                    $('#alert-container').html(alert);
                    $('#btn-submit-lunas').removeAttr('disabled').text('Lunas');
                }
            });

            $('html, body').animate({
                scrollTop: $("#alert-container").offset().top - 125
            }, 1000);
        }

        function getItemStateLabel(state) {
            const selectedState = itemStates.find(function(itemState) {
                return itemState.value === (state || '');
            });

            return selectedState ? selectedState.label : state;
        }

        function getItemStateClass(state) {
            const stateClasses = {
                'masuk': 'label-info',
                'proses': 'label-warning',
                'selesai': 'label-success',
                'gudang A': 'label-primary',
                'gudang B': 'label-primary',
                'gudang C': 'label-primary',
                'cancel': 'label-danger',
            };

            return stateClasses[state] || 'label-default';
        }

        function getItemStateButtonClass(state) {
            const stateClasses = {
                'masuk': 'btn-info',
                'proses': 'btn-warning',
                'selesai': 'btn-success',
                'gudang A': 'btn-primary',
                'gudang B': 'btn-primary',
                'gudang C': 'btn-primary',
                'cancel': 'btn-danger',
            };

            return stateClasses[state] || 'btn-default';
        }

        function renderItemStateLabel(index, state) {
            const displayState = state ? getItemStateLabel(state) : '-';
            return `<span class="label ${getItemStateClass(state)} item-state-label" id="item-state-${index}">${displayState}</span>`;
        }

        function renderItemStateButton(index, state) {
            return `
                <button type="button" class="btn ${getItemStateButtonClass(state)} btn-xs item-state-button" id="item-state-button-${index}" onclick="toggleItemState(${index})">
                    State
                </button>
            `;
        }

        function getNextItemState(state) {
            const currentIndex = itemStates.findIndex(function(itemState) {
                return itemState.value === (state || '');
            });
            const nextIndex = currentIndex === -1 || currentIndex === itemStates.length - 1 ? 0 : currentIndex + 1;

            return itemStates[nextIndex].value;
        }

        function toggleItemState(index) {
            const currentState = items[index] && items[index].state ? items[index].state : '';
            updateItemState(index, getNextItemState(currentState));
        }

        function updateItemState(index, state) {
            const item = items[index];

            if (!item || !item.id) {
                return;
            }

            const url = "{{ route('orders.item-state', ':id') }}".replace(':id', item.id);

            $.ajax({
                url,
                method: 'PUT',
                data: {
                    state
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    items[index].state = response.state || '';
                    const label = $('#item-state-' + index);
                    label
                        .removeClass('label-default label-info label-warning label-success label-primary label-danger')
                        .addClass(getItemStateClass(items[index].state))
                        .text(items[index].state ? getItemStateLabel(items[index].state) : '-');
                    const button = $('#item-state-button-' + index);
                    button
                        .removeClass('btn-default btn-info btn-warning btn-success btn-primary btn-danger')
                        .addClass(getItemStateButtonClass(items[index].state))
                        .text('State');

                    $('.top-right').notify({
                        message: {
                            text: `Sukses! State barang menjadi ${getItemStateLabel(items[index].state)}.`
                        }
                    }).show();
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    const message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'State barang tidak berhasil diubah!';

                    $('.top-right').notify({
                        message: {
                            text: `Oops! ${message}`
                        },
                        type: 'danger'
                    }).show();
                }
            });
        }

        function pickUpItemForm(event) {
            console.log('all item', items);
            event.preventDefault();
            const customer_id = $('#customer_id').val();
            const site_id = $('#site_id').val();
            const payment_method = $('#payment_method').val();
            const payment_merchant = $('#payment_merchant').val();
            const picked_by = $('#diambil').val();
            const picked_at = dateInYyyyMmDdHhMmSs(new Date());
            const bruto = $('#sub_total').text().replace(/\./g, '');
            const discount = $('#discount').val() === '' ? 0 : $('#discount').val().replace(/\./g, '');
            const dp = $('#dp').text().replace(/\./g, '');
            const kekurangan = $('#kekurangan').text().replace(/\./g, '');
            const kekuranganSisa = picked_by.length > 0 ? $('#kekurangan-sisa').val().replace(/\./g, '') : 0;
            const pembayaran = parseInt(kekuranganSisa, 10);
            const status = picked_by.length > 0 ? 'DIAMBIL' : 'DIPROSES';
            const estimate_service_done = $('#estimate_service_done').val();
            const estimate_take_item = $('#estimate_take_item').val();
            const note = $('#note').val();
            const complain = $('#complain').val();
            const first_payment_id = $('#first_payment_id').val();
            const payment_method_first = $('#payment_method_first').val();
            const payment_merchant_first = $('#payment_merchant_first').val();
            const first_split_payment_id = $('#first_split_payment_id').val();
            const split_payment_method_first = $('#split_payment_method_first').val();
            const split_payment_merchant_first = $('#split_payment_merchant_first').val();
            const second_payment_id = $('#second_payment_id').val();
            const payment_method_second = $('#payment_method_second').val();
            const payment_merchant_second = $('#payment_merchant_second').val();
            var is_delivery = $('#is_delivery').is(':checked');
            const address = $('#address_order').val();
            const link_map_address = $('#link_map_address').val();
            const driver_id = $('#driver_id').val();

            if (is_delivery == true){
                is_delivery = 1;
            }else{
                is_delivery = 0;
            }
            const nominal1 = ($('#nominal1').val() || '').replace(/\./g, '');
            const nominal2 = ($('#nominal2').val() || '').replace(/\./g, '');
            const adjustment_type = $('#adjustment_type').val();
            const adjustment_amount = ($('#adjustment_amount').val() || '').replace(/\./g, '');

            const temp_adjustment_type = $('#temp_adjustment_type').val();
            const temp_adjustment_amount = ($('#temp_adjustment_amount').val() || '').replace(/\./g, '');
            const temp_adjustment_remarks = $('#temp_adjustment_remarks').val();

            // Collect existing adjustment payments for update
            const existingAdjustments = [];
            $('input[name="adjustment_payment_ids[]"]').each(function() {
                const paymentId = $(this).val();
                const type = $(`select.adjustment-type-select[data-payment-id="${paymentId}"]`).val();
                const method = $(`select.adjustment-method-select[data-payment-id="${paymentId}"]`).val();
                const merchant = $(`select.adjustment-merchant-select[data-payment-id="${paymentId}"]`).val();
                const amount = ($(`input.adjustment-amount-input[data-payment-id="${paymentId}"]`).val() || '').replace(/\./g, '');
                existingAdjustments.push({
                    id: paymentId,
                    type: type,
                    method: method,
                    merchant: merchant,
                    amount: amount
                });
            });
            console.log(first_payment_id)
            // $('#pembayaran').text(picked_by.length > 0 ? pembayaran.toLocaleString('id-ID') : '');
            // $('#kekurangan').text(picked_by.length > 0 ? parseInt(kekurangan, 10) - parseInt(kekuranganSisa, 10) - parseInt(discount, 10) : $('#kekurangan').text() - parseInt(discount, 10));
            $('#status').text(status);
            $('#oleh').text(picked_by);
            $('#pada').text(picked_at);
            let data = {
                customer_id,
                site_id,
                picked_by,
                picked_at,
                first_payment_id,
                payment_method_first,
                payment_merchant_first,
                first_split_payment_id,
                split_payment_method_first,
                split_payment_merchant_first,
                second_payment_id,
                payment_method_second,
                payment_merchant_second,
                nominal1,
                nominal2,
                status,
                payment_method,
                payment_merchant,
                bruto,
                discount,
                items,
                sisa_pembayaran: picked_by.length > 0 ? pembayaran : null,
                uang_muka: dp,
                estimate_service_done,
                estimate_take_item,
                note,
                complain,
                is_delivery,
                address,
                driver_id,
                link_map_address,
                adjustment_type,
                adjustment_amount,
                existing_adjustments: existingAdjustments,
                temp_adjustment_type,
                temp_adjustment_amount,
                temp_adjustment_remarks,
            };

            $('#btn-ambil, #btn-simpan').attr('disabled', true);
            const originalBtnText = picked_by.length > 0 ? 'Ambil' : 'Simpan';
            $('#btn-ambil').text('Memproses...');
            $('#btn-simpan span').text('Menyimpan...');

            $.ajax({
                url: $('#pickup-item-form').attr('action'),
                method: 'PUT',
                data,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    // Handle response
                    console.log(response);
                    const user_id = response.id;
                    const type = 'success';
                    const message = `Barang berhasil ${picked_by.length > 0 ? 'diambil' : 'disimpan'}!`
                    const alert = `
                        <div class="alert alert-${type} alert-dismissible">
                          <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                          <strong>Sukses!</strong> ${message}
                        </div>
                    `;
                    $('#alert-container').html(
                        alert
                    ); // Ganti '#alert-container' dengan ID dari elemen tempat Anda ingin menampilkan alert

                    // Tutup alert setelah 3 detik
                    setTimeout(() => {
                        $('.alert').alert('close');
                        window.location.reload();
                    }, 3000);

                    // Tutup modal setelah selesai menyimpan data
                    $('#modal-pickup-item').modal('hide');

                    // Reset form
                    $('#pickup-item-form').trigger("reset");
                    if (picked_by.length > 0) {
                        $('#btn-add-customer, #btn-add-item, #customer, #site_id, #btn-pickup, .btn-remove')
                            .attr("disabled", true);
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    const type = 'danger';
                    const validationErrors = xhr.responseJSON && xhr.responseJSON.errors
                        ? Object.values(xhr.responseJSON.errors).flat().join('<br>')
                        : '';
                    const message = validationErrors || (xhr.responseJSON && xhr.responseJSON.message)
                        || 'Data order tidak berhasil disimpan. Periksa log server untuk detail.';
                    const alert = `
                        <div class="alert alert-${type} alert-dismissible">
                          <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                          <strong>Oops!</strong> ${message}
                        </div>
                    `;
                    $('#alert-container').html(
                        alert
                    );
                    $('#btn-ambil, #btn-simpan').removeAttr('disabled');
                    $('#btn-ambil').text(originalBtnText);
                    $('#btn-simpan span').text('Simpan');
                }
            });

            $('html, body').animate({
                scrollTop: $("#alert-container").offset().top - 125
            }, 1000);
        }

        function renderItems() {
            const tbody = $('#table-items tbody'); // Ganti '#itemTable' dengan ID dari elemen tabel Anda
            tbody.empty(); // Kosongkan isi tabel sebelum menambahkan item baru


            // Loop melalui setiap item dan tambahkan baris HTML untuk masing-masing item
            console.log(items);
            items.forEach(function(item, index) {
                console.log('Jenis Produk', item.type);
                let type = getTypeById(item.type, products);
                const imageSource = ''; // Tentukan sumber gambar, misalnya dari properti gambar item
                let info_discount = parseInt(item.discount, 10) > 100 ? item.discount : item.bruto * (parseInt(item
                    .discount, 10) / 100);

                const row = `
                    <tr>
                        <th class="text-center">${index + 1}</th>
                        <td class="text-center">${item.id || '-'}</td>
                        <td class="text-center">${type.name}</td>
                        <td class="text-center">${item.keterangan}</td>
                        <td class="text-center">
                            <!--
                            <img src="${imageSource}" alt="Foto Barang" class="img-thumbnail" style="height:50px">
                            -->
                            <span class="btn btn-info btn-xs" style="margin-right: 15px;" data-toggle="modal" data-target="#modal-show-image-item" onclick="showImageAsTable(${index})">
                                <i class="fa fa-image margin-r-5"></i>
                                <span>Tampilkan Foto</span>
                            </span>
                        </td>
                        <td class="text-center">
                            <b>${parseInt(item.bruto, 10).toLocaleString('id-ID')}</b>
                        </td>
                        <td class="text-center">
                            <b>${parseInt(item.discount, 10).toLocaleString('id-ID')}${item.discount > 100 ? '' : '%'} ${item.discount > 100 ? '' : "(" + (parseInt(item.bruto, 10) * (item.discount / 100)).toLocaleString('id-ID') + ")"}</b>
                        </td>
                        <td class="text-center">
                            <b>${(parseInt(item.bruto, 10) - parseInt(info_discount, 10)).toLocaleString('id-ID')}</b>
                        </td>
                        <td class="text-center">
                            ${renderItemStateLabel(index, item.state)}
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-warning btn-xs margin-r-5" data-toggle="modal" data-target="#modal-edit-item" onclick="showEditItemForm(${index})">Edit</button>
                            ${renderItemStateButton(index, item.state)}
                            <!-- <button type="button" class="btn btn-danger btn-xs margin-r-5" onclick="removeItem(event, this, ${index})">Remove</button> -->
                        </td>
                    </tr>
                `;
                tbody.append(row); // Tambahkan baris ke tabel
            });
        }

        function saveItem(event) {
            $('#items').show();
            $('.total-items').show();
            event.preventDefault(); // Menghentikan aksi default dari submit form

            // Ambil nilai dari form
            const type = $('#type').val();
            console.log('id type', type);
            const keterangan = $('#keterangan').val();
            const biaya = $('#biaya').val().replace(/\./g, '');
            const gambar = dataFile;

            // Buat objek item
            const newItem = {
                type,
                keterangan,
                biaya,
                gambar
            };

            console.log(newItem);

            // Lakukan operasi CRUD di sini, misalnya tambahkan item ke array atau kirimkan ke server melalui AJAX

            // Contoh operasi CRUD sederhana (tambahkan item ke array)
            items.push(newItem); // items adalah variabel yang berisi array item

            renderItems();

            // Tampilkan pesan atau lakukan tindakan lainnya setelah berhasil menambahkan item
            const message = 'Barangh berhasil ditambahkan!';
            $('.top-right').notify({
                message: {
                    text: `Sukses! ${message}`
                }
            }).show();

            // Tutup modal setelah selesai menyimpan data
            $('#modal-add-item').modal('hide');

            // Reset form
            $('#add-item-form').trigger("reset");
            // Atau lakukan tindakan lainnya, seperti menutup modal, mereset form, dll.

            sumTotalItem();

            dataFile = [];
        }

        function editItem(event) {
            $('#items').show();
            $('.total-items').show();
            event.preventDefault(); // Menghentikan aksi default dari submit form

            const element = $('#item_element').val();

            // Ambil nilai dari form
            const type = $('#type_edit').val();
            const keterangan = $('#keterangan_edit').val();
            const bruto = $('#biaya_edit').val().replace(/\./g, '');
            const discount = $('#discount_item_edit').val().replace(/\./g, '');
            const teknisi1 = $('#teknisi1_edit').val();
            const teknisi2 = $('#teknisi2_edit').val();
            const teknisi3 = $('#teknisi3_edit').val();

            const netto = Number(items[element].netto);
            const vat = Number(items[element].vat);
            const total = Number(items[element].total);

            // Buat objek item
            const newItem = {
                id: items[element].id,
                type,
                keterangan,
                bruto,
                discount,
                netto,
                vat,
                total,
                gambar: dataFile,
                teknisi1_id: teknisi1,
                teknisi2_id: teknisi2, 
                teknisi3_id: teknisi3, 
                qc_id: $('#qc_edit').val(),             
                state: $('#state_edit').val()
            };

            console.log(newItem);

            // Lakukan operasi CRUD di sini, misalnya tambahkan item ke array atau kirimkan ke server melalui AJAX

            // Contoh operasi CRUD sederhana (tambahkan item ke array)
            items[element] = newItem; // items adalah variabel yang berisi array item

            renderItems();

            // Tampilkan pesan atau lakukan tindakan lainnya setelah berhasil menambahkan item
            const message = 'Barang berhasil diedit!';
            $('.top-right').notify({
                message: {
                    text: `Success! ${message}`
                }
            }).show();

            // Tutup modal setelah selesai menyimpan data
            $('#modal-edit-item').modal('hide');

            // Reset form
            $('#edit-item-form').trigger("reset");
            // Atau lakukan tindakan lainnya, seperti menutup modal, mereset form, dll.

            sumTotalItem();

            dataFile = [];
        }

        function resetFormAddItem() {
            const listImage = $('#list-image');
            listImage.empty();
            $('.list-image').hide();
            // Reset form
            $('#add-item-form').trigger("reset");
            // Atau lakukan tindakan lainnya, seperti menutup modal, mereset form, dll.

            dataFile = [];
        }

        function sumTotalItem() {
            let total = 0;
            let discount = 0;

            for (let i = 0; i < items.length; i++) {
                total += parseInt(items[i].bruto, 10);
                discount += parseInt(items[i].discount, 10) > 100 ? Number(items[i].discount) : items[i].bruto * (parseInt(
                    items[i].discount, 10) / 100);

            }
            $('#sub_total').text(total.toLocaleString('id-ID'));
            const total_expense = parseInt(total, 10);
            $('#discount').val(discount.toLocaleString('id-ID'));
            const dpBase = parseInt($('#dp-base').val(), 10) || 0;
            $('#pembayaran').text(parseInt(total - discount).toLocaleString('id-ID'));

            total = (total_expense - dpBase - parseInt(discount, 10));

            const kekurangan = !isNaN(total) ? total.toLocaleString('id-ID') : '-';
            $('#kekurangan').text(kekurangan);
            $('#kekurangan-sisa').val(kekurangan);

            const adjText = $('#adjustment-summary').text();
            let adjTotal = 0;
            if (adjText && adjText.trim() !== '') {
                adjTotal = parseInt(adjText.replace(/\./g, ''), 10) || 0;
                if (adjText.trim().startsWith('-')) {
                    adjTotal = -adjTotal;
                }
            }
            const baseTotal = parseInt($('#pembayaran').text().replace(/\./g, ''), 10) || 0;
            const grandTotal = baseTotal + adjTotal;
            $('#grand-total').text(grandTotal.toLocaleString('id-ID'));

            const dpWithAdj = dpBase + adjTotal;
            $('#dp').text(dpWithAdj.toLocaleString('id-ID'));
        }

        function padTwoDigits(num) {
            return num.toString().padStart(2, "0");
        }

        function dateInYyyyMmDdHhMmSs(date, dateDivider = "-") {

            return (
                [
                    date.getFullYear(),
                    padTwoDigits(date.getMonth() + 1),
                    padTwoDigits(date.getDate()),
                ].join(dateDivider) +
                " " + [
                    padTwoDigits(date.getHours()),
                    padTwoDigits(date.getMinutes()),
                    padTwoDigits(date.getSeconds()),
                ].join(":")
            );
        }

        $(function() {
            $('#modal-add-customer').on('shown.bs.modal', function() {
                $('#add-customer-form #name').focus();
            });
            $('#modal-show-image-item').on('hidden.bs.modal', function() {
                $('.content-image').empty();
            });
            $('#modal-lunas-item').on('shown.bs.modal', function() {
                getPaymentMerchantLunas();
                $('#nominal_pelunasan').focus();
            });
            $('#modal-add-item').on('hidden.bs.modal', function() {
                resetFormAddItem();
            });
            $('#modal-edit-item').on('shown.bs.modal', function() {
                $('.webcam-container').append(cameraContent);
                initializeCamera();
            });
            $('#modal-edit-item').on('hidden.bs.modal', function() {
                $('#item_element').val('');
                // $(`#type_edit option[value='1']`).attr("selected");
                $('#keterangan_edit').val('');
                $('#biaya_edit').val('');
                $('#discount_item_edit').val('');
                if ($('.webcam-container').length > 0) {
                    $('#closeCamera').trigger('click');
                }
                $('.webcam-container').empty();
                dataFile = [];
            });

            $('#customer').select2({
                placeholder: '-- Customer --',
                ajax: {
                    url: '{{ route('customer.search') }}', // Ganti dengan URL endpoint Anda
                    dataType: 'json',
                    delay: 250,
                    processResults: function(data) {
                        const options = [];
                        $.each(data, function(index, item) {
                            options.push({
                                id: item.id,
                                text: `${item.name} (${item.phone_number})`,
                                data: {
                                    address: item.address,
                                    phone: item.phone_number
                                }
                            });
                        });
                        return {
                            results: options
                        };
                    },
                    cache: true
                }
            });

            $('#customer').on('select2:select', function(e) {
                const data = e.params.data;
                const dataAttribute = data.data;

                const customerId = data.id;
                const customerName = data.text;
                const address = dataAttribute.address;
                const phone = dataAttribute.phone;

                // detail-user
                $('#detail-user').html(`
                        <p class="text-muted well well-sm no-shadow margin-b-10">
                            <strong>Customer Name:</strong> ${customerName === null ? '-' : customerName}
                             <br>
                            <strong>Address:</strong> ${address === null ? '-' : address}
                            <br>
                            <strong>Phone:</strong> ${phone === null ? '-' : phone}
                        </p>
                    `);

                // status-customer
                $('#status-customer').html(`
                        <p class="text-center margin-b-10"><b id="status">DIPROSES</b></p>
                        <p class="text-center margin-b-2"><b>Oleh: </b> <span id="oleh">-</span></p>
                        <p class="text-center margin-b-2"><b>Pada: </b> <span id="pada">-</span></p>
                    `);

                $('#customer_id').val(customerId);
            });

            // $('#customer').select2('open');
            // setTimeout(function() {
            //     // $('#customer').val('12').trigger('change.select2');
            //     $('#customer').on("select2:selecting", function(e) {
            //         $(this).val('12').trigger('change.select2')
            //     });
            // }, 500)
            $('#customer').val(6);
            // $('#customer').select2('open').trigger('change');

            const $newOption = $(`<option selected="selected"></option>`).val("{{ $order->id }}").text(
                "{{ $order->customer->name }}");
            $("#customer").append($newOption).trigger('change');

            $('#dp').on('input', function(e) {
                let total = $('#sub_total').text().replace(/\./g, '');
                const total_expense = parseInt(total, 10);
                const dp = $(this).val();

                // Hapus semua karakter selain digit
                let digitsOnly = dp.replace(/\D/g, '');

                total = total_expense - parseInt(digitsOnly, 10);

                // Format angka dengan menambahkan titik setiap 3 digit dari kanan ke kiri
                let formattedNumber = digitsOnly.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                // Update nilai input dengan angka yang diformat
                $(this).val(formattedNumber);

                const kekurangan = !isNaN(total) ? total.toLocaleString('id-ID') : '-';
                $('#kekurangan').text(kekurangan);
            });

            function cleanNumber(value) {
                 if (!value) return 0;

                return parseInt(
                    value.toString().replace(/\./g, ''),
                    10
                ) || 0;
            }

            function updateDp() {
                const amount = cleanNumber($('#nominal1').val());
                const split  = cleanNumber($('#nominal2').val());

                const totalDp = amount + split;
                $('#dp-base').val(totalDp);
                const adjText = $('#adjustment-summary').text();
                let adjTotal = 0;
                if (adjText && adjText.trim() !== '') {
                    adjTotal = cleanNumber(adjText);
                    if (adjText.trim().startsWith('-')) {
                        adjTotal = -adjTotal;
                    }
                }
                $('#dp').text(formatNumber(totalDp + adjTotal));
                $('#dp').trigger('input');

                const total = cleanNumber($('#sub_total').text()) - cleanNumber($('#discount').val());
                const sisa = Math.max(0, total - totalDp);
                $('#kekurangan').text(formatNumber(sisa));
                $('#kekurangan-sisa').val(formatNumber(sisa));

                const baseTotal = cleanNumber($('#pembayaran').text());
                const grandTotal = baseTotal + adjTotal;
                $('#grand-total').text(formatNumber(grandTotal));
            }

            function updateAdjustmentSummary() {
                let adjIn = 0;
                let adjOut = 0;
                $('input[name="adjustment_payment_ids[]"]').each(function() {
                    const paymentId = $(this).val();
                    const type = $(`select.adjustment-type-select[data-payment-id="${paymentId}"]`).val();
                    const amount = cleanNumber($(`input.adjustment-amount-input[data-payment-id="${paymentId}"]`).val());
                    if (type === 'out') {
                        adjOut += amount;
                    } else {
                        adjIn += amount;
                    }
                });
                const adjTotal = adjIn - adjOut;
                const $summary = $('#adjustment-summary');
                if (adjIn === 0 && adjOut === 0) {
                    $summary.closest('p').hide();
                } else {
                    $summary.closest('p').show();
                    $summary.text((adjTotal >= 0 ? '+' : '-') + formatNumber(Math.abs(adjTotal)));
                    $summary.css('color', adjTotal >= 0 ? '#00a65a' : '#dd4b39');
                }
                updateGrandTotal(adjTotal);

                const dpBase = cleanNumber($('#dp-base').val());
                $('#dp').text(formatNumber(dpBase + adjTotal));
            }

            function updateGrandTotal(adjTotal) {
                const baseTotal = cleanNumber($('#pembayaran').text());
                const grandTotal = baseTotal + adjTotal;
                $('#grand-total').text(formatNumber(grandTotal));
            }

            function formatNumber(num) {
                return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            $('#nominal1, #nominal2').on('keyup change', updateDp);
            $(document).on('keyup change', '.adjustment-amount-input, .adjustment-type-select', updateAdjustmentSummary);

            $('#diambil').on('input', function(e) {
                const diambilVal = $(this).val().trim();
                const kekuranganVal = $('#kekurangan-sisa').val();
                const kekuranganNum = parseInt(kekuranganVal.replace(/\./g, '')) || 0;

                if (diambilVal !== '' && kekuranganNum >= 0) {
                    $('#btn-ambil').removeAttr('disabled');
                } else {
                    $('#btn-ambil').attr('disabled', true);
                }
            });
            $('#biaya, #biaya_edit, #discount, #discount_item, #discount_item_edit, #kekurangan-sisa, #nominal1, #nominal2, #nominal_pelunasan').on('input',
                function(e) {
                    const value = $(this).val();

                    // Hapus semua karakter selain digit
                    let digitsOnly = value.replace(/\D/g, '');

                    // Format angka dengan menambahkan titik setiap 3 digit dari kanan ke kiri
                    let formattedNumber = digitsOnly.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                    // Update nilai input dengan angka yang diformat
                    $(this).val(formattedNumber);
                });

            $('#discount_item_edit').on('input', function(e) {
                const discount_item_edit = $(this).val();

                let digitsOnly = discount_item_edit.replace(/\D/g, '');

                let formattedNumber = digitsOnly.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                $(this).val(formattedNumber);


                const biaya = $('#biaya_edit').val().replace(/\D/g, '');
                const total_biaya = (Number(biaya));

                const total_item_edit = $('#total_item_edit');
                if (discount_item_edit === '') {
                    total_item_edit.val(total_biaya === 0 ? '' : total_biaya.toLocaleString('id-ID'));
                } else {
                    if (Number(digitsOnly) > 100) {
                        total_item_edit.val(total_biaya === 0 ? '' : (total_biaya - Number(digitsOnly))
                            .toLocaleString('id-ID'));
                        $('#total_after_discount_edit').text('').parent().css('display', 'none');
                    } else {
                        const total_after_discount_edit = total_biaya * (Number(digitsOnly) / 100);
                        if (Number(digitsOnly) === 100) {
                            total_item_edit.val(total_biaya === 0 ? '' : total_biaya.toLocaleString(
                                'id-ID'));
                            $('#total_after_discount_edit').text('').parent().css('display', 'none');
                        } else {
                            $('#total_after_discount_edit').text(total_after_discount_edit.toLocaleString(
                                'id-ID')).parent().css('display', 'inline');
                            total_item_edit.val(total_biaya === 0 ? '' : (total_biaya -
                                total_after_discount_edit).toLocaleString('id-ID'));
                        }
                    }
                }
            });

            $('#site_id').select2();

            let estimateServiceDone = moment("{{ $order->estimate_service_done }}").format('YYYY-MM-DD');
            let estimateTakeItem = moment("{{ $order->estimate_take_item }}").format('YYYY-MM-DD');
            $('#estimate_service_done').datepicker({
                todayHighlight: true,
                endDate: '+30d',
                datesDisabled: '+30d',
                autoclose: true,
                format: 'yyyy-mm-dd'
            }).datepicker("setDate", estimateServiceDone).on('changeDate', function(e) {
                // Dapatkan nilai dari datepicker
                const selectedDate = $('#estimate_service_done').datepicker('getDate');
                if (selectedDate) {
                    let newDate = moment(selectedDate).add(1, 'days');
                    $('#estimate_take_item').val(newDate.format('YYYY-MM-DD')).trigger('changeDate');
                }
            }).trigger('changeDate');
            $('#estimate_take_item').datepicker({
                todayHighlight: true,
                endDate: '+30d',
                datesDisabled: '+30d',
                autoclose: true,
                format: 'yyyy-mm-dd'
            }).datepicker('setDate', estimateTakeItem).trigger('changeDate');

            // $('.select2').select2();
            // $('.select2').select2({
            //     "language": {
            //         "noResults": function(){
            //             return "Nenhum registro encontrado.";
            //         }
            //     }
            // });

        });

        function toggleDelivery() {
            if ($('#is_delivery').is(':checked')) {
                $('#delivery-fields').show();
            } else {
                $('#delivery-fields').hide();
            }
        }

        // saat klik
        $('#is_delivery').on('change', function() {
            toggleDelivery();
        });
    </script>

@endsection
