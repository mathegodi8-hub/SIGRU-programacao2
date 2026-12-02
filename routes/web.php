<?php

use App\Http\Controllers\AcessoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\SenhaController;
use App\Http\Controllers\CardapioController;
use App\Http\Controllers\CarteiraController;
use App\Http\Controllers\ContaFinanceiraController;
use App\Http\Controllers\EnderecoController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\FilaController;
use App\Http\Controllers\FornecedorController;
use App\Http\Controllers\FuncionarioController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PrecoController;
use App\Http\Controllers\ReceitaController;
use App\Http\Controllers\RefeicaoController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
| Todas as rotas, exceto o login, exigem sessão iniciada, conta ativa,
| senha definitiva e a permissão indicada em "can:" (ver AppServiceProvider).
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.entrar');
});

Route::middleware(['auth', 'conta.ativa'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/senha', [SenhaController::class, 'edit'])->name('senha.edit');
    Route::put('/senha', [SenhaController::class, 'update'])->name('senha.update');

    Route::middleware('senha.trocada')->group(function () {
        Route::get('/', InicioController::class)->name('inicio');

        // ---------- Frequentador: sempre os dados de quem está logado ----------
        Route::middleware('can:painel.frequentador')->prefix('painel')->name('painel.')->group(function () {
            Route::get('/', [PainelController::class, 'index'])->name('index');
            Route::get('/extrato', [PainelController::class, 'extrato'])->name('extrato');
            Route::get('/refeicoes', [PainelController::class, 'refeicoes'])->name('refeicoes');
            Route::post('/fila', [PainelController::class, 'entrarFila'])->name('fila.entrar');
            Route::delete('/fila/{item}', [PainelController::class, 'sairFila'])->name('fila.sair');
        });

        // ---------- Fila e refeições ----------
        Route::middleware('can:fila.gerenciar')->group(function () {
            Route::get('/fila', [FilaController::class, 'index'])->name('fila.index');
            Route::get('/fila/dados', [FilaController::class, 'dados'])->name('fila.dados');
            Route::post('/fila', [FilaController::class, 'store'])->name('fila.store');
            Route::post('/fila/chamar', [FilaController::class, 'chamar'])->name('fila.chamar');
            Route::post('/fila/{item}/atender', [FilaController::class, 'atender'])->name('fila.atender');
            Route::delete('/fila/{item}', [FilaController::class, 'destroy'])->name('fila.destroy');
        });

        Route::middleware('can:refeicoes.registrar')->group(function () {
            Route::get('/refeicoes', [RefeicaoController::class, 'index'])->name('refeicoes.index');
            Route::get('/fila/{item}/refeicao', [RefeicaoController::class, 'create'])->name('refeicoes.create');
            Route::post('/fila/{item}/refeicao', [RefeicaoController::class, 'store'])->name('refeicoes.store');
            Route::post('/refeicoes/{refeicao}/saida', [RefeicaoController::class, 'saida'])->name('refeicoes.saida');
        });
        Route::post('/refeicoes/{refeicao}/estorno', [RefeicaoController::class, 'estornar'])
            ->middleware('can:refeicoes.estornar')->name('refeicoes.estornar');

        // ---------- Carteiras ----------
        Route::middleware('can:carteiras.consultar')->group(function () {
            Route::get('/carteiras', [CarteiraController::class, 'index'])->name('carteiras.index');
            Route::get('/carteiras/{carteira}', [CarteiraController::class, 'show'])->name('carteiras.show');
        });
        Route::post('/carteiras/{carteira}/recarga', [CarteiraController::class, 'recarregar'])
            ->middleware('can:recargas.registrar')->name('carteiras.recarregar');
        Route::post('/carteiras/{carteira}/ajuste', [CarteiraController::class, 'ajustar'])
            ->middleware('can:carteiras.ajustar')->name('carteiras.ajustar');

        // ---------- Cardápio ----------
        Route::get('/cardapio', [CardapioController::class, 'index'])
            ->middleware('can:cardapio.ver')->name('cardapio.index');
        Route::middleware('can:cardapio.editar')->prefix('cardapio')->name('cardapio.')->group(function () {
            Route::post('/', [CardapioController::class, 'store'])->name('store');
            Route::post('/copiar', [CardapioController::class, 'copiar'])->name('copiar');
            Route::delete('/{cardapio}', [CardapioController::class, 'destroy'])->name('destroy');
            Route::post('/{cardapio}/itens', [CardapioController::class, 'storeItem'])->name('itens.store');
            Route::put('/itens/{item}', [CardapioController::class, 'updateItem'])->name('itens.update');
            Route::delete('/itens/{item}', [CardapioController::class, 'destroyItem'])->name('itens.destroy');
        });

        // ---------- Preços ----------
        Route::get('/precos', [PrecoController::class, 'index'])->middleware('can:precos.ver')->name('precos.index');
        Route::middleware('can:precos.editar')->group(function () {
            Route::put('/precos', [PrecoController::class, 'update'])->name('precos.update');
            Route::post('/precos/tipos', [PrecoController::class, 'storeTipo'])->name('precos.tipos.store');
        });

        // ---------- Estoque ----------
        Route::middleware('can:estoque.ver')->group(function () {
            Route::get('/estoque', [EstoqueController::class, 'index'])->name('estoque.index');
            Route::get('/estoque/movimentos', [EstoqueController::class, 'movimentos'])->name('estoque.movimentos');
        });
        Route::middleware('can:estoque.movimentar')->group(function () {
            Route::post('/estoque/produtos', [EstoqueController::class, 'storeProduto'])->name('estoque.produtos.store');
            Route::put('/estoque/produtos/{produto}', [EstoqueController::class, 'updateProduto'])->name('estoque.produtos.update');
            Route::post('/estoque/movimentos', [EstoqueController::class, 'movimentar'])->name('estoque.movimentar');
        });

        // ---------- Receitas ----------
        Route::middleware('can:receitas.editar')->group(function () {
            Route::get('/receitas/criar', [ReceitaController::class, 'create'])->name('receitas.create');
            Route::post('/receitas', [ReceitaController::class, 'store'])->name('receitas.store');
            Route::put('/receitas/{receita}', [ReceitaController::class, 'update'])->name('receitas.update');
            Route::delete('/receitas/{receita}', [ReceitaController::class, 'destroy'])->name('receitas.destroy');
            Route::post('/receitas/{receita}/ingredientes', [ReceitaController::class, 'storeIngrediente'])->name('receitas.ingredientes.store');
            Route::delete('/receitas/{receita}/ingredientes/{ingrediente}', [ReceitaController::class, 'destroyIngrediente'])->name('receitas.ingredientes.destroy');
        });
        Route::middleware('can:receitas.ver')->group(function () {
            Route::get('/receitas', [ReceitaController::class, 'index'])->name('receitas.index');
            Route::get('/receitas/{receita}', [ReceitaController::class, 'show'])->name('receitas.show');
        });
        Route::post('/receitas/{receita}/produzir', [ReceitaController::class, 'produzir'])
            ->middleware('can:estoque.movimentar')->name('receitas.produzir');

        // ---------- Contas a pagar e a receber ----------
        Route::middleware('can:contas.gerenciar')->prefix('contas')->name('contas.')->group(function () {
            Route::get('/', [ContaFinanceiraController::class, 'index'])->name('index');
            Route::post('/pagar', [ContaFinanceiraController::class, 'storePagar'])->name('pagar.store');
            Route::put('/pagar/{conta}', [ContaFinanceiraController::class, 'updatePagar'])->name('pagar.update');
            Route::post('/pagar/{conta}/baixa', [ContaFinanceiraController::class, 'baixar'])->name('pagar.baixar');
            Route::post('/pagar/{conta}/reabrir', [ContaFinanceiraController::class, 'reabrir'])->name('pagar.reabrir');
            Route::delete('/pagar/{conta}', [ContaFinanceiraController::class, 'destroyPagar'])->name('pagar.destroy');
            Route::post('/receber', [ContaFinanceiraController::class, 'storeReceber'])->name('receber.store');
            Route::delete('/receber/{conta}', [ContaFinanceiraController::class, 'destroyReceber'])->name('receber.destroy');
        });

        // ---------- Usuários, funcionários, acessos e fornecedores ----------
        Route::middleware('can:usuarios.gerenciar')->group(function () {
            Route::get('/usuarios/criar', [UsuarioController::class, 'create'])->name('usuarios.create');
            Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
            Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
            Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
            Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
            Route::post('/usuarios/{usuario}/reativar', [UsuarioController::class, 'reativar'])->name('usuarios.reativar');
        });
        Route::get('/usuarios', [UsuarioController::class, 'index'])
            ->middleware('can:usuarios.ver')->name('usuarios.index');

        Route::middleware('can:funcionarios.gerenciar')->group(function () {
            Route::get('/funcionarios', [FuncionarioController::class, 'index'])->name('funcionarios.index');
            Route::get('/funcionarios/criar', [FuncionarioController::class, 'create'])->name('funcionarios.create');
            Route::post('/funcionarios', [FuncionarioController::class, 'store'])->name('funcionarios.store');
            Route::get('/funcionarios/{funcionario}/editar', [FuncionarioController::class, 'edit'])->name('funcionarios.edit');
            Route::put('/funcionarios/{funcionario}', [FuncionarioController::class, 'update'])->name('funcionarios.update');
        });

        Route::middleware('can:acessos.gerenciar')->prefix('acessos')->name('acessos.')->group(function () {
            Route::post('/usuario/{usuario}', [AcessoController::class, 'criarUsuario'])->name('usuario');
            Route::post('/funcionario/{funcionario}', [AcessoController::class, 'criarFuncionario'])->name('funcionario');
            Route::post('/{conta}/senha', [AcessoController::class, 'redefinirSenha'])->name('senha');
            Route::post('/{conta}/situacao', [AcessoController::class, 'alternarSituacao'])->name('situacao');
            Route::put('/{conta}/perfil', [AcessoController::class, 'alterarPerfil'])->name('perfil');
        });

        // Cidade e bairro vindos da consulta de CEP (AJAX)
        Route::post('/enderecos/bairro', [EnderecoController::class, 'bairro'])
            ->middleware('can:enderecos.consultar')->name('enderecos.bairro');

        Route::middleware('can:fornecedores.gerenciar')->group(function () {
            Route::get('/fornecedores', [FornecedorController::class, 'index'])->name('fornecedores.index');
            Route::get('/fornecedores/criar', [FornecedorController::class, 'create'])->name('fornecedores.create');
            Route::post('/fornecedores', [FornecedorController::class, 'store'])->name('fornecedores.store');
            Route::get('/fornecedores/{fornecedor}/editar', [FornecedorController::class, 'edit'])->name('fornecedores.edit');
            Route::put('/fornecedores/{fornecedor}', [FornecedorController::class, 'update'])->name('fornecedores.update');
            Route::delete('/fornecedores/{fornecedor}', [FornecedorController::class, 'destroy'])->name('fornecedores.destroy');
        });

        // ---------- Relatórios ----------
        Route::middleware('can:relatorios.ver')->group(function () {
            Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
            Route::get('/relatorios/exportar/{secao}', [RelatorioController::class, 'exportar'])->name('relatorios.exportar');
        });
    });
});
