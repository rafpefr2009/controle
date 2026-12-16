<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

$data = normalizar_data(isset($_GET['data']) ? $_GET['data'] : data_referencia());
$data_anterior = deslocar_data($data, -1);
$data_posterior = deslocar_data($data, 1);
$data_link = urlencode($data);

// Modo visitante: consulta de horários sem cadastro (sem botão de agendar).
$visitante = isset($_GET['visitante']) && $_GET['visitante'] === '1';
$modo_visitante = $visitante;

// A agenda do cliente só é pública no modo visitante; fora dele exige login do cliente.
if (!$visitante) {
    exigir_login_cliente();
}

$cliente = $visitante ? null : cliente_logado();
$sufixo = $visitante ? '&visitante=1' : '';

$profissionais = profissionais_ativos();
$agendamentos = agendamentos_do_dia($data);

$ids_visiveis = array();
if (!$visitante) {
    foreach (clientes_visiveis_ids($cliente['id']) as $id_visivel) {
        $ids_visiveis[$id_visivel] = true;
    }
}

$titulo_pagina = 'Minha agenda — AgendaSalão';
$menu_tipo = 'cliente';
$menu_ativo = 'agenda';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1><?php echo $visitante ? 'Horários disponíveis' : 'Minha agenda'; ?></h1>
                <p><?php echo e(data_exibicao($data)); ?> · <?php echo e(expediente_texto()); ?></p>
            </div>
            <?php if ($visitante): ?>
                <a class="btn btn-primario" href="cadastro_cliente.php">Criar cadastro para agendar</a>
            <?php else: ?>
                <a class="btn btn-primario" href="agendamento_cliente.php?data=<?php echo e($data_link); ?>">Novo agendamento</a>
            <?php endif; ?>
        </header>

        <?php if ($visitante): ?>
            <div class="mensagem-aviso" role="alert">
                <p>
                    Você está consultando horários <strong>sem cadastro</strong>.
                    Agendar só é permitido para clientes cadastrados e identificados.
                    <a href="login_cliente.php">Entrar</a> ou
                    <a href="cadastro_cliente.php">criar cadastro</a>.
                </p>
            </div>
        <?php else: ?>
            <?php if (isset($_GET['agendado']) && $_GET['agendado'] === '1'): ?>
                <div class="mensagem-sucesso" role="status">
                    <p>Agendamento registrado com sucesso. Seu atendimento aparece na agenda.</p>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['atualizado']) && $_GET['atualizado'] === '1'): ?>
                <div class="mensagem-sucesso" role="status">
                    <p>Agendamento atualizado com sucesso.</p>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['ok']) && $_GET['ok'] === 'cancelado'): ?>
                <div class="mensagem-sucesso" role="status">
                    <p>Agendamento cancelado. O horário foi liberado.</p>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['erro']) && $_GET['erro'] === 'status'): ?>
                <div class="mensagem-erro" role="alert">
                    <p>Não foi possível alterar o agendamento. Tente novamente.</p>
                </div>
            <?php endif; ?>
            <div class="mensagem-sucesso" role="status">
                <p>Você está agendando como <strong><?php echo e($cliente['nome']); ?></strong><?php if ($cliente['telefone'] !== ''): ?> · <?php echo e(formatar_telefone($cliente['telefone'])); ?><?php endif; ?>.</p>
            </div>
        <?php endif; ?>

        <div class="agenda-controles no-print">
            <form method="get" action="agenda_cliente.php">
                <?php if ($visitante): ?>
                    <input type="hidden" name="visitante" value="1">
                <?php endif; ?>
                <div class="controle-data">
                    <label class="label-text" for="campo-data-cliente">Data</label>
                    <input class="input" id="campo-data-cliente" name="data" type="date"
                           value="<?php echo e($data); ?>" data-navegar-agenda>
                    <button class="btn btn-secundario btn-pequeno" type="submit">Ir para a data</button>
                </div>
            </form>
            <div class="controles-linha">
                <a class="btn btn-secundario btn-pequeno" href="agenda_cliente.php?data=<?php echo e($data_anterior); ?><?php echo e($sufixo); ?>">Dia anterior</a>
                <a class="btn btn-secundario btn-pequeno" href="agenda_cliente.php?data=<?php echo e(data_referencia()); ?><?php echo e($sufixo); ?>">Hoje</a>
                <a class="btn btn-secundario btn-pequeno" href="agenda_cliente.php?data=<?php echo e($data_posterior); ?><?php echo e($sufixo); ?>">Próximo dia</a>
            </div>
        </div>

        <?php if (count($agendamentos) === 0): ?>
            <div class="mensagem-aviso" role="note">
                <p>Nenhum agendamento nesta data. Avance pelos próximos dias ou escolha um horário livre abaixo para agendar.</p>
            </div>
        <?php endif; ?>

        <section class="card cliente-horarios" aria-labelledby="titulo-horarios-cliente">
            <div class="card-body">
                <h2 id="titulo-horarios-cliente">Horários disponíveis</h2>
                <p>
                    A lista abaixo considera serviços de 60 min: o último início da manhã
                    é 10:00, pois o atendimento precisa terminar até as 12:00. Para serviços
                    de 30 min, o último início é 11:30. A tarde começa às 14:00 e intervalos
                    que encostam também ficam ocupados.
                </p>
                <div class="horarios-profissionais">
                    <?php foreach ($profissionais as $profissional): ?>
                        <?php $livres = horarios_livres($agendamentos, $profissional['id'], 60); ?>
                        <div class="horarios-profissional">
                            <h3><?php echo e($profissional['nome']); ?></h3>
                            <ul class="lista-horarios">
                                <?php foreach ($livres as $hora): ?>
                                    <li>
                                        <a class="horario-livre"
                                           href="agendamento_cliente.php?data=<?php echo e($data_link); ?>&profissional=<?php echo (int) $profissional['id']; ?>&hora=<?php echo e($hora); ?>"
                                           aria-label="Agendar com <?php echo e($profissional['nome']); ?> às <?php echo e($hora); ?>">
                                            <?php echo e($hora); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

                <section class="agenda cliente-agenda" aria-label="Agenda do cliente">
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
                    <?php foreach ($profissionais as $profissional): ?>
                        <div class="timeline-linha">
                            <div class="timeline-profissional"><?php echo e($profissional['nome']); ?></div>
                            <div class="timeline-faixa">
                                <div class="timeline-almoco" style="left: <?php echo (int) ((HORARIO_FIM_MANHA - HORARIO_ABERTURA_MANHA) * PONTOS_POR_MINUTO); ?>px; width: <?php echo (int) ((HORARIO_INICIO_TARDE - HORARIO_FIM_MANHA) * PONTOS_POR_MINUTO); ?>px;" aria-hidden="true"></div>
                                <?php foreach ($agendamentos as $agendamento): ?>
                                    <?php if ((int) $agendamento['profissional_id'] !== (int) $profissional['id']) { continue; } ?>
                                    <?php if ($agendamento['status'] === 'cancelado') { continue; } ?>
                                    <?php
                                    $inicio_min = hora_para_minutos($agendamento['hora_inicio']);
                                    $left = ($inicio_min - HORARIO_ABERTURA_MANHA) * PONTOS_POR_MINUTO;
                                    $width = (int) $agendamento['duracao_min'] * PONTOS_POR_MINUTO;
                                    $fim = minutos_para_hora($inicio_min + (int) $agendamento['duracao_min']);
                                    $proprio = !$visitante
                                        && $agendamento['cliente_id'] !== null
                                        && isset($ids_visiveis[(int) $agendamento['cliente_id']]);
                                    ?>
                                    <?php if ($proprio): ?>
                                        <div class="bloco status-<?php echo e($agendamento['status']); ?><?php echo (int) $agendamento['duracao_min'] <= 30 ? ' bloco-curto' : ''; ?>"
                                             style="left: <?php echo (int) $left; ?>px; width: <?php echo (int) $width; ?>px;">
                                            <a class="bloco-link"
                                               href="agendamento_cliente.php?id=<?php echo (int) $agendamento['id']; ?>&data=<?php echo e($data_link); ?>"
                                               aria-label="Seu atendimento: <?php echo e(substr($agendamento['hora_inicio'], 0, 5)); ?> às <?php echo e($fim); ?>, <?php echo e($agendamento['servico_nome']); ?>, <?php echo e($agendamento['status']); ?>. Abrir para editar.">
                                                <strong><?php echo e(substr($agendamento['hora_inicio'], 0, 5) . ' · ' . $agendamento['cliente_nome']); ?></strong>
                                                <span><?php echo e($agendamento['servico_nome']); ?></span>
                                                <span class="rotulo-status">seu agendamento · <?php echo e($agendamento['status']); ?></span>
                                            </a>
                                            <?php if ($agendamento['status'] === 'agendado'): ?>
                                                <div class="bloco-acoes no-print">
                                                    <a class="bloco-acao" href="agendamento_cliente.php?id=<?php echo (int) $agendamento['id']; ?>&data=<?php echo e($data_link); ?>" title="Editar" aria-label="Editar meu agendamento">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm2.92 2.33H5v-.92l9.06-9.06.92.92L5.92 19.58zM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                                        <span class="sr-only">Editar</span>
                                                    </a>
                                                    <form method="post" action="agendamento_cliente_acao.php" class="bloco-acao-form">
                                                        <?php echo csrf_campo(); ?>
                                                        <input type="hidden" name="id" value="<?php echo (int) $agendamento['id']; ?>">
                                                        <input type="hidden" name="acao" value="cancelar">
                                                        <input type="hidden" name="data" value="<?php echo e($data); ?>">
                                                        <button class="bloco-acao bloco-acao-perigo" type="submit" title="Cancelar" aria-label="Cancelar meu agendamento">
                                                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 0 1 6.32 12.9L7.1 5.68A7.96 7.96 0 0 1 12 4zm-8 8c0-1.85.63-3.55 1.68-4.9l11.22 11.22A8 8 0 0 1 4 12z"/></svg>
                                                            <span class="sr-only">Cancelar</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="bloco bloco-ocupado<?php echo (int) $agendamento['duracao_min'] <= 30 ? ' bloco-curto' : ''; ?>"
                                             style="left: <?php echo (int) $left; ?>px; width: <?php echo (int) $width; ?>px;"
                                             aria-label="Horário ocupado das <?php echo e(substr($agendamento['hora_inicio'], 0, 5)); ?> às <?php echo e($fim); ?>">
                                            <strong>Ocupado</strong>
                                            <span><?php echo e(substr($agendamento['hora_inicio'], 0, 5) . '-' . $fim); ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <p class="campo-ajuda cliente-legenda">
            Atendimentos cancelados liberam o horário e não aparecem como ocupados.
            Os horários de datas futuras ficam disponíveis para agendamento.
        </p>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
