<?php
require_once __DIR__ . '/includes/auth.php';

iniciar_sessao();

// Cliente já autenticado vai direto para a agenda dele.
if (cliente_logado() !== null) {
    redirecionar('agenda_cliente.php');
}

$erro = '';
$usuario_digitado = isset($_GET['usuario']) ? trim((string) $_GET['usuario']) : '';
$cadastrado = isset($_GET['cadastrado']) && $_GET['cadastrado'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $usuario_digitado = isset($_POST['usuario']) ? trim((string) $_POST['usuario']) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';

    if ($usuario_digitado === '' || $senha === '') {
        $erro = 'Informe usuário e senha.';
    } elseif (entrar_cliente($usuario_digitado, $senha)) {
        redirecionar('agenda_cliente.php');
    } else {
        $erro = 'Usuário ou senha inválidos.';
    }
}

$valor_usuario = $usuario_digitado !== '' ? $usuario_digitado : '';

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
                        <p>Cadastro criado com sucesso! Entre com o usuário e a senha que você acabou de escolher.</p>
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
                    <div class="form-campo">
                        <label class="label-text" for="campo-usuario-cliente-login">Usuário</label>
                        <input class="input" id="campo-usuario-cliente-login" name="usuario" type="text"
                               value="<?php echo e($valor_usuario); ?>" autocomplete="username" autofocus required
                               placeholder="Ex.: maria.silva" aria-describedby="ajuda-usuario-login">
                        <p class="campo-ajuda" id="ajuda-usuario-login">Use o usuário criado no cadastro.</p>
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
