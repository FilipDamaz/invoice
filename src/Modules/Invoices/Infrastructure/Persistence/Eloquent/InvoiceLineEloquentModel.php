<?php

declare(strict_types=1);

namespace Modules\Invoices\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class InvoiceLineEloquentModel extends Model
{
    protected $table = 'invoice_product_lines';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'invoice_id',
        'name',
        'quantity',
        'price',
    ];

    /**
     * @return BelongsTo<InvoiceEloquentModel, self>
     */
    public function invoice(): BelongsTo
    {
        /** @var BelongsTo<InvoiceEloquentModel, self> */
        return $this->belongsTo(InvoiceEloquentModel::class, 'invoice_id', 'id');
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

