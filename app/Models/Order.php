<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Customer;
use App\Models\ServiceType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'id',
        'name',
        'site_id',
        'customer_id',
        'bruto',
        'discount',
        'temp_adjustment',
        'remarks_adjustment',
        'netto',
        'vat',
        'transaction_type',
        'total',
        'payment_id',
        'status',
        'number_ticket',
        'uang_muka',
        'picked_by',
        'created_by',
        'note',
        'estimate_service_done',
        'estimate_take_item',
        'picked_at',
        'due_date',
        'sisa_pembayaran',
        'complain',
        'is_delivery',
        'address',
        'driver_id',
        'link_map_address'
    ];

    protected $dates = ['deleted_at'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id', 'id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id', 'id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id')->orderBy('id');
    }

    public static function normalizeTicketCode($ticketNumber): string
    {
        return strtoupper((string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $ticketNumber))));
    }

    public function itemImportCode(int $position): string
    {
        return static::normalizeTicketCode($this->number_ticket) . OrderItem::sequenceLabel($position);
    }
}
