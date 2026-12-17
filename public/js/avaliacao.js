/*
 * "Esta resposta foi útil?" sem recarregar a página: o voto e a sugestão de quem responde
 * "Não". As estrelas pelos contributos estão desativadas (ver «VERSÃO 0: gamificação»).
 * Sem este ficheiro os formulários são enviados normalmente (ver components/avaliacao.blade.php).
 */
(function () {
    'use strict';

    // VERSÃO 0: gamificação (estrelas e confetes) desativada. Volta quando houver contas, ligada
    // à conta de cada pessoa, tal como as respostas por tipo de pessoa. Para reativar, descomentar
    // todos os blocos marcados com «VERSÃO 0: gamificação».
    // // Perguntas que a pessoa já avaliou neste browser. Serve só para contar as estrelas:
    // // nunca é enviado para o servidor e apaga-se com o botão "Apagar".
    // var CHAVE = 'faq-ipt-contributos';
    //
    // function lerContributos() {
    //     try {
    //         var lista = JSON.parse(localStorage.getItem(CHAVE));
    //         return Array.isArray(lista) ? lista : [];
    //     } catch (erro) {
    //         return [];
    //     }
    // }
    //
    // // Junta a pergunta à lista (uma só vez) e devolve quantas havia e quantas há agora.
    // // Devolve null se o browser não deixar guardar (nesse caso não há estrelas).
    // function juntarContributo(pergunta) {
    //     var lista = lerContributos();
    //     var antes = lista.length;
    //
    //     if (lista.indexOf(pergunta) === -1) {
    //         lista.push(pergunta);
    //     }
    //
    //     try {
    //         localStorage.setItem(CHAVE, JSON.stringify(lista));
    //     } catch (erro) {
    //         return null;
    //     }
    //
    //     return { antes: antes, agora: lista.length };
    // }
    //
    // function mostrarContributos(painel, pergunta) {
    //     var total = juntarContributo(pergunta);
    //     if (!total) {
    //         return;
    //     }
    //
    //     var niveis = JSON.parse(painel.dataset.niveis);
    //     var seguinte = niveis.find(function (nivel) {
    //         return nivel.a_partir_de > total.agora;
    //     });
    //     var novo = niveis.find(function (nivel) {
    //         return nivel.a_partir_de > total.antes && nivel.a_partir_de <= total.agora;
    //     });
    //     var frases = [];
    //
    //     if (novo) {
    //         frases.push(painel.dataset.textoNova.replace(':nivel', novo.nome));
    //     }
    //
    //     frases.push(total.agora === 1 ? painel.dataset.textoUm : painel.dataset.textoVarios.replace(':total', total.agora));
    //
    //     if (seguinte) {
    //         var falta = seguinte.a_partir_de - total.agora;
    //         frases.push((falta === 1 ? painel.dataset.textoFaltaUm : painel.dataset.textoFaltam)
    //             .replace(':falta', falta)
    //             .replace(':nivel', seguinte.nome));
    //     } else {
    //         frases.push(painel.dataset.textoCompleto);
    //     }
    //
    //     painel.querySelector('.avaliacao-contributos-texto').textContent = frases.join(' ');
    //     painel.querySelectorAll('.avaliacao-estrelas li').forEach(function (estrela, i) {
    //         estrela.classList.toggle('ganha', niveis[i].a_partir_de <= total.agora);
    //         estrela.classList.toggle('nova', niveis[i] === novo);
    //     });
    //     painel.hidden = false;
    // }
    //
    // // Confetes em CSS, só decorativos. Não aparecem a quem pediu menos movimento no sistema.
    // function confetes(seccao) {
    //     if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    //         return;
    //     }
    //
    //     var caixa = document.createElement('div');
    //     caixa.className = 'confetes';
    //     caixa.setAttribute('aria-hidden', 'true');
    //
    //     for (var i = 0; i < 24; i++) {
    //         var papel = document.createElement('i');
    //         papel.style.setProperty('--x', (Math.random() * 24 - 12).toFixed(1) + 'rem');
    //         papel.style.setProperty('--y', (Math.random() * -9 - 3).toFixed(1) + 'rem');
    //         papel.style.setProperty('--volta', Math.round(Math.random() * 720 - 360) + 'deg');
    //         papel.style.animationDelay = Math.round(Math.random() * 120) + 'ms';
    //         caixa.appendChild(papel);
    //     }
    //
    //     seccao.appendChild(caixa);
    //     setTimeout(function () {
    //         caixa.remove();
    //     }, 1600);
    // }

    function enviar(formulario, dados) {
        var botoes = formulario.querySelectorAll('button');
        botoes.forEach(function (botao) {
            botao.disabled = true;
        });

        return fetch(formulario.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: dados,
        })
            .then(function (resposta) {
                if (!resposta.ok) {
                    throw new Error('O envio falhou');
                }
                return resposta.json();
            })
            .finally(function () {
                botoes.forEach(function (botao) {
                    botao.disabled = false;
                });
            });
    }

    document.querySelectorAll('[data-avaliacao]').forEach(function (seccao) {
        var voto = seccao.querySelector('[data-avaliacao-voto]');
        var sugestao = seccao.querySelector('[data-avaliacao-sugestao]');
        var estado = seccao.querySelector('.avaliacao-estado');
        // VERSÃO 0: gamificação desativada.
        // var painel = seccao.querySelector('[data-avaliacao-contributos]');
        var ajuda = seccao.querySelector('[data-avaliacao-ajuda]');

        // Último passo: agradece.
        // VERSÃO 0: gamificação desativada. Com ela, mostra também as estrelas e, se houve
        // contributo, festeja (por agora o "festejar" não é usado).
        function terminar(mensagem, festejar) {
            if (sugestao) {
                sugestao.hidden = true;
            }
            seccao.classList.add('avaliacao-respondida');
            estado.textContent = mensagem;
            // VERSÃO 0: gamificação desativada.
            // mostrarContributos(painel, seccao.dataset.pergunta);
            // O botão onde estava o foco desapareceu: leva-o para a mensagem.
            estado.focus();
            // VERSÃO 0: gamificação desativada.
            // if (festejar) {
            //     confetes(seccao);
            // }
        }

        if (voto) {
            voto.addEventListener('submit', function (evento) {
                evento.preventDefault();

                var dados = new FormData(voto);
                dados.set('util', evento.submitter ? evento.submitter.value : '1');

                enviar(voto, dados)
                    .then(function (json) {
                        voto.hidden = true;

                        if (!json.completar_url) {
                            terminar(json.mensagem, true);
                            return;
                        }

                        estado.textContent = json.mensagem;
                        sugestao.action = json.completar_url;
                        sugestao.hidden = false;
                        if (ajuda) {
                            ajuda.hidden = false;
                        }
                        sugestao.querySelector('legend').focus();
                    })
                    .catch(function () {
                        estado.textContent = seccao.dataset.mensagemErro;
                    });
            });
        }

        if (sugestao) {
            var erro = sugestao.querySelector('.avaliacao-erro');
            var saltar = sugestao.querySelector('[data-avaliacao-saltar]');

            saltar.hidden = false;
            saltar.addEventListener('click', function () {
                // O "Não" já ficou gravado e o agradecimento já está no ecrã.
                terminar(estado.textContent, false);
            });

            sugestao.addEventListener('submit', function (evento) {
                evento.preventDefault();
                erro.textContent = '';

                var dados = new FormData(sugestao);
                if (!dados.get('motivo') && !dados.get('comentario').trim()) {
                    erro.textContent = erro.dataset.mensagemVazio;
                    return;
                }

                enviar(sugestao, dados)
                    .then(function (json) {
                        terminar(json.mensagem, true);
                    })
                    .catch(function () {
                        erro.textContent = seccao.dataset.mensagemErro;
                    });
            });
        }

        // VERSÃO 0: gamificação desativada.
        // painel.querySelector('[data-avaliacao-apagar]').addEventListener('click', function () {
        //     try {
        //         localStorage.removeItem(CHAVE);
        //     } catch (erro) {
        //         // Sem acesso ao armazenamento não há nada guardado para apagar.
        //     }
        //     painel.hidden = true;
        //     estado.focus();
        // });
    });
})();
