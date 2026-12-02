<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemCardapioRequest;
use App\Models\Cardapio;
use App\Models\ItensCardapio;
use App\Models\ItensCardapioTipo;
use App\Models\Preco;
use App\Models\Receita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CardapioController extends Controller
{
    public const TURNOS = ['Almoço', 'Jantar'];

    /** Sete dias a partir da data escolhida (padrão: hoje). */
    public function index(Request $request): View
    {
        $inicio = $request->query('inicio');
        $inicio = is_string($inicio) && Carbon::hasFormat($inicio, 'Y-m-d')
            ? Carbon::parse($inicio)
            : today();

        $cardapios = Cardapio::with(['itens.tipo', 'itens.receitas'])
            ->whereBetween('data_servico', [$inicio->toDateString(), $inicio->copy()->addDays(6)->toDateString()])
            ->get()
            ->keyBy(fn (Cardapio $c) => $c->data_servico->toDateString().'|'.$c->turno);

        $conta = $this->conta();
        $precos = $conta->usuario
            ? Preco::where('id_categoria', $conta->usuario->id_categoria)->pluck('valor', 'id_tipo')
            : null;

        $podeEditar = Gate::allows('cardapio.editar');

        return view('cardapio.index', [
            'title' => 'Cardápio',
            'inicio' => $inicio,
            'dias' => collect(range(0, 6))->map(fn ($i) => $inicio->copy()->addDays($i)),
            'turnos' => self::TURNOS,
            'cardapios' => $cardapios,
            'precos' => $precos,
            'podeEditar' => $podeEditar,
            'tipos' => $podeEditar ? ItensCardapioTipo::orderBy('id_tipo')->get() : collect(),
            'receitas' => $podeEditar ? Receita::orderBy('nome')->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'data_servico' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'turno' => [
                'required', Rule::in(self::TURNOS),
                Rule::unique('cardapio', 'turno')->where('data_servico', $request->input('data_servico')),
            ],
        ], ['turno.unique' => 'Já existe um cardápio para esta data e turno.']);

        Cardapio::create($dados);

        return back()->with('success', 'Cardápio criado. Adicione os itens.');
    }

    public function destroy(Cardapio $cardapio): RedirectResponse
    {
        // Se algum item já foi consumido, o trigger recusa e nada é apagado
        DB::transaction(function () use ($cardapio) {
            foreach ($cardapio->itens as $item) {
                $item->receitas()->detach();
                $item->delete();
            }
            $cardapio->delete();
        });

        return back()->with('success', 'Cardápio excluído.');
    }

    public function storeItem(ItemCardapioRequest $request, Cardapio $cardapio): RedirectResponse
    {
        DB::transaction(function () use ($request, $cardapio) {
            $item = $cardapio->itens()->create($request->safe()->only(['id_tipo', 'descricao']));

            if ($request->filled('id_receita')) {
                $item->receitas()->attach($request->integer('id_receita'), [
                    'qtd_necessaria' => $request->validated('porcoes'),
                ]);
            }
        });

        return back()->with('success', 'Item adicionado ao cardápio.');
    }

    public function updateItem(Request $request, ItensCardapio $item): RedirectResponse
    {
        $dados = $request->validate(['descricao' => ['required', 'string', 'max:200']]);

        $item->update($dados);

        return back()->with('success', 'Item atualizado.');
    }

    public function destroyItem(ItensCardapio $item): RedirectResponse
    {
        DB::transaction(function () use ($item) {
            $item->receitas()->detach();
            $item->delete();
        });

        return back()->with('success', 'Item removido do cardápio.');
    }

    /** Copia os sete dias de uma semana para outra, sem sobrescrever. */
    public function copiar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'origem' => ['required', 'date_format:Y-m-d'],
            'destino' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'different:origem'],
        ]);

        $origem = Carbon::parse($dados['origem']);
        $deslocamento = (int) $origem->diffInDays(Carbon::parse($dados['destino']), false);

        $fontes = Cardapio::with('itens.receitas')
            ->whereBetween('data_servico', [$origem->toDateString(), $origem->copy()->addDays(6)->toDateString()])
            ->orderBy('data_servico')
            ->get();

        $copiados = DB::transaction(function () use ($fontes, $deslocamento) {
            $total = 0;

            foreach ($fontes as $fonte) {
                $data = $fonte->data_servico->copy()->addDays($deslocamento);

                if ($data->lt(today())
                    || Cardapio::where('data_servico', $data->toDateString())->where('turno', $fonte->turno)->exists()) {
                    continue;
                }

                $novo = Cardapio::create(['data_servico' => $data->toDateString(), 'turno' => $fonte->turno]);

                foreach ($fonte->itens as $item) {
                    $copia = $novo->itens()->create($item->only(['id_tipo', 'descricao']));

                    foreach ($item->receitas as $receita) {
                        $copia->receitas()->attach($receita->id_receita, [
                            'qtd_necessaria' => $receita->pivot->qtd_necessaria,
                        ]);
                    }
                }
                $total++;
            }

            return $total;
        });

        $destino = route('cardapio.index', ['inicio' => $dados['destino']]);

        return $copiados > 0
            ? redirect($destino)->with('success', "{$copiados} cardápio(s) copiado(s).")
            : redirect($destino)->with('error', 'Nada foi copiado: a semana de origem está vazia ou o destino já tem cardápios.');
    }
}
