<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Categoria|null $categoria
 * @property-read FormaPagamento|null $formaPagamento
 */
class DespesaFixa extends Model
{
    protected $table = 'despesas_fixas';

    protected $fillable = ['descricao', 'categoria_id', 'valor', 'vencimento', 'status', 'data_pgto', 'forma_pagamento_id', 'grupo_id'];

    /** @var array<string, string> */
    protected $casts = [
        'vencimento' => 'date',
        'data_pgto'  => 'date',
        'valor'      => 'decimal:2',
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
