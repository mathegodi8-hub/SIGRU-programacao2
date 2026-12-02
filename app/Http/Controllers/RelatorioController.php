<?php

namespace App\Http\Controllers;

use App\Services\Relatorios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    public function index(Request $request, Relatorios $relatorios): View
    {
        [$inicio, $fim, $somenteHoje] = $this->periodo($request);
        $secoes = $this->secoesPermitidas();
        $atual = $secoes->has($request->query('secao')) ? $request->query('secao') : $secoes->keys()->first();

        return view('relatorios.index', [
            'title' => 'Relatórios',
            'inicio' => $inicio,
            'fim' => $fim,
            'somenteHoje' => $somenteHoje,
            'secoes' => $secoes,
            'atual' => $atual,
            'tabelas' => $relatorios->secao($atual, $inicio, $fim),
        ]);
    }

    public function exportar(Request $request, Relatorios $relatorios, string $secao): StreamedResponse
    {
        abort_unless(array_key_exists($secao, Relatorios::SECOES), 404);
        Gate::authorize('relatorios.'.$secao);

        [$inicio, $fim] = $this->periodo($request);
        $tabelas = $relatorios->secao($secao, $inicio, $fim);

        return response()->streamDownload(function () use ($tabelas) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // acentos corretos no Excel

            $linha = function (array $colunas) use ($saida) {
                // Impede que um texto cadastrado seja executado como fórmula na planilha
                $seguras = array_map(
                    fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v,
                    $colunas
                );
                fputcsv($saida, $seguras, ';', '"', '');
            };

            foreach ($tabelas as $tabela) {
                $linha([$tabela['titulo']]);
                $linha($tabela['colunas']);
                foreach ($tabela['linhas'] as $dados) {
                    $linha($dados);
                }
                if ($tabela['total']) {
                    $linha($tabela['total']);
                }
                $linha([]);
            }

            fclose($saida);
        }, "sigru-{$secao}-{$inicio}-a-{$fim}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function secoesPermitidas()
    {
        return collect(Relatorios::SECOES)->filter(fn ($nome, $secao) => Gate::allows('relatorios.'.$secao));
    }

    /** Período escolhido. O atendente consulta somente o dia. */
    private function periodo(Request $request): array
    {
        $hoje = today()->toDateString();

        if ($this->conta()->temPerfil(\App\Models\ContaAcesso::ATENDENTE)) {
            return [$hoje, $hoje, true];
        }

        $valida = function (string $campo) use ($request, $hoje) {
            $valor = $request->query($campo);

            return is_string($valor) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m)
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $valor : $hoje;
        };

        $inicio = $valida('data_inicio');
        $fim = $valida('data_fim');

        return $inicio <= $fim ? [$inicio, $fim, false] : [$fim, $inicio, false];
    }
}
