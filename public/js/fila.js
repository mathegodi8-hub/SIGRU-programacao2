/* Fila do dia: lista em JSON, inclusão e cancelamento sem recarregar a página. */
(function ($) {
    'use strict';

    var INTERVALO = 5000;
    var $corpo = $('#fila-corpo');
    var token = $('meta[name="csrf-token"]').attr('content');
    var ultimo = '';
    var versao = 0; // descarta respostas antigas que chegam depois de uma ação

    var CATEGORIAS = { 'Aluno': 'purple', 'Bolsista': 'green', 'Servidor': 'amber' };
    var SITUACOES = { 'em espera': 'amber', 'atendendo': 'teal', 'finalizado': 'green' };

    function pill(cor, texto) {
        return $('<span>', { 'class': 'badge rounded-pill pill-' + cor, text: texto });
    }

    function acoes(item) {
        var $acoes = $('<div>', { 'class': 'actions' });

        if (item.situacao === 'em espera') {
            $acoes.append(
                $('<form>', { method: 'POST', action: item.urlAtender })
                    .append($('<input>', { type: 'hidden', name: '_token', value: token }))
                    .append($('<button>', { 'class': 'btn btn-outline-secondary btn-sm', text: 'Atender' }))
            );
        } else if (item.situacao === 'atendendo') {
            $acoes.append(
                $('<a>', { 'class': 'btn btn-primary btn-sm', href: item.urlRefeicao })
                    .append($('<i>', { 'class': 'ti ti-tools-kitchen-2' }), ' Registrar refeição')
            );
        }

        if (item.situacao !== 'finalizado') {
            $acoes.append(
                $('<button>', { type: 'button', 'class': 'btn btn-outline-danger btn-sm cancelar', 'data-url': item.urlCancelar })
                    .append($('<i>', { 'class': 'ti ti-x' }), ' Cancelar')
            );
        }

        return $acoes;
    }

    function linha(item) {
        return $('<tr>').append(
            $('<td>').text(item.posicao || '—'),
            $('<td>').append($('<strong>').text(item.nome), '<br>', $('<span>', { 'class': 'text-muted small', text: item.matricula })),
            $('<td>').append(pill(CATEGORIAS[item.categoria] || 'gray', item.categoria)),
            $('<td>').text(item.fila),
            $('<td>').text(item.entrada),
            $('<td>').append(pill(SITUACOES[item.situacao], item.situacao.charAt(0).toUpperCase() + item.situacao.slice(1))),
            $('<td>').append(acoes(item))
        );
    }

    function desenhar(dados) {
        var atual = JSON.stringify([dados.contadores, dados.itens]);
        if (atual === ultimo) {
            return; // nada mudou: não redesenha, para não atrapalhar um clique
        }
        ultimo = atual;

        $.each(dados.contadores, function (nome, valor) {
            $('[data-contador="' + nome + '"]').text(valor);
        });
        $('#chamar-proximo').prop('disabled', dados.contadores.espera === 0);

        $corpo.empty();
        if (!dados.itens.length) {
            $corpo.append($('<tr>').append($('<td>', { colspan: 7, 'class': 'vazio', text: 'Fila vazia.' })));
            return;
        }
        $.each(dados.itens, function (_, item) { $corpo.append(linha(item)); });
    }

    function atualizar() {
        var pedido = versao;

        return $.ajax({ url: $corpo.data('url'), cache: false })
            .done(function (dados) {
                if (pedido === versao) {
                    desenhar(dados);
                    $('#atualizado').text('atualizada às ' + new Date().toLocaleTimeString('pt-BR'));
                }
            })
            .fail(function (xhr) {
                if (xhr.status === 0) {
                    $('#atualizado').text('sem conexão; tentando novamente');
                } else {
                    Sigru.falha(xhr);
                }
            });
    }

    function enviar(opcoes, $botao) {
        versao++;
        $botao.prop('disabled', true);

        return $.ajax(opcoes)
            .done(function (dados) {
                versao++;
                desenhar(dados);
                Sigru.avisar('success', dados.mensagem);
            })
            .fail(function (xhr) {
                Sigru.falha(xhr);
                atualizar();
            })
            .always(function () { $botao.prop('disabled', false); });
    }

    $('#form-entrar').on('submit', function (evento) {
        evento.preventDefault();
        var $form = $(this);

        enviar({ url: $form.attr('action'), method: 'POST', data: $form.serialize() }, $form.find('button'))
            .done(function () { $('#matricula').val('').trigger('focus'); });
    });

    $corpo.on('click', '.cancelar', function () {
        if (window.confirm('Cancelar esta entrada na fila?')) {
            enviar({ url: $(this).data('url'), method: 'DELETE' }, $(this));
        }
    });

    desenhar(JSON.parse($('#fila-dados').text()));

    window.setInterval(function () {
        if (!document.hidden) {
            atualizar();
        }
    }, INTERVALO);
})(jQuery);
