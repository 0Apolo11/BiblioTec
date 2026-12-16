<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/buscar.php';
require_once __DIR__ . '/../Conta/autenticacao.php';

function catalogoLinkPagina(int $pagina): string
{
    $params = $_GET;
    $params['pagina'] = $pagina;
    return '?' . http_build_query($params);
}

$rotulosTipo = [
    'livro' => 'Livro',
    'filme' => 'Filme',
    'serie' => 'Série',
    'documentario' => 'Documentário',
];
$catalogoUsuario = null;
$catalogoUsuarioId = bvUsuarioId();
$avatarNavPermitidos = ['leitura','ensino','ideias','escrita','tecnologia','livro','pesquisa','conquista'];
$avatarNavCookie = $_COOKIE['bv_avatar_' . $catalogoUsuarioId] ?? '';
$avatarNavId = is_string($avatarNavCookie) && in_array($avatarNavCookie, $avatarNavPermitidos, true) ? $avatarNavCookie : '';
if ($catalogoUsuarioId > 0) {
    try {
        $catalogoUsuario = bvCarregarUsuario($conexao, $catalogoUsuarioId);
    } catch (Throwable $erroUsuario) {
        error_log('Falha ao carregar a navegação da conta: ' . $erroUsuario->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pesquise livros, filmes, séries e documentários para ampliar seu repertório cultural.">
    <title>Catálogo cultural | Biblioteca Virtual</title>
    <link rel="stylesheet" href="../CSS/catalogo.css">
    <link rel="stylesheet" href="../CSS/busca.css">
</head>
<body class="texto-ampliado">
<header class="catalogo-cabecalho">
    <a class="marca" href="../logado.php" aria-label="Biblioteca Virtual — página inicial"><img class="logo-imagem" src="../imagens/logo-biblioteca.jpeg" alt="Biblioteca Virtual"></a>
    <form class="pesquisa busca-global" role="search" action="catalogo.php" method="get" data-suggestions-url="sugestoes.php" data-detail-url="detalhes.php">
            <label class="sr-only" for="busca-global-input">Pesquise por livros, filmes, séries ou documentários</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="busca-global-input" name="pesquisa" type="search" placeholder="Busque um repertório..." autocomplete="off" aria-autocomplete="list" aria-controls="busca-global-lista" aria-expanded="false">
            <button type="submit" aria-label="Pesquisar">Buscar</button>
            <div class="busca-sugestoes" hidden>
                <div class="busca-sugestoes-lista" id="busca-global-lista" role="listbox" aria-label="Sugestões de obras"></div>
                <a class="busca-ver-todos" href="catalogo.php" hidden>Ver todos os resultados</a>
            </div>
        </form>
    <nav class="links-navegacao" aria-label="Navegação principal">
        <a href="../Conta/estante.php">Minha Estante</a>
    </nav>
    <div class="acoes-cabecalho">
        <?php if ($catalogoUsuario): ?>
            <a href="../Conta/sair.php">Sair</a>
            <a class="perfil-usuario" href="../Conta/perfil.php">
                <span class="icone-usuario" aria-hidden="true"><?php if ($avatarNavId !== ''): ?><span class="avatar-nav-sprite avatar-nav--<?= htmlspecialchars($avatarNavId, ENT_QUOTES, 'UTF-8') ?>"></span><?php else: ?><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg><?php endif; ?></span>
                <span><?= catalogoEscapar($catalogoUsuario['nome_usuario'] ?: $catalogoUsuario['nome_cliente']) ?></span>
            </a>
        <?php else: ?>
            <a href="<?= bvEscapar(bvLinkComRetorno('../Conta/login.html')) ?>">Login</a>
        <?php endif; ?>
    </div>
</header>
<main class="catalogo-container">
    <section class="catalogo-intro">
        <p class="sobretitulo">BIBLIOTECA VIRTUAL · EXPLORAR</p>
        <h1>Encontre sua próxima referência</h1>
        <p>Pesquise em um só lugar livros, filmes, séries e documentários cadastrados na biblioteca.</p>
    </section>

    <div class="catalogo-layout">
    <form class="filtros" action="catalogo.php" method="get">
        <div class="campo campo-pesquisa">
            <label for="pesquisa">Título, autor, diretor ou palavra-chave</label>
            <input id="pesquisa" name="pesquisa" type="search" maxlength="120" value="<?= catalogoEscapar($catalogoPesquisa) ?>" placeholder="Ex.: nome da obra ou pessoa">
        </div>
        <div class="campo">
            <label for="tipo">Tipo de mídia</label>
            <select id="tipo" name="tipo">
                <option value="">Todas as mídias</option>
                <?php foreach ($rotulosTipo as $valor => $rotulo): ?>
                    <option value="<?= catalogoEscapar($valor) ?>" <?= $catalogoTipo === $valor ? 'selected' : '' ?> <?= !in_array($valor, $catalogoTiposDisponiveis, true) ? 'disabled' : '' ?>><?= catalogoEscapar($rotulo) ?><?= !in_array($valor, $catalogoTiposDisponiveis, true) ? ' (requer migração)' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="tema">Tema</label>
            <select id="tema" name="tema" <?= !$catalogoTemasDisponiveis ? 'disabled' : '' ?>>
                <option value="">Todos os temas</option>
                <?php foreach ($catalogoTemas as $tema): ?>
                    <option value="<?= (int) $tema['id_tema'] ?>" <?= $catalogoTema === (int) $tema['id_tema'] ? 'selected' : '' ?>><?= catalogoEscapar($tema['nome_tema']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$catalogoTemasDisponiveis): ?><small>Temas estarão disponíveis após aplicar a migração do catálogo.</small><?php endif; ?>
        </div>
        <div class="campo">
            <label for="genero">Gênero</label>
            <select id="genero" name="genero">
                <option value="">Todos os gêneros</option>
                <?php foreach ($catalogoGeneros as $genero): ?>
                    <option value="<?= catalogoEscapar($genero) ?>" <?= $catalogoGenero === $genero ? 'selected' : '' ?>><?= catalogoEscapar($genero) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="ordem">Ordenar por</label>
            <select id="ordem" name="ordem">
                <option value="relevancia" <?= $catalogoOrdem === 'relevancia' ? 'selected' : '' ?>>Título (A–Z)</option>
                <option value="titulo_desc" <?= $catalogoOrdem === 'titulo_desc' ? 'selected' : '' ?>>Título (Z–A)</option>
                <option value="ano_desc" <?= $catalogoOrdem === 'ano_desc' ? 'selected' : '' ?>>Ano mais recente</option>
                <option value="ano_asc" <?= $catalogoOrdem === 'ano_asc' ? 'selected' : '' ?>>Ano mais antigo</option>
            </select>
        </div>
        <div class="acoes-filtro">
            <button type="submit">Aplicar filtros</button>
            <button class="botao-limpar-filtros" type="button" onclick="window.location.href='catalogo.php'">Limpar filtros</button>
        </div>
    </form>

    <section class="resultados" aria-live="polite">
        <div class="resultado-cabecalho">
            <h2>Obras encontradas</h2>
            <?php if (!$catalogoErro): ?><p><?= $catalogoTotal ?> <?= $catalogoTotal === 1 ? 'obra' : 'obras' ?></p><?php endif; ?>
        </div>

        <?php if ($catalogoErro): ?>
            <p class="aviso vazio"><?= catalogoEscapar($catalogoErro) ?></p>
        <?php elseif (!$catalogoResultados): ?>
            <p class="aviso vazio">Nenhuma obra corresponde aos filtros. Experimente outros termos ou limpe os filtros.</p>
        <?php else: ?>
            <div class="grade-obras">
                <?php foreach ($catalogoResultados as $obra): ?>
                    <article class="obra-card">
                        <div class="obra-capa">
                            <?php if (!empty($obra['imagem'])): ?><img src="<?= catalogoEscapar($obra['imagem']) ?>" alt="Capa de <?= catalogoEscapar($obra['titulo']) ?>" loading="lazy">
                            <?php else: ?><span aria-hidden="true"><?= catalogoEscapar(mb_strtoupper(mb_substr($obra['tipo'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?>
                        </div>
                        <div class="obra-corpo">
                            <span class="obra-tipo"><?= catalogoEscapar($rotulosTipo[$obra['tipo']] ?? $obra['tipo']) ?></span>
                            <?php if (!empty($obra['imagem_credito'])): ?><p class="credito-imagem">Imagem: <?php if (!empty($obra['imagem_fonte_url'])): ?><a href="<?= catalogoEscapar($obra['imagem_fonte_url']) ?>" target="_blank" rel="noopener noreferrer"><?= catalogoEscapar($obra['imagem_credito']) ?></a><?php else: ?><?= catalogoEscapar($obra['imagem_credito']) ?><?php endif; ?><?php if (!empty($obra['licenca_imagem'])): ?> · <?= catalogoEscapar($obra['licenca_imagem']) ?><?php endif; ?></p><?php endif; ?>
                            <h3><?= catalogoEscapar($obra['titulo']) ?></h3>
                            <?php if (!empty($obra['autor'])): ?><p><strong><?= $obra['tipo'] === 'livro' ? 'Autor(a)' : 'Direção' ?>:</strong> <?= catalogoEscapar($obra['autor']) ?></p><?php endif; ?>
                            <?php if (!empty($obra['ano'])): ?><p><strong>Ano:</strong> <?= (int) $obra['ano'] ?></p><?php endif; ?>
                            <?php if (!empty($obra['genero'])): ?><p><strong>Gênero:</strong> <?= catalogoEscapar($obra['genero']) ?></p><?php endif; ?>
                            <?php if (!empty($obra['sinopse'])): ?><p class="sinopse-card"><strong>Sinopse:</strong> <?= catalogoEscapar($obra['sinopse']) ?></p><?php endif; ?>
                            <?php if (!empty($obra['complemento'])): ?><p><?= catalogoEscapar($obra['complemento']) ?></p><?php endif; ?>
                            <a class="link-detalhes" href="detalhes.php?tipo=<?= rawurlencode($obra['tipo']) ?>&amp;id=<?= (int) $obra['id_obra'] ?>">Ver detalhes <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($catalogoTotalPaginas > 1): ?>
                <nav class="paginacao" aria-label="Paginação do catálogo">
                    <?php if ($catalogoPagina > 1): ?><a href="<?= catalogoEscapar(catalogoLinkPagina($catalogoPagina - 1)) ?>" rel="prev">← Anterior</a><?php endif; ?>
                    <span>Página <?= $catalogoPagina ?> de <?= $catalogoTotalPaginas ?></span>
                    <?php if ($catalogoPagina < $catalogoTotalPaginas): ?><a href="<?= catalogoEscapar(catalogoLinkPagina($catalogoPagina + 1)) ?>" rel="next">Próxima →</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    </div>
</main>
<footer class="catalogo-rodape">Biblioteca Virtual · Cultura que vira argumento <div class="credito-tmdb"><a href="https://www.themoviedb.org" target="_blank" rel="noopener"><img src="https://www.themoviedb.org/assets/2/v4/logos/blue_short.svg" alt="The Movie Database"></a><span>This product uses the TMDB API but is not endorsed or certified by TMDB.</span></div></footer>
    <script src="../scripts/busca-sugestoes.js?v=1" defer></script>
</body>
</html>
