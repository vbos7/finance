<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Meta|null $meta
 */
class Investimento extends Model
{
    protected $fillable = ['meta_id', 'produto', 'empresa', 'valor', 'quantidade', 'tipo_ativo', 'provento', 'frequencia', 'data', 'grupo_id'];

    /** @var array<string, string> */
    protected $casts = [
        'data'       => 'date',
        'valor'      => 'decimal:2',
        'provento'   => 'decimal:2',
        'quantidade' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Meta, $this> */
    public function meta(): BelongsTo
    {
        return $this->belongsTo(Meta::class, 'meta_id');
    }
}
