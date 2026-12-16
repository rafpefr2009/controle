<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/horarios.php';

iniciar_sessao();

// Usuário autenticado volta direto para a home do sistema.
if (usuario_logado() !== null) {
    redirecionar('agenda.php');
}

// Cliente autenticado volta direto para a agenda do cliente.
if (cliente_logado() !== null) {
    redirecionar('agenda_cliente.php');
}

$titulo_pagina = 'AgendaSalão - agenda de atendimentos do salão';
$menu_tipo = 'publico';
$menu_ativo = 'inicio';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo">
    <!-- Página de abertura do site. -->
    <section class="hero">
        <div class="container hero-grade">
            <div class="hero-texto">
                <p class="hero-etiqueta">Feito para salões de beleza</p>
                <h1>Sua agenda de atendimentos, <span>sem confusão.</span></h1>
                <p>
                    Substitua o controle por WhatsApp por uma agenda visual: veja a
                    disponibilidade de cada profissional, evite horários sobrepostos
                    e exporte o dia em PDF.
                </p>
                <div class="hero-acoes">
                    <a class="btn btn-primario" href="#acesso">Abrir minha agenda</a>
                    <a class="btn btn-secundario" href="#recursos">Ver recursos</a>
                </div>
                <ul class="hero-metricas">
                    <li><strong>3</strong> profissionais</li>
                    <li><strong>07:00–20:00</strong> de expediente · almoço 12:00–14:00</li>
                    <li><strong>PDF</strong> para imprimir</li>
                </ul>
            </div>

            <div class="previa" aria-label="Prévia da agenda do dia">
                <div class="previa-cabecalho">
                    <h2>Agenda do dia</h2>
                    <p><?php echo e(data_extenso(data_referencia())); ?> · 6 atendimentos · 3 profissionais</p>
                </div>
                <div class="agenda-timeline">
                    <div class="timeline-cabecalho">
                        <div class="timeline-canto">Profissional</div>
                        <div class="timeline-horas" aria-hidden="true">
                            <div class="timeline-hora">07:00</div>
                            <div class="timeline-hora">08:00</div>
                            <div class="timeline-hora">09:00</div>
                            <div class="timeline-hora">10:00</div>
                            <div class="timeline-hora">11:00</div>
                            <div class="timeline-hora timeline-hora-almoco">12:00 - 14:00 Almoço</div>
                            <div class="timeline-hora">14:00</div>
                            <div class="timeline-hora">15:00</div>
                            <div class="timeline-hora">16:00</div>
                            <div class="timeline-hora">17:00</div>
                            <div class="timeline-hora">18:00</div>
                            <div class="timeline-hora">19:00</div>
                        </div>
                    </div>
                    <div class="timeline-corpo">
                        <div class="timeline-linha">
                            <div class="timeline-profissional">Ana</div>
                            <div class="timeline-faixa">
                                <div class="timeline-almoco" style="left: 600px; width: 240px;" aria-hidden="true"></div>
                                <a class="bloco status-agendado" href="#acesso" style="left: 60px; width: 120px; top: 8px; bottom: 8px; right: auto;" aria-label="Ana, 07:30, Maria Silva, corte feminino, agendado">
                                    <strong>07:30 · Maria Silva</strong>
                                    <span>Corte feminino</span>
                                    <span class="rotulo-status">agendado</span>
                                </a>
                                <a class="bloco status-realizado" href="#acesso" style="left: 540px; width: 60px; top: 8px; bottom: 8px; right: auto;" aria-label="Ana, 11:30, Rosa Lima, corte masculino, realizado">
                                    <strong>11:30 · Rosa Lima</strong>
                                    <span>Corte masculino</span>
                                    <span class="rotulo-status">realizado</span>
                                </a>
                            </div>
                        </div>
                        <div class="timeline-linha">
                            <div class="timeline-profissional">Carla</div>
                            <div class="timeline-faixa">
                                <div class="timeline-almoco" style="left: 600px; width: 240px;" aria-hidden="true"></div>
                                <a class="bloco status-agendado" href="#acesso" style="left: 120px; width: 60px; top: 8px; bottom: 8px; right: auto;" aria-label="Carla, 08:00, João Prado, corte masculino, agendado">
                                    <strong>08:00 · João Prado</strong>
                                    <span>Corte masculino</span>
                                    <span class="rotulo-status">agendado</span>
                                </a>
                                <a class="bloco status-cancelado" href="#acesso" style="left: 840px; width: 120px; top: 8px; bottom: 8px; right: auto;" aria-label="Carla, 14:00, Beatriz, corte feminino, cancelado">
                                    <strong>14:00 · Beatriz</strong>
                                    <span>Corte feminino</span>
                                    <span class="rotulo-status">cancelado</span>
                                </a>
                            </div>
                        </div>
                        <div class="timeline-linha">
                            <div class="timeline-profissional">Juliana</div>
                            <div class="timeline-faixa">
                                <div class="timeline-almoco" style="left: 600px; width: 240px;" aria-hidden="true"></div>
                                <a class="bloco status-agendado" href="#acesso" style="left: 360px; width: 120px; top: 8px; bottom: 8px; right: auto;" aria-label="Juliana, 10:00, Paulo Rocha, corte feminino, agendado">
                                    <strong>10:00 · Paulo Rocha</strong>
                                    <span>Corte feminino</span>
                                    <span class="rotulo-status">agendado</span>
                                </a>
                                <a class="bloco status-realizado" href="#acesso" style="left: 1080px; width: 60px; top: 8px; bottom: 8px; right: auto;" aria-label="Juliana, 16:00, Maria Silva, corte masculino, realizado">
                                    <strong>16:00 · Maria Silva</strong>
                                    <span>Corte masculino</span>
                                    <span class="rotulo-status">realizado</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="secao" id="recursos">
        <div class="container">
            <h2>Tudo que a recepcionista precisa</h2>
            <p>Uma tela por decisão, pensada para quem atende o dia inteiro.</p>
            <div class="cartoes">
                <article class="card cartao-recurso">
                    <div class="card-body">
                        <h3>Agenda visual</h3>
                        <p>Ana, Carla e Juliana lado a lado, com cada atendimento posicionado no horário certo — das 07:00 às 20:00, com almoço de 12:00 às 14:00.</p>
                    </div>
                </article>
                <article class="card cartao-recurso">
                    <div class="card-body">
                        <h3>Sem conflito de horário</h3>
                        <p>Se um novo atendimento sobrepor ou encostar em outro do mesmo profissional, o sistema avisa e mostra os horários livres.</p>
                    </div>
                </article>
                <article class="card cartao-recurso">
                    <div class="card-body">
                        <h3>Histórico e PDF</h3>
                        <p>Filtre por cliente, profissional, período ou status e exporte exatamente o que está na tela em PDF.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="secao secao-suave" id="como-funciona">
        <div class="container">
            <h2>Como funciona no dia a dia</h2>
            <p>Do pedido recebido pelo WhatsApp ao atendimento registrado.</p>
            <div class="cartoes">
                <article class="card cartao-recurso">
                    <div class="card-body">
                        <span class="etapa" aria-hidden="true">1</span>
                        <h3>O cliente pede o horário</h3>
                        <p>A recepcionista recebe a mensagem e confere a agenda antes de responder.</p>
                    </div>
                </article>
                <article class="card cartao-recurso">
                    <div class="card-body">
                        <span class="etapa" aria-hidden="true">2</span>
                        <h3>Escolhe serviço e profissional</h3>
                        <p>A duração e o valor vêm do serviço cadastrado e podem ser ajustados.</p>
                    </div>
                </article>
                <article class="card cartao-recurso">
                    <div class="card-body">
                        <span class="etapa" aria-hidden="true">3</span>
                        <h3>Confirma e acompanha</h3>
                        <p>O bloco aparece na coluna do profissional, com status agendado, realizado ou cancelado.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="secao" id="acesso">
        <div class="container">
            <div class="acesso-cabecalho">
                <h2>Entre para abrir a agenda ou agendar</h2>
                <p>
                    A equipe do salão entra com e-mail e senha. Clientes podem consultar
                    os horários disponíveis sem cadastro ou criar um cadastro para agendar.
                </p>
            </div>

            <div class="acesso-perfis">
                <section class="card acesso-cartao" aria-labelledby="titulo-acesso-recepcao">
                    <div class="card-body">
                        <h3 id="titulo-acesso-recepcao">Sou recepcionista</h3>
                        <p class="acesso-perfil-descricao">Acesso à agenda completa, serviços e histórico.</p>

                        <!-- O acesso da recepção é validado no servidor por login.php. -->
                        <form id="form-login-recepcao" name="form-login-recepcao" method="post" action="login.php" data-validar>
                            <input type="hidden" name="perfil" value="recepcionista">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <div class="form-campo">
                                <label class="label-text" for="campo-email-recepcao">E-mail</label>
                                <input class="input" id="campo-email-recepcao" name="email" type="email"
                                       value="admin@controle.com.br" autocomplete="username" required
                                       placeholder="nome@exemplo.com" aria-describedby="ajuda-email-recepcao">
                                <p class="campo-ajuda" id="ajuda-email-recepcao">E-mail de demonstração: admin@controle.com.br</p>
                            </div>
                            <div class="form-campo">
                                <label class="label-text" for="campo-senha-recepcao">Senha</label>
                                <input class="input" id="campo-senha-recepcao" name="senha" type="password"
                                       autocomplete="current-password" required minlength="6"
                                       data-mensagem-curta="A senha deve ter ao menos 6 caracteres."
                                       placeholder="••••••••" aria-describedby="ajuda-senha-recepcao">
                                <p class="campo-ajuda" id="ajuda-senha-recepcao">Senha de demonstração: Contr013</p>
                            </div>
                            <div class="form-rodape">
                                <button class="btn btn-primario acesso-botao" type="submit">Entrar na agenda</button>
                            </div>
                        </form>
                        <p class="acesso-atalho">Acesso restrito à equipe do salão.</p>
                    </div>
                </section>

                <section class="card acesso-cartao" aria-labelledby="titulo-acesso-cliente">
                    <div class="card-body">
                        <h3 id="titulo-acesso-cliente">Sou cliente</h3>
                        <p class="acesso-perfil-descricao">Veja seus agendamentos e marque novos horários.</p>

                        <form id="form-login-cliente" name="form-login-cliente" method="post" action="login_cliente.php" data-validar>
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <div class="form-campo">
                                <label class="label-text" for="campo-identificador-cliente">E-mail ou usuário</label>
                                <input class="input" id="campo-identificador-cliente" name="identificador" type="text"
                                       autocomplete="username" required
                                       placeholder="Ex.: maria@exemplo.com" aria-describedby="ajuda-identificador-cliente">
                                <p class="campo-ajuda" id="ajuda-identificador-cliente">Use o e-mail informado no cadastro.</p>
                            </div>
                            <div class="form-campo">
                                <label class="label-text" for="campo-senha-cliente">Senha</label>
                                <input class="input" id="campo-senha-cliente" name="senha" type="password"
                                       autocomplete="current-password" required minlength="8"
                                       data-mensagem-curta="A senha deve ter ao menos 8 caracteres."
                                       placeholder="••••••••" aria-describedby="ajuda-senha-cliente">
                                <p class="campo-ajuda" id="ajuda-senha-cliente">Digite a senha escolhida no cadastro.</p>
                            </div>
                            <div class="form-rodape">
                                <button class="btn btn-primario acesso-botao" type="submit">Entrar</button>
                            </div>
                        </form>
                        <div class="acesso-cliente-acoes">
                            <a class="btn btn-secundario btn-pequeno" href="cadastro_cliente.php">Criar cadastro</a>
                            <a class="btn btn-secundario btn-pequeno" href="agenda_cliente.php?visitante=1">Ver agenda sem cadastro</a>
                        </div>
                        <p class="acesso-atalho">A agenda do cliente é pública para consulta.</p>
                    </div>
                </section>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
