<?php

declare(strict_types=1);

namespace Modules\Invoices\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class InvoiceLineEloquentModel extends Model
{
    protected $table = 'invoice_product_lines';
    protected $keyType = 'string';
    public $incrementing = false; // UUID, więc nie auto-increment

    protected $fillable = [
        'id',          // <- dodaj id do fillable
        'invoice_id',
        'name', // wcześniej było 'name', zmień na 'name', żeby pasowało do bazy
        'quantity',
        'price',   // wcześniej 'price', popraw
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(InvoiceEloquentModel::class, 'invoice_id', 'id'); // id w invoices
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }
}

