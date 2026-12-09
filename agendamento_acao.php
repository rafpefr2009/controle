<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';
exigir_login();

// Ações destrutivas só por POST com token CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('agenda.php');
}

validar_csrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$acao = isset($_POST['acao']) ? (string) $_POST['acao'] : '';
$data = normalizar_data(isset($_POST['data']) ? $_POST['data'] : data_referencia());

if ($id <= 0 || !in_array($acao, array('cancelar', 'realizar'), true)) {
    redirecionar('agenda.php?data=' . urlencode($data) . '&erro=status');
}

$novo_status = $acao === 'cancelar' ? 'cancelado' : 'realizado';

if (!alterar_status_agendamento($id, $novo_status)) {
    redirecionar('agenda.php?data=' . urlencode($data) . '&erro=status');
}

redirecionar('agenda.php?data=' . urlencode($data) . '&ok=' . urlencode($novo_status));
