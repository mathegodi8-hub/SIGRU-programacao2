/* Funções comuns às telas com AJAX. */
window.Sigru = (function ($) {
    'use strict';

    $.ajaxSetup({ dataType: 'json' });

    // O token CSRF vai só para o próprio sistema, nunca para APIs de fora
    $.ajaxPrefilter(function (opcoes, originais, xhr) {
        if (!opcoes.crossDomain) {
            xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
        }
    });

    /** Mostra uma mensagem no elemento #avisos. tipo: 'success' ou 'error'. */
    function avisar(tipo, mensagem) {
        var icone = tipo === 'success' ? 'ti-check' : 'ti-alert-circle';

        $('#avisos').empty().append(
            $('<div>', { 'class': 'alert alert-' + (tipo === 'success' ? 'success' : 'danger'), role: tipo === 'success' ? 'status' : 'alert' })
                .append($('<i>', { 'class': 'ti ' + icone }))
                .append($('<span>').text(mensagem))
        );
    }

    /** Trata a falha de uma chamada AJAX. */
    function falha(xhr) {
        // Sessão expirada ou conta desativada: recarregar leva à tela de login
        if (xhr.status === 401 || xhr.status === 419 || (xhr.status === 200 && xhr.responseJSON === undefined)) {
            window.location.reload();
            return;
        }

        var resposta = xhr.responseJSON || {};
        var mensagem = resposta.errors
            ? $.map(resposta.errors, function (lista) { return lista[0]; }).join(' ')
            : resposta.message;

        avisar('error', xhr.status === 422 && mensagem ? mensagem : 'Não foi possível concluir. Tente novamente.');
    }

    return { avisar: avisar, falha: falha };
})(jQuery);
