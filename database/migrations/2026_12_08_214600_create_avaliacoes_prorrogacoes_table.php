<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avaliacoes_prorrogacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('avaliacao_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status_anterior', 40);
            $table->string('status_novo', 40);
            $table->dateTime('data_fim_prazo_anterior')->nullable();
            $table->dateTime('data_fim_prazo_nova');
            $table->text('motivo');
            $table->timestamps();

            $table->foreign('avaliacao_id', 'fk_av_prorrog_avaliacao')
                ->references('id')->on('avaliacoes')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_av_prorrog_user')
                ->references('id')->on('users')->restrictOnDelete();

            $table->index(['empresa_id', 'avaliacao_id'], 'idx_av_prorrog_empresa_avaliacao');
            $table->index(['avaliacao_id', 'created_at'], 'idx_av_prorrog_avaliacao_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avaliacoes_prorrogacoes');
    }
};
