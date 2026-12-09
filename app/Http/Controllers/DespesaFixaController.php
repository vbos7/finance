<?php

namespace App\Http\Controllers;

use App\Concerns\HandlesGroupedRecords;
use Carbon\Carbon;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class DespesaFixaController extends Controller
{
    use HandlesGroupedRecords;

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'descricao'   => 'required|string|max:255',
            'categoriaId' => ['required', 'integer', Rule::exists('categorias', 'id')->where('user_id', $request->user()->id)],
            'valor'       => 'required|numeric|min:0',
            'vencimento'  => 'required|string|date_format:d/m/Y',
            'status'      => 'required|string|max:255',
            'dataPgto'    => 'nullable|string|date_format:d/m/Y',
            'formaId'     => ['nullable', 'integer', Rule::exists('formas_pagamento', 'id')->where('user_id', $request->user()->id)],
            'dataLimite'  => 'nullable|string|date_format:m/Y',
        ]);

        $vencimento = Carbon::createFromFormat('d/m/Y', $data['vencimento']);
        $dataPgto   = !empty($data['dataPgto']) ? Carbon::createFromFormat('d/m/Y', $data['dataPgto']) : null;
        $dataLimite = !empty($data['dataLimite'])
            ? Carbon::createFromFormat('m/Y', $data['dataLimite'])->startOfMonth()
            : null;

        if ($dataLimite && $vencimento->copy()->startOfMonth()->diffInMonths($dataLimite) > 60) {
            throw ValidationException::withMessages([
                'dataLimite' => 'A data limite não pode ultrapassar 60 meses.',
            ]);
        }

        $base = [
            'descricao'          => $data['descricao'],
            'categoria_id'       => $data['categoriaId'],
            'valor'              => $data['valor'],
            'status'             => $data['status'],
            'forma_pagamento_id' => $data['formaId'] ?? null,
        ];

        if ($dataLimite && $dataLimite->gte($vencimento->copy()->startOfMonth())) {
            // Recorrente: um registro por mês, avançando vencimento e pagamento juntos
            $base['grupo_id'] = (string) Str::uuid();
            $offset           = 0;
            $current          = $vencimento->copy();

            while ($current->copy()->startOfMonth()->lte($dataLimite)) {
                $request->user()->despesasFixas()->create($base + [
                    'vencimento' => $current->toDateString(),
                    'data_pgto'  => $dataPgto?->copy()->addMonthsNoOverflow($offset)->toDateString(),
                ]);
                $current = $vencimento->copy()->addMonthsNoOverflow(++$offset);
            }
        } else {
            $request->user()->despesasFixas()->create($base + [
                'vencimento' => $vencimento->toDateString(),
                'data_pgto'  => $dataPgto?->toDateString(),
            ]);
        }

        return back();
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'descricao'   => 'required|string|max:255',
            'categoriaId' => ['required', 'integer', Rule::exists('categorias', 'id')->where('user_id', $request->user()->id)],
            'valor'       => 'required|numeric|min:0',
            'vencimento'  => 'required|string|date_format:d/m/Y',
            'status'      => 'required|string|max:255',
            'dataPgto'    => 'nullable|string|date_format:d/m/Y',
            'formaId'     => ['nullable', 'integer', Rule::exists('formas_pagamento', 'id')->where('user_id', $request->user()->id)],
        ]);

        $this->updateWithScope($request, $request->user()->despesasFixas(), $id, [
            'descricao'          => $data['descricao'],
            'categoria_id'       => $data['categoriaId'],
            'valor'              => $data['valor'],
            'vencimento'         => Carbon::createFromFormat('d/m/Y', $data['vencimento'])->toDateString(),
            'status'             => $data['status'],
            'data_pgto'          => !empty($data['dataPgto']) ? Carbon::createFromFormat('d/m/Y', $data['dataPgto'])->toDateString() : null,
            'forma_pagamento_id' => $data['formaId'] ?? null,
        ], ['descricao', 'categoria_id', 'valor', 'forma_pagamento_id', 'status']);

        return back();
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->destroyWithScope($request, $request->user()->despesasFixas(), $id, 'vencimento');

        return back();
    }

    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            "ids"   => "required|array|min:1",
            "ids.*" => "integer",
        ]);

        $request->user()->despesasFixas()->whereIn("id", $data["ids"])->delete();

        return back();
    }
}
