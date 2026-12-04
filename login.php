<?php
require_once __DIR__ . '/includes/auth.php';

iniciar_sessao();

// Quem já está autenticado vai direto para a home do sistema.
if (usuario_logado() !== null) {
    redirecionar('agenda.php');
}

$erro = '';
$email_digitado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $email_digitado = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';

    if ($email_digitado === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } elseif (!filter_var($email_digitado, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif (entrar($email_digitado, $senha)) {
        redirecionar('agenda.php');
    } else {
        $erro = 'E-mail ou senha inválidos.';
    }
}

$valor_email = $email_digitado !== '' ? $email_digitado : 'admin@controle.com.br';

$titulo_pagina = 'Entrar — AgendaSalão';
$menu_tipo = 'publico';
$menu_ativo = 'acesso';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo">
    <div class="login-central">
        <section class="card acesso-cartao" aria-label="Formulário de acesso">
            <div class="card-body">
                <?php if ($erro !== ''): ?>
                    <div class="mensagem-erro" role="alert">
                        <p><?php echo e($erro); ?></p>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php">
                    <?php echo csrf_campo(); ?>
                    <div class="form-campo">
                        <label class="label-text" for="campo-email">E-mail</label>
                        <input class="input" id="campo-email" name="email" type="email"
                               value="<?php echo e($valor_email); ?>" autocomplete="username" autofocus required
                               placeholder="nome@exemplo.com" aria-describedby="ajuda-email">
                        <p class="campo-ajuda" id="ajuda-email">Use o e-mail cadastrado no sistema.</p>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-senha">Senha</label>
                        <input class="input" id="campo-senha" name="senha" type="password"
                               autocomplete="current-password" required
                               placeholder="••••••••" aria-describedby="ajuda-senha">
                        <p class="campo-ajuda" id="ajuda-senha">Digite a senha cadastrada para este e-mail.</p>
                    </div>
                    <div class="form-rodape">
                        <button class="btn btn-primario acesso-botao" type="submit">Entrar</button>
                    </div>
                </form>

                <p class="acesso-atalho">Dica: pressione <kbd>Enter</kbd> para entrar.</p>
                <p class="acesso-nota">
                    Demonstração: admin@controle.com.br / Contr013.
                    <a href="index.php#acesso">Voltar ao acesso</a>
                </p>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
