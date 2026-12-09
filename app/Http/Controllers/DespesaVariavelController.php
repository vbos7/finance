<?php

namespace App\Http\Controllers;

use App\Concerns\HandlesGroupedRecords;
use Carbon\Carbon;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class DespesaVariavelController extends Controller
{
    use HandlesGroupedRecords;

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'descricao'   => 'required|string|max:255',
            'categoriaId' => ['required', 'integer', Rule::exists('categorias', 'id')->where('user_id', $request->user()->id)],
            'valor'       => 'required|numeric|min:0',
            'data'        => 'required|string|date_format:d/m/Y',
            'formaId'     => ['nullable', 'integer', Rule::exists('formas_pagamento', 'id')->where('user_id', $request->user()->id)],
            'balanco'     => 'required|string|date_format:m/Y',
            'parcelas'    => 'nullable|integer|min:1|max:12',
            'dataLimite'  => 'nullable|string|date_format:m/Y',
        ]);

        $data['data'] = Carbon::createFromFormat('d/m/Y', $data['data'])->toDateString();
        $balancoDate  = Carbon::createFromFormat('m/Y', $data['balanco'])->startOfMonth();
        $parcelas     = (int) ($data['parcelas'] ?? 1);
        $dataLimite   = !empty($data['dataLimite'])
            ? Carbon::createFromFormat('m/Y', $data['dataLimite'])->startOfMonth()
            : null;

        $data['categoria_id']       = $data['categoriaId'];
        $data['forma_pagamento_id'] = $data['formaId'] ?? null;

        unset($data['balanco'], $data['parcelas'], $data['dataLimite'], $data['categoriaId'], $data['formaId']);

        if ($dataLimite && $balancoDate->diffInMonths($dataLimite) > 60) {
            throw ValidationException::withMessages([
                'dataLimite' => 'A data limite não pode ultrapassar 60 meses.',
            ]);
        }

        if ($dataLimite && $dataLimite->gte($balancoDate)) {
            // Assinatura: criar mesmo registro em cada mês até data limite,
            // avançando a data de cobrança junto com o balanço
            $data['grupo_id'] = (string) Str::uuid();
            $dataBase         = Carbon::parse($data['data']);
            $current          = $balancoDate->copy();
            $offset           = 0;
            while ($current->lte($dataLimite)) {
                $rec            = $data;
                $rec['balanco'] = $current->toDateString();
                $rec['data']    = $dataBase->copy()->addMonthsNoOverflow($offset)->toDateString();
                $request->user()->despesasVariaveis()->create($rec);
                $current->addMonth();
                $offset++;
            }
        } elseif ($parcelas <= 1) {
            $data['balanco'] = $balancoDate->toDateString();
            $request->user()->despesasVariaveis()->create($data);
        } else {
            $total            = (float) $data['valor'];
            $valorParcela     = round($total / $parcelas, 2);
            $descOriginal     = $data['descricao'];
            $data['grupo_id'] = (string) Str::uuid();

            for ($i = 0; $i < $parcelas; $i++) {
                $parcelaData              = $data;
                $parcelaData['descricao'] = "{$descOriginal} " . ($i + 1) . "/{$parcelas}";
                $parcelaData['balanco']   = $balancoDate->copy()->addMonths($i)->toDateString();
                $parcelaData['valor']     = $valorParcela;

                // Ajustar centavos na última parcela
                if ($i === $parcelas - 1) {
                    $parcelaData['valor'] = round($total - ($valorParcela * ($parcelas - 1)), 2);
                }

                $request->user()->despesasVariaveis()->create($parcelaData);
            }
        }

        return back();
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'descricao'   => 'required|string|max:255',
            'categoriaId' => ['required', 'integer', Rule::exists('categorias', 'id')->where('user_id', $request->user()->id)],
            'valor'       => 'required|numeric|min:0',
            'data'        => 'required|string|date_format:d/m/Y',
            'formaId'     => ['nullable', 'integer', Rule::exists('formas_pagamento', 'id')->where('user_id', $request->user()->id)],
            'balanco'     => 'required|string|date_format:m/Y',
        ]);

        $data['data']    = Carbon::createFromFormat('d/m/Y', $data['data'])->toDateString();
        $data['balanco'] = Carbon::createFromFormat('m/Y', $data['balanco'])->startOfMonth()->toDateString();

        $data['categoria_id']       = $data['categoriaId'];
        $data['forma_pagamento_id'] = $data['formaId'] ?? null;
        unset($data['categoriaId'], $data['formaId']);

        $this->updateWithScope($request, $request->user()->despesasVariaveis(), $id, $data, ['descricao', 'categoria_id', 'valor', 'forma_pagamento_id']);

        return back();
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->destroyWithScope($request, $request->user()->despesasVariaveis(), $id, 'balanco');

        return back();
    }

    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            "ids"   => "required|array|min:1",
            "ids.*" => "integer",
        ]);

        $request->user()->despesasVariaveis()->whereIn("id", $data["ids"])->delete();

        return back();
    }
}
