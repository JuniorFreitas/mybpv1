<?php

namespace Database\Seeders;

use App\Models\Fornecedor;
use App\Models\User;
use Illuminate\Database\Seeder;

class FornecedoresEmpresaTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $fornecedores = Fornecedor::withoutGlobalScope('scopeFornecedor')->pluck('id');
        $user = User::find(97);
        foreach ($fornecedores as $fornecedor) {
            $user->FornecedoresEmpresa()->attach($fornecedor);
        }
    }
}
