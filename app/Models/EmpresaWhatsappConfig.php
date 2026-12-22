<?php

namespace App\Models;

use App\Infrastructure\Whatsapp\WhatsappConfigService;
use App\Models\Concerns\HasActivitylogOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class EmpresaWhatsappConfig extends Model
{
    use LogsActivity, HasActivitylogOptions;

    protected static $logName = 'EmpresaWhatsappConfig';

    protected static $logFillable = true;

    protected static $logOnlyDirty = true;

    protected static $submitEmptyLogs = false;

    protected $table = 'empresa_whatsapp_configs';

    protected $fillable = [
        'empresa_id',
        'nome_exibicao',
        'telefone_contato',
        'endereco_completo',
        'texto_assinatura',
        'modulos_habilitados',
    ];

    protected $casts = [
        'empresa_id' => 'int',
        'modulos_habilitados' => 'array',
    ];

    public function getDescriptionForEvent(string $eventName): string
    {
        return $eventName;
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $props = $activity->properties;
        $attrs = is_object($props) && method_exists($props, 'get')
            ? (array) ($props->get('attributes') ?? [])
            : [];
        $old = is_object($props) && method_exists($props, 'get')
            ? (array) ($props->get('old') ?? [])
            : [];

        if (array_key_exists('modulos_habilitados', $attrs) || array_key_exists('modulos_habilitados', $old)) {
            $activity->descricao = 'Alteração dos módulos WhatsApp habilitados';

            return;
        }

        $activity->descricao = 'Configuração WhatsApp da empresa';
    }

    /** @return BelongsTo<User, $this> */
    public function Empresa()
    {
        return $this->belongsTo(User::class, 'empresa_id', 'id');
    }

    protected static function booted(): void
    {
        $invalidar = static function (EmpresaWhatsappConfig $config): void {
            app(WhatsappConfigService::class)->invalidateCache((int) $config->empresa_id);
        };

        static::saved($invalidar);
        static::deleted($invalidar);
    }
}
