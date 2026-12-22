<?php

namespace App\Models;

use App\Tenant\Traits\TenantTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MasterTag\DataHora;

class AvaliacaoProrrogacao extends Model
{
    use TenantTrait;

    protected $table = 'avaliacoes_prorrogacoes';

    protected $fillable = [
        'empresa_id',
        'avaliacao_id',
        'user_id',
        'status_anterior',
        'status_novo',
        'data_fim_prazo_anterior',
        'data_fim_prazo_nova',
        'motivo',
    ];

    protected $casts = [
        'id' => 'int',
        'empresa_id' => 'int',
        'avaliacao_id' => 'int',
        'user_id' => 'int',
        'status_anterior' => 'string',
        'status_novo' => 'string',
        'motivo' => 'string',
    ];

    protected $appends = [
        'data_fim_prazo_anterior_br',
        'data_fim_prazo_nova_br',
        'created_at_br',
    ];

    public function Avaliacao(): BelongsTo
    {
        return $this->belongsTo(Avaliacao::class, 'avaliacao_id', 'id');
    }

    public function User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getDataFimPrazoAnteriorBrAttribute(): ?string
    {
        $raw = $this->attributes['data_fim_prazo_anterior'] ?? null;

        return $raw ? (new DataHora($raw))->dataCompleta() : null;
    }

    public function getDataFimPrazoNovaBrAttribute(): ?string
    {
        $raw = $this->attributes['data_fim_prazo_nova'] ?? null;

        return $raw ? (new DataHora($raw))->dataCompleta() : null;
    }

    public function getCreatedAtBrAttribute(): ?string
    {
        $raw = $this->attributes['created_at'] ?? null;

        return $raw ? (new DataHora($raw))->dataHoraCompleta() : null;
    }
}
