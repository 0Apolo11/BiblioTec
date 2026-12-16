# BiblioTec — Biblioteca Virtual

Projeto de TCC: plataforma educacional para explorar livros, filmes, séries e documentários como repertório cultural para redações e vestibulares.

## Funcionalidades

- Catálogo com busca, filtros por mídia, tema e gênero e ordenação.
- Páginas de detalhes das obras.
- Cadastro, login e edição de perfil.
- Estante pessoal com status de leitura ou visualização e favoritos.
- Sugestões de busca e interface responsiva.

## Tecnologias

PHP, MySQL/MariaDB, HTML, CSS e JavaScript.

## Configuração local

1. Use PHP com as extensões `mysqli` e `mbstring`, e MySQL ou MariaDB.
2. Crie um banco de dados vazio e importe `Biblioteca_Virtual/biblioteca_virtual.sql`.
3. Configure no ambiente do servidor as variáveis `BV_DB_HOST`, `BV_DB_USER`, `BV_DB_PASSWORD` e `BV_DB_NAME`. O arquivo `Biblioteca_Virtual/config.php` lê essas variáveis e não contém credenciais.
4. Sirva a pasta do projeto por Apache/PHP e abra `index.html`.

O dump SQL contém o esquema e dados de catálogo, sem contas de demonstração. Cadastre uma conta pela própria aplicação para testar login e estante. Nunca coloque credenciais reais em arquivos versionados.

## Estrutura

- `index.html`: página inicial pública.
- `Biblioteca_Virtual/logado.php`: página inicial autenticada.
- `Biblioteca_Virtual/Catálogo/`: catálogo, busca e detalhes.
- `Biblioteca_Virtual/Conta/`: autenticação, perfil e estante.
- `Biblioteca_Virtual/CSS/`: estilos das páginas.

## Créditos e licença

As fontes de dados e créditos de imagens disponíveis estão indicados no projeto. Confira as condições de uso de cada mídia antes de redistribuí-la. Ainda não foi definida uma licença para o código deste repositório.
