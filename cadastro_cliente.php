<?php
require_once __DIR__ . '/includes/auth.php';

$erros = array();
$valores = array(
    'nome' => '',
    'usuario' => '',
    'telefone' => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $valores['nome'] = isset($_POST['nome']) ? trim((string) $_POST['nome']) : '';
    $valores['usuario'] = isset($_POST['usuario']) ? trim((string) $_POST['usuario']) : '';
    $valores['telefone'] = isset($_POST['telefone']) ? trim((string) $_POST['telefone']) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $confirmar_senha = isset($_POST['confirmar_senha']) ? (string) $_POST['confirmar_senha'] : '';

    if (strlen($valores['nome']) < 3) {
        $erros[] = 'Informe o nome completo (mínimo de 3 caracteres).';
    }

    if (!preg_match('/^[A-Za-z0-9.]{3,60}$/', $valores['usuario'])) {
        $erros[] = 'O usuário deve ter de 3 a 60 caracteres, usando apenas letras, números ou ponto.';
    }

    if (strlen($valores['telefone']) > 30) {
        $erros[] = 'O telefone deve ter no máximo 30 caracteres.';
    }

    if (strlen($senha) < 8) {
        $erros[] = 'A senha deve ter ao menos 8 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erros[] = 'As senhas não conferem.';
    }

    if (count($erros) === 0) {
        try {
            $pdo = db();

            $consulta = $pdo->prepare('SELECT id FROM clientes WHERE usuario = :usuario LIMIT 1');
            $consulta->execute(array(':usuario' => $valores['usuario']));

            if ($consulta->fetch()) {
                $erros[] = 'Esse usuário já está em uso. Escolha outro.';
            } else {
                $insercao = $pdo->prepare(
                    'INSERT INTO clientes (nome, usuario, telefone, senha_hash, ativo)
                     VALUES (:nome, :usuario, :telefone, :senha_hash, 1)'
                );
                $insercao->execute(array(
                    ':nome' => $valores['nome'],
                    ':usuario' => $valores['usuario'],
                    ':telefone' => $valores['telefone'] !== '' ? $valores['telefone'] : null,
                    ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
                ));

                redirecionar('login_cliente.php?cadastrado=1&usuario=' . urlencode($valores['usuario']));
            }
        } catch (PDOException $erro) {
            error_log('Falha ao criar cadastro de cliente: ' . $erro->getMessage());
            $erros[] = 'Não foi possível criar o cadastro. Tente novamente.';
        }
    }
}

$titulo_pagina = 'Criar cadastro — AgendaSalão';
$menu_tipo = 'publico';
$menu_ativo = 'acesso';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1>Criar cadastro de cliente</h1>
                <p>Crie seu acesso para consultar horários e fazer agendamentos.</p>
            </div>
            <a class="btn btn-secundario" href="index.php#acesso">Voltar para o acesso</a>
        </header>

        <?php if (count($erros) > 0): ?>
            <div class="mensagem-erro" role="alert">
                <?php foreach ($erros as $erro): ?>
                    <p><?php echo e($erro); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="cadastro-grade">
            <form class="formulario" method="post" action="cadastro_cliente.php" data-validar>
                <?php echo csrf_campo(); ?>

                <div class="form-campo">
                    <label class="label-text" for="campo-nome-cliente">Nome completo</label>
                    <input class="input" id="campo-nome-cliente" name="nome" type="text"
                           value="<?php echo e($valores['nome']); ?>" autocomplete="name" required minlength="3"
                           data-mensagem-curta="Informe o nome completo."
                           placeholder="Ex.: Maria Silva" aria-describedby="ajuda-nome-cliente">
                    <p class="campo-ajuda" id="ajuda-nome-cliente">Como seu nome aparecerá no agendamento.</p>
                </div>

                <div class="form-linha">
                    <div class="form-campo">
                        <label class="label-text" for="campo-usuario-cadastro">Usuário</label>
                        <input class="input" id="campo-usuario-cadastro" name="usuario" type="text"
                               value="<?php echo e($valores['usuario']); ?>" autocomplete="username" required
                               minlength="3" pattern="[A-Za-z0-9.]+"
                               data-mensagem-curta="O usuário deve ter ao menos 3 caracteres."
                               data-mensagem-padrao="Use apenas letras, números ou ponto."
                               placeholder="Ex.: maria.silva" aria-describedby="ajuda-usuario-cadastro">
                        <p class="campo-ajuda" id="ajuda-usuario-cadastro">Use letras, números ou ponto. Esse será seu login.</p>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-telefone-cadastro">Telefone</label>
                        <input class="input" id="campo-telefone-cadastro" name="telefone" type="tel"
                               value="<?php echo e($valores['telefone']); ?>" autocomplete="tel"
                               placeholder="Ex.: (11) 99999-0000">
                    </div>
                </div>

                <div class="form-linha">
                    <div class="form-campo">
                        <label class="label-text" for="campo-senha-cadastro">Senha</label>
                        <input class="input" id="campo-senha-cadastro" name="senha" type="password"
                               autocomplete="new-password" required minlength="8"
                               data-mensagem-curta="A senha deve ter ao menos 8 caracteres."
                               placeholder="••••••••" aria-describedby="ajuda-senha-cadastro">
                        <p class="campo-ajuda" id="ajuda-senha-cadastro">Mínimo de 8 caracteres.</p>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-confirmar-senha">Confirmar senha</label>
                        <input class="input" id="campo-confirmar-senha" name="confirmar_senha" type="password"
                               autocomplete="new-password" required minlength="8"
                               data-igual-a="campo-senha-cadastro"
                               data-depende-de="campo-senha-cadastro"
                               data-mensagem-igual="As senhas não conferem."
                               data-mensagem-curta="A confirmação deve ter ao menos 8 caracteres."
                               placeholder="••••••••">
                    </div>
                </div>

                <div class="form-rodape">
                    <button class="btn btn-primario" type="submit">Criar cadastro</button>
                    <a class="btn btn-secundario" href="index.php#acesso">Cancelar</a>
                </div>
            </form>

            <aside class="card cadastro-lateral" aria-labelledby="titulo-regras-cadastro">
                <div class="card-body">
                    <h2 id="titulo-regras-cadastro">Por que preciso me cadastrar?</h2>
                    <ul class="lista-regras">
                        <li>Para agendar é obrigatório ter cadastro e estar identificado.</li>
                        <li>Você vê os horários livres antes de escolher.</li>
                        <li>Seus agendamentos aparecem completos na sua agenda.</li>
                        <li>Os demais atendimentos aparecem somente como "Ocupado".</li>
                    </ul>
                    <p class="acesso-nota">Já tem cadastro? <a href="login_cliente.php">Entrar</a></p>
                </div>
            </aside>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
