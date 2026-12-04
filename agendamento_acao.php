<?php
require_once __DIR__ . '/includes/auth.php';
exigir_login();

// Protótipo: no sistema real, aceitar somente POST com CSRF e atualizar o status.
redirecionar('agenda.php');
