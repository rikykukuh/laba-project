<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Request;

class StoreOrderRequest extends Request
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
            'customer_id'           => 'required|integer|exists:customers,id',
            'site_id'               => 'required|integer|exists:sites,id',
            'total'                 => 'nullable|numeric|min:0',
            'discount'              => 'nullable|numeric|min:0',
            'amount_payment'        => 'nullable|numeric|min:0',
            'split_amount_payment'  => 'nullable|numeric|min:0',
            'payment_method'        => 'nullable|integer|exists:payment_methods,id',
            'payment_merchant'      => 'nullable|integer|exists:payment_merchants,id',
            'split_payment'         => 'nullable|boolean',
            'split_payment_method'  => 'nullable|integer|exists:payment_methods,id',
            'split_payment_merchant'=> 'nullable|integer|exists:payment_merchants,id',
            'estimate_take_item'    => 'required|date',
            'note'                  => 'nullable|string|max:1000',
            'is_delivery'           => 'nullable|boolean',
            'address'               => 'nullable|string|max:500',
            'link_map_address'      => 'nullable|string|max:500',
            'driver_id'             => 'nullable|integer|exists:users,id',
            'items'                 => 'required|array|min:1',
            'items.*.type'          => 'required|integer|exists:products,id',
            'items.*.biaya'         => 'nullable|numeric|min:0',
            'items.*.discount_item' => 'nullable|numeric|min:0',
            'items.*.keterangan'    => 'nullable|string|max:500',
            'items.*.gambar'        => 'nullable|array',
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
            'total',
            'discount',
            'amount_payment',
            'split_amount_payment',
        ];

        // Field foreign key (exists) — kosong jadi null
        $nullableIdFields = [
            'payment_method',
            'payment_merchant',
            'split_payment_method',
            'split_payment_merchant',
            'driver_id',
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
        if (!isset($data['split_payment']) || trim((string) $data['split_payment']) === '') {
            $data['split_payment'] = 0;
        }

        // items: biaya & discount_item kosong jadi 0
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $index => $item) {
                if (!isset($item['biaya']) || trim((string) $item['biaya']) === '') {
                    $data['items'][$index]['biaya'] = 0;
                }
                if (!isset($item['discount_item']) || trim((string) $item['discount_item']) === '') {
                    $data['items'][$index]['discount_item'] = 0;
                }
                if (!isset($item['keterangan'])) {
                    $data['items'][$index]['keterangan'] = '';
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
            'estimate_take_item.required' => 'Tanggal estimasi harus diisi.',
            'estimate_take_item.date'     => 'Format tanggal estimasi tidak valid.',
            'items.required'        => 'Minimal harus ada 1 item.',
            'items.array'           => 'Format item tidak valid.',
            'items.min'             => 'Minimal harus ada 1 item.',
            'items.*.type.required' => 'Tipe produk pada item :position harus dipilih.',
            'items.*.type.exists'   => 'Produk pada item :position tidak ditemukan.',
        ];
    }
}
