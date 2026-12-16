# REGRAS DE DESENVOLVIMENTO

## Regra 1 — Preservar o que já funciona

Não remover, substituir ou quebrar funcionalidades existentes sem autorização explícita.

## Regra 2 — Analisar antes de alterar

Antes de modificar um arquivo, verificar:

- onde ele é utilizado;
- quais páginas dependem dele;
- quais formulários ou ações estão ligados a ele;
- se existem operações de cadastro, alteração ou exclusão relacionadas.

## Regra 3 — Alterações mínimas

Quando uma tarefa pedir uma alteração específica, modificar somente o necessário para cumprir o pedido.

Não refatorar partes não relacionadas sem necessidade.

## Regra 4 — Não inventar requisitos

Não criar funcionalidades, campos, categorias, regras de negócio ou estruturas que não tenham sido solicitados ou que não possam ser confirmados pela análise do projeto.

Quando uma decisão for indispensável e não estiver definida, sinalizar a necessidade antes de assumir uma solução que possa alterar o comportamento do sistema.

## Regra 5 — Repertórios

Manter Filmes, Séries e Livros integrados à área de Repertórios, além de suas respectivas áreas de mídia.

## Regra 6 — Minha Estante

Não remover a seção Minha Estante.

Qualquer alteração nessa área deve preservar sua finalidade dentro da plataforma.

## Regra 7 — Navegação

Preservar as áreas principais:

- EXPLORAR
- REPERTÓRIO
- CONTA

Manter uma organização visual com espaçamento adequado entre elas quando o CSS estiver sendo trabalhado.

## Regra 8 — Autenticação

Preservar as funcionalidades de:

- Cadastro
- Login
- Conta do usuário

Alterações em outras páginas não devem quebrar o fluxo de autenticação.

## Regra 9 — Registros

Preservar as operações existentes de:

- Cadastro
- Alteração
- Exclusão

Antes de modificar formulários ou consultas, verificar as dependências correspondentes.

## Regra 10 — CSS

A estilização deve ser tratada separadamente da lógica PHP sempre que possível.

Não inserir grandes blocos de CSS diretamente nas páginas PHP quando houver uma estrutura de CSS apropriada para o projeto.

## Regra 11 — Estrutura do projeto

Evitar criar arquivos duplicados.

Antes de criar um novo arquivo, verificar se já existe algum arquivo responsável pela mesma função.

## Regra 12 — Código existente

Respeitar o padrão já utilizado no projeto sempre que possível.

Não reescrever uma página inteira apenas para fazer uma alteração pequena.

## Regra 13 — Segurança

Ao trabalhar com autenticação, formulários ou dados fornecidos pelo usuário, preservar ou melhorar as práticas de segurança existentes.

Não expor senhas ou outros dados sensíveis.

## Regra 14 — Testes após alterações

Depois de modificar uma funcionalidade, verificar se:

- a página continua carregando;
- links e formulários continuam funcionando;
- operações relacionadas continuam disponíveis;
- a alteração não afetou outras áreas do sistema.

## Regra 15 — Comunicação das alterações

Ao finalizar uma tarefa, informar de forma objetiva:

1. quais arquivos foram alterados;
2. o que foi alterado;
3. quais funcionalidades foram preservadas;
4. se existe algum ponto que ainda precisa ser verificado manualmente.

## Regra 16 — Prioridade das fontes

Para entender o funcionamento técnico atual do projeto, a prioridade deve ser:

1. código existente;
2. estrutura de arquivos;
3. `CONTEXTO.md`;
4. `README.md`;
5. `REGRAS.md`.

Os arquivos de contexto explicam decisões do projeto, mas não substituem a análise do código real.
