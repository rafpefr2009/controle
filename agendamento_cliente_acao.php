<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

exigir_login_cliente();
$cliente = cliente_logado();
$cliente_db = buscar_cliente_por_id($cliente['id']);

if ($cliente_db === null || (int) $cliente_db['ativo'] !== 1) {
    sair();
    redirecionar('login_cliente.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('agenda_cliente.php');
}

validar_csrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$acao = isset($_POST['acao']) ? (string) $_POST['acao'] : '';
$data = normalizar_data(isset($_POST['data']) ? $_POST['data'] : data_referencia());

if ($id <= 0 || $acao !== 'cancelar') {
    redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&erro=status');
}

$agendamento = buscar_agendamento($id);
$ids_visiveis = array();
foreach (clientes_visiveis_ids((int) $cliente_db['id']) as $id_visivel) {
    $ids_visiveis[(int) $id_visivel] = true;
}
$pertence_ao_cliente = $agendamento !== null
    && $agendamento['cliente_id'] !== null
    && isset($ids_visiveis[(int) $agendamento['cliente_id']]);

if (!$pertence_ao_cliente) {
    redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&erro=status');
}

if (!alterar_status_agendamento($id, 'cancelado')) {
    redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&erro=status');
}

redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&ok=cancelado');
