<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreUsuarioApiRequest;
use App\Http\Requests\Api\UpdateUsuarioApiRequest;
use App\Models\Sistema;
use App\Models\User;
use App\Support\SanctumAbilityGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MasterTag\DataHora;

class UsuarioController extends Controller
{
    private const CAMPOS_ORDENACAO = ['id', 'nome', 'login', 'email', 'ativo', 'created_at', 'updated_at'];

    private function escopoEmpresa()
    {
        return User::where('empresa_id', auth()->user()->empresa_id);
    }

    private function filtro(Request $request)
    {
        $ordemCampo = in_array($request->ordemCampo, self::CAMPOS_ORDENACAO, true)
            ? $request->ordemCampo
            : 'nome';
        $ordem = in_array(strtolower((string) $request->ordem), ['asc', 'desc'], true)
            ? strtolower((string) $request->ordem)
            : 'asc';

        $resultado = $this->escopoEmpresa()
            ->orderBy($ordemCampo, $ordem);

        if ($request->filtroPeriodo) {
            $periodo = explode(' até ', $request->periodo);
            $dataInicio = new DataHora(trim($periodo[0]));
            $dataFim = new DataHora(trim($periodo[1]));
            $resultado->where('created_at', '>=', $dataInicio->dataInsert())
                ->where('created_at', '<=', $dataFim->dataInsert() . ' 23:59:59');
        }

        if ($request->filled('campoBusca')) {
            $resultado->where(function ($q) use ($request) {
                $q->where('nome', 'like', '%' . $request->campoBusca . '%')
                    ->orWhere('id', $request->campoBusca);
            });
        }

        if ($request->filled('campoAtivo')) {
            $resultado->whereAtivo($request->campoAtivo);
        }

        return $resultado;
    }

    private function garantirMesmaEmpresa(User $usuario)
    {
        if ((int) $usuario->empresa_id !== (int) auth()->user()->empresa_id) {
            abort(403, 'Acesso negado');
        }
    }

    public function index(Request $request)
    {
        $resultado = $this->filtro($request)->paginate($request->porPag ?: 20);

        return Sistema::pg($resultado);
    }

    public function store(StoreUsuarioApiRequest $request)
    {
        try {
            $dados = $request->validated();
            $dados['empresa_id'] = auth()->user()->empresa_id;
            if (array_key_exists('papel_id', $dados)) {
                $dados['grupo_id'] = $dados['papel_id'];
            }
            unset($dados['papel_id'], $dados['password_confirmation'], $dados['api_token']);
            if (isset($dados['password'])) {
                $dados['password'] = bcrypt($dados['password']);
            }
            $user = User::create($dados);

            return response()->json($user, 201);
        } catch (\Exception $e) {
            Log::warning('Erro ao criar usuário via API.', ['error' => $e->getMessage()]);
            return response()->json(['msg' => 'Erro ao processar solicitação.', 'error' => true], 400);
        }
    }

    public function show(User $usuario)
    {
        $this->garantirMesmaEmpresa($usuario);

        return $usuario;
    }

    public function update(UpdateUsuarioApiRequest $request, User $usuario)
    {
        $this->garantirMesmaEmpresa($usuario);

        try {
            $dados = $request->validated();
            unset($dados['password_confirmation'], $dados['alterar_senha']);
            if (array_key_exists('papel_id', $dados)) {
                $dados['grupo_id'] = $dados['papel_id'];
            }
            unset($dados['papel_id']);

            if (!$request->boolean('alterar_senha')) {
                unset($dados['password']);
            } elseif (isset($dados['password'])) {
                $dados['password'] = bcrypt($dados['password']);
            }

            // Nunca permitir mudança de tenant/token via API genérica
            unset($dados['empresa_id'], $dados['api_token']);

            $usuario->update($dados);

            return response()->json($usuario);
        } catch (\Exception $e) {
            Log::warning('Erro ao atualizar usuário via API.', ['error' => $e->getMessage()]);
            return response()->json(['msg' => 'Erro ao processar solicitação.', 'error' => true], 400);
        }
    }

    public function ativaDesativa(User $usuario)
    {
        if (!SanctumAbilityGuard::can(auth()->user(), 'usuario_ativar_desativar')) {
            return response()->json([
                'msg' => 'Acesso negado',
                'error' => true
            ], 403);
        }

        $this->garantirMesmaEmpresa($usuario);

        return Sistema::ativaDesativa($usuario);
    }
}
