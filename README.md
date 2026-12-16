# BiblioTec — Biblioteca Virtual

Projeto de TCC: plataforma educacional para explorar livros, filmes, séries e documentários como repertório cultural para redações e vestibulares.

## Acesse o projeto

A versão hospedada está disponível em **[bibliote.ct.ws](https://bibliotec.ct.ws)**. Abra o endereço no navegador para conhecer e testar o site.

## Funcionalidades

- Catálogo com busca, filtros por mídia, tema e gênero e ordenação.
- Páginas de detalhes das obras.
- Cadastro, login e edição de perfil.
- Estante pessoal com status de leitura ou visualização e favoritos.
- Sugestões de busca e interface responsiva.

## Tecnologias

PHP, MySQL/MariaDB, HTML, CSS e JavaScript.

## Executar localmente (opcional)

Para navegar pelo projeto, use o link acima; não é necessário instalar ou configurar nada. Quem quiser executar o código localmente precisa de PHP (com `mysqli` e `mbstring`) e MySQL/MariaDB, importar `Biblioteca_Virtual/biblioteca_virtual.sql` e definir as variáveis `BV_DB_HOST`, `BV_DB_USER`, `BV_DB_PASSWORD` e `BV_DB_NAME` no ambiente. Depois, sirva a pasta com Apache/PHP e abra `index.html`.

O dump SQL inclui o esquema e os dados do catálogo, sem contas de demonstração. Para testar login e estante, cadastre uma conta no próprio site. Não coloque credenciais reais em arquivos versionados.

## Estrutura

- `index.html`: página inicial pública.
- `Biblioteca_Virtual/logado.php`: página inicial autenticada.
- `Biblioteca_Virtual/Catálogo/`: catálogo, busca e detalhes.
- `Biblioteca_Virtual/Conta/`: autenticação, perfil e estante.
- `Biblioteca_Virtual/CSS/`: estilos das páginas.

## Créditos e licença

As fontes de dados e créditos de imagens disponíveis estão indicados no projeto. Confira as condições de uso de cada mídia antes de redistribuí-la. Ainda não foi definida uma licença para o código deste repositório.
