<?php

namespace Database\Seeders;

use App\Models\DossieTipo;
use Illuminate\Database\Seeder;

class DossieTipoIluminarAditivosJornadaSeeder extends Seeder
{
    public const EMPRESA_ID = 57861;

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function tipos(): array
    {
        return [
            [
                'empresa_id' => self::EMPRESA_ID,
                'tipo' => 'AditivoIlsCampo',
                'chave' => 'aditivo_ils_campo',
                'label' => 'ADITIVO AO CONTRATO – REGIME 5X2 (ILs CAMPO)',
                'tipo_modelo' => 'aditivoilscampo',
                'tipo_documento' => null,
                'tem_modelo' => true,
                'permite_assinatura' => false,
                'ordem' => 31,
                'ativo' => true,
            ],
            [
                'empresa_id' => self::EMPRESA_ID,
                'tipo' => 'AditivoIse',
                'chave' => 'aditivo_ise',
                'label' => 'ADITIVO AO CONTRATO – REGIME 5X2 (ISE)',
                'tipo_modelo' => 'aditivoise',
                'tipo_documento' => null,
                'tem_modelo' => true,
                'permite_assinatura' => false,
                'ordem' => 32,
                'ativo' => true,
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::tipos() as $payload) {
            $existente = DossieTipo::query()
                ->where('empresa_id', self::EMPRESA_ID)
                ->where('tipo', $payload['tipo'])
                ->first();

            if ($existente) {
                $existente->update($payload);
            } else {
                DossieTipo::create($payload);
            }
        }

        DossieTipo::limparCache();
    }
}
