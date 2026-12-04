// Melhorias de interface do protótipo: a validação continua no servidor no sistema final.

document.addEventListener('DOMContentLoaded', function () {
    var campoServico = document.getElementById('campoServico');
    var campoDuracao = document.getElementById('campoDuracao');
    var campoValor = document.getElementById('campoValor');

    if (campoServico && campoDuracao && campoValor) {
        campoServico.addEventListener('change', function () {
            var opcao = campoServico.options[campoServico.selectedIndex];
            if (!opcao) {
                return;
            }
            campoDuracao.value = opcao.dataset.duracao || '';
            campoValor.value = opcao.dataset.valor || '';
        });
    }

    document.querySelectorAll('.horario-livre').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var campoHora = document.getElementById('campoHoraInicio');
            if (campoHora) {
                campoHora.value = chip.dataset.hora;
                campoHora.focus();
            }
        });
    });

    document.querySelectorAll('[data-imprimir]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            window.print();
        });
    });

    document.querySelectorAll('[data-navegar-agenda]').forEach(function (campoData) {
        campoData.addEventListener('change', function () {
            if (campoData.value !== '' && campoData.form) {
                campoData.form.submit();
            }
        });
    });

    configurarValidacaoFormularios();
});

// Validação de formulários como melhoria de interface. O servidor continua
// sendo a fonte da verdade: os mesmos campos também são validados no PHP.

var contadorCamposSemId = 0;

function configurarValidacaoFormularios() {
    var formularios = document.querySelectorAll('form[data-validar]');

    Array.prototype.forEach.call(formularios, function (formulario) {
        // Com JavaScript desligado, required/minlength/pattern continuam valendo.
        formulario.noValidate = true;

        formulario.addEventListener('submit', function (evento) {
            if (!validarFormulario(formulario)) {
                evento.preventDefault();
            }
        });

        formulario.addEventListener('focusout', function (evento) {
            if (!ehCampoValidavel(evento.target)) {
                return;
            }

            // Evita mover o botão de envio antes do clique; o submit revalida.
            var destino = evento.relatedTarget;
            if (destino && destino.type === 'submit' && destino.form === formulario) {
                return;
            }

            validarCampo(evento.target);
        });

        formulario.addEventListener('input', function (evento) {
            if (!ehCampoValidavel(evento.target)) {
                return;
            }
            if (evento.target.getAttribute('aria-invalid') === 'true') {
                validarCampo(evento.target);
            }
            revalidarDependentes(formulario, evento.target);
        });

        formulario.addEventListener('change', function (evento) {
            if (!ehCampoValidavel(evento.target)) {
                return;
            }
            if (evento.target.getAttribute('aria-invalid') === 'true') {
                validarCampo(evento.target);
            }
            revalidarDependentes(formulario, evento.target);
        });
    });
}

function ehCampoValidavel(elemento) {
    return elemento && elemento.matches && elemento.matches('input, select, textarea');
}

function validarFormulario(formulario) {
    var campos = formulario.querySelectorAll('input, select, textarea');
    var primeiroInvalido = null;

    Array.prototype.forEach.call(campos, function (campo) {
        if (campo.type === 'hidden' || campo.disabled) {
            return;
        }
        if (!validarCampo(campo) && primeiroInvalido === null) {
            primeiroInvalido = campo;
        }
    });

    if (primeiroInvalido !== null) {
        primeiroInvalido.focus();
        return false;
    }

    return true;
}

function validarCampo(campo) {
    var mensagemPersonalizada = validarRegraPersonalizada(campo);
    if (mensagemPersonalizada !== '') {
        mostrarErroCampo(campo, mensagemPersonalizada);
        return false;
    }

    if (campo.checkValidity()) {
        limparErroCampo(campo);
        return true;
    }

    mostrarErroCampo(campo, mensagemDeErro(campo));
    return false;
}

function validarRegraPersonalizada(campo) {
    // Também cobre valores preenchidos por script, em que tooShort pode não ativar.
    if (campo.minLength > 0 && campo.value !== '' && campo.value.length < campo.minLength) {
        return campo.getAttribute('data-mensagem-curta') || 'Use pelo menos ' + campo.minLength + ' caracteres.';
    }
    if (campo.maxLength > 0 && campo.value.length > campo.maxLength) {
        return campo.getAttribute('data-mensagem-longa') || 'Use no máximo ' + campo.maxLength + ' caracteres.';
    }

    var igualA = campo.getAttribute('data-igual-a');

    if (igualA && campo.value !== '') {
        var outroCampo = document.getElementById(igualA);
        if (outroCampo && campo.value !== outroCampo.value) {
            return campo.getAttribute('data-mensagem-igual') || 'Os valores não conferem.';
        }
    }

    if (campo.getAttribute('data-regra') === 'expediente') {
        return validarExpediente(campo);
    }

    return '';
}

function validarExpediente(campoHora) {
    if (campoHora.value === '') {
        return '';
    }

    var minutosInicio = horaParaMinutos(campoHora.value);
    if (minutosInicio === null) {
        return '';
    }

    var formulario = campoHora.form;
    var campoDuracao = formulario ? formulario.querySelector('[name="duracao_min"]') : null;
    var duracao = campoDuracao ? parseInt(campoDuracao.value, 10) : NaN;

    if (isNaN(duracao) || duracao <= 0) {
        return '';
    }

    var minutosFim = minutosInicio + duracao;

    if (minutosInicio < 7 * 60 || minutosFim > 20 * 60) {
        return 'O atendimento deve começar e terminar entre 07:00 e 20:00.';
    }
    if (minutosInicio < 12 * 60 && minutosFim > 12 * 60) {
        return 'O atendimento não pode atravessar o almoço (12:00–14:00).';
    }
    if (minutosInicio >= 12 * 60 && minutosInicio < 14 * 60) {
        return 'O retorno é às 14:00. Escolha um horário da tarde.';
    }

    return '';
}

function horaParaMinutos(hora) {
    var partes = String(hora).split(':');
    if (partes.length < 2) {
        return null;
    }

    var horas = parseInt(partes[0], 10);
    var minutos = parseInt(partes[1], 10);
    if (isNaN(horas) || isNaN(minutos)) {
        return null;
    }

    return (horas * 60) + minutos;
}

function revalidarDependentes(formulario, campo) {
    if (!campo.id) {
        return;
    }

    var dependentes = formulario.querySelectorAll('[data-depende-de~="' + campo.id + '"]');

    Array.prototype.forEach.call(dependentes, function (dependente) {
        if (dependente.getAttribute('aria-invalid') === 'true' || dependente.value !== '') {
            validarCampo(dependente);
        }
    });
}

function mensagemDeErro(campo) {
    var validade = campo.validity;

    if (validade.valueMissing) {
        return campo.getAttribute('data-mensagem-obrigatoria') || 'Preencha este campo.';
    }
    if (validade.tooShort) {
        return campo.getAttribute('data-mensagem-curta') || 'Use pelo menos ' + campo.minLength + ' caracteres.';
    }
    if (validade.tooLong) {
        return campo.getAttribute('data-mensagem-longa') || 'Use no máximo ' + campo.maxLength + ' caracteres.';
    }
    if (validade.patternMismatch) {
        return campo.getAttribute('data-mensagem-padrao') || 'Use o formato esperado para este campo.';
    }
    if (validade.typeMismatch) {
        return 'Informe um valor válido.';
    }
    if (validade.rangeUnderflow) {
        return 'O valor mínimo é ' + campo.min + '.';
    }
    if (validade.rangeOverflow) {
        return 'O valor máximo é ' + campo.max + '.';
    }
    if (validade.stepMismatch) {
        return campo.getAttribute('data-mensagem-passo') || 'Informe um valor válido para este campo.';
    }

    return 'Verifique este campo.';
}

function mostrarErroCampo(campo, mensagem) {
    var idCampo = campo.id || gerarIdCampo(campo);
    var container = campo.closest('.form-campo') || campo.parentNode;
    var idErro = 'erro-' + idCampo;
    var erro = document.getElementById(idErro);

    if (!erro) {
        erro = document.createElement('p');
        erro.className = 'erro-campo';
        erro.id = idErro;
        erro.setAttribute('role', 'alert');
        container.appendChild(erro);
    }

    erro.textContent = mensagem;
    container.classList.add('campo-erro');
    campo.setAttribute('aria-invalid', 'true');

    var descrito = campo.getAttribute('aria-describedby') || '';
    if (descrito.indexOf(idErro) === -1) {
        campo.setAttribute('data-describedby-original', descrito);
        campo.setAttribute('aria-describedby', descrito === '' ? idErro : descrito + ' ' + idErro);
    }
}

function limparErroCampo(campo) {
    var idCampo = campo.id || gerarIdCampo(campo);
    var container = campo.closest('.form-campo') || campo.parentNode;
    var erro = document.getElementById('erro-' + idCampo);

    if (erro) {
        erro.parentNode.removeChild(erro);
    }

    // Mantém o estado visual de erros vindos do servidor.
    if (!container.querySelector('.erro-campo')) {
        container.classList.remove('campo-erro');
        campo.removeAttribute('aria-invalid');
    }

    if (campo.hasAttribute('data-describedby-original')) {
        var original = campo.getAttribute('data-describedby-original');
        if (original === '') {
            campo.removeAttribute('aria-describedby');
        } else {
            campo.setAttribute('aria-describedby', original);
        }
        campo.removeAttribute('data-describedby-original');
    }
}

function gerarIdCampo(campo) {
    if (!campo.id) {
        contadorCamposSemId += 1;
        campo.id = 'campo-gerado-' + contadorCamposSemId;
    }
    return campo.id;
}
