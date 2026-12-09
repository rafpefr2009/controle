# MODELO.md — modelo lógico do AgendaSalão

> Converte o modelo conceitual aprovado para o modelo relacional do MySQL.
> As premissas P1–P5 estão registradas ao final. O schema executável fica em
> `sql/schema.sql`; os dados iniciais, em `sql/seed.sql`; a atualização de um
> banco já existente, em `sql/migracao_v2.sql`.

---

## 1. Visão geral das tabelas

| Tabela | Papel |
|---|---|
| `usuarios` | Recepcionistas que acessam a área interna. |
| `profissionais` | Profissionais que atendem. São inativados, nunca apagados. |
| `servicos` | Catálogo de serviços, com duração e valor padrão. |
| `clientes` | Pessoas atendidas; podem ser titulares (com login) ou dependentes (com responsável). |
| `agendamentos` | Reserva de horário; liga cliente, profissional e serviço. |
| `codigos_verificacao` | Códigos de reativação de cliente por e-mail. |

---

## 2. Tabela `usuarios`

Acesso da recepção.

| Campo | Tipo | Obrigatório | Observação |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | Sim | PK |
| `nome` | VARCHAR(120) | Sim | |
| `email` | VARCHAR(160) | Sim | UNIQUE `uk_usuarios_email` |
| `senha_hash` | VARCHAR(255) | Sim | `password_hash()` |
| `ativo` | TINYINT(1) | Sim | Padrão 1 |
| `criado_em` | DATETIME | Sim | Padrão `CURRENT_TIMESTAMP` |

**Chave primária:** `id`.
**Chaves estrangeiras:** nenhuma.
**Unicidade:** `email`.

---

## 3. Tabela `profissionais`

| Campo | Tipo | Obrigatório | Observação |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | Sim | PK |
| `nome` | VARCHAR(120) | Sim | |
| `ativo` | TINYINT(1) | Sim | Padrão 1; inativação lógica |

**Chave primária:** `id`.
**Chaves estrangeiras:** nenhuma.
**Unicidade:** nenhuma (dois profissionais podem ter o mesmo nome; o ID diferencia).

---

## 4. Tabela `servicos`

| Campo | Tipo | Obrigatório | Observação |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | Sim | PK |
| `nome` | VARCHAR(120) | Sim | |
| `duracao_min` | INT | Sim | CHECK `> 0` |
| `valor_padrao` | DECIMAL(10,2) | Sim | CHECK `>= 0`; padrão 0.00 |
| `ativo` | TINYINT(1) | Sim | Padrão 1; inativação lógica |
| `criado_em` | DATETIME | Sim | Padrão `CURRENT_TIMESTAMP` |
| `atualizado_em` | DATETIME | Sim | Atualiza no UPDATE |

**Chave primária:** `id`.
**Chaves estrangeiras:** nenhuma.
**Unicidade:** nenhuma (nomes podem repetir; o ID diferencia).

---

## 5. Tabela `clientes`

| Campo | Tipo | Obrigatório | Observação |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | Sim | PK |
| `nome` | VARCHAR(120) | Sim | |
| `email` | VARCHAR(160) | Não | UNIQUE `uk_clientes_email`; obrigatório para titular com login |
| `usuario` | VARCHAR(60) | Não | UNIQUE `uk_clientes_usuario`; alias legado de login |
| `telefone` | VARCHAR(30) | Sim | Índice `idx_clientes_telefone`; não é único |
| `telefone_secundario` | VARCHAR(30) | Não | |
| `senha_hash` | VARCHAR(255) | Não | Obrigatório quando há login |
| `alergias_restricoes` | TEXT | Não | Dado sensível; acesso restrito |
| `observacoes` | TEXT | Não | Visível para a cliente |
| `anotacoes_internas` | TEXT | Não | Só recepção |
| `responsavel_id` | INT | Não | FK para `clientes.id`; dependente |
| `profissional_preferido_id` | INT | Não | FK para `profissionais.id` |
| `ativo` | TINYINT(1) | Sim | Padrão 1; inativação lógica |
| `criado_em` | DATETIME | Sim | Padrão `CURRENT_TIMESTAMP` |
| `atualizado_em` | DATETIME | Sim | Atualiza no UPDATE |

**Chave primária:** `id`.

**Chaves estrangeiras:**
- `responsavel_id` → `clientes.id` (`ON UPDATE CASCADE`, `ON DELETE RESTRICT`).
- `profissional_preferido_id` → `profissionais.id` (`ON UPDATE CASCADE`, `ON DELETE SET NULL`).

**Unicidade:**
- `email` único quando informado.
- `usuario` único quando informado.
- Vários clientes podem ter `email`/`usuario` nulos (dependentes).

**CHECKs:**
- `ck_clientes_acesso`: `(email IS NULL AND senha_hash IS NULL) OR (email IS NOT NULL AND senha_hash IS NOT NULL)`.
- `ck_clientes_identidade`: `email IS NOT NULL OR responsavel_id IS NOT NULL`.

> `responsavel_id <> id` **não** é validado por CHECK: o MariaDB 10.4 recusa
> `CHECK` que referencie uma coluna `AUTO_INCREMENT`. Essa verificação fica na
> aplicação, junto com a checagem de ciclos (A→B→A).

**Alias legado:** `usuario` existe para não quebrar os cadastros antigos. O login novo é por e-mail; o sistema aceita os dois identificadores.

---

## 6. Tabela `agendamentos`

| Campo | Tipo | Obrigatório | Observação |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | Sim | PK |
| `cliente_id` | INT | Não | FK para `clientes.id`; nulo no atendimento avulso |
| `cliente_nome` | VARCHAR(120) | Sim | Cópia do nome no momento do agendamento |
| `cliente_telefone` | VARCHAR(30) | Não | Cópia do telefone no momento do agendamento |
| `profissional_id` | INT | Sim | FK para `profissionais.id` |
| `servico_id` | INT | Sim | FK para `servicos.id` |
| `data` | DATE | Sim | `Y-m-d` |
| `hora_inicio` | TIME | Sim | `H:i` |
| `duracao_min` | INT | Sim | CHECK `> 0` |
| `valor` | DECIMAL(10,2) | Sim | CHECK `>= 0` |
| `observacoes` | TEXT | Não | Observação do atendimento |
| `status` | ENUM('agendado','realizado','cancelado') | Sim | Padrão `agendado` |
| `criado_por_usuario_id` | INT | Não | FK para `usuarios.id`; nulo no autoatendimento |
| `criado_em` | DATETIME | Sim | Padrão `CURRENT_TIMESTAMP` |
| `atualizado_em` | DATETIME | Sim | Atualiza no UPDATE |

**Chave primária:** `id`.

**Chaves estrangeiras:**
- `cliente_id` → `clientes.id` (`ON UPDATE CASCADE`, `ON DELETE RESTRICT`).
- `profissional_id` → `profissionais.id` (`ON UPDATE CASCADE`, `ON DELETE RESTRICT`).
- `servico_id` → `servicos.id` (`ON UPDATE CASCADE`, `ON DELETE RESTRICT`).
- `criado_por_usuario_id` → `usuarios.id` (`ON UPDATE CASCADE`, `ON DELETE SET NULL`).

**Índices:**
- `idx_agendamentos_data_profissional` (`data`, `profissional_id`).
- `idx_agendamentos_status` (`status`).
- `idx_agendamentos_cliente` (`cliente_id`, `data`).
- `idx_agendamentos_criado_por` (`criado_por_usuario_id`).

**CHECKs:**
- `ck_agendamentos_duracao`: `duracao_min > 0`.
- `ck_agendamentos_valor`: `valor >= 0`.
- `ck_agendamentos_horario`: `hora_inicio >= '07:00:00' AND hora_inicio < '20:00:00'`.

> A regra completa de expediente e almoço fica na aplicação, porque envolve
> `hora_inicio + duracao_min` e a faixa `12:00–14:00`.

---

## 7. Tabela `codigos_verificacao`

| Campo | Tipo | Obrigatório | Observação |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | Sim | PK |
| `cliente_id` | INT | Sim | FK para `clientes.id` |
| `codigo_hash` | VARCHAR(255) | Sim | Hash do código, nunca o código puro |
| `expira_em` | DATETIME | Sim | Validade curta (ex.: 15 min) |
| `usado_em` | DATETIME | Não | Nulo enquanto não usado |
| `tentativas` | TINYINT UNSIGNED | Sim | Padrão 0; limite na aplicação |
| `criado_em` | DATETIME | Sim | Padrão `CURRENT_TIMESTAMP` |

**Chave primária:** `id`.
**Chave estrangeira:** `cliente_id` → `clientes.id` (`ON UPDATE CASCADE`, `ON DELETE CASCADE`).
**Índice:** `idx_codigos_cliente` (`cliente_id`, `usado_em`).
**Unicidade:** não há índice único para "um código ativo"; essa regra é da aplicação (MySQL não tem índice parcial).

---

## 8. Relacionamentos e cardinalidades

| Relacionamento | Cardinalidade | Exemplo |
|---|---|---|
| Cliente realiza Agendamento | Cliente `(0,N)` — Agendamento `(0,1)` | Maria tem 2 agendamentos; o agendamento 502 é avulso (`cliente_id` nulo). |
| Profissional atende Agendamento | Profissional `(0,N)` — Agendamento `(1,1)` | Ana atende 501 e 503; todo agendamento tem 1 profissional. |
| Serviço compõe Agendamento | Serviço `(0,N)` — Agendamento `(1,1)` | Corte feminino aparece em 501 e 503. |
| Cliente prefere Profissional | Cliente `(0,1)` — Profissional `(0,N)` | Maria prefere Ana; Ana é preferida por várias clientes. |
| Cliente é responsável por Cliente | Responsável `(0,N)` — Dependente `(0,1)` | Maria responde por Bia; Bia tem 1 responsável. |
| Cliente recebe Código | Cliente `(0,N)` — Código `(1,1)` | Maria tem 2 códigos ao longo do tempo. |
| Usuário registra Agendamento | Usuário `(0,N)` — Agendamento `(0,1)` | A recepção registrou o 502; o 501 foi autoatendimento. |

---

## 9. Como cada regra de negócio é garantida

| Regra | Garantida por | Precisa de validação na aplicação? |
|---|---|---|
| Nome e telefone da cliente | `NOT NULL` | Sim: tamanho, telefone normalizado e mensagem amigável. |
| E-mail único do titular | `UNIQUE uk_clientes_email` | Sim: mensagem de e-mail já cadastrado. |
| Login por e-mail ou alias | Consulta `WHERE email = :email OR usuario = :usuario` | Sim: `password_verify`, cliente ativo e sessão. |
| Dependente sem login | CHECK `ck_clientes_acesso` + `responsavel_id` | Sim: responsável válido e sem ciclo. |
| Responsável não é ele mesmo | Sem CHECK (limitação do MariaDB) | Sim: impedir `responsavel_id = id` e ciclos (A→B→A). |
| Cliente, serviço e profissional não apagados | `ON DELETE RESTRICT` + `ativo` | Sim: usar `UPDATE ... SET ativo = 0`. |
| Agendamento sempre com profissional e serviço | `NOT NULL` + FKs | Sim: verificar se estão ativos no momento da reserva. |
| Agendamento pode ser avulso | `cliente_id` nulo + snapshot | Sim: exigir nome no snapshot. |
| Nome/telefone históricos | Campos de cópia em `agendamentos` | Sim: copiar no INSERT/UPDATE. |
| Conflito por profissional | Consulta com `hora_inicio <= :fim` e `ADDTIME(...) >= :inicio` | Sim: dentro de transação, ignorando o próprio ID. |
| Cancelado não ocupa horário | `status <> 'cancelado'` na consulta | Sim: manter a condição em todas as consultas. |
| Expediente 07:00–20:00 e almoço 12:00–14:00 | CHECK básico de faixa | Sim: calcular fim e bloquear travessia do almoço. |
| Duração > 0 e valor ≥ 0 | CHECKs | Sim: validar antes do INSERT/UPDATE. |
| Status válido | `ENUM` | Sim: aceitar apenas `agendar`, `cancelar`, `realizar`. |
| Um código ativo por cliente | Nenhum índice parcial | Sim: invalidar o anterior antes de criar outro. |
| Código com validade e tentativas | Colunas `expira_em`, `tentativas` | Sim: comparar data, limitar tentativas e marcar `usado_em`. |
| CSRF | — | Sim: `csrf_campo()` e `validar_csrf()` em todo POST. |
| Senha segura | — | Sim: `password_hash`/`password_verify`, mínimo de 8 caracteres. |
| Cliente só vê os próprios dados | — | Sim: comparar `cliente_id` com cliente logado e dependentes. |
| Ações destrutivas só por POST | — | Sim: cancelar/inativar nunca por GET. |

---

## 10. Validações obrigatórias na aplicação

1. **Cliente:** nome (3–120), e-mail válido e único, telefone obrigatório e
   normalizado, senha (mínimo 8) e confirmação, limite de texto das observações.
2. **Dependente:** responsável existente, ativo e sem ciclo; dependente sem
   e-mail/senha ou com ambos.
3. **Serviço:** nome obrigatório, duração inteira > 0, valor numérico ≥ 0.
4. **Agendamento:** cliente/avulso com nome, profissional e serviço ativos,
   data válida, hora em intervalos de 30 min, duração > 0, valor ≥ 0,
   início/fim dentro de 07:00–12:00 ou 14:00–20:00, sem atravessar o almoço.
5. **Conflito:** transação + `SELECT` com intervalos inclusivos; ignorar o
   próprio registro na edição; ignorar `cancelado`.
6. **Status:** somente `agendado → cancelado` e `agendado → realizado`.
7. **Código:** gerar com `random_int`, guardar hash, validade de 15 min,
   máximo de 5 tentativas, uso único.
8. **Privacidade:** cliente vê os próprios agendamentos e os dos dependentes;
   os demais aparecem como “Ocupado”.
9. **CSRF:** todo POST valida token com `hash_equals`.
10. **Redirecionamento:** após POST bem-sucedido, redirecionar (PRG).

---

## 11. Mapa página → tabelas

| Página | Tabelas | Operação |
|---|---|---|
| `login.php` | `usuarios` | SELECT por e-mail. |
| `login_cliente.php` | `clientes` | SELECT por e-mail ou usuário. |
| `cadastro_cliente.php` | `clientes` | INSERT de titular. |
| `agenda.php` | `profissionais`, `agendamentos`, `servicos` | SELECT do dia (JOIN de profissional e serviço). |
| `agenda_cliente.php` | `clientes`, `profissionais`, `agendamentos`, `servicos` | SELECT com filtro de privacidade. |
| `agendamento_form.php` | `clientes`, `profissionais`, `servicos`, `agendamentos`, `usuarios` | SELECT de apoio, INSERT e UPDATE com conflito; vínculo por telefone. |
| `agendamento_cliente.php` | `clientes`, `profissionais`, `servicos`, `agendamentos` | INSERT com cliente logado e dados derivados do serviço. |
| `agendamento_acao.php` | `agendamentos` | UPDATE de status. |
| `servicos.php` | `servicos` | SELECT e UPDATE de inativação. |
| `servico_form.php` | `servicos` | INSERT e UPDATE. |
| `historico.php` | `agendamentos`, `profissionais`, `servicos` | SELECT com filtros. |

---

## 12. Premissas e decisões de migração

- **P1:** cadastro único (dados + acesso), login por e-mail. O campo `usuario`
  permanece como alias legado para os dois cadastros antigos.
- **P2:** cliente edita o próprio perfil; recepção edita anotações internas e
  inativa; ninguém apaga.
- **P3:** código de reativação simulado no MVP; a tabela já suporta envio real.
- **P4:** responsável é um `cliente` que se relaciona com dependentes.
- **P5:** observações separadas em pública e interna; o schema pode ser
  recriado no ambiente local.
- Os dois clientes existentes em `controle` foram preservados; o e-mail deles
  é derivado do `usuario` antigo (`usuario@exemplo.local`) e o login por
  `usuario` continua funcionando.
