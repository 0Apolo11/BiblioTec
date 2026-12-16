<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';
$usuarioId = bvExigirLogin();
$avatarNavPermitidos = ['leitura','ensino','ideias','escrita','tecnologia','livro','pesquisa','conquista'];
$avatarNavCookie = $_COOKIE['bv_avatar_' . $usuarioId] ?? '';
$avatarNavId = is_string($avatarNavCookie) && in_array($avatarNavCookie, $avatarNavPermitidos, true) ? $avatarNavCookie : '';
$usuarioNav = bvCarregarUsuario($conexao, $usuarioId);

$categorias = [
    'quero_estudar' => 'Quero estudar',
    'estudando' => 'Estou estudando',
    'estudado' => 'Já estudei',
    'favoritos' => 'Favoritos',
    'repertorios' => 'Repertórios salvos',
];
$categoria = $_GET['categoria'] ?? 'quero_estudar';
if (!is_string($categoria) || !isset($categorias[$categoria])) $categoria = 'quero_estudar';
$paginaRecebida = $_GET['pagina'] ?? '1';
$pagina = is_string($paginaRecebida) && ctype_digit($paginaRecebida) && (int) $paginaRecebida > 0 ? min((int) $paginaRecebida, 100000) : 1;
$porPagina = 12;
$itens = [];
$total = 0;
$erroEstante = '';
$mensagens = [
    'salvo' => 'A estante foi atualizada.',
    'csrf' => 'A sessão expirou. Atualize a página e tente novamente.',
    'obra' => 'Não foi possível localizar essa obra no catálogo.',
    'dados' => 'A ação solicitada não é válida.',
    'migracao' => 'A estante ainda não está disponível. Aplique a migração indicada no projeto.',
];
$resultado = $_GET['resultado'] ?? '';
$mensagemResultado = is_string($resultado) ? ($mensagens[$resultado] ?? '') : '';
$temEstante = bvTabelaExiste($conexao, 'estante_obras');

if (!$temEstante) {
    $erroEstante = 'A estante ainda não está configurada no banco. Aplique a migração Conta/migracao_estante.sql para ativar os salvamentos.';
} elseif ($categoria !== 'repertorios') {
    $filtro = $categoria === 'favoritos' ? 'favorito = 1' : "status = '" . $categoria . "'";
    try {
        $stmtTotal = bvBindExecute($conexao,
            "SELECT COUNT(*) AS total FROM estante_obras WHERE id_cliente = ? AND {$filtro}",
            [$usuarioId], 'i');
        $resultadoTotal = mysqli_stmt_get_result($stmtTotal);
        $total = (int) (mysqli_fetch_assoc($resultadoTotal)['total'] ?? 0);
        mysqli_stmt_close($stmtTotal);

        $temTipoMidia = bvColunaExiste($conexao, 'filmes/documentários', 'tipo_midia');
        $condicaoFilme = $temTipoMidia ? " AND (o.tipo_midia = 'filme' OR o.tipo_midia IS NULL)" : '';
        $ramos = [
            "SELECT e.id_obra AS id, e.tipo_midia AS tipo, o.nome_liv AS titulo, o.autor_liv AS autor, o.`gênero_liv` AS genero, o.imagem_url AS imagem, o.imagem_credito AS credito, o.licenca_imagem AS licenca, o.imagem_fonte_url AS credito_url, NULL AS detalhe, e.status, e.favorito FROM estante_obras e JOIN livros o ON o.id_liv = e.id_obra WHERE e.id_cliente = ? AND e.tipo_midia = 'livro' AND {$filtro}",
            "SELECT e.id_obra AS id, e.tipo_midia AS tipo, o.nome_serie AS titulo, o.diretor_serie AS autor, o.genero_serie AS genero, o.imagem_url AS imagem, o.imagem_credito AS credito, o.licenca_imagem AS licenca, o.imagem_fonte_url AS credito_url, CONCAT_WS(' · ', CASE WHEN o.temporadas_serie > 0 THEN CONCAT('Temporadas: ', o.temporadas_serie) END, NULLIF(o.streaming_serie, '')) AS detalhe, e.status, e.favorito FROM estante_obras e JOIN `séries` o ON o.id_serie = e.id_obra WHERE e.id_cliente = ? AND e.tipo_midia = 'serie' AND {$filtro}",
            "SELECT e.id_obra AS id, e.tipo_midia AS tipo, o.nome_filme AS titulo, o.direcao AS autor, o.genero AS genero, o.imagem_url AS imagem, o.imagem_credito AS credito, o.licenca_imagem AS licenca, o.imagem_fonte_url AS credito_url, CONCAT_WS(' · ', NULLIF(o.dt_lanca, ''), NULLIF(CONCAT('Duração: ', o.duracao), 'Duração: ')) AS detalhe, e.status, e.favorito FROM estante_obras e JOIN `filmes/documentários` o ON o.id_filme = e.id_obra WHERE e.id_cliente = ? AND e.tipo_midia = 'filme'{$condicaoFilme} AND {$filtro}",
        ];
        if ($temTipoMidia) {
            $ramos[] = "SELECT e.id_obra AS id, e.tipo_midia AS tipo, o.nome_filme AS titulo, o.direcao AS autor, o.genero AS genero, o.imagem_url AS imagem, o.imagem_credito AS credito, o.licenca_imagem AS licenca, o.imagem_fonte_url AS credito_url, CONCAT_WS(' · ', NULLIF(o.dt_lanca, ''), NULLIF(CONCAT('Duração: ', o.duracao), 'Duração: ')) AS detalhe, e.status, e.favorito FROM estante_obras e JOIN `filmes/documentários` o ON o.id_filme = e.id_obra WHERE e.id_cliente = ? AND e.tipo_midia = 'documentario' AND o.tipo_midia = 'documentario' AND {$filtro}";
        }
        $params = array_fill(0, count($ramos), $usuarioId);
        $limite = $porPagina;
        $offset = ($pagina - 1) * $porPagina;
        $sql = '(' . implode(') UNION ALL (', $ramos) . ') ORDER BY titulo ASC LIMIT ? OFFSET ?';
        $params[] = $limite;
        $params[] = $offset;
        $stmt = bvBindExecute($conexao, $sql, $params, str_repeat('i', count($params)));
        $res = mysqli_stmt_get_result($stmt);
        while ($linha = mysqli_fetch_assoc($res)) $itens[] = $linha;
        mysqli_stmt_close($stmt);
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $totalPaginas) {
            header('Location: estante.php?categoria=' . rawurlencode($categoria) . '&pagina=' . $totalPaginas, true, 303);
            exit;
        }
    } catch (Throwable $erro) {
        error_log('Falha ao consultar a estante: ' . $erro->getMessage());
        $erroEstante = 'Não foi possível carregar esta seção agora.';
    }
}

$totalPaginas = max(1, (int) ceil($total / $porPagina));
$csrf = bvTokenCsrf();
$statusRotulos = ['quero_estudar' => 'Quero estudar', 'estudando' => 'Estou estudando', 'estudado' => 'Já estudei'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Estante | Biblioteca Virtual</title>
    <link rel="stylesheet" href="../CSS/catalogo.css">
    <link rel="stylesheet" href="../CSS/estante.css">
    <link rel="stylesheet" href="../CSS/busca.css">
</head>
<body class="texto-ampliado">
<header class="catalogo-cabecalho">
    <a class="marca" href="../logado.php" aria-label="Biblioteca Virtual — página inicial"><img class="logo-imagem" src="../imagens/logo-biblioteca.jpeg" alt="Biblioteca Virtual"></a>
    <form class="pesquisa busca-global" role="search" action="../Catálogo/catalogo.php" method="get" data-suggestions-url="../Catálogo/sugestoes.php" data-detail-url="../Catálogo/detalhes.php">
            <label class="sr-only" for="busca-global-input">Pesquise por livros, filmes, séries ou documentários</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="busca-global-input" name="pesquisa" type="search" placeholder="Busque um repertório..." autocomplete="off" aria-autocomplete="list" aria-controls="busca-global-lista" aria-expanded="false">
            <button type="submit" aria-label="Pesquisar">Buscar</button>
            <div class="busca-sugestoes" hidden>
                <div class="busca-sugestoes-lista" id="busca-global-lista" role="listbox" aria-label="Sugestões de obras"></div>
                <a class="busca-ver-todos" href="../Catálogo/catalogo.php" hidden>Ver todos os resultados</a>
            </div>
        </form>
    <nav class="links-navegacao" aria-label="Navegação principal"><a href="../Catálogo/catalogo.php">Explore o catálogo</a></nav>
    <div class="acoes-cabecalho"><a href="sair.php">Sair</a><a class="perfil-usuario" href="perfil.php"><span class="icone-usuario" aria-hidden="true"><?php if ($avatarNavId !== ''): ?><span class="avatar-nav-sprite avatar-nav--<?= htmlspecialchars($avatarNavId, ENT_QUOTES, 'UTF-8') ?>"></span><?php else: ?><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg><?php endif; ?></span><span><?= bvEscapar($usuarioNav['nome_usuario'] ?: $usuarioNav['nome_cliente']) ?></span></a></div>
</header>
<main class="catalogo-container estante-container">
    <section class="catalogo-intro">
        <p class="sobretitulo">SUA ÁREA PESSOAL</p>
        <h1>Minha Estante</h1>
        <p>Organize as obras que quer estudar, acompanhe o progresso e salve seus favoritos.</p>
    </section>

    <nav class="abas-estante" aria-label="Categorias da estante">
        <?php foreach ($categorias as $slug => $rotulo): ?>
            <a href="estante.php?categoria=<?= rawurlencode($slug) ?>" <?= $categoria === $slug ? 'aria-current="page"' : '' ?>><?= bvEscapar($rotulo) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="secao-estante" aria-labelledby="titulo-secao-estante">
        <div class="cabecalho-estante"><h2 id="titulo-secao-estante"><?= bvEscapar($categorias[$categoria]) ?></h2><?php if ($categoria !== 'repertorios' && !$erroEstante): ?><p><?= $total ?> <?= $total === 1 ? 'obra' : 'obras' ?></p><?php endif; ?></div>
        <?php if ($mensagemResultado): ?><p class="aviso-estante" role="status"><?= bvEscapar($mensagemResultado) ?></p><?php endif; ?>
        <?php if ($erroEstante): ?>
            <p class="aviso-estante"><?= bvEscapar($erroEstante) ?></p>
        <?php elseif ($categoria === 'repertorios'): ?>
            <p class="vazio-estante">Ainda não há conteúdos explicativos de repertório cadastrados para salvar. As obras da biblioteca ficam nas outras seções da estante.</p>
        <?php elseif (!$itens): ?>
            <div class="vazio-estante"><p>Esta seção ainda está vazia.</p><a href="../Catálogo/catalogo.php">Explorar o catálogo</a></div>
        <?php else: ?>
            <div class="grade-estante">
                <?php foreach ($itens as $item): ?>
                    <?php $tipo = (string) $item['tipo']; $id = (int) $item['id']; $status = (string) ($item['status'] ?? ''); ?>
                    <article class="cartao-estante">
                        <div class="capa-estante"><?php if (!empty($item['imagem'])): ?><img src="<?= bvEscapar($item['imagem']) ?>" alt="Capa de <?= bvEscapar($item['titulo']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true"><?= bvEscapar(mb_strtoupper(mb_substr($tipo, 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?></div>
                        <div class="corpo-estante">
                            <?php if (!empty($item['credito'])): ?><small class="credito-imagem">Imagem: <?php if (!empty($item['credito_url'])): ?><a href="<?= bvEscapar($item['credito_url']) ?>" target="_blank" rel="noopener noreferrer"><?= bvEscapar($item['credito']) ?></a><?php else: ?><?= bvEscapar($item['credito']) ?><?php endif; ?><?php if (!empty($item['licenca'])): ?> · <?= bvEscapar($item['licenca']) ?><?php endif; ?></small><?php endif; ?>
                            <span class="tipo-estante"><?= bvEscapar($tipo === 'serie' ? 'Série' : ($tipo === 'documentario' ? 'Documentário' : ucfirst($tipo))) ?></span>
                            <h3><?= bvEscapar($item['titulo']) ?></h3>
                            <?php if (!empty($item['autor'])): ?><p><strong><?= $tipo === 'livro' ? 'Autor(a)' : ($tipo === 'serie' ? 'Criação/Direção' : 'Direção') ?>:</strong> <?= bvEscapar($item['autor']) ?></p><?php endif; ?>
                            <?php if (!empty($item['genero'])): ?><p><strong>Gênero:</strong> <?= bvEscapar($item['genero']) ?></p><?php endif; ?>
                            <?php if (!empty($item['detalhe'])): ?><p><?= bvEscapar($item['detalhe']) ?></p><?php endif; ?>
                            <p class="estado-estante"><strong>Status:</strong> <?= bvEscapar($statusRotulos[$status] ?? 'Sem status') ?></p>
                            <a class="link-detalhes" href="../Catálogo/detalhes.php?tipo=<?= rawurlencode($tipo) ?>&amp;id=<?= $id ?>">Ver detalhes</a>
                            <form class="acoes-estante" action="acao_estante.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= bvEscapar($csrf) ?>">
                                <input type="hidden" name="origem" value="estante">
                                <input type="hidden" name="categoria" value="<?= bvEscapar($categoria) ?>">
                                <input type="hidden" name="tipo" value="<?= bvEscapar($tipo) ?>">
                                <input type="hidden" name="id_obra" value="<?= $id ?>">
                                <label for="status-<?= bvEscapar($tipo) ?>-<?= $id ?>">Alterar status</label>
                                <select id="status-<?= bvEscapar($tipo) ?>-<?= $id ?>" name="status">
                                    <?php foreach ($statusRotulos as $valor => $rotulo): ?><option value="<?= bvEscapar($valor) ?>" <?= $status === $valor ? 'selected' : '' ?>><?= bvEscapar($rotulo) ?></option><?php endforeach; ?>
                                </select>
                                <button type="submit" name="operacao" value="status">Salvar status</button>
                                <button type="submit" name="operacao" value="favorito" class="botao-favorito" aria-pressed="<?= (int) $item['favorito'] === 1 ? 'true' : 'false' ?>" aria-label="<?= (int) $item['favorito'] === 1 ? 'Remover dos favoritos' : 'Adicionar aos favoritos' ?>">
                                    <?= (int) $item['favorito'] === 1 ? '★ Favorito' : '☆ Favoritar' ?>
                                </button>
                                <input type="hidden" name="favorito" value="<?= (int) $item['favorito'] === 1 ? '0' : '1' ?>">
                                <?php if ($status !== ''): ?><button type="submit" name="operacao" value="retirar_status" class="botao-secundario">Remover da estante</button><?php endif; ?>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPaginas > 1): ?><nav class="paginacao" aria-label="Paginação da estante">
                <?php if ($pagina > 1): ?><a href="?categoria=<?= rawurlencode($categoria) ?>&amp;pagina=<?= $pagina - 1 ?>" rel="prev">← Anterior</a><?php endif; ?>
                <span>Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                <?php if ($pagina < $totalPaginas): ?><a href="?categoria=<?= rawurlencode($categoria) ?>&amp;pagina=<?= $pagina + 1 ?>" rel="next">Próxima →</a><?php endif; ?>
            </nav><?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<footer class="catalogo-rodape">Biblioteca Virtual · Cultura que vira argumento <div class="credito-tmdb"><a href="https://www.themoviedb.org" target="_blank" rel="noopener"><img src="https://www.themoviedb.org/assets/2/v4/logos/blue_short.svg" alt="The Movie Database"></a><span>This product uses the TMDB API but is not endorsed or certified by TMDB.</span></div></footer>
    <script src="../scripts/busca-sugestoes.js?v=1" defer></script>
</body>
</html>
