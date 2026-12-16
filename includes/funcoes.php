<?php

// Escapa qualquer saída de texto para HTML.
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Redireciona e encerra a execução.
function redirecionar($url)
{
    header('Location: ' . $url);
    exit;
}

// Converte uma data Y-m-d para o formato exibido d/m/Y.
function formatar_data($data)
{
    $timestamp = strtotime((string) $data);

    return $timestamp ? date('d/m/Y', $timestamp) : (string) $data;
}

// Formata um valor numérico como moeda brasileira.
function formatar_moeda($valor)
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

// Remove tudo que não for dígito do telefone.
function normalizar_telefone($telefone)
{
    return preg_replace('/\D+/', '', (string) $telefone);
}

// Telefone brasileiro válido: 10 dígitos (fixo) ou 11 (celular).
function telefone_valido($telefone)
{
    $digitos = normalizar_telefone($telefone);
    $tamanho = strlen($digitos);

    return $tamanho === 10 || $tamanho === 11;
}

// Exibe o telefone no formato (11) 99999-0000.
function formatar_telefone($telefone)
{
    $digitos = normalizar_telefone($telefone);

    if (strlen($digitos) === 11) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7);
    }

    if (strlen($digitos) === 10) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6);
    }

    return (string) $telefone;
}

// Converte um valor digitado (com vírgula ou ponto) para float.
function valor_para_float($valor)
{
    $valor = str_replace(array('R$', ' '), '', (string) $valor);

    if (strpos($valor, ',') !== false) {
        // Formato brasileiro: 1.234,56 -> 1234.56.
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    }

    return (float) $valor;
}

// Valida valores como 1234,56 / 1234.56 / 1.234,56 / R$ 1.234,56.
function valor_valido($valor)
{
    $texto = trim(str_replace(array('R$', ' '), '', (string) $valor));

    if ($texto === '') {
        return false;
    }

    if (strpos($texto, ',') !== false) {
        $texto = str_replace('.', '', $texto);
        $texto = str_replace(',', '.', $texto);
    }

    return preg_match('/^-?\d+(\.\d{1,2})?$/', $texto) === 1;
}

// Gera (uma vez por sessão) o token CSRF.
function csrf_token()
{
    if (function_exists('iniciar_sessao')) {
        iniciar_sessao();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

// Devolve o campo hidden com o token CSRF.
function csrf_campo()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Valida o token enviado em um POST e encerra com erro quando inválido.
function validar_csrf()
{
    $enviado = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';

    if ($enviado === '' || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">'
            . '<title>Requisição inválida</title></head><body>'
            . '<h1>Requisição inválida</h1>'
            . '<p>Atualize a página e tente novamente.</p></body></html>';
        exit;
    }
}
