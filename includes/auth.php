<?php

require_once __DIR__ . '/funcoes.php';
require_once __DIR__ . '/db.php';

// Inicia a sessão com cookie HttpOnly e SameSite=Lax.
function iniciar_sessao()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ));

    session_start();
}

// Retorna os dados do usuário logado ou null.
function usuario_logado()
{
    iniciar_sessao();

    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    return array(
        'id' => (int) $_SESSION['usuario_id'],
        'nome' => isset($_SESSION['usuario_nome']) ? (string) $_SESSION['usuario_nome'] : '',
        'email' => isset($_SESSION['usuario_email']) ? (string) $_SESSION['usuario_email'] : '',
    );
}

// Bloqueia páginas internas para visitantes e impede o cache do botão "voltar".
function exigir_login()
{
    iniciar_sessao();

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    if (usuario_logado() === null) {
        redirecionar('login.php');
    }
}

// Valida e-mail e senha no banco. Retorna true quando a sessão é criada.
function entrar($email, $senha)
{
    $email = trim((string) $email);
    $senha = (string) $senha;

    if ($email === '' || $senha === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    try {
        $pdo = db();
    } catch (PDOException $erro) {
        error_log('Falha de conexão no login: ' . $erro->getMessage());
        return false;
    }

    try {
        $consulta = $pdo->prepare(
            'SELECT id, nome, email, senha_hash, ativo FROM usuarios WHERE email = :email LIMIT 1'
        );
        $consulta->execute(array(':email' => $email));
        $registro = $consulta->fetch();
    } catch (PDOException $erro) {
        error_log('Falha ao consultar usuário no login: ' . $erro->getMessage());
        return false;
    }

    if (!$registro || (int) $registro['ativo'] !== 1) {
        return false;
    }

    if (!password_verify($senha, $registro['senha_hash'])) {
        return false;
    }

    iniciar_sessao();
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $registro['id'];
    $_SESSION['usuario_nome'] = (string) $registro['nome'];
    $_SESSION['usuario_email'] = (string) $registro['email'];

    return true;
}

// Retorna os dados do cliente logado ou null.
function cliente_logado()
{
    iniciar_sessao();

    if (empty($_SESSION['cliente_id'])) {
        return null;
    }

    return array(
        'id' => (int) $_SESSION['cliente_id'],
        'nome' => isset($_SESSION['cliente_nome']) ? (string) $_SESSION['cliente_nome'] : '',
        'email' => isset($_SESSION['cliente_email']) ? (string) $_SESSION['cliente_email'] : '',
        'usuario' => isset($_SESSION['cliente_usuario']) ? (string) $_SESSION['cliente_usuario'] : '',
        'telefone' => isset($_SESSION['cliente_telefone']) ? (string) $_SESSION['cliente_telefone'] : '',
    );
}

// Bloqueia a área do cliente para visitantes e impede o cache do botão "voltar".
function exigir_login_cliente()
{
    iniciar_sessao();

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    if (cliente_logado() === null) {
        redirecionar('login_cliente.php');
    }
}

// Valida e-mail (ou usuário legado) e senha do cliente. Retorna true quando a sessão é criada.
function entrar_cliente($identificador, $senha)
{
    $identificador = trim((string) $identificador);
    $senha = (string) $senha;

    if ($identificador === '' || $senha === '') {
        return false;
    }

    try {
        $pdo = db();
    } catch (PDOException $erro) {
        error_log('Falha de conexão no login do cliente: ' . $erro->getMessage());
        return false;
    }

    try {
        $consulta = $pdo->prepare(
            'SELECT id, nome, email, usuario, telefone, senha_hash, ativo
             FROM clientes
             WHERE email = :email OR usuario = :usuario
             LIMIT 1'
        );
        $consulta->execute(array(
            ':email' => $identificador,
            ':usuario' => $identificador,
        ));
        $registro = $consulta->fetch();
    } catch (PDOException $erro) {
        error_log('Falha ao consultar cliente no login: ' . $erro->getMessage());
        return false;
    }

    if (!$registro || (int) $registro['ativo'] !== 1 || $registro['senha_hash'] === null) {
        return false;
    }

    if (!password_verify($senha, $registro['senha_hash'])) {
        return false;
    }

    iniciar_sessao();
    session_regenerate_id(true);

    $_SESSION['cliente_id'] = (int) $registro['id'];
    $_SESSION['cliente_nome'] = (string) $registro['nome'];
    $_SESSION['cliente_email'] = (string) ($registro['email'] !== null ? $registro['email'] : '');
    $_SESSION['cliente_usuario'] = (string) ($registro['usuario'] !== null ? $registro['usuario'] : '');
    $_SESSION['cliente_telefone'] = (string) ($registro['telefone'] !== null ? $registro['telefone'] : '');

    return true;
}

// Encerra a sessão e invalida o cookie.
function sair()
{
    iniciar_sessao();

    $_SESSION = array();

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(session_name(), '', array(
            'expires' => time() - 42000,
            'path' => $parametros['path'],
            'domain' => $parametros['domain'],
            'secure' => $parametros['secure'],
            'httponly' => $parametros['httponly'],
            'samesite' => 'Lax',
        ));
    }

    session_destroy();
}
