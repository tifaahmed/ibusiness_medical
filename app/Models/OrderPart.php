<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The part of an order one store fulfils, with its own statuses. See App\Support\OrderParts. */
class OrderPart extends Model
{
    protected $fillable = [
        'order_id', 'store_id', 'store_name', 'order_status', 'delivery_status', 'payment_status',
        'subtotal', 'items_count', 'courier', 'tracking_number', 'shipped_at', 'abs_awb', 'abs_shipped_at', 'courier_requested_at', 'cancel_reason', 'hidden_at', 'row_color',
    ];

    protected function casts(): array
    {
        return [
            'store_name' => 'array',
            'subtotal' => 'decimal:2',
            'items_count' => 'integer',
            'shipped_at' => 'datetime',
            'abs_shipped_at' => 'datetime',
            'courier_requested_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * This store's lines of the order. A plain query, not a relation: a relation that reads `$this->store_id`
     * is built on an empty model when eager-loaded, and silently matches nothing.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, OrderProduct>
     */
    public function lineItems(): \Illuminate\Database\Eloquent\Collection
    {
        return OrderProduct::query()->where('order_id', $this->order_id)->where('store_id', $this->store_id)->orderBy('id')->get();
    }

    public function storeLabel(?string $locale = null): string
    {
        $name = (array) $this->store_name;
        $locale ??= app()->getLocale();

        return (string) ($name[$locale] ?? $name['ar'] ?? $name['en'] ?? reset($name) ?: '');
    }
}
