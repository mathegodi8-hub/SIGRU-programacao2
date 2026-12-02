<?php

namespace App\Models\Visoes;

use App\Models\CategoriaUsuario;
use App\Models\Usuario;
use Illuminate\Support\Collection;

/** Cardápio de hoje a 6 dias à frente, com preço por categoria. */
class CardapioSemana extends Visao
{
    protected $table = 'vw_cardapio_semana';

    /**
     * Itens de hoje para um usuário, agrupados por turno, com a prévia do
     * valor ($item->valor_previsto) já considerando a regra da segunda
     * refeição. Quem cobra é o trigger do banco; isto só informa a tela.
     */
    public static function deHojePara(Usuario $usuario): Collection
    {
        $visitante = CategoriaUsuario::where('eh_visitante', 1)->value('id_categoria');

        $itens = self::whereDate('data_servico', today())
            ->where('id_categoria', $usuario->id_categoria)
            ->orderBy('turno')->orderBy('tipo_item')->get();

        $precosVisitante = self::whereDate('data_servico', today())
            ->where('id_categoria', $visitante)
            ->pluck('valor', 'id_itens_cardapio');

        $repete = $itens->pluck('turno')->unique()
            ->mapWithKeys(fn ($turno) => [$turno => $usuario->pagaVisitanteHoje($turno)]);

        foreach ($itens as $item) {
            $item->repeticao = $item->refeicao_principal && $repete[$item->turno];
            $item->valor_previsto = $item->repeticao
                ? $precosVisitante[$item->id_itens_cardapio] ?? null
                : $item->valor;
        }

        return $itens->groupBy('turno');
    }
}
