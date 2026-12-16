# AgendaSalão

Agenda de atendimentos para salões de beleza, em PHP 8 puro + MySQL/MariaDB,
sem frameworks, Composer ou dependências externas.

## Requisitos

- PHP 8 com extensão PDO MySQL (XAMPP ou Laragon no Windows).
- MySQL 5.7+ ou MariaDB 10.4+.
- Apache (ou `php -S`) apontando para esta pasta.

## Instalação local

1. Copie `includes/config.example.php` para `includes/config.php` e ajuste
   host, banco, usuário e senha.
2. Crie o banco e importe a estrutura:

   ```text
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS controle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root controle < sql/schema.sql
   mysql -u root controle < sql/seed.sql
   ```

   `schema.sql` e `seed.sql` são **destrutivos** e servem apenas para o ambiente
   local. Para atualizar um banco que já tem dados, use `sql/migracao_v2.sql`
   uma única vez.

3. Abra `http://localhost/controle/`.

### Acesso de demonstração

- Recepção: `admin@controle.com.br` / `Contr013`
- Cliente: `maria.teste@exemplo.local` / `Cliente123`

Essas senhas são provisórias do seed e **não devem ser usadas em produção**.
Troque o hash em `sql/seed.sql` ou atualize o registro antes de publicar.

## Estrutura

- Páginas e ações na raiz (`agenda.php`, `historico.php`, `agendamento_form.php`...).
- Código compartilhado em `includes/` (`auth.php`, `consultas.php`, `horarios.php`).
- Estilos e comportamento em `assets/`.
- Estrutura e dados do banco em `sql/`.
- Modelo lógico e regras de negócio em `MODELO.md`.

## Portfólio digital (entrega adicional)

Além do AgendaSalão, o repositório contém `portfolio/`: site estático
individual de Rafael Pegrucci para a disciplina Projeto Integrador II, com o
AgendaSalão como único projeto em destaque. Abra
`http://localhost/controle/portfolio/` para ver a página.

- Como editar, publicar no GitHub Pages e conferir:
  [`portfolio/README.md`](portfolio/README.md).
- Cópia pronta para o Pages: `docs/` (usar branch `main`, pasta `/docs`).
- Kit para montar o protótipo no Figma (sem arquivo `.fig`):
  [`portfolio/figma-kit/README.md`](portfolio/figma-kit/README.md).

O sistema PHP/MySQL continua na raiz e não foi alterado por essa entrega.

## Regras principais

- Expediente 07:00–20:00, almoço 12:00–14:00; o atendimento não atravessa o almoço.
- Dois atendimentos do mesmo profissional conflitam quando se sobrepõem **ou
  encostam**; cancelados não ocupam horário.
- Clientes, profissionais e serviços são inativados, nunca apagados.
- Todo POST exige token CSRF; ações destrutivas só por POST.
- A validação crítica fica no servidor; o JavaScript apenas melhora a interface.
