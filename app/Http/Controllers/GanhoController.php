<?php

namespace App\Http\Controllers;

use App\Concerns\HandlesGroupedRecords;
use Carbon\Carbon;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class GanhoController extends Controller
{
    use HandlesGroupedRecords;

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'descricao'  => 'required|string|max:255',
            'fonteId'    => ['required', 'integer', Rule::exists('fontes_renda', 'id')->where('user_id', $request->user()->id)],
            'data'       => 'required|string|date_format:d/m/Y',
            'valor'      => 'required|numeric|min:0',
            'dataLimite' => 'nullable|string|date_format:m/Y',
        ]);

        $dataGanho  = Carbon::createFromFormat('d/m/Y', $data['data']);
        $dataLimite = !empty($data['dataLimite'])
            ? Carbon::createFromFormat('m/Y', $data['dataLimite'])->startOfMonth()
            : null;

        $data['fonte_renda_id'] = $data['fonteId'];
        unset($data['dataLimite'], $data['fonteId']);
        $data['data'] = $dataGanho->toDateString();

        if ($dataLimite && $dataGanho->copy()->startOfMonth()->diffInMonths($dataLimite) > 60) {
            throw ValidationException::withMessages([
                'dataLimite' => 'A data limite não pode ultrapassar 60 meses.',
            ]);
        }

        if ($dataLimite && $dataLimite->gte($dataGanho->copy()->startOfMonth())) {
            $data['grupo_id'] = (string) Str::uuid();
            $current          = $dataGanho->copy();
            while ($current->copy()->startOfMonth()->lte($dataLimite)) {
                $rec         = $data;
                $rec['data'] = $current->toDateString();
                $request->user()->ganhos()->create($rec);
                $current->addMonth();
            }
        } else {
            $request->user()->ganhos()->create($data);
        }

        return back();
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'descricao' => 'required|string|max:255',
            'fonteId'   => ['required', 'integer', Rule::exists('fontes_renda', 'id')->where('user_id', $request->user()->id)],
            'data'      => 'required|string|date_format:d/m/Y',
            'valor'     => 'required|numeric|min:0',
        ]);

        $data['data']           = Carbon::createFromFormat('d/m/Y', $data['data'])->toDateString();
        $data['fonte_renda_id'] = $data['fonteId'];
        unset($data['fonteId']);

        $this->updateWithScope($request, $request->user()->ganhos(), $id, $data, ['descricao', 'fonte_renda_id', 'valor']);

        return back();
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->destroyWithScope($request, $request->user()->ganhos(), $id, 'data');

        return back();
    }

    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            "ids"   => "required|array|min:1",
            "ids.*" => "integer",
        ]);

        $request->user()->ganhos()->whereIn("id", $data["ids"])->delete();

        return back();
    }
}
