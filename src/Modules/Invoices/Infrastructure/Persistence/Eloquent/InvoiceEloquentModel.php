<?php

declare(strict_types=1);

namespace Modules\Invoices\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class InvoiceEloquentModel extends Model
{
    protected $table = 'invoices';


    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'customer_name',
        'customer_email',
        'status',
    ];

    /**
     * @return HasMany<InvoiceLineEloquentModel, self>
     */
    public function lines(): HasMany
    {
        /** @var HasMany<InvoiceLineEloquentModel, self> */
        return $this->hasMany(InvoiceLineEloquentModel::class, 'invoice_id', 'id');
    }
}
