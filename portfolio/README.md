# Portfólio digital — Rafael Pegrucci

Site estático individual da disciplina **Projeto Integrador II**. Ele apresenta
Rafael Pegrucci, suas habilidades, o projeto **AgendaSalão** em destaque, o
percurso de construção e os dados de contato.

Este é um produto separado do sistema PHP/MySQL que está na raiz do repositório.
Nada do MVP F1–F5 foi alterado para criar esta página.

## O que está incluído

```text
portfolio/
├── index.html                  # seis seções: início, sobre, habilidades,
│                               # projetos, formação e contato
├── css/estilo.css              # identidade visual e responsividade
├── js/app.js                   # menu mobile e ano automático do rodapé
├── assets/
│   ├── agenda-preview.svg      # miniatura do AgendaSalão
│   └── favicon.svg             # monograma RP
├── figma-kit/
│   ├── README.md               # como importar e configurar os cliques
│   ├── telas/*.svg             # seis frames do protótipo
│   └── capturas/*.png          # referências visuais e evidência do sistema
└── README.md                   # este arquivo
```

**Tecnologias:** HTML5, CSS3 e JavaScript puro. Sem frameworks, CDNs,
Composer, npm, fontes externas ou persistência de dados. O site funciona até
com JavaScript desligado — o JS só melhora o menu e o ano do rodapé.

## Ver localmente

Com o Apache do XAMPP rodando, abra:

```text
http://localhost/controle/portfolio/
```

Também funciona abrindo `portfolio/index.html` diretamente no navegador, pois
todos os caminhos são relativos.

## Antes de publicar

O e-mail **rafapegrucci2009@gmail.com** já está preenchido em
`portfolio/index.html` e no frame `06-contato.svg`. Como não há perfil no
LinkedIn, o bloco foi removido das duas peças — não deixamos texto provisório
aparecendo na entrega.

Confira ainda:

1. Os links do GitHub; hoje apontam para
   `https://github.com/rafpefr2009/controle`.
2. Se o ano atual mudar, não é preciso editar o rodapé do site: `js/app.js`
   preenche o ano automaticamente. Os SVGs do kit, por outro lado, têm ano
   fixo — ajuste `06-contato.svg` se necessário.

## Publicar no GitHub Pages

O GitHub Pages serve apenas arquivos estáticos — não executa PHP. Por isso,
publique **somente o conteúdo de `portfolio/`**, nunca a raiz do repositório.

### Opção simples: pasta `docs/` (já preparada)

A raiz do repositório já contém `docs/`, com `index.html`, `css/`, `js/` e
`assets/` copiados de `portfolio/`. O kit `figma-kit/` não entra no Pages.

1. No GitHub, abra **Settings → Pages**.
2. Em **Build and deployment**, escolha **Deploy from a branch**.
3. Selecione o branch `main` e a pasta `/docs`; clique em **Save**.
4. O site ficará em `https://rafpefr2009.github.io/controle/`.

Sempre que mudar `portfolio/`, repita a cópia abaixo e faça commit de `docs/`
para atualizar o site publicado:

```powershell
Copy-Item portfolio\index.html docs\index.html -Force
Copy-Item portfolio\css docs\css -Recurse -Force
Copy-Item portfolio\js docs\js -Recurse -Force
Copy-Item portfolio\assets docs\assets -Recurse -Force
```

### Alternativa sem duplicar arquivos

Crie um branch `gh-pages` contendo apenas `index.html`, `css/`, `js/` e
`assets/` na raiz, e configure **Settings → Pages** para usar esse branch. O
endereço publicado é o mesmo.

## Protótipo da 1ª entrega

Como não existe um arquivo `.fig`, o repositório fornece um kit para importar no
Figma com conta gratuita: seis frames em SVG, duas capturas e um roteiro de
navegação. O passo a passo está em [`figma-kit/README.md`](figma-kit/README.md).

Fluxo principal: **Início → Projetos → Formação → Contato → Início**. No Figma,
marque `01-inicio` como *Flow starting point* e configure as interações da
tabela do kit antes de compartilhar o link da apresentação.

## Verificação rápida

```powershell
node --check portfolio\js\app.js
Get-ChildItem portfolio\figma-kit\telas\*.svg |
  ForEach-Object { [xml](Get-Content $_.FullName -Raw) | Out-Null }
```

Os seis frames devem ser XML válido e o JavaScript não deve acusar erro de
sintaxe. As páginas e os assets devem responder `200` em
`http://localhost/controle/portfolio/`.
