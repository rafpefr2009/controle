<?php
require_once __DIR__ . '/includes/auth.php';

iniciar_sessao();
validar_csrf();

$era_cliente = cliente_logado() !== null && usuario_logado() === null;

sair();
redirecionar($era_cliente ? 'login_cliente.php' : 'login.php');
