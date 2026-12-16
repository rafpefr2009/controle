<?php

// Regras de data, hora e expediente usadas pela agenda e pelos agendamentos.

// Expediente: 07:00–20:00, com almoço de 12:00 às 14:00.
define('HORARIO_ABERTURA_MANHA', 7 * 60);
define('HORARIO_FIM_MANHA', 12 * 60);
define('HORARIO_INICIO_TARDE', 14 * 60);
define('HORARIO_FECHAMENTO_TARDE', 20 * 60);
define('INTERVALO_MINUTOS', 30);

// Escala da timeline horizontal: 2 px para cada minuto de expediente.
define('PONTOS_POR_MINUTO', 2);

function expediente_texto()
{
    return '07:00–20:00 · almoço 12:00–14:00';
}

// Data de hoje. O fuso America/Sao_Paulo é definido em includes/config.php.
function data_referencia()
{
    return date('Y-m-d');
}

// Aceita qualquer data válida (inclusive futura). Inválida volta para hoje.
function normalizar_data($data)
{
    $data = (string) $data;

    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $partes)) {
        return data_referencia();
    }

    $ano = (int) $partes[1];
    $mes = (int) $partes[2];
    $dia = (int) $partes[3];

    if (!checkdate($mes, $dia, $ano)) {
        return data_referencia();
    }

    return sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
}

// Desloca a data em N dias, usado pelos botões "Dia anterior" e "Próximo dia".
function deslocar_data($data, $dias)
{
    $data = normalizar_data($data);
    $sinal = (int) $dias < 0 ? '-' : '+';
    $timestamp = strtotime($data . ' ' . $sinal . abs((int) $dias) . ' days');

    return $timestamp ? date('Y-m-d', $timestamp) : $data;
}

// Nome amigável da data, válido para qualquer dia da semana.
function data_exibicao($data)
{
    $data = normalizar_data($data);
    $nomes = array(
        1 => 'Segunda',
        2 => 'Terça',
        3 => 'Quarta',
        4 => 'Quinta',
        5 => 'Sexta',
        6 => 'Sábado',
        7 => 'Domingo',
    );

    $dia_semana = (int) date('N', strtotime($data . ' 12:00:00'));
    $partes = explode('-', $data);

    return $nomes[$dia_semana] . ', ' . $partes[2] . '/' . $partes[1] . '/' . $partes[0];
}

// Data por extenso em português, sem depender do locale instalado no servidor.
function data_extenso($data)
{
    $data = normalizar_data($data);
    $semanas = array(
        0 => 'domingo',
        1 => 'segunda-feira',
        2 => 'terça-feira',
        3 => 'quarta-feira',
        4 => 'quinta-feira',
        5 => 'sexta-feira',
        6 => 'sábado',
    );
    $meses = array(
        1 => 'janeiro',
        2 => 'fevereiro',
        3 => 'março',
        4 => 'abril',
        5 => 'maio',
        6 => 'junho',
        7 => 'julho',
        8 => 'agosto',
        9 => 'setembro',
        10 => 'outubro',
        11 => 'novembro',
        12 => 'dezembro',
    );

    $partes = explode('-', $data);
    $dia_semana = (int) date('w', strtotime($data . ' 12:00:00'));

    return $semanas[$dia_semana] . ', ' . (int) $partes[2] . ' de '
        . $meses[(int) $partes[1]] . ' de ' . $partes[0];
}

// Aceita o formato H:i (00:00 a 23:59).
function hora_valida($hora)
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $hora);
}

function hora_para_minutos($hora)
{
    $partes = explode(':', (string) $hora);

    if (count($partes) < 2) {
        return 0;
    }

    return ((int) $partes[0] * 60) + (int) $partes[1];
}

function minutos_para_hora($minutos)
{
    $minutos = (int) $minutos;

    return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
}

// Posição do bloco na grade horizontal: manhã, almoço e tarde.
function posicao_na_grade($hora)
{
    $minutos = hora_para_minutos($hora);

    if ($minutos <= HORARIO_FIM_MANHA) {
        return max(0, $minutos - HORARIO_ABERTURA_MANHA) * PONTOS_POR_MINUTO;
    }

    $ate_tarde = (HORARIO_FIM_MANHA - HORARIO_ABERTURA_MANHA)
        + (HORARIO_INICIO_TARDE - HORARIO_FIM_MANHA);

    return $ate_tarde * PONTOS_POR_MINUTO
        + max(0, $minutos - HORARIO_INICIO_TARDE) * PONTOS_POR_MINUTO;
}

// Valida início, duração, expediente e almoço. Retorna '' quando está tudo certo.
function validar_expediente($hora_inicio, $duracao_min)
{
    if (!hora_valida($hora_inicio)) {
        return 'Informe um horário válido.';
    }

    $duracao_min = (int) $duracao_min;

    if ($duracao_min <= 0) {
        return 'A duração deve ser maior que zero.';
    }

    $inicio = hora_para_minutos($hora_inicio);
    $fim = $inicio + $duracao_min;

    if ($inicio < HORARIO_ABERTURA_MANHA || $fim > HORARIO_FECHAMENTO_TARDE) {
        return 'O atendimento deve começar e terminar entre 07:00 e 20:00.';
    }

    if ($inicio < HORARIO_FIM_MANHA && $fim > HORARIO_FIM_MANHA) {
        return 'O atendimento não pode atravessar o almoço (12:00–14:00).';
    }

    if ($inicio >= HORARIO_FIM_MANHA && $inicio < HORARIO_INICIO_TARDE) {
        return 'O retorno é às 14:00. Escolha um horário da tarde.';
    }

    return '';
}

// Intervalos que encostam também contam como ocupados.
// O almoço (12:00–14:00) bloqueia só quando há sobreposição real: terminar às
// 12:00 ou começar às 14:00 é permitido.
function horarios_livres($agendamentos, $profissional_id, $duracao_min = 60, $ignorar_id = 0)
{
    $duracao_min = (int) $duracao_min;
    $ocupados = array();

    foreach ($agendamentos as $agendamento) {
        if ((int) $agendamento['profissional_id'] !== (int) $profissional_id) {
            continue;
        }
        if ($agendamento['status'] === 'cancelado') {
            continue;
        }
        if ($ignorar_id > 0 && (int) $agendamento['id'] === (int) $ignorar_id) {
            continue;
        }

        $inicio = hora_para_minutos($agendamento['hora_inicio']);
        $ocupados[] = array($inicio, $inicio + (int) $agendamento['duracao_min']);
    }

    $periodos = array(
        array(HORARIO_ABERTURA_MANHA, HORARIO_FIM_MANHA),
        array(HORARIO_INICIO_TARDE, HORARIO_FECHAMENTO_TARDE),
    );
    $livres = array();

    foreach ($periodos as $periodo) {
        for ($inicio = $periodo[0]; $inicio + $duracao_min <= $periodo[1]; $inicio += INTERVALO_MINUTOS) {
            $conflita = $inicio < HORARIO_INICIO_TARDE
                && $inicio + $duracao_min > HORARIO_FIM_MANHA;

            foreach ($ocupados as $intervalo) {
                if ($inicio <= $intervalo[1] && $inicio + $duracao_min >= $intervalo[0]) {
                    $conflita = true;
                    break;
                }
            }

            if (!$conflita) {
                $livres[] = minutos_para_hora($inicio);
            }
        }
    }

    return $livres;
}
