<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

$erros = array();
$valores = array(
    'nome' => '',
    'email' => '',
    'telefone' => '',
    'alergias_restricoes' => '',
    'observacoes' => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $valores['nome'] = isset($_POST['nome']) ? trim((string) $_POST['nome']) : '';
    $valores['email'] = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
    $valores['telefone'] = isset($_POST['telefone']) ? trim((string) $_POST['telefone']) : '';
    $valores['alergias_restricoes'] = isset($_POST['alergias_restricoes']) ? trim((string) $_POST['alergias_restricoes']) : '';
    $valores['observacoes'] = isset($_POST['observacoes']) ? trim((string) $_POST['observacoes']) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $confirmar_senha = isset($_POST['confirmar_senha']) ? (string) $_POST['confirmar_senha'] : '';

    if (strlen($valores['nome']) < 3) {
        $erros[] = 'Informe o nome completo (mínimo de 3 caracteres).';
    } elseif (strlen($valores['nome']) > 120) {
        $erros[] = 'O nome deve ter no máximo 120 caracteres.';
    }

    if (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido. Ele será o seu login.';
    } elseif (strlen($valores['email']) > 160) {
        $erros[] = 'O e-mail deve ter no máximo 160 caracteres.';
    }

    if (!telefone_valido($valores['telefone'])) {
        $erros[] = 'Informe um telefone válido com DDD (10 ou 11 dígitos).';
    } elseif (strlen($valores['telefone']) > 30) {
        $erros[] = 'O telefone deve ter no máximo 30 caracteres.';
    }

    if (strlen($valores['alergias_restricoes']) > 1000 || strlen($valores['observacoes']) > 1000) {
        $erros[] = 'Alergias e observações devem ter no máximo 1000 caracteres cada.';
    }

    if (strlen($senha) < 8) {
        $erros[] = 'A senha deve ter ao menos 8 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erros[] = 'As senhas não conferem.';
    }

    if (count($erros) === 0 && email_cliente_em_uso($valores['email'])) {
        $erros[] = 'Já existe um cadastro com esse e-mail. Tente entrar ou use outro e-mail.';
    }

    if (count($erros) === 0) {
        try {
            $pdo = db();
            $insercao = $pdo->prepare(
                'INSERT INTO clientes
                    (nome, email, telefone, senha_hash, alergias_restricoes, observacoes, ativo)
                 VALUES
                    (:nome, :email, :telefone, :senha_hash, :alergias_restricoes, :observacoes, 1)'
            );
            $insercao->execute(array(
                ':nome' => $valores['nome'],
                ':email' => $valores['email'],
                ':telefone' => normalizar_telefone($valores['telefone']),
                ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
                ':alergias_restricoes' => $valores['alergias_restricoes'] !== '' ? $valores['alergias_restricoes'] : null,
                ':observacoes' => $valores['observacoes'] !== '' ? $valores['observacoes'] : null,
            ));

            redirecionar('login_cliente.php?cadastrado=1&identificador=' . urlencode($valores['email']));
        } catch (PDOException $erro) {
            error_log('Falha ao criar cadastro de cliente: ' . $erro->getMessage());
            $erros[] = 'Não foi possível criar o cadastro. Verifique se o e-mail já está em uso e tente novamente.';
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
                           value="<?php echo e($valores['nome']); ?>" autocomplete="name" required minlength="3" maxlength="120"
                           data-mensagem-curta="Informe o nome completo."
                           placeholder="Ex.: Maria Silva" aria-describedby="ajuda-nome-cliente">
                    <p class="campo-ajuda" id="ajuda-nome-cliente">Como seu nome aparecerá no agendamento.</p>
                </div>

                <div class="form-linha">
                    <div class="form-campo">
                        <label class="label-text" for="campo-email-cadastro">E-mail</label>
                        <input class="input" id="campo-email-cadastro" name="email" type="email"
                               value="<?php echo e($valores['email']); ?>" autocomplete="email" required maxlength="160"
                               placeholder="Ex.: maria@exemplo.com" aria-describedby="ajuda-email-cadastro">
                        <p class="campo-ajuda" id="ajuda-email-cadastro">Esse e-mail será o seu login.</p>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-telefone-cadastro">Telefone</label>
                        <input class="input" id="campo-telefone-cadastro" name="telefone" type="tel"
                               value="<?php echo e($valores['telefone']); ?>" autocomplete="tel" required maxlength="30"
                               placeholder="Ex.: (11) 99999-0000" aria-describedby="ajuda-telefone-cadastro">
                        <p class="campo-ajuda" id="ajuda-telefone-cadastro">Telefone com DDD, apenas números ou com máscara.</p>
                    </div>
                </div>

                <div class="form-campo">
                    <label class="label-text" for="campo-alergias-cadastro">Alergias ou restrições</label>
                    <textarea class="input" id="campo-alergias-cadastro" name="alergias_restricoes" rows="2"
                              maxlength="1000" placeholder="Ex.: alergia a tintura com amônia"><?php echo e($valores['alergias_restricoes']); ?></textarea>
                    <p class="campo-ajuda">Essa informação fica visível para a equipe do salão.</p>
                </div>

                <div class="form-campo">
                    <label class="label-text" for="campo-observacoes-cadastro">Observações</label>
                    <textarea class="input" id="campo-observacoes-cadastro" name="observacoes" rows="2"
                              maxlength="1000" placeholder="Ex.: prefiro atendimento pela manhã"><?php echo e($valores['observacoes']); ?></textarea>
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
