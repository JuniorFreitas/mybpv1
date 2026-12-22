<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientesEmpresaTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $clientes = Cliente::withoutGlobalScope('scopeCliente')->pluck('id');
        $user = User::find(104);
        foreach ($clientes as $cliente) {
            $user->ClientesEmpresa()->attach($cliente);
        }
    }
}
