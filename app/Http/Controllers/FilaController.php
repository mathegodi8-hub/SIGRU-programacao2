<?php

namespace App\Http\Controllers;

use App\Models\Fila;
use App\Models\ItensFila;
use App\Models\Usuario;
use App\Models\Visoes\FilaAtual;
use App\Services\Procedimentos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FilaController extends Controller
{
    public function index(): View
    {
        return view('fila.index', [
            'title' => 'Fila do dia',
            'dados' => $this->filaDeHoje(),
            'filas' => Fila::orderBy('id_fila')->get(),
        ]);
    }

    /** Fila em JSON, consultada pela tela de tempos em tempos (AJAX). */
    public function dados(): JsonResponse
    {
        return response()->json($this->filaDeHoje());
    }

    public function store(Request $request, Procedimentos $banco): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'matricula' => ['required', 'integer', 'exists:usuario,matricula'],
            'id_fila' => ['required', 'integer', 'exists:fila,id_fila'],
        ]);

        $usuario = Usuario::where('matricula', $dados['matricula'])->firstOrFail();
        $banco->entrarFila($usuario->id_usuario, (int) $dados['id_fila']);

        return $this->responder($request, $usuario->nome_completo.' entrou na fila.');
    }

    public function chamar(Procedimentos $banco): RedirectResponse
    {
        return redirect()->route('refeicoes.create', $banco->chamarProximo());
    }

    public function atender(ItensFila $item, Procedimentos $banco): RedirectResponse
    {
        $banco->atenderFila($item->id_itens_fila);

        return redirect()->route('refeicoes.create', $item->id_itens_fila);
    }

    public function destroy(Request $request, ItensFila $item, Procedimentos $banco): RedirectResponse|JsonResponse
    {
        $banco->cancelarFila($item->id_itens_fila);

        return $this->responder($request, 'Entrada cancelada.');
    }

    /** AJAX recebe JSON com a fila atualizada; sem JavaScript, a tela é recarregada. */
    private function responder(Request $request, string $mensagem): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mensagem' => $mensagem] + $this->filaDeHoje());
        }

        return redirect()->route('fila.index')->with('success', $mensagem);
    }

    private function filaDeHoje(): array
    {
        $fila = FilaAtual::query()
            ->orderByRaw("FIELD(situacao, 'atendendo', 'em espera', 'finalizado')")
            ->orderBy('posicao')
            ->orderBy('horario_inscricao')
            ->get();

        $contagem = $fila->countBy('situacao');

        return [
            'contadores' => [
                'espera' => $contagem['em espera'] ?? 0,
                'atendendo' => $contagem['atendendo'] ?? 0,
                'finalizado' => $contagem['finalizado'] ?? 0,
            ],
            'itens' => $fila->map(fn ($r) => [
                'id' => $r->id_itens_fila,
                'posicao' => $r->posicao,
                'nome' => $r->nome_completo,
                'matricula' => $r->matricula,
                'categoria' => $r->categoria,
                'fila' => $r->tipo_fila,
                'entrada' => Carbon::parse($r->horario_inscricao)->format('H:i'),
                'situacao' => $r->situacao,
                'urlAtender' => route('fila.atender', $r->id_itens_fila),
                'urlRefeicao' => route('refeicoes.create', $r->id_itens_fila),
                'urlCancelar' => route('fila.destroy', $r->id_itens_fila),
            ])->values(),
        ];
    }
}
