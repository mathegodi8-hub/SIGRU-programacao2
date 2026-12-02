<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContaPagarRequest;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Fornecedor;
use App\Models\Visoes\ContaPendente;
use App\Models\Visoes\ContaVencida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContaFinanceiraController extends Controller
{
    public function index(Request $request): View
    {
        $situacao = in_array($request->query('situacao'), ['PENDENTE', 'PAGO', 'TODAS'], true)
            ? $request->query('situacao')
            : 'PENDENTE';

        return view('contas.index', [
            'title' => 'Contas a pagar e a receber',
            'situacao' => $situacao,
            'pagar' => ContaPagar::with('fornecedor')
                ->when($situacao !== 'TODAS', fn ($q) => $q->where('status', $situacao))
                ->orderBy('data_vencimento')
                ->paginate(15, ['*'], 'pagina_pagar')->withQueryString(),
            'receber' => ContaReceber::orderByDesc('data_prevista')
                ->paginate(10, ['*'], 'pagina_receber')->withQueryString(),
            'totalPendente' => ContaPendente::sum('valor'),
            'totalVencido' => ContaVencida::sum('valor'),
            'totalReceber' => ContaReceber::where('data_prevista', '>=', today()->toDateString())->sum('valor'),
            'fornecedores' => Fornecedor::orderBy('razao_social')->get(['cnpj', 'razao_social']),
        ]);
    }

    public function storePagar(ContaPagarRequest $request): RedirectResponse
    {
        ContaPagar::create($request->validated());

        return back()->with('success', 'Conta a pagar registrada.');
    }

    public function updatePagar(Request $request, ContaPagar $conta): RedirectResponse
    {
        $dados = $request->validate([
            'valor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'data_vencimento' => ['required', 'date_format:Y-m-d'],
        ]);

        $conta->update($dados);

        return back()->with('success', 'Conta atualizada.');
    }

    public function baixar(ContaPagar $conta): RedirectResponse
    {
        $conta->update(['status' => 'PAGO']); // o trigger grava a data do pagamento

        return back()->with('success', 'Conta marcada como paga.');
    }

    public function reabrir(ContaPagar $conta): RedirectResponse
    {
        $conta->update(['status' => 'PENDENTE']);

        return back()->with('success', 'Conta reaberta.');
    }

    public function destroyPagar(ContaPagar $conta): RedirectResponse
    {
        $conta->delete();

        return back()->with('success', 'Conta excluída.');
    }

    public function storeReceber(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'origem' => ['required', 'string', 'max:50'],
            'valor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999'],
            'data_prevista' => ['required', 'date_format:Y-m-d'],
        ]);

        ContaReceber::create($dados);

        return back()->with('success', 'Conta a receber registrada.');
    }

    public function destroyReceber(ContaReceber $conta): RedirectResponse
    {
        $conta->delete();

        return back()->with('success', 'Conta a receber excluída.');
    }
}
