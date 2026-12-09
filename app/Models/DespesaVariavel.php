<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Categoria|null $categoria
 * @property-read FormaPagamento|null $formaPagamento
 */
class DespesaVariavel extends Model
{
    protected $table = 'despesas_variaveis';

    protected $fillable = ['descricao', 'categoria_id', 'valor', 'data', 'forma_pagamento_id', 'balanco', 'grupo_id'];

    /** @var array<string, string> */
    protected $casts = [
        'data'    => 'date',
        'balanco' => 'date',
        'valor'   => 'decimal:2',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Categoria, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    /** @return BelongsTo<FormaPagamento, $this> */
    public function formaPagamento(): BelongsTo
    {
        return $this->belongsTo(FormaPagamento::class, 'forma_pagamento_id');
    }
}
