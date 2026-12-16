<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/horarios.php';

iniciar_sessao();

// Horário escolhido pelo visitante, preservado entre o GET e o POST do login.
$escolha = array();
$origem = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
foreach (array('data', 'profissional', 'hora') as $chave) {
    if (isset($origem[$chave])) {
        $escolha[$chave] = trim((string) $origem[$chave]);
    }
}

$destino = 'agenda_cliente.php';
if (isset($escolha['hora']) && hora_valida($escolha['hora'])) {
    $destino = 'agendamento_cliente.php?' . http_build_query(array(
        'data' => normalizar_data(isset($escolha['data']) ? $escolha['data'] : data_referencia()),
        'profissional' => isset($escolha['profissional']) ? (int) $escolha['profissional'] : 0,
        'hora' => $escolha['hora'],
    ));
}

// Cliente já autenticado volta ao agendamento escolhido (ou à agenda dele).
if (cliente_logado() !== null) {
    redirecionar($destino);
}

$erro = '';
$identificador_digitado = isset($_GET['identificador']) ? trim((string) $_GET['identificador']) : '';
$cadastrado = isset($_GET['cadastrado']) && $_GET['cadastrado'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $identificador_digitado = isset($_POST['identificador']) ? trim((string) $_POST['identificador']) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';

    if ($identificador_digitado === '' || $senha === '') {
        $erro = 'Informe e-mail (ou usuário) e senha.';
    } elseif (entrar_cliente($identificador_digitado, $senha)) {
        redirecionar($destino);
    } else {
        $erro = 'E-mail, usuário ou senha inválidos.';
    }
}

$valor_identificador = $identificador_digitado;

$titulo_pagina = 'Entrar — área do cliente';
$menu_tipo = 'publico';
$menu_ativo = 'acesso';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo">
    <div class="login-central">
        <section class="card acesso-cartao" aria-label="Formulário de acesso do cliente">
            <div class="card-body">
                <?php if ($cadastrado && $erro === ''): ?>
                    <div class="mensagem-sucesso" role="status">
                        <p>Cadastro criado com sucesso! Entre com o e-mail e a senha que você acabou de escolher.</p>
                    </div>
                <?php endif; ?>

                <?php if ($erro !== ''): ?>
                    <div class="mensagem-erro" role="alert">
                        <p><?php echo e($erro); ?></p>
                    </div>
                <?php endif; ?>

                <h1 class="acesso-titulo">Área do cliente</h1>
                <p class="acesso-perfil-descricao">Entre para ver seus agendamentos e marcar novos horários.</p>

                <form method="post" action="login_cliente.php">
                    <?php echo csrf_campo(); ?>
                    <?php foreach ($escolha as $chave => $valor): ?>
                        <input type="hidden" name="<?php echo e($chave); ?>" value="<?php echo e($valor); ?>">
                    <?php endforeach; ?>
                    <div class="form-campo">
                        <label class="label-text" for="campo-identificador-cliente-login">E-mail ou usuário</label>
                        <input class="input" id="campo-identificador-cliente-login" name="identificador" type="text"
                               value="<?php echo e($valor_identificador); ?>" autocomplete="username" autofocus required
                               placeholder="Ex.: maria@exemplo.com" aria-describedby="ajuda-identificador-login">
                        <p class="campo-ajuda" id="ajuda-identificador-login">Use o e-mail informado no cadastro.</p>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-senha-cliente-login">Senha</label>
                        <input class="input" id="campo-senha-cliente-login" name="senha" type="password"
                               autocomplete="current-password" required
                               placeholder="••••••••" aria-describedby="ajuda-senha-login">
                        <p class="campo-ajuda" id="ajuda-senha-login">Digite a senha escolhida no cadastro.</p>
                    </div>
                    <div class="form-rodape">
                        <button class="btn btn-primario acesso-botao" type="submit">Entrar</button>
                    </div>
                </form>

                <div class="acesso-cliente-acoes">
                    <a class="btn btn-secundario btn-pequeno" href="cadastro_cliente.php">Criar cadastro</a>
                    <a class="btn btn-secundario btn-pequeno" href="agenda_cliente.php?visitante=1">Ver horários sem entrar</a>
                </div>
                <p class="acesso-nota">
                    <a href="index.php#acesso">Voltar ao início</a>
                </p>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
