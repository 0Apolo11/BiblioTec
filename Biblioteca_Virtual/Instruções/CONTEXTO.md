# CONTEXTO DO PROJETO

## 1. Visão geral

Este projeto é uma plataforma educacional desenvolvida em PHP para auxiliar estudantes brasileiros na busca e organização de referências culturais que possam ser utilizadas como repertório em vestibulares, especialmente em redações.

A proposta é apresentar conteúdos culturais de maneira organizada e útil para estudantes.

## 2. Inspiração visual e organizacional

A organização geral do projeto é inspirada no Skoob.

A inspiração deve ser entendida principalmente como referência de organização e experiência de navegação, sem copiar identidade visual, código ou elementos proprietários.

## 3. Categorias de mídia

O projeto trabalha com quatro categorias principais:

- Filmes
- Séries
- Livros
- Documentários

Existem páginas/áreas próprias para essas categorias.

Além disso, **Filmes, Séries e Livros também devem aparecer na área de Repertórios**. Essa decisão faz parte da estrutura conceitual do projeto e não deve ser removida sem autorização.

## 4. Área de Repertórios

A área de Repertórios é uma parte central da plataforma.

Ela deve reunir conteúdos que possam funcionar como referências culturais para estudantes, incluindo:

- Filmes
- Séries
- Livros

Outros conteúdos podem fazer parte da área conforme a evolução do projeto, desde que isso seja solicitado.

## 5. Minha Estante

O projeto possui uma seção chamada **Minha Estante**.

A Minha Estante deve permanecer presente na estrutura do projeto. Ela representa o espaço destinado à organização dos conteúdos de interesse do usuário.

Não remover ou substituir essa seção sem solicitação explícita.

## 6. Conta e autenticação

O projeto possui funcionalidades relacionadas à conta do usuário, incluindo:

- Cadastro
- Login
- Área de conta

Essas funcionalidades já fazem parte do conceito do sistema e devem ser preservadas durante alterações em outras áreas.

## 7. Gerenciamento de registros

O projeto possui operações de:

- Cadastro
- Alteração
- Exclusão

Ao alterar páginas ou componentes que trabalham com registros, deve-se verificar primeiro como essas operações estão implementadas para evitar quebrar funcionalidades existentes.

## 8. Navegação principal

A estrutura de navegação possui três grandes áreas:

- EXPLORAR
- REPERTÓRIO
- CONTA

Deve existir espaçamento visual suficiente entre essas áreas para que a navegação fique clara e organizada.

A área de **Minha Estante** também faz parte da estrutura do projeto e deve continuar acessível.

## 9. CSS e identidade visual

Até o momento, o CSS definitivo do projeto ainda não foi desenvolvido.

A estilização será construída posteriormente.

Portanto, não assumir que existe uma identidade visual finalizada nem substituir estruturas funcionais por soluções puramente visuais.

Quando o CSS for desenvolvido, ele deverá organizar a aparência do projeto sem comprometer a lógica PHP existente.

## 10. Princípios de desenvolvimento

O projeto está sendo desenvolvido gradualmente.

As alterações devem:

1. Preservar funcionalidades existentes.
2. Evitar alterações desnecessárias.
3. Respeitar a organização atual dos arquivos sempre que possível.
4. Analisar dependências antes de modificar um arquivo.
5. Evitar duplicação de código e arquivos sem necessidade.
6. Separar, quando apropriado, estrutura, apresentação e lógica.
7. Não presumir requisitos que não foram definidos.
8. Perguntar ou sinalizar quando uma decisão necessária não estiver definida.

## 11. Como interpretar pedidos futuros

Quando uma tarefa for solicitada:

1. Ler este arquivo.
2. Ler `README.md` e `REGRAS.md`.
3. Examinar os arquivos diretamente relacionados à tarefa.
4. Identificar as funcionalidades que dependem desses arquivos.
5. Fazer a menor alteração necessária para cumprir o pedido.
6. Verificar se as funcionalidades existentes continuam preservadas.

## 12. Estado atual conhecido

O projeto possui uma estrutura PHP com páginas separadas para diferentes mídias e funcionalidades de conta e gerenciamento de registros.

A estilização visual ainda será desenvolvida.

Este documento descreve decisões conceituais já estabelecidas. Detalhes técnicos que não estejam presentes aqui devem ser obtidos pela análise dos próprios arquivos do projeto, e não inventados.
