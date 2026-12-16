<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';
exigir_login();

$data = normalizar_data(isset($_GET['data']) ? $_GET['data'] : data_referencia());
$data_anterior = deslocar_data($data, -1);
$data_posterior = deslocar_data($data, 1);
$data_link = urlencode($data);
$profissionais = profissionais_ativos();
$agendamentos = agendamentos_do_dia($data);
$hoje = $data === data_referencia();
$usuario = usuario_logado();
$agora = date('H:i');
$minutos_agora = hora_para_minutos($agora);
$mostrar_agora = $hoje
    && $minutos_agora >= HORARIO_ABERTURA_MANHA
    && $minutos_agora < HORARIO_FECHAMENTO_TARDE
    && !($minutos_agora >= HORARIO_FIM_MANHA && $minutos_agora < HORARIO_INICIO_TARDE);
$topo_agora = posicao_na_grade($agora);

$titulo_pagina = 'Agenda — AgendaSalão';
$menu_tipo = 'interno';
$menu_ativo = 'agenda';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1>Agenda do dia</h1>
                <p>
                    Olá, <?php echo e($usuario['nome']); ?> ·
                    <?php echo e(data_exibicao($data)); ?> ·
                    <?php echo (int) count($agendamentos); ?> atendimentos ·
                    <?php echo (int) count($profissionais); ?> profissionais ·
                    <?php echo e(expediente_texto()); ?>
                </p>
            </div>
            <a class="btn btn-primario" href="agendamento_form.php?data=<?php echo e($data_link); ?>">Novo agendamento</a>
        </header>

        <?php if (isset($_GET['agendado']) && $_GET['agendado'] === '1'): ?>
            <div class="mensagem-sucesso" role="status">
                <p>Agendamento registrado para <?php echo e(data_exibicao($data)); ?>.</p>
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

        <?php if (isset($_GET['ok']) && $_GET['ok'] === 'realizado'): ?>
            <div class="mensagem-sucesso" role="status">
                <p>Atendimento marcado como realizado.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['erro']) && $_GET['erro'] === 'status'): ?>
            <div class="mensagem-erro" role="alert">
                <p>Não foi possível alterar o status. O atendimento pode já ter sido alterado.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['aviso']) && $_GET['aviso'] === 'vinculado'): ?>
            <div class="mensagem-aviso" role="note">
                <p>O telefone informado corresponde a um cadastro existente. O atendimento foi vinculado a esse cliente.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['aviso']) && $_GET['aviso'] === 'telefone-multiplo'): ?>
            <div class="mensagem-aviso" role="note">
                <p>Há mais de um cadastro com esse telefone. O atendimento ficou sem vínculo; confira o cadastro do cliente.</p>
            </div>
        <?php endif; ?>

        <div class="agenda-controles no-print">
            <form method="get" action="agenda.php">
                <div class="controle-data">
                    <label class="label-text" for="campo-data">Data</label>
                    <input class="input" id="campo-data" name="data" type="date"
                           value="<?php echo e($data); ?>" data-navegar-agenda>
                    <button class="btn btn-secundario btn-pequeno" type="submit">Ir para a data</button>
                </div>
            </form>
            <div class="controles-linha">
                <a class="btn btn-secundario btn-pequeno" href="agenda.php?data=<?php echo e($data_anterior); ?>">Dia anterior</a>
                <a class="btn btn-secundario btn-pequeno" href="agenda.php?data=<?php echo e(data_referencia()); ?>">Hoje</a>
                <a class="btn btn-secundario btn-pequeno" href="agenda.php?data=<?php echo e($data_posterior); ?>">Próximo dia</a>
                <button class="btn btn-secundario btn-pequeno" type="button" data-imprimir>Exportar PDF</button>
            </div>
        </div>

        <?php if (count($agendamentos) === 0): ?>
            <div class="vazio">
                <h2>Nenhum agendamento neste dia</h2>
                <p>Escolha um horário livre ou avance para os próximos dias para agendar com antecedência.</p>
            </div>
        <?php endif; ?>

        <section class="agenda" aria-label="Agenda de <?php echo e(data_exibicao($data)); ?>">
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
                                <?php if ($mostrar_agora): ?>
                                    <div class="timeline-agora" style="left: <?php echo (int) $topo_agora; ?>px;" aria-hidden="true"></div>
                                <?php endif; ?>
                                <?php foreach ($agendamentos as $agendamento): ?>
                                    <?php if ((int) $agendamento['profissional_id'] !== (int) $profissional['id']) { continue; } ?>
                                    <?php
                                    $inicio_min = hora_para_minutos($agendamento['hora_inicio']);
                                    $left = ($inicio_min - HORARIO_ABERTURA_MANHA) * PONTOS_POR_MINUTO;
                                    $width = (int) $agendamento['duracao_min'] * PONTOS_POR_MINUTO;
                                    $fim = minutos_para_hora($inicio_min + (int) $agendamento['duracao_min']);
                                    ?>
                                    <div class="bloco status-<?php echo e($agendamento['status']); ?><?php echo (int) $agendamento['duracao_min'] <= 30 ? ' bloco-curto' : ''; ?>"
                                         style="left: <?php echo (int) $left; ?>px; width: <?php echo (int) $width; ?>px;">
                                        <a class="bloco-link"
                                           href="agendamento_form.php?id=<?php echo (int) $agendamento['id']; ?>&data=<?php echo e($data_link); ?>"
                                           aria-label="<?php echo e($profissional['nome'] . ', ' . substr($agendamento['hora_inicio'], 0, 5) . ' às ' . $fim . ', ' . $agendamento['cliente_nome'] . ', ' . $agendamento['servico_nome'] . ', ' . $agendamento['status'] . '. Abrir para editar.'); ?>">
                                            <strong><?php echo e(substr($agendamento['hora_inicio'], 0, 5) . ' · ' . $agendamento['cliente_nome']); ?></strong>
                                            <span><?php echo e($agendamento['servico_nome']); ?></span>
                                            <span class="rotulo-status"><?php echo e($agendamento['status']); ?></span>
                                        </a>
                                        <div class="bloco-acoes no-print">
                                            <a class="bloco-acao" href="agendamento_form.php?id=<?php echo (int) $agendamento['id']; ?>&data=<?php echo e($data_link); ?>" title="Editar" aria-label="Editar agendamento de <?php echo e($agendamento['cliente_nome']); ?>">
                                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm2.92 2.33H5v-.92l9.06-9.06.92.92L5.92 19.58zM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                                <span class="sr-only">Editar</span>
                                            </a>
                                            <?php if ($agendamento['status'] === 'agendado'): ?>
                                                <form method="post" action="agendamento_acao.php" class="bloco-acao-form">
                                                    <?php echo csrf_campo(); ?>
                                                    <input type="hidden" name="id" value="<?php echo (int) $agendamento['id']; ?>">
                                                    <input type="hidden" name="acao" value="cancelar">
                                                    <input type="hidden" name="data" value="<?php echo e($data); ?>">
                                                    <button class="bloco-acao bloco-acao-perigo" type="submit" title="Cancelar" aria-label="Cancelar agendamento de <?php echo e($agendamento['cliente_nome']); ?>">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 0 1 6.32 12.9L7.1 5.68A7.96 7.96 0 0 1 12 4zm-8 8c0-1.85.63-3.55 1.68-4.9l11.22 11.22A8 8 0 0 1 4 12z"/></svg>
                                                        <span class="sr-only">Cancelar</span>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Na impressão, uma tabela por profissional cabe na página sem cortar a timeline. -->
        <section class="agenda-impressao" aria-label="Agenda do dia para impressão">
            <h2>Agenda de <?php echo e(data_exibicao($data)); ?></h2>
            <p><?php echo e(expediente_texto()); ?></p>
            <table class="tabela-impressao">
                <thead>
                    <tr>
                        <?php foreach ($profissionais as $profissional): ?>
                            <th scope="col"><?php echo e($profissional['nome']); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php foreach ($profissionais as $profissional): ?>
                            <td>
                                <?php
                                $itens_impressao = array();
                                foreach ($agendamentos as $agendamento) {
                                    if ((int) $agendamento['profissional_id'] === (int) $profissional['id']) {
                                        $itens_impressao[] = $agendamento;
                                    }
                                }
                                ?>
                                <?php if (count($itens_impressao) === 0): ?>
                                    <p>Sem atendimentos.</p>
                                <?php else: ?>
                                    <?php foreach ($itens_impressao as $item): ?>
                                        <div class="item-impressao status-<?php echo e($item['status']); ?>">
                                            <strong><?php echo e(substr($item['hora_inicio'], 0, 5)); ?> · <?php echo e($item['cliente_nome']); ?></strong>
                                            <span><?php echo e($item['servico_nome']); ?> · <?php echo (int) $item['duracao_min']; ?> min</span>
                                            <span><?php echo e(formatar_moeda($item['valor'])); ?></span>
                                            <span class="rotulo-status"><?php echo e($item['status']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </section>

        <p class="campo-ajuda no-print">
            Use “Próximo dia” para avançar para datas futuras. Atendimentos cancelados
            continuam visíveis, mas liberam o horário para novo agendamento.
        </p>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
