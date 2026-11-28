<?php

namespace Tests\Unit;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use Tests\TestCase;

class OrderFormRequestTest extends TestCase
{
    // ============================================================
    // StoreOrderRequest - prepareForValidation (kosong jadi 0)
    // ============================================================

    /** @test */
    public function store_request_numeric_empty_fields_become_zero()
    {
        $request = new StoreOrderRequest();
        $request->merge([
            'customer_id' => '',
            'site_id' => '',
            'total' => '',
            'discount' => null,
            'amount_payment' => '',
            'split_amount_payment' => '  ',
            'payment_method' => '',
            'payment_merchant' => null,
            'driver_id' => '',
            'is_delivery' => '',
            'split_payment' => '',
            'items' => [
                [
                    'type' => '',
                    'biaya' => '',
                    'discount_item' => null,
                    'keterangan' => '',
                ],
            ],
        ]);

        // Panggil prepareForValidation secara manual
        $reflection = new \ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        $data = $request->all();

        $this->assertSame(0, $data['total']);
        $this->assertSame(0, $data['discount']);
        $this->assertSame(0, $data['amount_payment']);
        $this->assertSame(0, $data['split_amount_payment']);
        // Foreign key fields — kosong jadi null (bukan 0) agar rule 'exists' tidak gagal
        $this->assertNull($data['payment_method']);
        $this->assertNull($data['payment_merchant']);
        $this->assertNull($data['driver_id']);
        $this->assertSame(0, $data['is_delivery']);
        $this->assertSame(0, $data['split_payment']);
        $this->assertSame(0, $data['items'][0]['biaya']);
        $this->assertSame(0, $data['items'][0]['discount_item']);
        $this->assertSame('', $data['items'][0]['keterangan']);
    }

    /** @test */
    public function store_request_non_empty_numeric_fields_preserved()
    {
        $request = new StoreOrderRequest();
        $request->merge([
            'total' => '150000',
            'discount' => 10000,
            'amount_payment' => '50000',
            'split_amount_payment' => 25000,
            'is_delivery' => 1,
            'split_payment' => '1',
            'items' => [
                [
                    'biaya' => '100000',
                    'discount_item' => '10',
                    'keterangan' => 'rusak parah',
                ],
            ],
        ]);

        $reflection = new \ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        $data = $request->all();

        $this->assertSame('150000', $data['total']);
        $this->assertSame(10000, $data['discount']);
        $this->assertSame('50000', $data['amount_payment']);
        $this->assertSame(25000, $data['split_amount_payment']);
        $this->assertSame(1, $data['is_delivery']);
        $this->assertSame('1', $data['split_payment']);
        $this->assertSame('100000', $data['items'][0]['biaya']);
        $this->assertSame('10', $data['items'][0]['discount_item']);
        $this->assertSame('rusak parah', $data['items'][0]['keterangan']);
    }

    /** @test */
    public function store_request_amount_payment_zero_is_allowed()
    {
        $request = new StoreOrderRequest();
        $request->merge([
            'customer_id' => 1,
            'site_id' => 1,
            'total' => 100000,
            'discount' => 0,
            'amount_payment' => 0,
            'split_amount_payment' => 0,
            'estimate_take_item' => '2026-12-01',
            'items' => [
                [
                    'type' => 1,
                    'biaya' => 100000,
                    'discount_item' => 0,
                    'keterangan' => 'test',
                ],
            ],
        ]);

        $reflection = new \ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        // Kita cek rulesnya saja (tidak jalankan validasi penuh karena butuh DB)
        $rules = $request->rules();

        // amount_payment: nullable|numeric|min:0 → 0 harus lolos
        $this->assertStringContainsString('min:0', $rules['amount_payment']);
        $this->assertStringContainsString('numeric', $rules['amount_payment']);
    }

    // ============================================================
    // UpdateOrderRequest - prepareForValidation (kosong jadi 0)
    // ============================================================

    /** @test */
    public function update_request_numeric_empty_fields_become_zero()
    {
        $request = new UpdateOrderRequest();
        $request->merge([
            'bruto' => '',
            'discount' => null,
            'sisa_pembayaran' => '',
            'uang_muka' => '  ',
            'nominal1' => '',
            'nominal2' => null,
            'is_delivery' => '',
            'items' => [
                [
                    'id' => '',
                    'bruto' => '',
                    'discount' => '',
                    'discount_item' => null,
                    'teknisi1_id' => '',
                    'teknisi2_id' => '',
                    'teknisi3_id' => '',
                    'qc_id' => '',
                    'state' => '',
                ],
            ],
        ]);

        $reflection = new \ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        $data = $request->all();

        $this->assertSame(0, $data['bruto']);
        $this->assertSame(0, $data['discount']);
        $this->assertSame(0, $data['sisa_pembayaran']);
        $this->assertSame(0, $data['uang_muka']);
        $this->assertSame(0, $data['nominal1']);
        $this->assertSame(0, $data['nominal2']);
        $this->assertSame(0, $data['is_delivery']);
        $this->assertSame(0, $data['items'][0]['bruto']);
        $this->assertSame(0, $data['items'][0]['discount']);
        $this->assertSame(0, $data['items'][0]['discount_item']);
        $this->assertNull($data['items'][0]['teknisi1_id']);
        $this->assertNull($data['items'][0]['teknisi2_id']);
        $this->assertNull($data['items'][0]['teknisi3_id']);
        $this->assertNull($data['items'][0]['qc_id']);
        $this->assertSame('', $data['items'][0]['state']);
    }

    /** @test */
    public function update_request_non_empty_fields_preserved()
    {
        $request = new UpdateOrderRequest();
        $request->merge([
            'bruto' => '200000',
            'discount' => 20000,
            'nominal1' => '50000',
            'nominal2' => 30000,
            'is_delivery' => 1,
            'items' => [
                [
                    'id' => 5,
                    'bruto' => '150000',
                    'discount' => '15',
                    'teknisi1_id' => 3,
                    'qc_id' => 7,
                    'state' => 'proses',
                ],
            ],
        ]);

        $reflection = new \ReflectionMethod($request, 'prepareForValidation');
        $reflection->setAccessible(true);
        $reflection->invoke($request);

        $data = $request->all();

        $this->assertSame('200000', $data['bruto']);
        $this->assertSame(20000, $data['discount']);
        $this->assertSame('50000', $data['nominal1']);
        $this->assertSame(30000, $data['nominal2']);
        $this->assertSame(1, $data['is_delivery']);
        $this->assertSame(5, $data['items'][0]['id']);
        $this->assertSame('150000', $data['items'][0]['bruto']);
        $this->assertSame('15', $data['items'][0]['discount']);
        $this->assertSame(3, $data['items'][0]['teknisi1_id']);
        $this->assertSame(7, $data['items'][0]['qc_id']);
        $this->assertSame('proses', $data['items'][0]['state']);
    }
}
