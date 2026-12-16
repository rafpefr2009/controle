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

Edite `portfolio/index.html`:

1. Troque `seu.email@exemplo.com` por um e-mail real (aparece no texto e no
   `mailto:`).
2. Substitua “Adicione o link do seu perfil” pelo link do LinkedIn, dentro de
   uma âncora `<a>`.
3. Confira os links do GitHub; hoje apontam para
   `https://github.com/rafpefr2009/controle`.
4. Se o ano atual mudar, não é preciso editar o rodapé do site: `js/app.js`
   preenche o ano automaticamente. Os SVGs do kit, por outro lado, têm ano
   fixo — ajuste `06-contato.svg` se necessário.

O e-mail e o LinkedIn também aparecem no frame `06-contato.svg`. Atualize os
dois lugares para manter site e protótipo iguais.

## Publicar no GitHub Pages

O GitHub Pages serve apenas arquivos estáticos — não executa PHP. Por isso,
publique **somente o conteúdo de `portfolio/`**, nunca a raiz do repositório.

### Opção simples: pasta `docs/`

1. Na raiz do repositório, copie os arquivos do site para `docs/`:

   ```powershell
   New-Item -ItemType Directory -Force docs
   Copy-Item portfolio\index.html docs\
   Copy-Item portfolio\css docs\ -Recurse -Force
   Copy-Item portfolio\js docs\ -Recurse -Force
   Copy-Item portfolio\assets docs\ -Recurse -Force
   ```

2. No GitHub, abra **Settings → Pages**.
3. Em **Build and deployment**, escolha **Deploy from a branch**.
4. Selecione o branch `main` e a pasta `/docs`; clique em **Save**.
5. O site ficará em `https://rafpefr2009.github.io/controle/`.

Sempre que mudar `portfolio/`, repita a cópia e faça commit de `docs/` para
atualizar o site publicado. O kit `figma-kit/` não precisa entrar no Pages.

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
