<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read FonteRenda|null $fonteRenda
 */
class Ganho extends Model
{
    protected $fillable = ['descricao', 'fonte_renda_id', 'data', 'valor', 'grupo_id'];

    /** @var array<string, string> */
    protected $casts = [
        'data'  => 'date',
        'valor' => 'decimal:2',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<FonteRenda, $this> */
    public function fonteRenda(): BelongsTo
    {
        return $this->belongsTo(FonteRenda::class, 'fonte_renda_id');
    }
}
