# DOCUMENTACAO.md — Processo de desenvolvimento do AgendaSalão

> Registro do **como** o projeto foi construído e das decisões tomadas até
> 16/12/2026. O escopo está em `PRODUCT.md`, a ordem de execução em `PLANO.md`
> e as regras técnicas em `AGENTS.md`. Este arquivo complementa o `README.md`:
> ali está o "como instalar e usar"; aqui está o "como e por que chegamos até aqui".

---

## 1. Etapas de planejamento

O projeto foi conduzido em camadas, sempre com documentação antes de código:

1. **Definição do produto** — `PRODUCT.md` descreve o problema (controle por
   WhatsApp), as 5 funcionalidades essenciais (F1–F5), os critérios de
   aceitação e as funcionalidades futuras.
2. **Navegação e telas** — `NAVEGACAO.md` mapeia arquivos, fluxos, campos,
   botões e estados (vazio, sucesso, erro). Os mockups ficaram em `prototipo/`
   e os wireframes SVG em `wireframe/` — artefatos de apoio, não do sistema.
3. **Design visual** — `DESIGN.md` fixou paleta, tipografia, hierarquia,
   classes em português, responsividade e regras de impressão.
4. **Plano de execução** — `PLANO.md` dividiu o trabalho nas fases 0 a 10,
   com uma tarefa por vez e verificação escrita para cada uma. Ao final de
   cada tarefa: rodar a verificação, marcar o checkbox e committing pequeno.
5. **Regras técnicas** — `AGENTS.md` centralizou convenções de PHP, banco,
   segurança, conflito de horário e procedimento de testes. Em caso de
   conflito, `PRODUCT.md` manda no escopo e `AGENTS.md` nas decisões técnicas.
6. **Mudanças de escopo registradas** — em vez de alterar silenciosamente o
   texto original, cada nova exigência foi registrada como uma seção nova em
   `PRODUCT.md` (§3.1 acesso do cliente, §3.2 novo expediente, §3.3 datas
   futuras e catálogo ampliado) e como uma fase nova no `PLANO.md`.
7. **Revisão final** — Fase 11 do `PLANO.md`: correções surgidas da auditoria
   final, uma por vez, cada uma com verificação própria e commit separado.
8. **Acabamentos** — Fase 12 do `PLANO.md`: pedido explícito do responsável
   (data sempre atual, retorno ao horário escolhido e demais sugestões), também
   executado um item por vez, com teste e commit separados.
9. **Portfólio digital** — Fase 13 do `PLANO.md`: nova entrega registrada em
   `PRODUCT.md` §6 antes de qualquer arquivo ser criado. Site estático em
   `portfolio/`, separado do MVP, e kit para importar no Figma na ausência de
   um arquivo `.fig`.

### Rotina adotada por tarefa

```text
ler PRODUCT/PLANO/AGENTS → implementar só o necessário → verificar
→ rodar php -l → conferir git status/diff → marcar checkbox → commit small
```

---

## 2. Referências utilizadas

| Referência | Papel |
|---|---|
| `PRODUCT.md` | Escopo, critérios de aceitação e mudanças de requisito. |
| `PLANO.md` | Sequência de fases, tarefas, verificações e checkboxes. |
| `AGENTS.md` | Convenções de código, segurança e fluxo de trabalho do agente. |
| `NAVEGACAO.md` | Mapa de telas e fluxo principal da recepcionista. |
| `DESIGN.md` | Paleta, tipografia, componentes e princípios visuais. |
| `MODELO.md` | Modelo relacional, tabelas, chaves e premissas P1–P5. |
| `README.md` | Instalação local, banco `controle` e credenciais de demonstração. |
| `portfolio/README.md` | Edição, verificação e publicação do portfólio no GitHub Pages. |
| `portfolio/figma-kit/README.md` | Importação dos SVGs, rotas de clique e tokens do protótipo. |
| `sql/schema.sql`, `sql/seed.sql`, `sql/migracao_v2.sql` | Estrutura, dados iniciais e migração não destrutiva. |
| Manual do PHP | `password_hash`/`password_verify`, PDO com prepared statements e transações, `htmlspecialchars`, `hash_equals`, sessões. |
| MDN Web Docs | Flexbox/Grid, `position: sticky`, `box-sizing`, `@media print`. |
| Histórico do Git | `git log`/`git diff` para reconstruir a evolução e revisar cada entrega. |
| Servidor local (XAMPP) | Validação em `http://localhost/controle/` com login real e consultas ao MySQL. |

> Observação: as fases 0–1 do `PLANO.md` citam o banco `agenda_salao` (texto
> histórico). O ambiente atual usa `controle`, conforme `README.md`,
> `includes/config.example.php` e `sql/schema.sql`.

---

## 3. Decisões de design

### Arquitetura

- **PHP 8 puro, sem framework, Composer ou dependências.** Cada arquivo na
  raiz é uma tela ou uma ação pequena; `includes/` guarda o código compartilhado.
- **Sem roteador nem MVC:** as URLs são os próprios arquivos `.php`.
- **PRG (Post/Redirect/Get):** todo POST válido grava e redireciona, evitando
  reenvio ao atualizar a página.
- **Camadas por responsabilidade:** `auth.php` (sessão), `consultas.php`
  (acesso a dados), `horarios.php` (regras de expediente), `funcoes.php`
  (escape, CSRF, formatação), `header.php`/`footer.php` (HTML comum).

### Dados e regras de negócio

- Tabelas e colunas em `snake_case`, português, InnoDB e `utf8mb4`.
- Valores monetários em `DECIMAL(10,2)`; datas em `DATE` e horas em `TIME`.
- **Inativação lógica:** serviços e profissionais recebem `ativo = 0`;
  agendamentos nunca são apagados — cancelamento muda o `status`.
- **Conflito por profissional:** intervalos que se sobrepõem **ou encostam**
  bloqueiam a gravação. A comparação é inclusiva e a checagem acontece na
  **mesma transação** do INSERT/UPDATE para evitar corrida entre recepcionistas.
- Cancelados não ocupam horário; na edição, o próprio registro é ignorado.
- Expediente 07:00–20:00 com almoço 12:00–14:00; nenhum atendimento atravessa
  o almoço; último início da manhã às 11:30 para serviço de 30 min.
- O responsável pode ver e editar agendamentos dos dependentes, mas o
  **titular original** (id, nome, telefone) é preservado na edição.

### Interface

- Calendário em **timeline horizontal**: profissionais fixos à esquerda
  (`position: sticky`), horários no topo e rolagem lateral; a barra expanded
  para baixo mostra sempre os 3 profissionais (Ana, Carla e Juliana).
- Escala única de **2 px por minuto** (`PONTOS_POR_MINUTO`) usada pela função
  `posicao_na_grade()` e pelas páginas de agenda — evita "linha agora" ou
  blocos fora de posição.
- Blocos com rótulo textual de status (`agendado`, `realizado`, `cancelado`),
  não apenas cor; blocos de até 30 min usam a classe `bloco-curto`, com ações
  na base e ícones menores para não tamparem o texto.
- Cliente autenticado vê seus atendimentos completos e os dos outros como
  **"Ocupado"**; sem cadastro não há botão de agendamento.
- Layout responsivo: `box-sizing: border-box` global e grade de formulário
  empilhada até `1100px`, eliminando sobreposição em telas médias.
- PDF via `window.print()` + `@media print`: a timeline é escondida e uma
  **tabela com uma coluna por profissional** é exibida, com horário, cliente,
  serviço, valor e status — cabe no papel sem cortar as colunas.

### Segurança

- `password_hash`/`password_verify` para senhas; `session_regenerate_id(true)`
  no login; cookie de sessão `httponly` e `SameSite=Lax`.
- `exigir_login()` nas páginas internas e `exigir_login_cliente()` nas do
  cliente; `Cache-Control: no-store` para o botão "voltar".
- Token CSRF em todo POST, validado com `hash_equals`; ações destrutivas só
  por POST.
- Toda saída dinâmica passa por `e()`; toda consulta com entrada do usuário
  usa prepared statements, sem reutilização de placeholder nomeado.
- Erros internos do PDO vão para `error_log`; o usuário vê mensagem genérica.

---

## 4. Alterações realizadas

### Rodada final (16/12/2026)

| Commit | Arquivos | Alteração | Verificação |
|---|---|---|---|
| `23fe492` | `agendamento_cliente.php`, `PLANO.md` | Titular do agendamento preservado ao editar pelo responsável; formulário mostra o titular e aviso específico. | Teste HTTP com dependente real: `cliente_id`, nome e telefone permaneceram `5`/“Dependente Teste QA”; só o horário mudou. Dados de teste removidos. |
| `2137c72` | `agenda.php`, `agenda_cliente.php`, `estilo.css`, `PLANO.md` | Classe `bloco-curto` nos agendamentos de até 30 min; ações na base, ícones 18 px e texto compacto. | 4 blocos curtos renderizados nas duas agendas em 09/12/2026; `php -l` OK. |
| `4d975c1` | `agenda.php`, `estilo.css`, `PLANO.md` | Tabela `.agenda-impressao` para PDF, com 3 colunas de profissionais e rótulos de status; timeline escondida na impressão. | HTML com 3 colunas, 7 itens e os 3 status; `php -l` OK. |
| `3d47e5d` | `horarios.php`, `agenda.php`, `agenda_cliente.php`, `PLANO.md` | Constante `PONTOS_POR_MINUTO = 2`; `posicao_na_grade()` passou a ser usada pela linha "agora" (que some no almoço). | 08:00 = 120 px, 14:00 = 840 px, almoço 600–840 px; posições no HTML inalteradas; `php -l` OK. |

### Acabamentos pedidos pelo responsável — Fase 12 (16/12/2026)

| Commit | Arquivos | Alteração | Verificação |
|---|---|---|---|
| `205917c` | `index.php`, `horarios.php`, `PLANO.md` | Prévia da abertura com `data_extenso(data_referencia())`, sem locale e sem data fixa. | HTML mostrou “quarta-feira, 16 de dezembro de 2026”; `php -l` OK. |
| `6b1a350` | `agendamento_cliente.php`, `login_cliente.php`, `PLANO.md` | Visitante leva data, profissional e hora ao login; campos ocultos preservam a escolha no POST e o retorno abre o agendamento preenchido. | GET e POST preservaram `data=2026-12-20`, `profissional=1`, `hora=15:30`; `php -l` OK. |
| `0efce6f` | `header.php`, `logout.php`, `estilo.css`, `PLANO.md` | “Sair” virou formulário POST com CSRF; `.sair-form` mantém o botão alinhado. | POST válido encerrou a sessão; POST sem token retornou 403; `php -l` OK. |
| `9598e3c` | `funcoes.php`, `servico_form.php`, `agendamento_form.php`, `PLANO.md` | `valor_valido()` aceita `1.234,56`, `1234.56` e `R$ 1.234,56`, convertidos por `valor_para_float()`. | Teste direto das funções com valores válidos e inválidos; `php -l` OK. |
| `28a0ed1` | `consultas.php`, `cadastro_cliente.php`, `estilo.css`, `agenda_prototipo.php`, `PLANO.md` | Remoção de funções e CSS sem uso; legado sinalizado; limites e validação no servidor para nome, e-mail, telefone e textos do cadastro. | grep sem definições/chamadas removidas; POSTs com 121 e 1001 caracteres rejeitados; nenhum cliente de teste gravado; `php -l` OK. |

O commit de documentação correspondente marca as tarefas T12.1–T12.6, atualiza
os checkboxes das fases F1–F5 e o "Critério de pronto" no `PLANO.md`, e registra
aqui esta rodada. A tag `v1.0.0` (T7.4) estava pendente nesse momento e foi
criada em 16/12/2026, após decisão explícita do responsável.

### Portfólio digital individual — Fase 13 (16/12/2026)

| Commit | Arquivos | Alteração | Verificação |
|---|---|---|---|
| `c4ddf5a` | `PRODUCT.md`, `PLANO.md` | Registro da mudança de escopo: portfólio separado, individual e estático, com o AgendaSalão como único case study. | Leitura do §6 sem alterar F1–F5; Fase 13 criada no `PLANO.md`. |
| `392a49c` | `portfolio/index.html`, `css/estilo.css`, `js/app.js`, `assets/*.svg`, `PLANO.md` | Página com seis seções, menu responsivo, identidade própria e sem dependências externas. | Seis seções e cinco arquivos com HTTP 200 em `/portfolio/`; sem CDN; `node --check` OK. |
| `acdc989` | `portfolio/figma-kit/*`, `PLANO.md` | Seis frames SVG, duas capturas e guia de importação com 12 interações, tokens e componentes para o Figma. | XML válido nos seis SVGs; PNGs de 1440x5600 e 1440x3000; roteiro com fluxo Início → Projetos → Formação → Contato → Início. |
| `0d35330` | `portfolio/index.html`, `06-contato.svg`, READMEs, `DOCUMENTACAO.md` | E-mail real preenchido e bloco de LinkedIn removido do site e do protótipo. | HTTP 200; grep sem placeholder; SVG XML válido. |
| `fea629e` | `docs/*`, `README.md`, `portfolio/README.md` | Cópia estática pronta para GitHub Pages na pasta `docs/`, com instruções de publicação. | Cinco arquivos em `docs/` responderam 200; e-mail conferido; `node --check` OK. |
| T7.4 | `PLANO.md`, `DOCUMENTACAO.md` | Commit `chore: MVP concluído` e tag anotada `v1.0.0`. | `git log --oneline` e `git tag` mostram o commit e a tag; `git status` limpo. |

A entrega mantém o padrão adotado desde o início: **escopo registrado antes do
código, uma tarefa por vez, verificação escrita e commit pequeno**. O portfólio
não substitui nem modifica o sistema; ele apenas apresenta o trabalho. Como a
1ª entrega pede protótipo no Figma e não havia arquivo `.fig`, o kit foi
preparado para importação com conta gratuita — o arquivo final é montado pelo
próprio responsável, juntamente com o link de apresentação.

O commit de documentação desta fase marca T13.1–T13.4 no `PLANO.md`, adiciona
`portfolio/README.md`, atualiza este arquivo e o `README.md` raiz, e registra
as verificações finais de sintaxe, HTTP e limpeza do `git status`.

### Entregas anteriores (resumo)

| Período | Commits | Entrega |
|---|---|---|
| 10/11/2026 | `b7b423c`–`8a14dda` | Estrutura inicial, documentação de produto/navegação/design, protótipo e wireframes. |
| 17/11/2026 | `f78ccb6` | Ajustes visuais: horário 07:00–20:00, datas futuras, catálogo ampliado. |
| 04/12/2026 | `2676842`–`f948518` | Login da recepção com sessão, proteção das páginas, login/cadastro do cliente e formulário na abertura. |
| 09/12/2026 | `0481409`–`7ac9968` | Conexão das telas ao MySQL, histórico com filtros, edição e cancelamento na agenda. |
| 16/12/2026 | (anteriores à rodada final) | Timeline horizontal com 3 profissionais, ações de editar/cancelar nos blocos e correção de sobreposição no formulário de agendamento do cliente. |

### Arquivos que compõem a entrega atual

- **Telas e ações:** `index.php`, `login.php`, `logout.php`, `agenda.php`,
  `agenda_cliente.php`, `agendamento_form.php`, `agendamento_cliente.php`,
  `agendamento_acao.php`, `agendamento_cliente_acao.php`, `servicos.php`,
  `servico_form.php`, `historico.php`, `login_cliente.php`, `cadastro_cliente.php`.
- **Includes:** `auth.php`, `consultas.php`, `horarios.php`, `funcoes.php`,
  `db.php`, `config.example.php`, `header.php`, `footer.php`,
  `agenda_prototipo.php` (legado, não incluído pelas páginas atuais).
- **Assets e banco:** `assets/css/estilo.css`, `assets/js/app.js`,
  `sql/schema.sql`, `sql/seed.sql`, `sql/migracao_v2.sql`.
- **Documentação:** `README.md`, `PRODUCT.md`, `PLANO.md`, `AGENTS.md`,
  `NAVEGACAO.md`, `DESIGN.md`, `MODELO.md`, `DOCUMENTACAO.md`.
- **Portfólio (entrega adicional):** `portfolio/index.html`, `portfolio/css/`,
  `portfolio/js/`, `portfolio/assets/`, `portfolio/README.md` e
  `portfolio/figma-kit/` com frames, capturas e roteiro de cliques.

---

## 5. Divisão de tarefas

Não houve equipe separada por área: o trabalho foi dividido por **responsabilidade
de arquivo/camada** e executado em sequência, uma tarefa do `PLANO.md` por vez.

| Camada | Arquivos | Responsabilidade |
|---|---|---|
| Definição e planejamento | `PRODUCT.md`, `PLANO.md`, `AGENTS.md`, `NAVEGACAO.md`, `DESIGN.md`, `MODELO.md` | Escopo, ordem, regras, telas e modelo de dados. |
| Autenticação | `includes/auth.php`, `login.php`, `login_cliente.php`, `cadastro_cliente.php`, `logout.php` | Sessões, senhas com hash, perfis recepção/cliente. |
| Regras de horário | `includes/horarios.php` | Expediente, almoço, validação, horários livres e posição na grade. |
| Acesso a dados | `includes/db.php`, `includes/consultas.php` | PDO, prepared statements, transações e consultas compartilhadas. |
| Recepção | `agenda.php`, `agendamento_form.php`, `agendamento_acao.php`, `historico.php` | Agenda do dia, CRUD transacional de agendamentos, filtros e PDF. |
| Cliente | `agenda_cliente.php`, `agendamento_cliente.php`, `agendamento_cliente_acao.php` | Privacidade "Ocupado", titulares/dependentes e fluxo de agendamento. |
| Cadastro de serviços | `servicos.php`, `servico_form.php` | CRUD independente com inativação lógica. |
| Apresentação | `includes/header.php`, `includes/footer.php`, `assets/css/estilo.css`, `assets/js/app.js`, `index.php` | Layout comum, timeline, responsividade, impressão e prévia pública. |
| Banco | `sql/*.sql` | Schema, seed de demonstração e migração não destrutiva. |
| Verificação e registro | `PLANO.md`, `DOCUMENTACAO.md`, histórico do Git | Checkboxes, lint, testes manuais e commits pequenos em português. |
| Portfólio (Fase 13) | `portfolio/` | Site estático individual, kit para o Figma e instruções de publicação; sem alterar o MVP. |

### Fluxo de trabalho por tarefa

```text
1. escolher a primeira tarefa não marcada do PLANO.md
2. implementar somente o necessário (sem inventar requisitos)
3. executar a verificação descrita na tarefa
4. rodar php -l nos arquivos alterados
5. conferir git status/git diff (sem segredos nem debug)
6. marcar o checkbox no PLANO.md
7. commit pequeno e descritivo
```

---

## 6. Evolução do projeto

```text
10/11  Documentos e wireframes ──► escopo F1–F5 definido antes do código
17/11  §3.1 cliente no site · §3.2 07:00–20:00 · §3.3 datas futuras/catálogo
04/12  Login real (sessão + hash), área do cliente e cadastro no MySQL
09/12  Persistência completa: agendamentos, serviços, histórico e filtros
       + edição/cancelamento de agendamentos direto na agenda
16/12  Timeline horizontal com 3 profissionais e ações nos blocos
       + correção do layout do formulário do cliente
       + 4 correções finais: titular, blocos curtos, PDF e escala da grade
       + Fase 12: data dinâmica, retorno ao horário, logout POST, valor com
         milhar, limpeza de código morto e limites no cadastro
16/12  Fase 13: portfólio individual em portfolio/ (HTML/CSS/JS puro)
       + kit SVG/PNG e roteiro para importar o protótipo no Figma
       + e-mail real, sem bloco de LinkedIn, cópia em docs/ e tag v1.0.0
```

As mudanças de escopo seguiram sempre o mesmo padrão: **registrar em
`PRODUCT.md` e no `PLANO.md` antes de mexer no código**. Nenhuma regra de
conflito foi relaxada para "fazer o código passar": a comparação inclusiva
(intervalos que encostam) permanece intacta, conforme `AGENTS.md` §7.

O projeto hoje atende F1–F5 e as fases 8–13 do `PLANO.md`, com persistência em
MySQL, acesso do cliente e a entrega adicional do portfólio. Todos os
checkboxes das tarefas implementadas e do "Critério de pronto" estão marcados,
inclusive T7.4, com a tag `v1.0.0` criada após decisão do responsável. No
portfólio, o e-mail de contato já está preenchido e o bloco de LinkedIn foi
removido das duas peças porque não foi informado perfil público. Os itens da
lista "funcionalidades futuras" de `PRODUCT.md` (CRUD de profissionais,
notificações, relatórios, perfis reais, multi-unidade etc.) continuam fora do
escopo.

---

## 7. Verificação e estado atual

Comandos usados na revisão final (raiz do projeto, PowerShell/XAMPP):

```powershell
Get-ChildItem -Recurse -Filter *.php |
  Where-Object { $_.FullName -notmatch '\\prototipo\\' } |
  ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }

git status --short
git diff --stat
git log --oneline -10
git tag
```

Resultado: `php -l` sem erros, nenhum `var_dump`/`print_r`/`die` de depuração,
nenhum segredo versionado (`includes/config.php` ignorado pelo Git) e working
tree limpo após os commits de 16/12, incluindo a Fase 13. Também foi feito grep por
funções e classes CSS removidas (sem ocorrências) e pelos testes HTTP descritos
na tabela da Fase 12.

Roteiros manuais recomendados antes de publicar: F1 (login/logout/voltar), F2
(CRUD de serviços), F3 (matriz de conflito), F4 (3 colunas e posições), F5
(filtros e PDF), além do teste de persistência após reiniciar o MySQL. Esses
roteiros estão detalhados em `AGENTS.md` §8 e nas verificações do `PLANO.md`.
