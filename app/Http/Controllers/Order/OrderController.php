<?php

namespace App\Http\Controllers\Order;

use App\DataTables\OrdersDataTable;
use App\Http\Controllers\Controller;

use App\Models\City;
use App\Models\Config;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemPhoto;
use App\Models\Payment;
use App\Models\PaymentMerchant;
use App\Models\PaymentMethod;
use App\Models\Site;
use App\Models\User;
use App\Models\WhatsAppMessageLog;
use App\Models\WhatsAppSetting;
use App\Services\WhatsApp\ApiWaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Yajra\DataTables\DataTables;

class OrderController extends Controller
{
    private $statuses;
    public function __construct()
    {
        $this->statuses = ['New', 'Process', 'Picked Up'];
    }

    public function index(OrdersDataTable $dataTable)
    {
        $sites = Site::all();
        return $dataTable->render('orders.index', compact('sites'));
    }

    public function itemPositions(Request $request)
    {
        $selectedState = $request->get('state', 'ALL');
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status', 'ALL');
        $site_id = $request->get('site_id', 'ALL');
        $date_start = $request->get('date_start', '');
        $date_end = $request->get('date_end', '');

        $sites = Site::all();

        $states = OrderItem::whereHas('order', function ($query) {
                $query->where('transaction_type', 0);
            })
            ->whereNotNull('state')
            ->where('state', '<>', '')
            ->distinct()
            ->orderBy('state')
            ->pluck('state');

        $hasItemsWithoutState = OrderItem::whereHas('order', function ($query) {
                $query->where('transaction_type', 0);
            })
            ->where(function ($query) {
                $query->whereNull('state')->orWhere('state', '');
            })
            ->exists();

        $allowedStates = $states->concat(['BELUM_ADA_STATE', 'ALL']);
        if (!$allowedStates->contains($selectedState)) {
            $selectedState = 'ALL';
        }

        $query = OrderItem::query()
            ->select('order_items.*')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.transaction_type', 0)
            ->whereNull('orders.deleted_at')
            ->with([
                'order:id,number_ticket,created_at,estimate_take_item,status,site_id',
                'orderItemPhotos:id,order_item_id,thumbnail_url,preview_url',
            ]);

        if ($selectedState === 'BELUM_ADA_STATE') {
            $query->where(function ($query) {
                $query->whereNull('order_items.state')->orWhere('order_items.state', '');
            });
        } elseif ($selectedState !== 'ALL') {
            $query->where('order_items.state', $selectedState);
        }

        if ($status !== 'ALL') {
            $query->where('orders.status', 'like', '%' . $status . '%');
        }

        if ($site_id !== 'ALL') {
            $query->where('orders.site_id', $site_id);
        }

        if ($date_start !== '' && $date_end !== '') {
            $query->whereDate('orders.estimate_take_item', '>=', Carbon::parse($date_start)->toDateString())
                ->whereDate('orders.estimate_take_item', '<=', Carbon::parse($date_end)->toDateString());
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('orders.number_ticket', 'like', '%' . $search . '%')
                    ->orWhere('order_items.id', 'like', '%' . $search . '%')
                    ->orWhere('order_items.note', 'like', '%' . $search . '%');
            });
        }

        $items = $query
            ->orderByDesc('orders.created_at')
            ->orderByDesc('order_items.id')
            ->paginate(20)
            ->appends($request->query());

        return view('orders.item-positions', compact(
            'items',
            'states',
            'hasItemsWithoutState',
            'selectedState',
            'search',
            'status',
            'site_id',
            'date_start',
            'date_end',
            'sites'
        ));
    }

    public function printItemPositions(Request $request)
    {
        $selectedState = $request->get('state', 'ALL');
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status', 'ALL');
        $site_id = $request->get('site_id', 'ALL');
        $date_start = $request->get('date_start', '');
        $date_end = $request->get('date_end', '');

        $states = OrderItem::whereHas('order', function ($query) {
                $query->where('transaction_type', 0);
            })
            ->whereNotNull('state')
            ->where('state', '<>', '')
            ->distinct()
            ->orderBy('state')
            ->pluck('state');

        $allowedStates = $states->concat(['BELUM_ADA_STATE', 'ALL']);
        if (!$allowedStates->contains($selectedState)) {
            $selectedState = 'ALL';
        }

        $query = OrderItem::query()
            ->select('order_items.*')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.transaction_type', 0)
            ->whereNull('orders.deleted_at')
            ->with([
                'order:id,number_ticket,created_at,estimate_take_item,status,site_id',
                'orderItemPhotos:id,order_item_id,thumbnail_url,preview_url',
            ]);

        if ($selectedState === 'BELUM_ADA_STATE') {
            $query->where(function ($query) {
                $query->whereNull('order_items.state')->orWhere('order_items.state', '');
            });
        } elseif ($selectedState !== 'ALL') {
            $query->where('order_items.state', $selectedState);
        }

        if ($status !== 'ALL') {
            $query->where('orders.status', 'like', '%' . $status . '%');
        }

        if ($site_id !== 'ALL') {
            $query->where('orders.site_id', $site_id);
        }

        if ($date_start !== '' && $date_end !== '') {
            $query->whereDate('orders.estimate_take_item', '>=', Carbon::parse($date_start)->toDateString())
                ->whereDate('orders.estimate_take_item', '<=', Carbon::parse($date_end)->toDateString());
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('orders.number_ticket', 'like', '%' . $search . '%')
                    ->orWhere('order_items.id', 'like', '%' . $search . '%')
                    ->orWhere('order_items.note', 'like', '%' . $search . '%');
            });
        }

        $items = $query
            ->orderByDesc('orders.created_at')
            ->orderByDesc('order_items.id')
            ->get();

        $siteName = 'Semua Cabang';
        if ($site_id !== 'ALL') {
            $site = Site::find($site_id);
            if ($site) {
                $siteName = $site->name;
            }
        }

        $statusLabel = 'Semua Status';
        if ($status !== 'ALL') {
            $statusLabel = $status;
        }

        $stateLabel = 'Semua State';
        if ($selectedState === 'BELUM_ADA_STATE') {
            $stateLabel = 'Belum Ada State';
        } elseif ($selectedState !== 'ALL') {
            $stateLabel = ucwords($selectedState);
        }

        return view('orders.print-item-positions', compact(
            'items',
            'selectedState',
            'search',
            'status',
            'site_id',
            'date_start',
            'date_end',
            'siteName',
            'statusLabel',
            'stateLabel'
        ));
    }

    public function report(OrdersDataTable $dataTable)
    {
        $sites = Site::all();
        $start_date = now('Asia/Jakarta')->startOfDay();    
        $end_date   = now('Asia/Jakarta')->endOfDay();
    
        // isi request date_start dan date_end jika kosong
        request()->merge([
            'date_start' => request('date_start', $start_date->format('Y-m-d H:i:s')),
            'date_end'   => request('date_end', $end_date->format('Y-m-d H:i:s')),
        ]);
    
        return $dataTable->render('orders.index', compact('sites', 'start_date', 'end_date'));
    }

    public function selesaiBesok(OrdersDataTable $dataTable){
        $sites = Site::all();
        $start_date = now('Asia/Jakarta')->startOfDay();    
        $end_date   = now('Asia/Jakarta')->endOfDay();

        $is_ready_tomorrow = request('is_ready_tomorrow', 'False');
        // dd(request('is_ready_tomorrow', 'False'));
        // isi request date_start dan date_end jika kosong
        request()->merge([
            'date_start' => request('date_start', $start_date->format('Y-m-d H:i:s')),
            'date_end'   => request('date_end', $end_date->format('Y-m-d H:i:s')),
            'is_ready_tomorrow' => True
        ]);

        // dd(request());
    
        return $dataTable->render('orders.index', compact('sites', 'start_date', 'end_date', 'is_ready_tomorrow'));
    }

    public function create()
    {
        $config = Config::find(1);
        $customers = Customer::all();
        $statuses = $this->statuses;

        $products = Product::where('type', '=', 1)->get();
        $payment_methods = PaymentMethod::all();
        $payment_merchants = PaymentMerchant::all();
        $sites = Site::all();
        $cities = City::all();
        $users = User::whereHas('roles', fn($q) => 
                    $q->whereIn('name', ['driver'])
                )->get();

        return view('orders.create', compact('statuses', 'customers', 'products', 'payment_methods', 'payment_merchants', 'sites', 'cities', 'config', 'users'));
    }

    public function store(Request $request)
    {
        // if ($request->ajax()) {
        //     return response()->json($request->post());
        // }

        $config = Config::find(1);
        $items = $request->items;
        $item_images = $request->item_images;
        // dump(count($product));
        // dd($items);

        
        $amount_payment = $request->amount_payment;
        $split_amount_payment = $request->split_amount_payment;
        $dp = $amount_payment + $split_amount_payment;
        $kekurangan = $request->total - $dp;
        $total = $request->total;
        $discount = $request->discount;
        $netto = $total - $discount;
        $customer_id = $request->customer_id;
        $site_id = $request->site_id;
        $note = $request->note;
        $is_delivery = $request->is_delivery;
        $address = $request->address;
        $link_map_address = $request->link_map_address;
        $driver_id = $request->driver_id;
        $payment_method_id = $request->payment_method ?: null;
        $payment_merchant_id = $request->payment_merchant ?: null;
        $split_payment_method_id = $request->split_payment_method ?: null;
        $split_payment_merchant_id = $request->split_payment_merchant ?: null;
        $estimate_take_item = Carbon::parse($request->estimate_take_item);

        // selalu 1 hari sebelum
        $estimate_service_done = $estimate_take_item->copy()->subDay();

        $vat = calculate_included_vat($netto, $config->vat);

        try {
            DB::beginTransaction();

            $order = Order::create([
                'bruto' => $total,
                'discount' => $discount,
                'netto' => $netto,
                'vat' => $vat,
                'total' => $netto - $vat,
                'uang_muka' => $dp,
                'status' => 'DIPROSES',
                'sisa_pembayaran' => $kekurangan,
                'customer_id' => $customer_id,
                'created_by' => auth()->user()->id,
                'transaction_type' => 0,
                'site_id' => $site_id,
                'estimate_service_done' => $estimate_service_done,
                'estimate_take_item' => $estimate_take_item,
                'note' => $note,
                'address'=> $address,
                'is_delivery'=> $is_delivery,
                'link_map_address'=> $link_map_address,
                'driver_id'=> $driver_id
            ]);

            $number_ticket = Site::nextTicketNumber($site_id);
            $order->update(['number_ticket' => $number_ticket]);

            for ($i = 0; $i < count($items); $i++) {
                $totalItem = $items[$i]['biaya'];
                $discountItem = $items[$i]['discount_item'];

                if($discountItem > 100) {
                    $total_discount_item = (int) $items[$i]['discount_item'];
                } else {
                    $total_discount_item = $totalItem * ($discountItem / 100);
                }

                $nettoItem = $totalItem - $total_discount_item;
                $vatItem = calculate_included_vat($nettoItem, $config->vat);

                $order_item = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $items[$i]['type'],
                    'bruto' => $totalItem,
                    'discount' => $discountItem,
                    'netto' => $nettoItem,
                    'vat' => $vatItem,
                    'total' => $nettoItem - $vatItem,
                    'note' => $items[$i]['keterangan'],
                    'transaction_type' => 0,
                    'state' => 'masuk'
                ]);

                if(isset($items[$i]['gambar'])) {
                    $gambar = $items[$i]['gambar'];
                    for ($j = 0; $j < count($gambar); $j++) {
                        $randomFilename = Str::uuid()->toString();
                        $base64Image = $gambar[$j];
                        $split = explode(',', substr($base64Image, 5), 2);
                        $mime = $split[0];
                        $mime_split_without_base64 = explode(';', $mime, 2);
                        $mime_split = explode('/', $mime_split_without_base64[0], 2);
                        $extension = $mime_split[1];

                        $today = now();
                        $tahun = $today->format('Y');
                        $bulan = $today->format('m');
                        $tanggal = $today->format('d');
                        
                        $folder = "thumbnails/{$tahun}/{$bulan}/{$tanggal}";
                        $filePathThumbnail = "{$folder}/$randomFilename.$extension";

                        $image = explode('base64,', $base64Image);
                        $image = end($image);
                        $image = str_replace(' ', '+', $image);

                        $decodedImage = base64_decode($image);

                        $resizedImage = Image::make($decodedImage)
                            ->resize(800, null, function ($constraint) {
                                $constraint->aspectRatio();
                                $constraint->upsize();
                            })
                            ->encode($extension, 75);

                        Storage::disk('public')->put($filePathThumbnail, $resizedImage);

                        OrderItemPhoto::create([
                            'order_item_id' => $order_item->id,
                            'thumbnail_url' => $filePathThumbnail,
                            'preview_url' => $filePathThumbnail,
                        ]);
                    }
                }
            }

            $now = Carbon::now();
            $threshold = $now->subSeconds(5);
            
            $payment_type = Payment::TYPE_DP; // dp

            $create_payment_id = null;

            // Hanya buat payment jika amount_payment > 0 (ada DP / ada pembayaran)
            if ((int) $amount_payment > 0) {
                // Jika tidak ada split dan kekurangan 0, tipe LUNAS
                if ((int) $split_amount_payment == 0 && $kekurangan == 0) {
                    $payment_type = Payment::TYPE_LUNAS;
                }

                $existing = Payment::where('order_id', $order->id)
                    ->where('payment_type', $payment_type)
                    ->where('value', (int) $amount_payment)
                    ->where('payment_method_id', $payment_method_id)
                    ->where('payment_merchant_id', $payment_merchant_id)
                    ->where('created_at', '>=', $threshold)
                    ->first();
                
                if (!$existing) {
                    $create_payment_id = Payment::create([
                        'order_id' => $order->id,
                        'payment_type' => $payment_type,
                        'value' => (int) $amount_payment,
                        'payment_method_id' => $payment_method_id,
                        'payment_merchant_id' => $payment_merchant_id,
                    ]);
                } else {
                    $create_payment_id = $existing;
                }

                if (!$create_payment_id) {
                    DB::rollBack();
                    return response()->json(['message' => 'Error creating order Mohon buat ulang ordernya yaa'], 500);
                }
            }

            if ((int) $split_amount_payment > 0 && $request->split_payment)
            {
                $split_payment_type = Payment::TYPE_SPLIT_DP;

                $existing = Payment::where('order_id', $order->id)
                ->where('payment_type', $split_payment_type)
                ->where('value', (int) $split_amount_payment)
                ->where('payment_method_id', $split_payment_method_id)
                ->where('payment_merchant_id', $split_payment_merchant_id)
                ->where('created_at', '>=', $threshold)
                ->first();
            
                if (!$existing) {
                    $create_split_payment_id = Payment::create([
                        'order_id' => $order->id,
                        'payment_type' => $split_payment_type,
                        'value' => (int) $split_amount_payment,
                        'payment_method_id' => $split_payment_method_id,
                        'payment_merchant_id' => $split_payment_merchant_id,
                    ]);
                } else {
                    $create_split_payment_id = $existing;
                }

                if(!$create_split_payment_id){
                    DB::rollBack();
                    return response()->json(['message' => 'Error creating order Mohon buat ulang ordernya yaa'], 500);
                }
            }

            if ($create_payment_id) {
                $order->update(['payment_id' => $create_payment_id->id]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal membuat order: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'message' => 'Error creating order Mohon buat ulang ordernya yaa',
                'error' => $e->getMessage(),
            ], 500);
        }

        if ($request->ajax()) {
            return response()->json($order);
        }

        return redirect()->route('orders.index')->with('success', 'Sukses! Pesanan ' . $order->name . ' berhasil dibuat!');
    }

    public function show($id)
    {
        $config = Config::find(1);
        $order = Order::where('transaction_type', 0)->with(['orderItems.orderItemPhotos' => function ($query) {
            $query->whereNull('deleted_at');
        }])->findOrFail($id);
        // dd($order);
        $customers = Customer::all();
        $statuses = $this->statuses;
        // dd($statuses);
        $first_payment = Payment::where('order_id', $id)
            ->whereIn('payment_type', [Payment::TYPE_DP, Payment::TYPE_SPLIT_DP])
            ->orderBy('id', 'asc')
            ->get();
        $payments = Payment::where('order_id', $id)
            ->orderBy('id', 'asc')
            ->get();

        $payment1 = $first_payment->where('payment_type', Payment::TYPE_DP)->first();
        $splitPayment = $first_payment->where('payment_type', Payment::TYPE_SPLIT_DP)->first();
        $second_payment = Payment::where('order_id', $id)
            ->where('payment_type', Payment::TYPE_LUNAS)
            ->orderBy('id', 'desc')
            ->first();

        if (!$payment1 && $second_payment) {
            $payment1 = $second_payment;
            $second_payment = null;
        }
        $payment_methods = PaymentMethod::all();
        $payment_merchants = PaymentMerchant::all();
        $products = Product::all('id', 'name');
        $users_teknisi = User::whereHas('roles', fn($q) => 
                    $q->whereIn('name', ['teknisi'])
                )->get();
        $users_driver = User::whereHas('roles', fn($q) => 
                    $q->whereIn('name', ['driver'])
                )->get();
        $users_qc = User::all();
        $users = User::all();



        $sites = Site::all();

        $bonWhatsappUrl = URL::signedRoute('orders.print.shared', [
            'id' => $order->id,
            'type' => 'customer',
        ]);
        $whatsappMessages = [
            'bon' => $this->buildWhatsAppMessage($order, 'bon', $bonWhatsappUrl),
            'pickup_reminder' => $this->buildWhatsAppMessage($order, 'pickup_reminder', $bonWhatsappUrl),
        ];
        $whatsappSentCount = WhatsAppMessageLog::where('order_id', $order->id)
            ->where('status', 'queued')
            ->count();
        $lastWhatsAppSentAt = WhatsAppMessageLog::where('order_id', $order->id)
            ->where('status', 'queued')
            ->latest('created_at')
            ->value('created_at');
        [$whatsappSenders, $whatsappSenderErrors] = $this->availableWhatsAppSenders();

        return view('orders.show', compact('order', 'customers', 'statuses', 'payment_methods', 'payment_merchants', 'users_driver',
        'products', 'sites', 'config', 'first_payment', 'second_payment', 'payment1', 'splitPayment', 'payments', 'users', 'users_teknisi', 'users_qc',
        'bonWhatsappUrl', 'whatsappMessages', 'whatsappSentCount', 'lastWhatsAppSentAt', 'whatsappSenders', 'whatsappSenderErrors'));
    }

    public function sendWhatsAppBon(Request $request, Order $order)
    {
        $validated = $request->validate([
            'message_template' => 'required|in:bon,pickup_reminder',
            'whatsapp_sender' => ['required', 'string', 'max:150', 'regex:/^(fonnte|apiwa)\|.+$/'],
        ], [
            'whatsapp_sender.required' => 'Pilih device WhatsApp yang akan digunakan.',
            'whatsapp_sender.regex' => 'Device WhatsApp yang dipilih tidak valid.',
        ]);
        $order->loadMissing('customer');
        $phoneNumber = preg_replace('/\D+/', '', (string) optional($order->customer)->phone_number);

        if (!$order->customer || !$phoneNumber) {
            return back()->with('error', 'Nomor WhatsApp pelanggan belum tersedia.');
        }

        if (strlen($phoneNumber) < 8 || strlen($phoneNumber) > 16) {
            return back()->with('error', 'Nomor WhatsApp pelanggan tidak valid.');
        }

        $bonUrl = URL::signedRoute('orders.print.shared', [
            'id' => $order->id,
            'type' => 'customer',
        ]);
        $message = $this->buildWhatsAppMessage($order, $validated['message_template'], $bonUrl);
        [$provider, $senderId] = explode('|', $validated['whatsapp_sender'], 2);
        $senderName = $senderId;

        try {
            if ($provider === 'fonnte') {
                $setting = WhatsAppSetting::current();
                $device = $this->findFonnteDevice($senderId, $setting);
                $senderName = (string) ($device['name'] ?? $senderId);
                $response = Http::asForm()
                    ->timeout(20)
                    ->withHeaders(['Authorization' => $device['token']])
                    ->post($setting->send_endpoint, [
                        'target' => $phoneNumber,
                        'message' => $message,
                        'countryCode' => (string) $setting->country_code,
                        'typing' => 'true',
                        'preview' => 'false',
                    ]);
                $payload = is_array($response->json()) ? $response->json() : [];
                $isSuccess = $response->successful()
                    && (bool) ($payload['status'] ?? $payload['Status'] ?? false);
                $reason = $payload['reason'] ?? $payload['detail'] ?? 'Fonnte menolak pengiriman pesan.';
            } else {
                $client = new ApiWaClient();
                $device = collect($client->devices())->first(function ($item) use ($senderId) {
                    return (string) ($item['id'] ?? '') === $senderId
                        && strtolower((string) ($item['status'] ?? '')) === 'connected';
                });

                if (!$device) {
                    throw new \RuntimeException('Device APIWA tidak ditemukan atau sedang tidak terhubung.');
                }

                $senderName = (string) ($device['name'] ?? $senderId);
                $response = $client->sendMessage(
                    $senderId,
                    $this->normalizeApiWaRecipient($phoneNumber),
                    $message
                );
                $payload = is_array($response->json()) ? $response->json() : [];
                $messageStatus = strtolower((string) ($payload['data']['status'] ?? ''));
                $isSuccess = $response->successful() && in_array($messageStatus, ['pending', 'sent'], true);
                $reason = $payload['message'] ?? $payload['data']['error'] ?? 'APIWA menolak pengiriman pesan.';
            }

            if (!$isSuccess) {
                $this->logWhatsAppMessage($order, $phoneNumber, $provider, $senderName, $message, 'failed', $payload);
                Log::warning('Pengiriman bon WhatsApp gagal.', [
                    'order_id' => $order->id,
                    'provider' => $provider,
                    'status_code' => $response->status(),
                    'reason' => $reason,
                ]);

                return back()->with('error', 'Pesan WhatsApp gagal dikirim: ' . $reason);
            }

            $this->logWhatsAppMessage($order, $phoneNumber, $provider, $senderName, $message, 'queued', $payload);
        } catch (\Throwable $exception) {
            $this->logWhatsAppMessage($order, $phoneNumber, $provider, $senderName, $message, 'failed', [
                'reason' => $exception->getMessage(),
            ]);
            Log::error('Koneksi provider WhatsApp gagal.', [
                'order_id' => $order->id,
                'provider' => $provider,
                'message' => $exception->getMessage(),
            ]);

            return back()->with('error', 'Pesan WhatsApp gagal dikirim: ' . $exception->getMessage());
        }

        return back()->with(
            'success',
            'Pesan WhatsApp berhasil dikirim melalui ' . $senderName . ' (' . strtoupper($provider) . ').'
        );
    }

    private function buildWhatsAppMessage(Order $order, string $templateType, string $bonUrl)
    {
        $order->loadMissing('customer');
        $template = $templateType === 'pickup_reminder'
            ? config('whatsapp.pickup_reminder_template')
            : config('whatsapp.order_message_template');

        $estimate = '-';
        if ($order->estimate_take_item) {
            try {
                $estimateDate = Carbon::parse($order->estimate_take_item)->timezone('Asia/Jakarta');
                $estimate = $estimateDate->format(
                    preg_match('/\d{2}:\d{2}/', (string) $order->estimate_take_item) ? 'd-m-Y H:i' : 'd-m-Y'
                );
                if (preg_match('/\d{2}:\d{2}/', (string) $order->estimate_take_item)) {
                    $estimate .= ' WIB';
                }
            } catch (\Throwable $exception) {
                $estimate = (string) $order->estimate_take_item;
            }
        }

        return strtr($template, [
            '{nama_pelanggan}' => optional($order->customer)->name ?: 'Pelanggan',
            '{no_bon}' => $order->number_ticket ?: '-',
            '{estimasi_selesai}' => $estimate,
            '{link_bon}' => $bonUrl,
        ]);
    }

    private function availableWhatsAppSenders(): array
    {
        $senders = collect();
        $errors = [];

        try {
            $setting = WhatsAppSetting::current();
            if (!$setting->account_token) {
                throw new \RuntimeException('Account token Fonnte belum dikonfigurasi.');
            }
            $response = Http::timeout(20)
                ->withHeaders(['Authorization' => $setting->account_token])
                ->post($setting->get_devices_endpoint);
            $payload = $response->json();
            if (!$response->successful() || !($payload['status'] ?? false)) {
                throw new \RuntimeException($payload['reason'] ?? 'Daftar device Fonnte tidak dapat diambil.');
            }

            collect($payload['data'] ?? [])->each(function ($device) use ($senders) {
                if (strtolower((string) ($device['status'] ?? '')) === 'connect' && !empty($device['token'])) {
                    $senders->push([
                        'value' => 'fonnte|' . (string) $device['device'],
                        'label' => (string) ($device['name'] ?? $device['device']) . ' (Fonnte)',
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            $errors[] = 'Fonnte: ' . $exception->getMessage();
        }

        try {
            collect((new ApiWaClient())->devices())->each(function ($device) use ($senders) {
                if (strtolower((string) ($device['status'] ?? '')) === 'connected') {
                    $senders->push([
                        'value' => 'apiwa|' . (string) $device['id'],
                        'label' => (string) ($device['name'] ?? $device['id']) . ' (APIWA)',
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            $errors[] = 'APIWA: ' . $exception->getMessage();
        }

        return [$senders, $errors];
    }

    private function findFonnteDevice(string $deviceId, WhatsAppSetting $setting): array
    {
        if (!$setting->account_token) {
            throw new \RuntimeException('Account token Fonnte belum dikonfigurasi.');
        }

        $response = Http::timeout(20)
            ->withHeaders(['Authorization' => $setting->account_token])
            ->post($setting->get_devices_endpoint);
        $payload = $response->json();
        if (!$response->successful() || !($payload['status'] ?? false)) {
            throw new \RuntimeException($payload['reason'] ?? 'Device Fonnte tidak dapat diverifikasi.');
        }

        $device = collect($payload['data'] ?? [])->first(function ($item) use ($deviceId) {
            return (string) ($item['device'] ?? '') === $deviceId
                && strtolower((string) ($item['status'] ?? '')) === 'connect'
                && !empty($item['token']);
        });

        if (!$device) {
            throw new \RuntimeException('Device Fonnte tidak ditemukan atau sedang tidak terhubung.');
        }

        return $device;
    }

    private function normalizeApiWaRecipient(string $phoneNumber): string
    {
        $phoneNumber = preg_replace('/\D+/', '', $phoneNumber);
        if (substr($phoneNumber, 0, 1) === '0') {
            return (string) WhatsAppSetting::current()->country_code . substr($phoneNumber, 1);
        }

        return $phoneNumber;
    }

    private function logWhatsAppMessage(Order $order, $target, $provider, $senderDevice, $message, $status, array $payload)
    {
        try {
            $providerIds = $provider === 'apiwa'
                ? ($payload['data']['id'] ?? null)
                : ($payload['id'] ?? null);

            WhatsAppMessageLog::create([
                'order_id' => $order->id,
                'sent_by' => auth()->id(),
                'target' => $target,
                'provider' => $provider,
                'sender_device' => mb_substr((string) $senderDevice, 0, 30),
                'message' => $message,
                'status' => $status,
                'provider_message_id' => is_array($providerIds) ? implode(',', $providerIds) : $providerIds,
                'request_id' => $payload['requestid'] ?? null,
                'provider_response' => json_encode($payload),
            ]);
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan riwayat pesan WhatsApp.', [
                'order_id' => $order->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function edit($id)
    {
        $order = Order::with('orderItems.orderItemPhotos')->findOrFail($id);
        $customers = Customer::all();
        $statuses = $this->statuses;

        return view('orders.edit', compact('order', 'statuses', 'customers'));
    }

    /**
     * @param Request $request
     * @param $id
     * @return JsonResponse|RedirectResponse
     */
    public function update(Request $request, $id)
    {
        // if ($request->ajax()) {
        //     return response()->json($request->post());
        // }

        $config = Config::find(1);
        $items = $request->items;
        $bruto = $request->bruto;
        $discount = $request->discount;
        $status = $request->status;
        $sisa_pembayaran = $request->sisa_pembayaran;
        $customer_id = $request->customer_id;
        $picked_by = $request->picked_by;
        $picked_at = $request->picked_at;
        $site_id = $request->site_id;
        $estimate_service_done = $request->estimate_service_done;
        $estimate_take_item =  $request->estimate_take_item;
        $note =  $request->note;
        $complain =  $request->complain;
        $uang_muka = $request->uang_muka;
        $nominal1 = $request->nominal1;
        $nominal2 = $request->nominal2;
        $address = $request->address;
        $driver_id = $request->driver_id;
        $is_delivery = $request->is_delivery;
        $link_map_address = $request->link_map_address;
        $payment_method_id = $request->payment_method ?: null;
        $payment_merchant_id = $request->payment_merchant ?: null;
        $temp_adjustment_type = $request->temp_adjustment_type;
        $temp_adjustment_amount = $request->temp_adjustment_amount ? (int) str_replace('.', '', $request->temp_adjustment_amount) : 0;
        $temp_adjustment_remarks = $request->temp_adjustment_remarks ?? null;

        $nettoItem = $bruto - $discount;
        $vatItem = calculate_included_vat($nettoItem, $config->vat);

        $data = collect([
            'uang_muka' => $uang_muka,
            'total' => $nettoItem - $vatItem,
            'vat' => $vatItem,
            'netto' => $nettoItem,
            'discount' => $discount,
            'bruto' => $bruto,
            'status' => $status,
            'sisa_pembayaran' => $sisa_pembayaran,
            'customer_id' => $customer_id,
            'site_id' => $site_id,
            'picked_by' => $picked_by,
            'note' => $note,
            'complain' => $complain,
            'picked_at' => date('Y-m-d H:i:s', strtotime($picked_at)),
            'estimate_service_done' => $estimate_service_done,
            'estimate_take_item' => $estimate_take_item,
            'is_delivery' => $is_delivery,
            'address' => $address,
            'link_map_address' => $link_map_address,
            'driver_id' => $driver_id,
            'temp_adjustment' => $temp_adjustment_type && $temp_adjustment_amount > 0
                ? ($temp_adjustment_type === 'in' ? $temp_adjustment_amount : -$temp_adjustment_amount)
                : 0,
            'remarks_adjustment' => $temp_adjustment_remarks,
        ]);

        $paymentData = $request->validate([
            'first_payment_id' => 'nullable|integer|exists:payments,id',
            'payment_method_first' => 'required_with:first_payment_id|integer|exists:payment_methods,id',
            'payment_merchant_first' => 'nullable|integer|exists:payment_merchants,id',
            'first_split_payment_id' => 'nullable|integer|exists:payments,id',
            'split_payment_method_first' => 'required_with:first_split_payment_id|integer|exists:payment_methods,id',
            'split_payment_merchant_first' => 'nullable|integer|exists:payment_merchants,id',
            'second_payment_id' => 'nullable|integer|exists:payments,id',
            'payment_method_second' => 'required_with:second_payment_id|integer|exists:payment_methods,id',
            'payment_merchant_second' => 'nullable|integer|exists:payment_merchants,id',
        ]);

        try {
            DB::beginTransaction();

            $order = Order::with('orderItems.orderItemPhotos')->findOrFail($id);
            $paymentUpdates = [
                [
                    'id' => $paymentData['first_payment_id'] ?? null,
                    'type' => Payment::TYPE_DP,
                    'method' => $paymentData['payment_method_first'] ?? null,
                    'merchant' => $paymentData['payment_merchant_first'] ?? null,
                    'value' => $nominal1,
                ],
                [
                    'id' => $paymentData['first_split_payment_id'] ?? null,
                    'type' => Payment::TYPE_SPLIT_DP,
                    'method' => $paymentData['split_payment_method_first'] ?? null,
                    'merchant' => $paymentData['split_payment_merchant_first'] ?? null,
                    'value' => $nominal2,
                ],
                [
                    'id' => $paymentData['second_payment_id'] ?? null,
                    'type' => Payment::TYPE_LUNAS,
                    'method' => $paymentData['payment_method_second'] ?? null,
                    'merchant' => $paymentData['payment_merchant_second'] ?? null,
                ],
            ];

            foreach ($paymentUpdates as $paymentUpdate) {
                if (empty($paymentUpdate['id'])) {
                    continue;
                }

                $paymentMethodId = $paymentUpdate['method'];
                $paymentMerchantId = $paymentUpdate['merchant'] ?: null;
                if ($paymentMerchantId && !PaymentMerchant::where('id', $paymentMerchantId)
                    ->where('payment_method_id', $paymentMethodId)
                    ->exists()) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Penyedia pembayaran tidak sesuai dengan metode pembayaran.',
                    ], 422);
                }

                $payment = Payment::where('order_id', $order->id)
                    ->findOrFail($paymentUpdate['id']);
                $updateData = [
                    'payment_method_id' => $paymentMethodId,
                    'payment_merchant_id' => $paymentMerchantId,
                ];
                if (array_key_exists('value', $paymentUpdate)) {
                    $updateData['value'] = $paymentUpdate['value'];
                }
                $payment->update($updateData);
            }

            // Update existing adjustment payments
            $existingAdjustments = $request->existing_adjustments;
            if (is_array($existingAdjustments)) {
                foreach ($existingAdjustments as $adj) {
                    if (empty($adj['id'])) continue;

                    $adjAmount = isset($adj['amount']) ? (int) str_replace('.', '', $adj['amount']) : 0;
                    $adjType = $adj['type'] ?? null;
                    $adjMethod = $adj['method'] ?? null;
                    $adjMerchant = $adj['merchant'] ?? null;

                    if ($adjMerchant && !PaymentMerchant::where('id', $adjMerchant)
                        ->where('payment_method_id', $adjMethod)
                        ->exists()) {
                        DB::rollBack();
                        return response()->json([
                            'message' => 'Penyedia pembayaran adjustment tidak sesuai dengan metode pembayaran.',
                        ], 422);
                    }

                    $paymentType = $adjType === 'in' ? Payment::TYPE_ADJUSTMENT_IN : Payment::TYPE_ADJUSTMENT_OUT;

                    $adjPayment = Payment::where('order_id', $order->id)
                        ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                        ->find($adj['id']);

                    if ($adjPayment) {
                        $adjPayment->update([
                            'payment_type' => $paymentType,
                            'value' => $adjAmount,
                            'payment_method_id' => $adjMethod,
                            'payment_merchant_id' => $adjMerchant ?: null,
                        ]);
                    }
                }
            }

            if (!is_null($picked_by)) {
                $sisa_pembayaran_int = (int) str_replace('.', '', $sisa_pembayaran);

                $adjustment_amount = $request->adjustment_amount ? (int) str_replace('.', '', $request->adjustment_amount) : 0;
                $adjustment_type = $request->adjustment_type;

                if (!$adjustment_amount) {
                    $existingAdjCount = Payment::where('order_id', $order->id)
                        ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
                        ->count();
                    if ($existingAdjCount == 0) {
                        if ($temp_adjustment_amount > 0 && $temp_adjustment_type) {
                            $adjustment_amount = $temp_adjustment_amount;
                            $adjustment_type = $temp_adjustment_type;
                        } elseif ($order->temp_adjustment != 0) {
                            $adjustment_amount = abs($order->temp_adjustment);
                            $adjustment_type = $order->temp_adjustment > 0 ? 'in' : 'out';
                        }
                    }
                }

                $lunasAmount = $sisa_pembayaran_int;
                if ($adjustment_amount > 0 && $adjustment_type === 'in') {
                    $lunasAmount = $sisa_pembayaran_int - $adjustment_amount;
                }

                if ($lunasAmount > 0) {
                    $payment = Payment::create([
                        'order_id' => $order->id,
                        'payment_type' => Payment::TYPE_LUNAS,
                        'value' => $lunasAmount,
                        'payment_method_id' => $payment_method_id,
                        'payment_merchant_id' => $payment_merchant_id,
                    ]);
                    $data->put('payment_id', $payment->id);
                }

                if ($adjustment_amount > 0 && $adjustment_type) {
                    $adjustmentPaymentType = $adjustment_type === 'in'
                        ? Payment::TYPE_ADJUSTMENT_IN
                        : Payment::TYPE_ADJUSTMENT_OUT;

                    Payment::create([
                        'order_id' => $order->id,
                        'payment_type' => $adjustmentPaymentType,
                        'value' => $adjustment_amount,
                        'payment_method_id' => $payment_method_id,
                        'payment_merchant_id' => $payment_merchant_id,
                    ]);

                    $data->put('temp_adjustment', 0);
                }
            } else {
                $data->forget(['status', 'sisa_pembayaran', 'picked_by', 'picked_at']);
            }

            // Recalculate uang_muka and sisa_pembayaran from payment types (exclude adjustments)
            $allPayments = Payment::where('order_id', $order->id)->get();
            $totalPaid = 0;
            foreach ($allPayments as $p) {
                if (in_array($p->payment_type, [Payment::TYPE_DP, Payment::TYPE_SPLIT_DP, Payment::TYPE_LUNAS])) {
                    $totalPaid += $p->value;
                }
            }
            $data->put('uang_muka', $totalPaid);
            $data->put('sisa_pembayaran', max(0, $nettoItem - $totalPaid));

            $order->update($data->all());
            $isPickedUp = strtoupper((string) $order->status) === 'DIAMBIL';

            if ($isPickedUp) {
                $order->orderItems()->update(['state' => 'selesai']);
            }

            for ($i = 0; $i < count($items); $i++) {
                $order_item = OrderItem::findOrFail($items[$i]['id']);

                $totalItem = (int) $items[$i]['bruto'];
                $discountItem = (int) $items[$i]['discount'];
                $teknisi1 = $items[$i]['teknisi1_id'];
                $teknisi2 = $items[$i]['teknisi2_id'];
                $teknisi3 = $items[$i]['teknisi3_id'];
                $qc = $items[$i]['qc_id'];
                $state = $isPickedUp ? 'selesai' : $items[$i]['state'];

                if($discountItem > 100) {
                    $total_discount_item = (int) $items[$i]['discount'];
                } else {
                    $total_discount_item = (int) ($totalItem * ($discountItem / 100));
                }

                $nettoItem = $totalItem - $total_discount_item;
                $vatItem = calculate_included_vat($nettoItem, $config->vat);

                $order_item->update([
                    'product_id' => (int) $items[$i]['type'],
                    'bruto' => $totalItem,
                    'discount' => $discountItem,
                    'netto' => $nettoItem,
                    'vat' => $vatItem,
                    'total' => $nettoItem - $vatItem,
                    'note' => $items[$i]['keterangan'],
                    'teknisi1_id' => $teknisi1,
                    'teknisi2_id' => $teknisi2,
                    'teknisi3_id' => $teknisi3,
                    'qc_id' => $qc,
                    'state' => $state
                ]);

                $teknisiIds = collect([
                    $teknisi1,
                    $teknisi2,
                    $teknisi3,
                ])
                ->filter()
                ->unique()
                ->values()
                ->toArray();

                $order_item->teknisis()->sync($teknisiIds);

                if(isset($items[$i]['gambar'])) {
                    for ($k = 0; $k < count($items[$i]['gambar']); $k++) {
                        $gambar = $items[$i]['gambar'];
                        if (filter_var($gambar[$k], FILTER_VALIDATE_URL) !== false) {
                            continue;
                        }
                        $base64Image = $gambar[$k];
                        $randomFilename = Str::uuid()->toString();
                        $split = explode(',', substr($base64Image, 5), 2);
                        $mime = $split[0];
                        $mime_split_without_base64 = explode(';', $mime, 2);
                        $mime_split = explode('/', $mime_split_without_base64[0], 2);
                        $extension = $mime_split[1];

                        $filePathThumbnail = "thumbnails/$randomFilename.$extension";

                        $image = explode('base64,',$base64Image);
                        $image = end($image);
                        $image = str_replace(' ', '+', $image);

                        Storage::disk('public')->put($filePathThumbnail,base64_decode($image));

                        OrderItemPhoto::create([
                            'order_item_id' => $order_item->id,
                            'thumbnail_url' => $filePathThumbnail,
                            'preview_url' => $filePathThumbnail,
                        ]);
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal update order: ' . $e->getMessage(), [
                'order_id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Gagal mengupdate order: ' . $e->getMessage());
        }

        if ($request->ajax()) {
            return response()->json($order);
        }

        return redirect()->route('orders.index')->with('success', 'Sukses Pesanan ' . $order->name . ' berhasil diedit!');
    }

    public function complain(Request $request, $id)
    {
        $request->validate([
            'complain' => 'required|min:3'
        ]);

        $order = Order::with('customer')->findOrFail($id);

        $order->update([
            'complain' => $request->complain,
        ]);

        return redirect()->back()->with(
            'success',
            'Complain untuk pesanan ' . $order->number_ticket . 
            ' (' . optional($order->customer)->name . ') berhasil disimpan!'
        );
    }


    public function complainList(Request $request)
    {
        // dd($data, $customers);
        $query = Order::with('customer')
            ->whereNotNull('complain');

        // 🔍 filter by customer
        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        // 🔍 optional: filter search nama / no hp
        if ($request->search) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('phone_number', 'like', '%' . $request->search . '%');
            });
        }

        // if ($request->start_date && $request->end_date) {
        //     $query->whereBetween('created_at', [...]);
        // }

        $data = $query->latest()->paginate(10);

        // dropdown customer
        $customers = \App\Models\Customer::pluck('name', 'id');

        return view('orders.index_complain', compact('data', 'customers'));
    }

    public function deliveryList(Request $request)
    {
        $query = Order::with(['customer', 'site', 'driver'])
            ->where('transaction_type', 0)
            ->where('is_delivery', true)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 'DIAMBIL');
            });

        if ($request->search) {
            $query->where(function ($query) use ($request) {
                $query->where('number_ticket', 'like', '%' . $request->search . '%')
                    ->orWhere('address', 'like', '%' . $request->search . '%')
                    ->orWhereHas('customer', function ($customerQuery) use ($request) {
                        $customerQuery->where('name', 'like', '%' . $request->search . '%')
                            ->orWhere('phone_number', 'like', '%' . $request->search . '%');
                    });

                $searchNumber = ltrim(preg_replace('/\D/', '', $request->search), '0');
                if ($searchNumber !== '') {
                    $query->orWhere('id', (int) $searchNumber);
                }
            });
        }

        if ($request->site_id) {
            $query->where('site_id', $request->site_id);
        }

        $data = $query->latest()->paginate(15);
        $sites = Site::orderBy('name')->get();
        $listType = 'pending';

        return view('orders.index_delivery', compact('data', 'sites', 'listType'));
    }

    public function deliveryListSudahDiambil(Request $request)
    {
        $query = Order::with(['customer', 'site', 'driver'])
            ->where('transaction_type', 0)
            ->where('is_delivery', true)
            ->where('status', 'DIAMBIL');

        if ($request->search) {
            $query->where(function ($query) use ($request) {
                $query->where('number_ticket', 'like', '%' . $request->search . '%')
                    ->orWhere('address', 'like', '%' . $request->search . '%')
                    ->orWhereHas('customer', function ($customerQuery) use ($request) {
                        $customerQuery->where('name', 'like', '%' . $request->search . '%')
                            ->orWhere('phone_number', 'like', '%' . $request->search . '%');
                    });

                $searchNumber = ltrim(preg_replace('/\D/', '', $request->search), '0');
                if ($searchNumber !== '') {
                    $query->orWhere('id', (int) $searchNumber);
                }
            });
        }

        if ($request->site_id) {
            $query->where('site_id', $request->site_id);
        }

        $data = $query->latest()->paginate(15);
        $sites = Site::orderBy('name')->get();
        $listType = 'taken';

        return view('orders.index_delivery', compact('data', 'sites', 'listType'));
    }

    public function destroy($id)
    {
        $order = Order::with('orderItems.orderItemPhotos')->findOrFail($id);
        $order->delete();
        return redirect()->route('orders.index')->with('success', 'Pesanan reparasi ' . $order->customer->name . ' berhasil dihapus!');
    }


    public function getPaymentMerchants(Request $request) {
        $paymentMethod = $request->query('payment_method');
        $paymentMerchants = PaymentMerchant::where('payment_method_id', $paymentMethod)->get();
        return response()->json($paymentMerchants);
    }

    public function orderPrint($id)
    {
        $config = Config::find(1);
        $order = Order::with('orderItems.orderItemPhotos', 'creator')->findOrFail($id);
        // dd($order);
        $customers = Customer::all();
        $statuses = $this->statuses;
        // dd($statuses);

        $payment_methods = PaymentMethod::all();
        $payment_merchants = PaymentMerchant::all();
        $products = Product::all('id', 'name');

        $sites = Site::all();

        return view('orders.print', compact('order', 'customers', 'statuses', 'payment_methods', 'payment_merchants', 'products', 'sites', 'config'));
    }

    public function orderPrintAll($id)
    {
        $config = Config::find(1);
        $order = Order::with('orderItems.orderItemPhotos', 'creator')->findOrFail($id);
        $customers = Customer::all();
        $statuses = $this->statuses;

        $payment_methods = PaymentMethod::all();
        $payment_merchants = PaymentMerchant::all();
        $products = Product::all('id', 'name');

        $sites = Site::all();

        return view('orders.print-all', compact('order', 'customers', 'statuses', 'payment_methods', 'payment_merchants', 'products', 'sites', 'config'));
    }

    public function printItemTask(OrderItem $item)
    {
        $item->load(['order.orderItems', 'order.creator']);

        abort_unless($item->order && (int) $item->order->transaction_type === 0, 404);

        $position = $item->sequencePositionInOrder();
        abort_if($position === null, 404);

        $itemCode = $item->order->itemImportCode($position);
        $receiver = $item->order->creator->name ?? '-';
        $estimatedDone = $item->order->estimate_service_done
            ? Carbon::parse($item->order->estimate_service_done)->format('d-m-Y')
            : '-';
        $labels = collect([compact('item', 'itemCode', 'receiver', 'estimatedDone')]);

        return view('orders.print-item-task', compact('labels'));
    }

    public function printOrderTasks(Order $order)
    {
        abort_unless((int) $order->transaction_type === 0, 404);

        $order->load(['orderItems', 'creator']);

        $labels = $order->orderItems->values()->map(function (OrderItem $item, int $index) use ($order) {
            $position = $index + 1;

            return [
                'item' => $item,
                'itemCode' => $order->itemImportCode($position),
                'receiver' => $order->creator->name ?? '-',
                'estimatedDone' => $order->estimate_service_done
                    ? Carbon::parse($order->estimate_service_done)->format('d-m-Y')
                    : '-',
            ];
        });

        abort_if($labels->isEmpty(), 404);

        return view('orders.print-item-task', compact('labels'));
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function destroyItemPhoto(Request $request): JsonResponse
    {
        $orderItemPhoto = OrderItemPhoto::where('thumbnail_url', '=', $request->thumbnail_url)->first();
        $orderItemPhoto->delete();
        return response()->json($orderItemPhoto);
    }

    public function updateItemState(Request $request, $id): JsonResponse
    {
        $state = $request->input('state');
        $allowedStates = [null, '', 'masuk', 'proses', 'selesai', 'gudang A', 'gudang B', 'gudang C', 'cancel'];

        if (!in_array($state, $allowedStates, true)) {
            return response()->json(['message' => 'State tidak valid.'], 422);
        }

        $orderItem = OrderItem::with('order:id,status')->findOrFail($id);
        $isPickedUp = strtoupper((string) optional($orderItem->order)->status) === 'DIAMBIL';
        $orderItem->update([
            'state' => $isPickedUp ? 'selesai' : ($state === '' ? null : $state),
        ]);

        return response()->json($orderItem->fresh());
    }

    /**
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function setStatus(Request $request, $id): JsonResponse
    {
        if (strtoupper((string) $request->status) === 'LUNAS') {
            return response()->json(['message' => 'Gunakan proses pelunasan untuk mengubah status LUNAS.'], 422);
        }

        $order = DB::transaction(function () use ($request, $id) {
            $order = Order::findOrFail($id);
            $order->status = $request->status;
            $order->save();

            if (strtoupper((string) $order->status) === 'DIAMBIL') {
                $order->orderItems()->update(['state' => 'selesai']);
            }

            if (in_array(strtoupper((string) $order->status), ['CANCEL', 'GAGAL'])) {
                $order->update([
                    'uang_muka' => 0,
                    'sisa_pembayaran' => 0,
                ]);

                Payment::where('order_id', $order->id)->delete();
            }

            return $order;
        });

        return response()->json($order);
    }

    public function setLunas(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => 'required|integer|exists:payment_methods,id',
            'payment_merchant' => 'nullable|integer|exists:payment_merchants,id',
            'nominal_pelunasan' => 'required|numeric|min:0',
        ]);

        $order = Order::where('transaction_type', 0)->findOrFail($id);
        $nominalPelunasan = (int) $validated['nominal_pelunasan'];
        $sisaPembayaran = (int) $order->sisa_pembayaran;

        if ($order->status === 'LUNAS') {
            return response()->json(['message' => 'Reparasi sudah lunas.'], 422);
        }

        if ($nominalPelunasan !== $sisaPembayaran) {
            return response()->json([
                'message' => 'Nominal pelunasan harus sama dengan sisa pembayaran.',
                'sisa_pembayaran' => $sisaPembayaran,
            ], 422);
        }

        DB::beginTransaction();

        try {
            $payment = null;

            if ($nominalPelunasan > 0) {
                $payment = Payment::create([
                    'order_id' => $order->id,
                    'payment_type' => Payment::TYPE_LUNAS,
                    'value' => $nominalPelunasan,
                    'payment_method_id' => (int) $validated['payment_method'],
                    'payment_merchant_id' => isset($validated['payment_merchant'])
                        ? (int) $validated['payment_merchant']
                        : null,
                ]);
            }

            $order->update([
                'status' => 'LUNAS',
                'sisa_pembayaran' => 0,
                'uang_muka' => (int) $order->uang_muka + $nominalPelunasan,
                'payment_id' => $payment ? $payment->id : $order->payment_id,
            ]);

            DB::commit();

            return response()->json($order->fresh());
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error pelunasan order', [
                'order_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Pelunasan tidak berhasil disimpan.'], 500);
        }
    }

    public function storeAdjustment(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'adjustment_type' => 'required|in:in,out',
            'adjustment_amount' => 'required|string',
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'payment_merchant_id' => 'nullable|integer|exists:payment_merchants,id',
        ]);

        $adjustmentAmount = (int) str_replace('.', '', $validated['adjustment_amount']);

        if ($adjustmentAmount <= 0) {
            return response()->json(['message' => 'Nominal adjustment harus lebih dari 0.'], 422);
        }

        $adjustmentCount = Payment::where('order_id', $order->id)
            ->whereIn('payment_type', [Payment::TYPE_ADJUSTMENT_IN, Payment::TYPE_ADJUSTMENT_OUT])
            ->count();

        if ($adjustmentCount >= 2) {
            return response()->json(['message' => 'Maksimal 2 adjustment per order.'], 422);
        }

        $paymentMerchantId = $validated['payment_merchant_id'] ?? null;
        if ($paymentMerchantId && !PaymentMerchant::where('id', $paymentMerchantId)
            ->where('payment_method_id', $validated['payment_method_id'])
            ->exists()) {
            return response()->json([
                'message' => 'Penyedia pembayaran tidak sesuai dengan metode pembayaran.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $paymentType = $validated['adjustment_type'] === 'in'
                ? Payment::TYPE_ADJUSTMENT_IN
                : Payment::TYPE_ADJUSTMENT_OUT;

            Payment::create([
                'order_id' => $order->id,
                'payment_type' => $paymentType,
                'value' => $adjustmentAmount,
                'payment_method_id' => (int) $validated['payment_method_id'],
                'payment_merchant_id' => $paymentMerchantId,
            ]);

            $order->update([
                'temp_adjustment' => 0,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Adjustment berhasil disimpan.',
                'adjustment_count' => $adjustmentCount + 1,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error store adjustment', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Adjustment tidak berhasil disimpan.'], 500);
        }
    }

    private function prepareOrderData($request)
    {
        $config = Config::find(1);
        $netto = $request->total - $request->discount;
        $vat = calculate_included_vat($netto, $config->vat);

        return [
            'bruto' => $request->total,
            'discount' => $request->discount,
            'netto' => $netto,
            'vat' => $vat,
            'total' => $netto - $vat,
            'uang_muka' => $request->dp,
            'status' => 'DIPROSES',
            'sisa_pembayaran' => $request->kekurangan,
            'customer_id' => $request->customer_id,
            'transaction_type' => 0,
            'site_id' => $request->site_id,
            'estimate_service_done' => $request->estimate_service_done,
            'estimate_take_item' => $request->estimate_take_item,
        ];
    }

    private function createOrder($data)
    {
        return Order::create($data);
    }

    private function createOrderItems($orderId, $items)
    {
        $config = Config::find(1);
        foreach ($items as $index => $item) {
            $image = $item['gambar'];
            $totalItem = $item['biaya'];
            $discountItem = $item['discount_item'];
            $totalDiscountItem = $discountItem > 100 ? $discountItem : $totalItem * ($discountItem / 100);
            $nettoItem = $totalItem - $totalDiscountItem;
            $vatItem = calculate_included_vat($nettoItem, $config->vat);

            $orderItem = OrderItem::create([
                'order_id' => $orderId,
                'product_id' => $item['type'],
                'bruto' => $totalItem,
                'discount' => $discountItem,
                'netto' => $nettoItem,
                'vat' => $vatItem,
                'total' => $nettoItem - $vatItem,
                'note' => $item['keterangan'],
                'transaction_type' => 0,
            ]);

            if (isset($image)) {
                $this->saveOrderItemImages($orderItem->id, $image);
            }
        }
    }

    private function updateOrderItems($items)
    {
        $config = Config::find(1);
        foreach ($items as $item) {
            $totalItem = (int) $item['bruto'];
            $discountItem = (int) $item['discount'];

            $totalDiscountItem = $discountItem > 100 ? $discountItem : $totalItem * ($discountItem / 100);
            $nettoItem = $totalItem - $totalDiscountItem;
            $vatItem = calculate_included_vat($nettoItem, $config->vat);

            $orderItem = OrderItem::findOrFail($item['id']);
            $orderItem->update([
                'product_id' => $item['type'],
                'note' => $item['keterangan'],
                'transaction_type' => 0,
                'bruto' => $item['bruto'],
                'discount' => $item['discount'],
                'netto' => $nettoItem,
                'vat' => $vatItem,
                'total' => $nettoItem - $vatItem,
            ]);

            if (isset($item['gambar'])) {
                $this->updateOrderItemImages($orderItem->id, $item['gambar']);
            }
        }
    }

    private function saveOrderItemImages($orderItemId, $images)
    {
        foreach ($images as $image) {
            $randomFilename = Str::uuid()->toString();
            $split = explode(',', substr($image, 5), 2);
            $mime = $split[0];
            $mime_split_without_base64 = explode(';', $mime, 2);
            $mime_split = explode('/', $mime_split_without_base64[0], 2);
            $extension = $mime_split[1];

            // $filePathPreview = "previews/$randomFilename.$extension";
            $filePathThumbnail = "thumbnails/$randomFilename.$extension";

            $imageContent = base64_decode(explode('base64,', $image)[1]);

            Storage::disk('public')->put($filePathThumbnail, $imageContent);
            // Storage::disk('public')->put($filePathPreview, $imageContent);

            OrderItemPhoto::create([
                'order_item_id' => $orderItemId,
                'thumbnail_url' => $filePathThumbnail,
                'preview_url' => $filePathThumbnail,
            ]);
        }
    }

    private function updateOrderItemImages($orderItemId, $images)
    {
        foreach ($images as $image) {
            if (filter_var($image, FILTER_VALIDATE_URL) !== false) {
                continue;
            }

            $randomFilename = Str::uuid()->toString();
            $split = explode(',', substr($image, 5), 2);
            $mime = $split[0];
            $mime_split_without_base64 = explode(';', $mime, 2);
            $mime_split = explode('/', $mime_split_without_base64[0], 2);
            $extension = $mime_split[1];

            // $filePathPreview = "previews/$randomFilename.$extension";
            $filePathThumbnail = "thumbnails/$randomFilename.$extension";

            $imageContent = base64_decode(explode('base64,', $image)[1]);

            Storage::disk('public')->put($filePathThumbnail, $imageContent);
            // Storage::disk('public')->put($filePathPreview, $imageContent);

            OrderItemPhoto::create([
                'order_item_id' => $orderItemId,
                'thumbnail_url' => $filePathThumbnail,
                'preview_url' => $filePathThumbnail,
            ]);
        }
    }

    private function createPayment($orderId, $netto, $vat, $paymentType, $paymentMethod, $paymentMerchant)
    {
        return Payment::create([
            'order_id' => $orderId,
            'payment_type' => $paymentType,
            'value' => $netto,
            'payment_method_id' => $paymentMethod,
            'payment_merchant_id' => $paymentMerchant,
        ]);
    }

    private function updateOrderNumber($order, $siteId)
    {
        $order->update(['number_ticket' => Site::nextTicketNumber($siteId)]);
    }

    public function getComplainId($orderId)
    {
        $order = Order::findOrFail($orderId);

        return response()->json([
            'complain' => $order->complain ?? ''
        ]);

    }
}
