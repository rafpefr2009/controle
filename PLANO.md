# PLANO.md — AgendaSalão (MVP)

> Plano de execução do MVP descrito em `PRODUCT.md`.
> Leia também o `AGENTS.md` antes de escrever qualquer código.
>
> **Regra de ouro:** uma tarefa por vez. Só marque `[x]` depois de executar a
> verificação indicada. Se a verificação falhar, corrija antes de avançar.

---

## 1. Estrutura de arquivos proposta

Estrutura pensada para quem está começando: **sem roteador, sem MVC, sem
autoload, sem Composer**. Cada arquivo `.php` na raiz é uma tela ou uma ação
pequena. Os arquivos compartilhados ficam em `includes/`.

```text
controle/
├── index.php                  # só redireciona: logado → agenda.php; senão → login.php
├── login.php                  # tela de login + processamento do POST
├── logout.php                 # encerra a sessão e volta ao login
├── agenda.php                 # F4: agenda do dia em 3 colunas (protegida)
├── agendamento_form.php       # F3: criar/editar agendamento (protegida)
├── agendamento_acao.php       # F3: cancelar / marcar como realizado (POST)
├── servicos.php               # F2: listar e inativar serviços (protegida)
├── servico_form.php           # F2: criar/editar serviço (protegida)
├── historico.php              # F5: lista com filtros + exportação (protegida)
│
├── includes/
│   ├── config.example.php     # modelo de configuração (versionado)
│   ├── config.php             # configuração real (NÃO versionado)
│   ├── db.php                 # conexão PDO (função db())
│   ├── auth.php               # login/logout e exigir_login()
│   ├── funcoes.php            # e(), redirecionar(), formatar_data(), CSRF...
│   ├── header.php             # topo comum: HTML, menu, CSS
│   └── footer.php             # rodapé comum e fechamento do HTML
│
├── assets/
│   ├── css/estilo.css         # estilos da tela + regras de @media print
│   └── js/app.js              # JS mínimo (preencher duração/valor)
│
├── sql/
│   ├── schema.sql             # criação das tabelas (destrutivo, uso local)
│   └── seed.sql               # dados iniciais (profissionais, usuários, serviços)
│
├── .gitignore                 # ignora config.php, logs, etc.
└── README.md                  # como instalar e rodar
```

### Por que essa estrutura é simples

- **Uma tela = um arquivo.** Para achar o código da agenda, abra `agenda.php`.
- **Sem roteamento.** As URLs são os próprios nomes dos arquivos
  (`/controle/agenda.php`). Nada de `.htaccess` ou front controller.
- **`includes/`** guarda apenas o que é repetido (conexão, login, cabeçalho).
- **`assets/`** guarda CSS e JS puros, sem build.
- **`sql/`** permite recriar o banco do zero a qualquer momento.

### O que NÃO criar nesta etapa

- Pasta `src/`, namespaces, classes, autoload, MVC.
- `composer.json`, `package.json`, frameworks ou bibliotecas.
- Sistema de rotas, controllers, migrations, Docker.
- Testes automatizados com PHPUnit (o MVP usa roteiro manual de testes).

---

## 2. Como usar este plano

1. Siga as fases na ordem. As dependências são:
   `Fase 0 → 1 → 2 (F1) → 3 (F2) → 4 (F3) → 5 (F4) → 6 (F5) → 7`.
2. Antes de cada tarefa, leia os critérios de aceitação da funcionalidade no
   `PRODUCT.md`.
3. Execute a verificação escrita na tarefa.
4. Marque o checkbox e faça um commit pequeno (ex.: `feat: login com sessão`).
5. Ao terminar uma fase, rode o roteiro de testes daquela funcionalidade.

---

## 3. Fase 0 — Preparação do ambiente

- [x] **T0.1 — Criar `.gitignore`**
  - Conteúdo mínimo: `includes/config.php`, `.env`, `*.log`, `Thumbs.db`,
    `.DS_Store`.
  - **Verificar:** `git status` não lista `includes/config.php`;
    `git check-ignore -v includes/config.php` mostra a regra aplicada.

- [x] **T0.2 — Criar `README.md` inicial**
  - Explicar requisitos (XAMPP com PHP 8 e MySQL), como clonar, onde colocar a
    pasta e como importar os SQLs.
  - **Verificar:** outra pessoa consegue ler e saber o que instalar.

- [x] **T0.3 — Criar `includes/config.example.php` e `includes/config.php`**
  - `config.example.php` (versionado) com placeholders:
    host `localhost`, banco `agenda_salao`, usuário `root`, senha vazia.
  - `config.php` (ignorado) com os valores locais reais.
  - **Verificar:** `git status` mostra o example, mas não o `config.php`.

- [x] **T0.4 — Criar o banco de dados**
  - No phpMyAdmin ou MySQL: `agenda_salao`, charset `utf8mb4`,
    collation `utf8mb4_unicode_ci`.
  - **Verificar:** `SHOW DATABASES LIKE 'agenda_salao';` retorna 1 linha.

- [x] **T0.5 — Fixar o fuso horário**
  - Definir `date_default_timezone_set('America/Sao_Paulo');` em um único
    lugar (sugestão: `includes/config.php` ou `includes/db.php`).
  - **Verificar:** `php -r "require 'includes/config.php'; echo date('Y-m-d H:i');"`
    mostra a hora local correta.

---

## 4. Fase 1 — Base técnica e banco

- [x] **T1.1 — Escrever `sql/schema.sql`**
  - Tabelas (InnoDB, utf8mb4):
    - `usuarios`: `id`, `nome`, `usuario` (único), `senha_hash`, `ativo`,
      `criado_em`.
    - `profissionais`: `id`, `nome`, `ativo`.
    - `servicos`: `id`, `nome`, `duracao_min`, `valor_padrao`, `ativo`,
      `criado_em`.
    - `agendamentos`: `id`, `cliente`, `telefone`, `profissional_id`,
      `servico_id`, `data` (DATE), `hora_inicio` (TIME), `duracao_min` (INT),
      `valor` (DECIMAL 10,2), `observacoes` (TEXT), `status`
      (`agendado`/`realizado`/`cancelado`), `criado_em`, `atualizado_em`.
  - Chaves estrangeiras para profissional e serviço; índices em
    `(data, profissional_id)` e `(status)`.
  - O arquivo pode começar com `DROP TABLE IF EXISTS` (uso local).
  - **Verificar:** importar em banco vazio sem erro; `SHOW TABLES;` lista as
    4 tabelas; `DESCRIBE agendamentos;` mostra as colunas.

- [x] **T1.2 — Escrever `sql/seed.sql`**
  - 3 profissionais ativos (ex.: Ana, Carla, Juliana).
  - 2 usuárias de recepção com senha **hasheada**. Gerar o hash com:
    `php -r "echo password_hash('senha123', PASSWORD_DEFAULT), PHP_EOL;"`
  - 3 serviços de exemplo (corte feminino 60 min, corte masculino 30 min,
    escova 45 min).
  - **Verificar:** `SELECT COUNT(*) FROM profissionais;` = 3;
    `SELECT COUNT(*) FROM usuarios;` = 2; `SELECT COUNT(*) FROM servicos;` = 3.

- [x] **T1.3 — Importar schema e seed**
  - Importar `schema.sql` e depois `seed.sql` pelo phpMyAdmin (ou linha de
    comando).
  - **Verificar:** as consultas da T1.2 retornam os valores esperados e não há
    erro de chave estrangeira.

- [x] **T1.4 — Criar `includes/db.php`**
  - Função `db(): PDO` que abre a conexão uma única vez (variável estática),
    lendo `config.php`.
  - Configurar `ERRMODE_EXCEPTION`, `FETCH_ASSOC`,
    `ATTR_EMULATE_PREPARES => false`.
  - **Verificar:**
    `php -r "require 'includes/db.php'; var_dump(db()->query('SELECT 1')->fetchColumn());"`
    imprime `string(1) "1"` (ou `int(1) 1`).

- [x] **T1.5 — Criar `includes/funcoes.php` (parte 1)**
  - `e($texto)`: `htmlspecialchars` com `ENT_QUOTES` e UTF-8.
  - `redirecionar($url)`: `header('Location: ...')` + `exit`.
  - `formatar_data($data)`: `Y-m-d` → `d/m/Y`.
  - `formatar_moeda($valor)`: `number_format` com `R$`.
  - **Verificar:** `php -l includes/funcoes.php` sem erros;
    `e('<b>oi</b>')` retorna o texto escapado.

- [x] **T1.6 — Criar `includes/funcoes.php` (parte 2 — CSRF)**
  - `csrf_token()`: gera e guarda o token na sessão.
  - `csrf_campo()`: devolve o `<input type="hidden">`.
  - `validar_csrf()`: compara com `hash_equals` e encerra com erro se inválido.
  - **Verificar:** chamar `csrf_token()` duas vezes no mesmo request devolve o
    mesmo valor; token errado é rejeitado.

- [x] **T1.7 — Criar `includes/header.php` e `includes/footer.php`**
  - Header: `<!DOCTYPE html>`, `<meta charset="utf-8">`, link do CSS, menu com
    Agenda / Serviços / Histórico / Sair (menu com classe `no-print`).
  - Footer: fecha `main`, inclui `app.js`, fecha `body` e `html`.
  - **Verificar:** criar uma página temporária `teste_layout.php` que inclui os
    dois arquivos, abrir no navegador e depois **apagar** a página.

- [x] **T1.8 — Criar `assets/css/estilo.css` (base) e `assets/js/app.js` vazio**
  - Reset simples, layout centralizado, menu, formulários, botões, tabelas e
    classes de status (`status-agendado`, `status-realizado`,
    `status-cancelado`).
  - Criar `assets/js/app.js` vazio (será preenchido na T4.4) para o `<script>`
    do footer não apontar para um arquivo inexistente.
  - **Verificar:** a página temporária da T1.7 fica legível, sem CSS quebrado,
    e o console do navegador não mostra erro 404 para o `app.js`.

---

## 5. Fase 2 — F1: Autenticação

- [x] **T2.1 — Criar `includes/auth.php`**
  - `iniciar_sessao()`: `session_start()` com cookie `httponly`.
  - `usuario_logado()`: retorna o usuário da sessão ou `null`.
  - `exigir_login()`: se não houver usuário, redireciona para `login.php`;
    envia `Cache-Control: no-store` para o botão "voltar" não reabrir a página.
  - `entrar($usuario, $senha)`: busca por `usuario`, usa `password_verify`,
    chama `session_regenerate_id(true)` e grava `usuario_id`/`usuario_nome`.
  - `sair()`: limpa `$_SESSION`, expira o cookie e chama `session_destroy()`.
  - **Verificar:** `php -l includes/auth.php` sem erros.

- [x] **T2.2 — Criar `login.php` (formulário)**
  - Campos `usuario` e `senha`, botão Entrar, token CSRF, link do CSS.
  - **Verificar:** a página abre em `/controle/login.php` sem erro PHP.

- [x] **T2.3 — Processar o login (POST)**
  - Validar campos vazios; chamar `entrar()`; em sucesso redirecionar para
    `agenda.php`; em falha voltar ao formulário com mensagem genérica
    ("Usuário ou senha inválidos").
  - **Verificar:** login correto cria sessão e redireciona; login errado não
    cria sessão.

- [x] **T2.4 — Exibir mensagem de erro**
  - Mostrar a mensagem acima do formulário, escapada com `e()`.
  - **Verificar:** senha errada mostra a mensagem; a senha digitada não
    reaparece no HTML.

- [x] **T2.5 — Criar `logout.php`**
  - Chamar `sair()` e redirecionar para `login.php`.
  - **Verificar:** após sair, acessar `agenda.php` direto volta ao login.

- [x] **T2.6 — Criar `index.php` e as páginas protegidas (placeholders)**
  - `index.php`: se houver sessão, redireciona para `agenda.php`; senão, para
    `login.php`.
  - `agenda.php`: incluir `auth.php`, chamar `exigir_login()`, exibir
    header/footer e o texto "Agenda em construção". A Fase 5 substitui o
    conteúdo.
  - Proteger também `servicos.php`, `servico_form.php`, `agendamento_form.php`,
    `agendamento_acao.php` e `historico.php` (podem ser criados vazios/protegidos
    nesta tarefa).
  - **Verificar:** sem login, qualquer uma dessas URLs redireciona para
    `login.php`; com login, abre a página; abrir `/controle/` sem sessão leva
    ao login.

- [x] **T2.7 — Rodar o roteiro da F1**
  - CA1: acesso direto sem sessão → login.
  - CA2: credenciais corretas → agenda.
  - CA3: credenciais erradas → mensagem e sem sessão.
  - CA4: logout → login; botão "voltar" não mostra a agenda.
  - CA5: conferir no banco que `senha_hash` não é texto puro.
  - **Verificar:** todos os itens acima passam.

---

## 6. Fase 3 — F2: Cadastro de serviços

- [x] **T3.1 — Listar serviços em `servicos.php`**
  - Consulta `SELECT` ordenada por nome; tabela com nome, duração, valor,
    status e ações (Editar / Inativar).
  - **Verificar:** os 3 serviços do seed aparecem.

- [x] **T3.2 — Criar `servico_form.php` (novo serviço)**
  - Formulário com nome, duração (min) e valor padrão; token CSRF; botão
    Salvar e link Cancelar.
  - **Verificar:** a página abre e envia o POST para ela mesma.

- [x] **T3.3 — Validar e gravar serviço**
  - No servidor: nome obrigatório; duração inteira > 0; valor numérico ≥ 0.
  - Em erro, mostrar mensagens e preservar os valores digitados.
  - Em sucesso, `INSERT` com prepared statement e redirecionar para
    `servicos.php`.
  - **Verificar:** serviço válido aparece na lista e no banco; nome vazio,
    duração 0 e valor negativo são rejeitados.

- [x] **T3.4 — Editar serviço**
  - `servico_form.php?id=...` carrega o registro e, no POST, faz `UPDATE`.
  - **Verificar:** alterar nome/duração/valor reflete na lista e no banco;
    ID inexistente mostra mensagem amigável.

- [x] **T3.5 — Inativar serviço**
  - Ação via POST com CSRF em `servicos.php`: `UPDATE servicos SET ativo = 0`.
  - **Verificar:** o serviço some da lista de ativos (ou aparece como inativo),
    continua no banco e não é apagado.

- [x] **T3.6 — Rodar o roteiro da F2**
  - CA1: cadastrar com nome, duração e valor.
  - CA2: listar, editar e inativar.
  - CA3: validações no servidor (nome, duração > 0, valor ≥ 0).
  - CA4: fica para a Fase 4 (preenchimento automático no agendamento).
  - **Verificar:** todos os itens acima passam.

---

## 7. Fase 4 — F3: Agendamentos e conflito de horário

- [x] **T4.1 — Criar `buscar_conflito()` em `includes/funcoes.php`**
  - Assinatura sugerida:
    `buscar_conflito(PDO $pdo, int $profissional_id, string $data, string $inicio, string $fim, ?int $ignorar_id = null): ?array`
  - Regra do `PRODUCT.md`: conflito quando os intervalos se sobrepõem **ou
    encostam**. Portanto a comparação é inclusiva:
    `hora_inicio <= :fim AND ADDTIME(hora_inicio, SEC_TO_TIME(duracao_min * 60)) >= :inicio`.
  - Ignorar `status = 'cancelado'` e, na edição, ignorar o próprio `id`
    (acrescentar `AND id <> :ignorar_id` só quando houver ID).
  - **Verificar:** testar com dados fixos no banco (ver matriz na T4.8).

- [x] **T4.2 — Criar `horarios_livres()` em `includes/funcoes.php`**
  - Expediente fixo: 07:00 às 20:00, almoço de 12:00 às 14:00 (tratado como
    intervalo ocupado), intervalos de 30 min (constantes). Último início pela
    manhã: 11:30, desde que o atendimento caiba antes das 12:00.
  - Gerar candidatos em 07:00–12:00 e 14:00–20:00 e remover os que conflitam
    com agendamentos do profissional na data, considerando a duração escolhida.
  - **Verificar:** com um agendamento 08:00–09:00 e um serviço de 60 min, os
    horários 07:00, 07:30, 08:00 e 08:30 **não** aparecem como livres (encostam
    ou sobrepõem); 09:00 aparece como livre. Nenhum horário entre 12:00 e 13:30
    aparece; o primeiro da tarde é 14:00; 11:30 só aparece para serviço de 30 min.

- [x] **T4.3 — Criar `agendamento_form.php` (novo)**
  - Campos: cliente, telefone, profissional (select de ativos), serviço (select
    de ativos), data, hora de início, duração, valor e observações.
  - Token CSRF e botão Salvar.
  - **Verificar:** o formulário abre com os profissionais e serviços do seed.

- [x] **T4.4 — Preencher duração e valor ao escolher o serviço**
  - No `assets/js/app.js`, ler `data-duracao` e `data-valor` da opção
    selecionada e preencher os campos, que continuam editáveis.
  - **Verificar:** trocar o serviço atualiza os dois campos; editar depois
    mantém o valor digitado.

- [x] **T4.5 — Salvar agendamento com checagem de conflito**
  - Validar cliente, profissional, serviço, data, hora, duração > 0, valor ≥ 0
    e início/fim dentro de 07:00–12:00 ou 14:00–20:00 (sem atravessar o almoço, mesmo dia).
  - Calcular o fim em PHP; abrir transação; chamar `buscar_conflito()`; se
    houver conflito, mostrar mensagem clara **e** a lista de horários livres do
    dia para aquele profissional; senão, `INSERT` e commit.
  - **Verificar:** agendamento válido é gravado; conflito não é gravado e
    mostra os horários livres.

- [x] **T4.6 — Editar agendamento**
  - `agendamento_form.php?id=...` carrega o registro; no POST faz `UPDATE`
    chamando `buscar_conflito(..., $ignorar_id = id)`.
  - **Verificar:** salvar sem mudar o horário funciona (não conflita consigo
    mesmo); mudar para um horário ocupado é bloqueado.

- [x] **T4.7 — Criar `agendamento_acao.php` (cancelar/realizar)**
  - Aceitar somente POST com CSRF e parâmetro `acao` (`cancelar` ou
    `realizar`); atualizar o status e redirecionar para `agenda.php`.
  - **Verificar:** cancelar muda para `cancelado` e não apaga o registro;
    realizar muda para `realizado`.

- [x] **T4.8 — Rodar o roteiro da F3**
  - Preparar: agendamento de Ana em 08:00–09:00.
  - Novo 08:30–09:30 → **conflito**.
  - Novo 09:00–10:00 → **conflito** (encosta).
  - Novo 07:00–08:00 → **conflito** (encosta).
  - Novo 07:00–07:30 → **livre**.
  - Novo 11:30–12:30 ou 12:00–13:00 → **bloqueado** (atravessa o almoço).
  - Editar o próprio 08:00–09:00 sem mudar → **permitido**.
  - Cancelar um agendamento das 14:00 e tentar 14:30 → **livre** (cancelado
    não ocupa).
  - **Verificar:** todos os casos acima, mais CA1, CA5, CA6, CA7, CA8 e CA9.

---

## 8. Fase 5 — F4: Agenda do dia

- [x] **T5.1 — Consultar a agenda em `agenda.php`**
  - Ler `?data=YYYY-MM-DD` (padrão: hoje); buscar profissionais ativos e
    agendamentos da data, ordenados por hora.
  - **Verificar:** com dados no banco, a consulta retorna os registros do dia.

- [x] **T5.2 — Montar as 3 colunas por profissional**
  - Uma coluna por profissional ativo, com o nome no topo.
  - **Verificar:** o seed gera exatamente 3 colunas.

- [x] **T5.3 — Posicionar os blocos por horário e duração**
  - Coluna com altura fixa de 780 px (300 px de manhã + 120 px de almoço +
    360 px de tarde = 1 px por minuto); faixa de almoço destacada entre 300 e
    420 px; bloco com `top` calculado por `posicao_na_grade()` (que desconta o
    almoço) e `height` = duração.
  - **Verificar:** um agendamento 08:00–09:00 começa em `top: 60px` com
    `height: 60px`; um às 14:00 começa em `top: 420px`; nenhum bloco invade a
    faixa de almoço.

- [x] **T5.4 — Diferenciar visualmente os status**
  - Classes `status-agendado`, `status-realizado`, `status-cancelado`, com cor
    ou rótulo textual; cancelado com destaque (ex.: riscado/opaco).
  - **Verificar:** os três status são distinguíveis na tela.

- [x] **T5.5 — Navegar por data**
  - Botões "Dia anterior", "Hoje" e "Próximo dia", além de `<input type="date">`
    que envia por GET.
  - **Verificar:** cada botão muda a data e recarrega a agenda correta.

- [x] **T5.6 — Adicionar atalho "Novo agendamento"**
  - Botão com classe `no-print` apontando para `agendamento_form.php`.
  - **Verificar:** o botão abre o formulário de novo agendamento.

- [x] **T5.7 — Rodar o roteiro da F4**
  - CA1: uma data, 3 colunas.
  - CA2: bloco posicionado por início/duração.
  - CA3: status visualmente distintos.
  - CA4: navegação por data funciona.
  - CA5: cancelados visíveis e diferenciados.
  - CA6: atalho de novo agendamento presente.
  - **Verificar:** todos os itens acima passam.

---

## 9. Fase 6 — F5: Histórico, filtros e PDF

- [x] **T6.1 — Criar filtros em `historico.php`**
  - Campos: cliente (texto), profissional (select), data inicial, data final e
    status (select). Enviar por GET.
  - Montar o `WHERE` dinamicamente **apenas com fragmentos fixos** e valores
    via `bindValue`/`execute`.
  - **Verificar:** cada filtro isolado retorna o subconjunto esperado.

- [x] **T6.2 — Exibir a lista filtrada**
  - Tabela com data, hora, cliente, telefone, profissional, serviço, valor e
    status; mensagem quando não houver resultados.
  - **Verificar:** os dados exibidos batem com o banco; combinação de filtros
    funciona.

- [x] **T6.3 — Usar status `realizado` como histórico**
  - Com o filtro `realizado`, a lista mostra apenas atendimentos concluídos.
  - **Verificar:** agendados e cancelados não aparecem nesse filtro.

- [x] **T6.4 — Criar regras de impressão em `estilo.css`**
  - `@media print`: esconder `.no-print`, remover sombras/cores de fundo
    desnecessárias, ajustar margens e fonte.
  - **Verificar:** na pré-visualização de impressão, menu e botões somem.

- [x] **T6.5 — Adicionar botão "Exportar PDF"**
  - Botão `no-print` que chama `window.print()` em `agenda.php` e
    `historico.php`.
  - **Verificar:** a pré-visualização mostra apenas o conteúdo; a agenda mantém
    as colunas por profissional e os rótulos de status.

- [x] **T6.6 — Rodar o roteiro da F5**
  - CA1: filtros por cliente, profissional, período e status.
  - CA2: `realizado` funciona como histórico.
  - CA3: PDF gerado por `window.print()` contém os dados exibidos.
  - CA4: menus, filtros e botões não aparecem na impressão.
  - CA5: colunas e status preservados no PDF.
  - **Verificar:** todos os itens acima passam.

---

## 10. Fase 7 — Fechamento

- [x] **T7.1 — Revisão de segurança**
  - Todos os POST têm CSRF; todas as saídas usam `e()`; todas as consultas com
    dados de usuário usam prepared statements; nenhuma credencial versionada;
    páginas internas chamam `exigir_login()`.
  - **Verificar:** `git grep -n "config.php"` e `git status` sem segredos;
    testar um POST sem token (deve falhar).

- [x] **T7.2 — Teste completo de ponta a ponta**
  - Recriar o banco do zero (`schema.sql` + `seed.sql`), refazer o roteiro das
    F1 a F5 em sequência e reiniciar o Apache/MySQL para confirmar a
    persistência.
  - **Verificar:** todos os critérios de aceitação do `PRODUCT.md` passam.

- [x] **T7.3 — Atualizar o `README.md`**
  - Instalação, importação do banco, usuário inicial, como rodar e como
    redefinir os dados.
  - **Verificar:** seguir o README em uma pasta limpa funciona.

- [ ] **T7.4 — Commit final e tag**
  - Commit com a mensagem `chore: MVP concluído` e tag `v1.0.0`.
  - **Verificar:** `git log --oneline` e `git tag` mostram o commit e a tag.
  - **Pendente:** a tag `v1.0.0` não foi criada neste ambiente (`git tag` vazio).
    Os commits de entrega existem; falta só decidir e criar a tag.

---

## 10.1 Fase 8 — Acesso do cliente no protótipo visual (mudança de escopo)

> Registrada em `PRODUCT.md` §3.1. Entrega **somente visual**: sem MySQL,
> sessão ou persistência. Os estados de "logado"/"visitante" são simulados
> pela navegação entre páginas e por parâmetros de URL fixos no protótipo.

- [x] **T8.1 — Registrar a mudança de escopo**
  - `PRODUCT.md` §3.1 e esta fase documentam o novo requisito e as restrições.
  - **Verificar:** os dois arquivos mencionam explicitamente a mudança.

- [x] **T8.2 — Login na abertura do site**
  - `index.php`: credenciais de exemplo para recepcionista e para cliente,
    com senha em campo `password` e rótulos associados.
  - **Verificar:** a tela de abertura mostra os dois acessos e navega para a
    agenda correspondente ao enviar o formulário.

- [x] **T8.3 — Cadastro do cliente**
  - `cadastro_cliente.php`: formulário visual com nome, usuário, telefone,
    senha e confirmação; estados de sucesso e de aviso.
  - **Verificar:** campos com rótulo, foco visível e link para entrar.

- [x] **T8.4 — Agenda do cliente**
  - `agenda_cliente.php`: mesma grade das atendentes, sem histórico/exportação,
    blocos alheios como "Ocupado" e painel de horários disponíveis.
  - **Verificar:** 3 colunas, navegação por data, nenhum botão de PDF/histórico.

- [x] **T8.5 — Agendamento manual do cliente e bloqueio sem cadastro**
  - `agendamento_cliente.php`: formulário com cliente fixo, horários livres e
    retorno à agenda; modo visitante em `agenda_cliente.php?visitante=1` oculta
    o botão de agendar e mostra o aviso de cadastro obrigatório.
  - **Verificar:** sem cadastro não há ação de agendamento; com cadastro há.

- [x] **T8.6 — Verificação visual e de sintaxe da fase**
  - `php -l` em todos os `.php`; navegação pelas telas no navegador sem erros;
    menu horizontal mantido em todas as páginas.
  - **Verificar:** todos os itens acima passam.

---

## 10.2 Fase 9 — Datas futuras e catálogo ampliado (mudança de escopo)

> Registrada em `PRODUCT.md` §3.3. Entrega **somente visual**: sem MySQL,
> sessão ou persistência. As datas e os serviços são dados fictícios centrais.

- [x] **T9.1 — Registrar a mudança de escopo**
  - `PRODUCT.md` §3.3 e esta fase documentam os dois novos requisitos.
  - **Verificar:** os dois arquivos mencionam datas futuras e novos serviços.

- [x] **T9.2 — Centralizar datas e serviços do protótipo**
  - Em `includes/agenda_prototipo.php`: data de referência, normalização e
    deslocamento de datas, lista de serviços com duração/valor/ativo e
    auxiliares para serviços ativos e durações.
  - **Verificar:** `php -l` sem erros; datas inválidas voltam à referência;
    o deslocamento de 18/11/2026 em +1 dia retorna 19/11/2026.

- [x] **T9.3 — Navegação dinâmica na agenda das recepcionistas**
  - `agenda.php`: ler `?data=`, calcular anterior/posterior, gerar colunas e
    blocos a partir dos dados da data e mostrar aviso de dia sem atendimentos.
  - **Verificar:** "Próximo dia" avança além de 18/11/2026; dia futuro aparece
    vazio, com 3 colunas e atalho de agendamento já apontando para essa data.

- [x] **T9.4 — Navegação dinâmica na agenda do cliente**
  - `agenda_cliente.php`: mesma navegação, preservando o modo visitante e a
    regra de privacidade ("Ocupado" para atendimentos de outros clientes).
  - **Verificar:** avançar vários dias mantém as 3 colunas, os horários livres
    e o bloqueio de agendamento no modo visitante.

- [x] **T9.5 — Formulários de agendamento com a data escolhida**
  - `agendamento_form.php` e `agendamento_cliente.php`: receber `?data=`,
    usar os serviços ativos do catálogo e devolver à mesma data ao salvar.
  - **Verificar:** escolher 25/11/2026 na agenda mantém a data no formulário
    e no retorno; todos os serviços ativos aparecem no select.

- [x] **T9.6 — Catálogo ampliado na lista e no formulário de serviço**
  - `servicos.php` e `servico_form.php`: gerar linhas a partir do catálogo
    central, com contadores e estados coerentes (ativo/inativo, novo/edição).
  - **Verificar:** a lista mostra os novos serviços com valores realistas;
    o inativo continua visível, mas fora dos selects de agendamento.

- [x] **T9.7 — Artefatos legados atualizados**
  - `prototipo/` e `wireframe/`: refletir o catálogo ampliado onde ele aparece.
  - **Verificar:** nenhuma tela legada mostra apenas os três serviços antigos.

- [x] **T9.8 — Verificação visual e de sintaxe da fase**
  - `php -l` em todos os `.php`, navegação no navegador sem erros, SVGs válidos.
  - **Verificar:** todos os itens acima passam.

---

## 10.3 Fase 10 — Persistência no MySQL (mudança de escopo)

> A pedido do responsável, as telas deixaram de usar dados fictícios e passaram
> a ler e gravar no MySQL. O modelo lógico está em `MODELO.md`; a atualização de
> um banco existente fica em `sql/migracao_v2.sql`.

- [x] **T10.1 — Modelo lógico, schema e seed**
  - `MODELO.md`, `sql/schema.sql` e `sql/seed.sql` com as seis tabelas, FKs,
    índices, CHECKs e dados de demonstração.
  - **Verificar:** instalação limpa cria e popula o banco sem erros.

- [x] **T10.2 — Migração não destrutiva**
  - `sql/migracao_v2.sql` preserva os clientes existentes, normaliza telefones,
    cria e-mail derivado do usuário legado e adiciona as novas tabelas/colunas.
  - **Verificar:** login antigo por `usuario` continua funcionando.

- [x] **T10.3 — Login e cadastro de clientes no banco**
  - `login_cliente.php` aceita e-mail ou usuário legado; `cadastro_cliente.php`
    cria titular com telefone obrigatório e senha com hash.

- [x] **T10.4 — Agenda e agendamentos no banco**
  - `agenda.php`, `agenda_cliente.php`, `agendamento_form.php`,
    `agendamento_cliente.php` e `agendamento_acao.php` usam consultas
    preparadas, transação de conflito e privacidade do cliente.

- [x] **T10.5 — Serviços no banco**
  - `servicos.php` e `servico_form.php` criam, editam e inativam/reativam.

- [x] **T10.6 — Histórico com filtros**
  - `historico.php` filtra por cliente, profissional, período e status e mantém
    o resumo para impressão.

- [x] **T10.7 — Verificação da fase**
  - `php -l` em todos os arquivos, matriz de conflito, login interno e do
    cliente, CRUD de serviço, privacidade e instalação limpa do schema.

---

## 10.4 Fase 11 — Correções finais e documentação (16/12/2026)

> Correções surgidas da revisão final do site, executadas uma por vez, com
> verificação própria e commit pequeno. Nenhuma regra de `PRODUCT.md` foi alterada.

- [x] **T11.1 — Preservar o titular ao editar agendamento de dependente**
  - `agendamento_cliente.php`: titular original (id, nome e telefone) preservado
    na edição; `includes/consultas.php` continua genérico para a recepção.
  - **Verificar:** editar agendamento de um dependente logado como responsável;
    cliente_id/nome/telefone permanecem os do titular e só o horário muda.

- [x] **T11.2 — Evitar sobreposição das ações em blocos curtos**
  - Blocos de até 30 min recebem `bloco-curto`: ações na base, ícones menores e
    texto compacto em `agenda.php`, `agenda_cliente.php` e `estilo.css`.
  - **Verificar:** 4 blocos curtos renderizados em 09/12/2026 com a classe
    aplicada nas duas agendas; `php -l` sem erros.

- [x] **T11.3 — Ajustar a impressão da timeline horizontal**
  - `agenda.php` ganha uma tabela `.agenda-impressao` (uma coluna por
    profissional, com horário, cliente, serviço, valor e rótulo de status);
    `estilo.css` esconde a timeline e mostra a tabela somente na impressão.
  - **Verificar:** HTML gerado com 3 colunas e 7 itens, incluindo os 3 status;
    `php -l` sem erros.

- [x] **T11.4 — Alinhar `posicao_na_grade()` à escala da grade**
  - Constante `PONTOS_POR_MINUTO = 2` em `horarios.php`, usada pela função e
    pelas três agendas; linha “agora” passou a usar a função e some no almoço.
  - **Verificar:** 08:00 = 120 px, 14:00 = 840 px; almoço 600–840 px; HTML das
    duas agendas mantém as mesmas posições; `php -l` sem erros.

- [x] **T11.5 — Documentar o processo de desenvolvimento**
  - `DOCUMENTACAO.md`: etapas de planejamento, referências utilizadas,
    decisões de design, alterações realizadas (com os 4 commits finais),
    divisão de tarefas por camada e evolução do projeto.
  - **Verificar:** documento revisado com fatos do `git log` e dos arquivos
    atuais; `git status` sem alterações pendentes após o commit.

---

## 10.5 Fase 12 — Acabamentos finais (16/12/2026)

> Pedido do responsável após a revisão: data da prévia sempre atual, retorno
> do visitante ao horário escolhido e demais sugestões aplicáveis.

- [x] **T12.1 — Prévia sempre com o dia atual**
  - `data_extenso()` em `horarios.php` (pt-BR, sem depender de locale) e
    `index.php` usando `data_referencia()` no lugar da data fixa.
  - **Verificar:** HTML da abertura mostra “quarta-feira, 16 de dezembro de
    2026”; `php -l` sem erros.

- [x] **T12.2 — Visitante mantém data, profissional e hora ao entrar**
  - `agendamento_cliente.php` redireciona ao login com a escolha; `login_cliente.php`
    leva os parâmetros no formulário e devolve ao mesmo agendamento após entrar.
  - **Verificar:** GET/POST preservaram `data=2026-12-20`, `profissional=1` e
    `hora=15:30`; formulário final com a hora preenchida; `php -l` sem erros.
- [x] **T12.3 — Logout por POST com CSRF**
  - `header.php` troca o link “Sair” por formulário POST com token; `logout.php`
    valida o CSRF; `.sair-form` mantém o botão alinhado no topo.
  - **Verificar:** POST válido encerra a sessão e volta ao login; POST sem token
    retorna 403; `php -l` sem erros.
- [x] **T12.4 — Validação de valor com ponto de milhar**
  - `valor_valido()` em `funcoes.php`, usada por `servico_form.php` e
    `agendamento_form.php` junto com `valor_para_float()`.
  - **Verificar:** `1.234,56`, `1234.56`, `R$ 1.234,56` aceitos e convertidos
    para `1234.56`; texto vazio/não numérico rejeitado; `php -l` sem erros.
- [x] **T12.5 — Limpeza de código morto e limites no cadastro**
  - Removidas `profissionais_do_dia()`, `buscar_cliente_para_login()` e
    `usuario_cliente_em_uso()` de `consultas.php`; CSS morto removido
    (`.previa-*`, `.faixa-almoco`, `.linha-agora`, `.form-profissional`,
    `.horario-somente-leitura`, variáveis `--color-*`); `agenda_prototipo.php`
    marcado como legado.
  - `cadastro_cliente.php`: `maxlength` e validação no servidor para nome
    (120), e-mail (160), telefone (30) e textos (1000).
  - **Verificar:** grep sem chamadas/definições removidas; POSTs com 121 e
    1001 caracteres rejeitados; nenhum cliente de teste gravado; `php -l` OK."
- [x] **T12.6 — Atualizar checkboxes das fases e a documentação**
  - Checkboxes das fases 0–7 (F1–F5) e do “Critério de pronto” marcados;
    T7.4 permanece desmarcado porque a tag `v1.0.0` não foi criada.
  - `DOCUMENTACAO.md`: Fase 12 adicionada com os 5 commits de acabamento e o
    estado atual do projeto.
  - **Verificar:** `grep` sem checkboxes pendentes exceto T7.4; documentação
    revisada com fatos do `git log`.

---

## 10.6 Fase 13 — Portfólio digital individual (16/12/2026)

> Nova entrega registrada em `PRODUCT.md` §6. Projeto separado, estático, na
> pasta `portfolio/`; o MVP F1–F5 permanece intocado.

- [x] **T13.1 — Registrar a mudança de escopo**
  - `PRODUCT.md` §6 define autor, objetivo, seções, restrições e relação com o
    AgendaSalão; esta fase é adicionada ao `PLANO.md`.
  - **Verificar:** leitura do §6 sem alteração nas regras F1–F5.

- [x] **T13.2 — Criar a página estática do portfólio**
  - `portfolio/index.html`, `css/estilo.css`, `js/app.js`, `assets/agenda-preview.svg`
    e `assets/favicon.svg`. Seções: início, sobre, habilidades, projeto
    (AgendaSalão como case study), formação e contato; menu responsivo.
  - **Verificar:** todas as seis seções e os cinco arquivos responderam 200 em
    `http://localhost/controle/portfolio/`; sem CDN/dependências; `node --check`
    sem erros no JS.

- [x] **T13.3 — Preparar o kit para o protótipo no Figma**
  - `portfolio/figma-kit/telas/01-inicio.svg` a `06-contato.svg`, capturas em
    `capturas/` e `README.md` com importação, fluxo de cliques, tokens e
    componentes. As telas são vetoriais e editáveis após importar no Figma.
  - **Verificar:** seis SVGs analisados como XML válido; duas PNG geradas
    (1440x5600 e 1440x3000); roteiro com 12 interações e fluxo principal
    Início → Projetos → Formação → Contato → Início.

- [x] **T13.4 — Documentar e verificar a entrega**
  - `portfolio/README.md` (edição e GitHub Pages), link no `README.md` raiz e
    Fase 13 registrada no `DOCUMENTACAO.md` com os commits da entrega.
  - **Verificar:** nove arquivos do portfólio responderam 200; `node --check`
    sem erros; seis SVGs com XML válido; `php -l` sem erros em todo o projeto;
    grep sem CDN/dependências/debug; `git status` limpo após o commit.

---

## 11. Critério de pronto (resumo)

- [x] F1 a F5 com todos os critérios de aceitação verificados.
- [x] Dados persistem no MySQL após reiniciar o servidor.
- [x] Nenhuma página interna acessível sem login.
- [x] Conflito de horário bloqueado por profissional, incluindo intervalos que
      encostam; cancelados não ocupam horário.
- [x] Agenda em 3 colunas com blocos posicionados por horário/duração.
- [x] Filtros e exportação em PDF funcionando.
- [x] Sem erros/warnings PHP nas telas; sem credenciais no Git.
- [x] README permite outra pessoa instalar e testar.
