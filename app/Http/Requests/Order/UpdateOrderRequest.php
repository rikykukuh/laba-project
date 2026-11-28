<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Request;

class UpdateOrderRequest extends Request
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'customer_id'               => 'required|integer|exists:customers,id',
            'site_id'                   => 'required|integer|exists:sites,id',
            'bruto'                     => 'nullable|numeric|min:0',
            'discount'                  => 'nullable|numeric|min:0',
            'status'                    => 'nullable|string|max:50',
            'sisa_pembayaran'           => 'nullable|numeric|min:0',
            'uang_muka'                 => 'nullable|numeric|min:0',
            'picked_by'                 => 'nullable|string|max:100',
            'picked_at'                 => 'nullable|date',
            'estimate_service_done'     => 'nullable|date',
            'estimate_take_item'        => 'nullable|date',
            'note'                      => 'nullable|string|max:1000',
            'complain'                  => 'nullable|string|max:1000',
            'is_delivery'               => 'nullable|boolean',
            'address'                   => 'nullable|string|max:500',
            'link_map_address'          => 'nullable|string|max:500',
            'driver_id'                 => 'nullable|integer|exists:users,id',

            // payment first
            'first_payment_id'          => 'nullable|integer|exists:payments,id',
            'payment_method_first'      => 'nullable|integer|exists:payment_methods,id',
            'payment_merchant_first'    => 'nullable|integer|exists:payment_merchants,id',
            'nominal1'                  => 'nullable|numeric|min:0',

            // split payment first
            'first_split_payment_id'    => 'nullable|integer|exists:payments,id',
            'split_payment_method_first'=> 'nullable|integer|exists:payment_methods,id',
            'split_payment_merchant_first' => 'nullable|integer|exists:payment_merchants,id',
            'nominal2'                  => 'nullable|numeric|min:0',

            // picked-up payment (pelunasan)
            'payment_method'            => 'nullable|integer|exists:payment_methods,id',
            'payment_merchant'          => 'nullable|integer|exists:payment_merchants,id',

            'items'                     => 'required|array|min:1',
            'items.*.id'                => 'required|integer|exists:order_items,id',
            'items.*.type'              => 'required|integer|exists:products,id',
            'items.*.bruto'             => 'nullable|numeric|min:0',
            'items.*.discount'          => 'nullable|numeric|min:0',
            'items.*.discount_item'     => 'nullable|numeric|min:0',
            'items.*.keterangan'        => 'nullable|string|max:500',
            'items.*.gambar'            => 'nullable|array',
            'items.*.teknisi1_id'       => 'nullable|integer|exists:users,id',
            'items.*.teknisi2_id'       => 'nullable|integer|exists:users,id',
            'items.*.teknisi3_id'       => 'nullable|integer|exists:users,id',
            'items.*.qc_id'             => 'nullable|integer|exists:users,id',
            'items.*.state'             => 'nullable|string|max:50',
        ];
    }

    /**
     * Prepare the data for validation.
     * Ubah field numerik yang kosong / null jadi 0.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // Field numerik murni (bukan foreign key) — kosong jadi 0
        $numericFields = [
            'bruto',
            'discount',
            'sisa_pembayaran',
            'uang_muka',
            'nominal1',
            'nominal2',
        ];

        // Field foreign key (exists) — kosong jadi null
        $nullableIdFields = [
            'driver_id',
            'first_payment_id',
            'payment_method_first',
            'payment_merchant_first',
            'first_split_payment_id',
            'split_payment_method_first',
            'split_payment_merchant_first',
            'payment_method',
            'payment_merchant',
        ];

        $data = $this->all();

        foreach ($numericFields as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                $data[$field] = 0;
            }
        }

        foreach ($nullableIdFields as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '' || (int) $data[$field] === 0) {
                $data[$field] = null;
            }
        }

        // boolean defaults
        if (!isset($data['is_delivery']) || trim((string) $data['is_delivery']) === '') {
            $data['is_delivery'] = 0;
        }

        // items: bruto & discount kosong jadi 0, teknisi/qc id kosong jadi null
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $index => $item) {
                if (!isset($item['bruto']) || trim((string) $item['bruto']) === '') {
                    $data['items'][$index]['bruto'] = 0;
                }
                if (!isset($item['discount']) || trim((string) $item['discount']) === '') {
                    $data['items'][$index]['discount'] = 0;
                }
                if (!isset($item['discount_item']) || trim((string) $item['discount_item']) === '') {
                    $data['items'][$index]['discount_item'] = 0;
                }
                if (!isset($item['keterangan'])) {
                    $data['items'][$index]['keterangan'] = '';
                }
                if (!isset($item['teknisi1_id']) || trim((string) $item['teknisi1_id']) === '' || (int) $item['teknisi1_id'] === 0) {
                    $data['items'][$index]['teknisi1_id'] = null;
                }
                if (!isset($item['teknisi2_id']) || trim((string) $item['teknisi2_id']) === '' || (int) $item['teknisi2_id'] === 0) {
                    $data['items'][$index]['teknisi2_id'] = null;
                }
                if (!isset($item['teknisi3_id']) || trim((string) $item['teknisi3_id']) === '' || (int) $item['teknisi3_id'] === 0) {
                    $data['items'][$index]['teknisi3_id'] = null;
                }
                if (!isset($item['qc_id']) || trim((string) $item['qc_id']) === '' || (int) $item['qc_id'] === 0) {
                    $data['items'][$index]['qc_id'] = null;
                }
                if (!isset($item['state']) || trim((string) $item['state']) === '') {
                    $data['items'][$index]['state'] = '';
                }
            }
        }

        $this->merge($data);
    }

    /**
     * Custom validation messages.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'customer_id.required'  => 'Pelanggan harus dipilih.',
            'customer_id.exists'    => 'Pelanggan tidak ditemukan.',
            'site_id.required'      => 'Cabang harus dipilih.',
            'site_id.exists'        => 'Cabang tidak ditemukan.',
            'items.required'        => 'Minimal harus ada 1 item.',
            'items.array'           => 'Format item tidak valid.',
            'items.min'             => 'Minimal harus ada 1 item.',
            'items.*.id.required'   => 'ID item pada posisi :position tidak ditemukan.',
            'items.*.id.exists'     => 'Item pada posisi :position tidak valid.',
        ];
    }
}
