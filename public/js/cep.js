/* Busca de endereço pelo CEP: ViaCEP (API externa) + cadastro do bairro no sistema. */
(function ($) {
    'use strict';

    var $cep = $('#cep');
    var $situacao = $('#cep-situacao');
    var $bairro = $('#id_bairro');
    var $endereco = $('#endereco');
    var consultado = digitos(); // o CEP já gravado não é consultado de novo sozinho

    function digitos() {
        return String($cep.val() || '').replace(/\D/g, '');
    }

    function informar(mensagem, erro) {
        $situacao.text(mensagem).toggleClass('text-danger', !!erro).toggleClass('text-muted', !erro);
    }

    function selecionarBairro(endereco) {
        return $.ajax({
            url: $cep.data('url'),
            method: 'POST',
            data: { cidade: endereco.localidade, uf: endereco.uf, codigo_ibge: endereco.ibge, bairro: endereco.bairro }
        }).done(function (bairro) {
            if (!$bairro.find('option[value="' + bairro.id_bairro + '"]').length) {
                $bairro.append($('<option>', { value: bairro.id_bairro, text: bairro.rotulo }));
            }
            $bairro.val(bairro.id_bairro);
        });
    }

    function buscar() {
        var cep = digitos();

        if (cep.length !== 8) {
            informar('O CEP deve ter 8 números.', true);
            return;
        }

        consultado = cep;
        $cep.val(cep.slice(0, 5) + '-' + cep.slice(5));
        informar('Consultando o CEP...');

        $.ajax({ url: 'https://viacep.com.br/ws/' + cep + '/json/', timeout: 8000 })
            .done(function (endereco) {
                if (cep !== digitos()) {
                    return; // o CEP mudou enquanto a consulta estava em andamento
                }
                if (endereco.erro) {
                    informar('CEP não encontrado.', true);
                    return;
                }

                var local = endereco.localidade + '/' + endereco.uf;

                if (endereco.logradouro) {
                    $endereco.val(endereco.logradouro + ', ').trigger('focus');
                }

                if (!endereco.bairro) {
                    // Cidades com CEP único não informam rua nem bairro
                    $bairro.val('');
                    informar('CEP geral de ' + local + ': selecione o bairro e digite o endereço.', true);
                    return;
                }

                selecionarBairro(endereco)
                    .done(function () { informar('Encontrado: ' + local + '. Confira e complete o número.'); })
                    .fail(function () { informar('Não foi possível gravar o bairro. Selecione-o na lista.', true); });
            })
            .fail(function () {
                consultado = '';
                informar('Não foi possível consultar o ViaCEP. Preencha o endereço manualmente.', true);
            });
    }

    $('#buscar-cep').on('click', buscar);

    $cep.on('input', function () {
        if (digitos().length === 8 && digitos() !== consultado) {
            buscar();
        }
    }).on('keydown', function (evento) {
        if (evento.key === 'Enter') {
            evento.preventDefault(); // Enter busca o CEP em vez de salvar o formulário
            buscar();
        }
    });
})(jQuery);
