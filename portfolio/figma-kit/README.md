# Kit para o protótipo no Figma — Portfólio Rafael Pegrucci

Este kit resolve a 1ª entrega da disciplina sem exigir que você desenhe as telas
do zero. Ele **não é um arquivo `.fig`**: contém os frames em SVG, capturas do
site e um roteiro de cliques. Com uma conta Figma gratuita, você importa os
arquivos e configura a navegação em poucos minutos.

## O que há aqui

```text
portfolio/figma-kit/
├── capturas/
│   ├── portfolio-completo.png      # site inteiro (1440x5600) para referência
│   └── agendasalao-abertura.png    # sistema real (1440x3000) como evidência
├── telas/
│   ├── 01-inicio.svg
│   ├── 02-sobre.svg
│   ├── 03-habilidades.svg
│   ├── 04-projetos.svg
│   ├── 05-formacao.svg
│   └── 06-contato.svg
└── README.md                       # este guia
```

Cada SVG tem `1440x900`, o mesmo cabeçalho e um rodapé com a numeração do
frame. Eles são vetoriais: no Figma é possível selecionar textos, retângulos e
botões, trocar cores e criar componentes.

## Como importar no Figma (conta gratuita)

1. Entre em <https://www.figma.com/> e crie um arquivo novo do tipo **Design
   File**.
2. No menu **File → Import…**, selecione os seis SVGs de `telas/`. Eles entram
   como frames/layers na página atual.
3. Organize os frames lado a lado nesta ordem: `01-inicio`, `02-sobre`,
   `03-habilidades`, `04-projetos`, `05-formacao`, `06-contato`. Renomeie as
   camadas com esses nomes — o roteiro abaixo usa esses nomes.
4. Crie uma página chamada **Referências** e importe lá as duas PNG de
   `capturas/`. Elas servem para conferir o resultado real e para anexar
   evidências do AgendaSalão; não precisam virar frames de protótipo.
5. Abra a aba **Prototype** e configure as interações da tabela abaixo.
6. Selecione `01-inicio` e marque **Flow starting point** para o protótipo
   começar nele.
7. Clique no botão **▶** (Presentation) no canto superior direito e teste o
   fluxo. Compartilhe o link do arquivo (ou do protótipo) na entrega.

> Dica: se o Figma importar o SVG como imagem, clique com o botão direito na
> layer e use **Flatten** apenas se necessário. Na maioria dos casos os textos
> continuam editáveis.

## Roteiro de cliques

| Frame | Elemento | Ação no Figma | Destino |
|---|---|---|---|
| `01-inicio` | Texto/botão “Ver projetos” | Navigate to | `04-projetos` |
| `01-inicio` | Texto/botão “Entrar em contato” | Navigate to | `06-contato` |
| `01-inicio` | Logo “RP · Rafael Pegrucci” | Navigate to | `01-inicio` |
| Qualquer frame | “Sobre” no cabeçalho | Navigate to | `02-sobre` |
| Qualquer frame | “Habilidades” no cabeçalho | Navigate to | `03-habilidades` |
| Qualquer frame | “Projetos” no cabeçalho | Navigate to | `04-projetos` |
| Qualquer frame | “Formação” no cabeçalho | Navigate to | `05-formacao` |
| Qualquer frame | “Contato” no cabeçalho | Navigate to | `06-contato` |
| `04-projetos` | “Ver código no GitHub” | Open link | `https://github.com/rafpefr2009/controle` |
| `04-projetos` | “Ver README” | Open link | `https://github.com/rafpefr2009/controle#readme` |
| `06-contato` | “Ver AgendaSalão →” | Navigate to | `04-projetos` |
| `06-contato` | “Voltar ao topo →” no rodapé | Navigate to | `01-inicio` |

Fluxo principal sugerido para apresentar: **Início → Projetos → Formação →
Contato → Início**. Os links do cabeçalho permitem pular para qualquer seção.

Para uma interação mais suave, use **Smart Animate** com duração de `300 ms`
e easing `Ease Out`. Se o Figma não reconhecer dois textos como o mesmo
elemento, use **Instant** — o protótipo continua válido.

## Tokens da identidade visual

Os valores abaixo vêm de `portfolio/css/estilo.css`. Mantê-los iguais no Figma
garante que o protótipo e o site publicado pareçam o mesmo trabalho.

| Token | Valor | Uso principal |
|---|---|---|
| Primária | `#5b21b6` | Botões, etiquetas, numeração da linha do tempo |
| Primária escura | `#3b0764` | Gradiente do início, texto sobre fundo claro |
| Destaque | `#0ea5e9` | Foco de teclado e destaque dos aprendizados |
| Texto | `#1f2937` | Títulos e texto principal |
| Texto secundário | `#475569` | Parágrafos e listas |
| Texto suave | `#64748b` | Navegação, legendas e metadados |
| Fundo | `#f8fafc` | Seções claras |
| Fundo alternado | `#eef2f7` | Habilidades e formação |
| Superfície | `#ffffff` | Cartões e cabeçalho |
| Borda | `#e2e8f0` | Bordas e divisórias |
| Rodapé | `#111827` | Faixa final |
| Lavanda clara | `#ede9fe` | Ícones, tags e cabeçalho da prévia |
| Lavanda média | `#ddd6fe` | Linha da timeline e texto sobre o gradiente |
| Lavanda clara 2 | `#c4b5fd` | Segundo nome no início |
| Raio | `12 px` | Cantos dos cartões e botões |
| Largura do conteúdo | `1120 px` | Container central (margens de 80 px no frame) |
| Altura do cabeçalho | `72 px` | Mesma em todos os frames |

**Tipografia:** `system-ui`, `Segoe UI`, `Roboto`, `Arial` (sem fonte externa).
Títulos de seção com `42–48 px` e peso `800`; nome principal com `86 px`;
texto corrido com `16–18 px`; etiquetas com `14 px`, maiúsculas e espaçamento
de `2 px`.

**Componentes para criar no Figma:** `header`, `botão primário`, `botão
secundário`, `etiqueta`, `cartão`, `tag de projeto`, `item da linha do tempo` e
`rodapé`. Depois de transformar em componente, troque uma instância e a mudança
se aplica aos seis frames.

**Responsividade:** os SVG mostram a versão desktop. Se quiser apresentar o
celular, importe também a captura `portfolio-completo.png` em uma moldura de
`390 px` ou use a visualização responsiva do site no navegador. O CSS já
empilha as colunas até `900 px` e transforma o menu em botão até `700 px`.

## Antes de entregar

- [x] E-mail `rafapegrucci2009@gmail.com` preenchido em `portfolio/index.html`
      e no frame `06-contato.svg`.
- [x] Sem LinkedIn informado: o bloco foi removido do site e do frame, sem
      texto provisório.
- [x] Ano `2026` conferido no rodapé (no site é automático via `app.js`; nos
      SVG é texto fixo e deve ser ajustado em outro ano).
- [ ] Confira se o protótipo começa no frame `01-inicio`.
- [ ] Exporte um PDF ou compartilhe o link do protótipo conforme o enunciado.
