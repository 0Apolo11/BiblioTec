<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/buscar.php';
require_once __DIR__ . '/../Conta/autenticacao.php';

$tipoRecebido = $_GET['tipo'] ?? '';
$idRecebido = $_GET['id'] ?? '';
$tiposPermitidos = ['livro', 'filme', 'serie', 'documentario'];
$tipo = is_string($tipoRecebido) && in_array($tipoRecebido, $tiposPermitidos, true) ? $tipoRecebido : '';
$id = is_string($idRecebido) && ctype_digit($idRecebido) ? (int) $idRecebido : 0;
$obra = null;
$temTipoMidia = catalogoColunaExiste($conexao, 'filmes/documentários', 'tipo_midia');
$usuarioNav = null;
$idUsuario = bvUsuarioId();
$avatarNavPermitidos = ['leitura','ensino','ideias','escrita','tecnologia','livro','pesquisa','conquista'];
$avatarNavCookie = $_COOKIE['bv_avatar_' . $idUsuario] ?? '';
$avatarNavId = is_string($avatarNavCookie) && in_array($avatarNavCookie, $avatarNavPermitidos, true) ? $avatarNavCookie : '';
if ($idUsuario > 0) {
    try {
        $usuarioNav = bvCarregarUsuario($conexao, $idUsuario);
    } catch (Throwable $erroUsuario) {
        error_log('Falha ao carregar navegação da conta: ' . $erroUsuario->getMessage());
    }
}

if ($id > 0 && $tipo !== '') {
    $consultas = [
        'livro' => ['SELECT id_liv AS id, nome_liv AS titulo, autor_liv AS autor, `gênero_liv` AS genero, editora AS detalhe, paginas AS extra, sinopse, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, ano_publicacao AS ano FROM livros WHERE id_liv = ?', 'i'],
        'serie' => ['SELECT id_serie AS id, nome_serie AS titulo, diretor_serie AS autor, genero_serie AS genero, streaming_serie AS detalhe, temporadas_serie AS extra, sinopse, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, ano_lancamento AS ano FROM `séries` WHERE id_serie = ?', 'i'],
        'filme' => ['SELECT id_filme AS id, nome_filme AS titulo, direcao AS autor, genero, dt_lanca AS detalhe, duracao AS extra, sinopse, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, COALESCE(ano_lancamento, CASE WHEN dt_lanca REGEXP \'^[0-9]{4}\' THEN CAST(LEFT(dt_lanca, 4) AS UNSIGNED) ELSE NULL END) AS ano FROM `filmes/documentários` WHERE id_filme = ?' . ($temTipoMidia ? " AND (tipo_midia = 'filme' OR tipo_midia IS NULL)" : ''), 'i'],
    ];
    if ($temTipoMidia) {
        $consultas['documentario'] = ["SELECT id_filme AS id, nome_filme AS titulo, direcao AS autor, genero, dt_lanca AS detalhe, duracao AS extra, sinopse, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, COALESCE(ano_lancamento, CASE WHEN dt_lanca REGEXP '^[0-9]{4}' THEN CAST(LEFT(dt_lanca, 4) AS UNSIGNED) ELSE NULL END) AS ano FROM `filmes/documentários` WHERE id_filme = ? AND tipo_midia = 'documentario'", 'i'];
    }
    if (isset($consultas[$tipo])) {
        try {
            [$sql, $bind] = $consultas[$tipo];
            $stmt = catalogoExecutar($conexao, $sql, [$id], $bind);
            $res = mysqli_stmt_get_result($stmt);
            $obra = mysqli_fetch_assoc($res) ?: null;
            mysqli_stmt_close($stmt);
        } catch (Throwable $erro) {
            error_log('Erro ao abrir detalhe do catálogo: ' . $erro->getMessage());
        }
    }
}

$temasObra = [];
if ($obra) {
    $mapas = [
        'livro' => ['livros_temas', 'id_liv', ''],
        'serie' => ['series_temas', 'id_serie', ''],
        'filme' => ['midias_temas', 'id_filme', " AND m.tipo_midia = 'filme'"],
        'documentario' => ['midias_temas', 'id_filme', " AND m.tipo_midia = 'documentario'"],
    ];
    if (isset($mapas[$tipo]) && catalogoTabelaExiste($conexao, 'temas') && catalogoTabelaExiste($conexao, $mapas[$tipo][0])) {
        [$mapa, $coluna, $tipoExtra] = $mapas[$tipo];
        try {
            $sqlTemas = "SELECT t.nome_tema FROM `{$mapa}` AS m JOIN temas AS t ON t.id_tema = m.id_tema WHERE m.`{$coluna}` = ?{$tipoExtra} AND m.id_tema IN (1,4,9,11,18,22,28,29,171) ORDER BY t.nome_tema";
            $stmtTemas = catalogoExecutar($conexao, $sqlTemas, [$id], 'i');
            $resTemas = mysqli_stmt_get_result($stmtTemas);
            while ($linha = mysqli_fetch_assoc($resTemas)) $temasObra[] = $linha['nome_tema'];
            mysqli_stmt_close($stmtTemas);
        } catch (Throwable $erro) {
            error_log('Erro ao carregar temas da obra: ' . $erro->getMessage());
        }
    }
}

$estanteDisponivel = bvTabelaExiste($conexao, 'estante_obras');
$vinculo = $obra && $idUsuario > 0 && $estanteDisponivel ? bvObterVinculo($conexao, $idUsuario, $tipo, $id) : null;
$nomesTipos = ['livro' => 'Livro', 'filme' => 'Filme', 'serie' => 'Série', 'documentario' => 'Documentário'];
$statusRotulos = ['quero_estudar' => 'Quero estudar', 'estudando' => 'Estou estudando', 'estudado' => 'Já estudei'];
$mensagens = ['salvo' => 'Sua estante foi atualizada.', 'csrf' => 'A sessão expirou. Recarregue a página e tente novamente.', 'obra' => 'A obra não foi encontrada.', 'dados' => 'A ação solicitada não é válida.', 'migracao' => 'Não foi possível salvar. A estante ainda não foi configurada no banco.'];
$resultadoRecebido = $_GET['resultado'] ?? '';
$mensagem = is_string($resultadoRecebido) ? ($mensagens[$resultadoRecebido] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $obra ? catalogoEscapar($obra['titulo']) . ' | Biblioteca Virtual' : 'Obra não encontrada | Biblioteca Virtual' ?></title>
    <link rel="stylesheet" href="../CSS/catalogo.css">
    <link rel="stylesheet" href="../CSS/busca.css">
</head>
<body class="texto-ampliado">
<header class="catalogo-cabecalho"><a class="marca" href="../logado.php" aria-label="Biblioteca Virtual — página inicial"><img class="logo-imagem" src="../imagens/logo-biblioteca.jpeg" alt="Biblioteca Virtual"></a><form class="pesquisa busca-global" role="search" action="catalogo.php" method="get" data-suggestions-url="sugestoes.php" data-detail-url="detalhes.php">
            <label class="sr-only" for="busca-global-input">Pesquise por livros, filmes, séries ou documentários</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="busca-global-input" name="pesquisa" type="search" placeholder="Busque um repertório..." autocomplete="off" aria-autocomplete="list" aria-controls="busca-global-lista" aria-expanded="false">
            <button type="submit" aria-label="Pesquisar">Buscar</button>
            <div class="busca-sugestoes" hidden>
                <div class="busca-sugestoes-lista" id="busca-global-lista" role="listbox" aria-label="Sugestões de obras"></div>
                <a class="busca-ver-todos" href="catalogo.php" hidden>Ver todos os resultados</a>
            </div>
        </form>
    <nav class="links-navegacao" aria-label="Navegação principal"><a href="catalogo.php">Explore o catálogo</a><a href="../Conta/estante.php">Minha Estante</a></nav><div class="acoes-cabecalho"><?php if ($idUsuario > 0): ?><a class="perfil-usuario" href="../Conta/perfil.php"><span class="icone-usuario" aria-hidden="true"><?php if ($avatarNavId !== ''): ?><span class="avatar-nav-sprite avatar-nav--<?= htmlspecialchars($avatarNavId, ENT_QUOTES, 'UTF-8') ?>"></span><?php else: ?><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg><?php endif; ?></span><span><?= bvEscapar($usuarioNav['nome_usuario'] ?? $usuarioNav['nome_cliente'] ?? '') ?></span></a><a href="../Conta/sair.php">Sair</a><?php else: ?><a href="<?= bvEscapar(bvLinkComRetorno('../Conta/login.html')) ?>">Login</a><?php endif; ?></div></header>
<main class="catalogo-container">
    <?php if (!$obra): ?>
        <section class="detalhe-obra"><p class="sobretitulo">DETALHES DA OBRA</p><h1>Obra não encontrada</h1><p>O endereço está inválido ou a obra não está mais cadastrada.</p><a class="botao-principal" href="catalogo.php">Voltar ao catálogo</a></section>
    <?php else: ?>
        <article class="detalhe-obra detalhe-com-capa">
            <div class="detalhe-capa"><?php if (!empty($obra['imagem'])): ?><img src="<?= catalogoEscapar($obra['imagem']) ?>" alt="Capa de <?= catalogoEscapar($obra['titulo']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true"><?= catalogoEscapar(mb_strtoupper(mb_substr($nomesTipos[$tipo], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?></div>
            <div class="detalhe-conteudo">
                <p class="sobretitulo"><?= catalogoEscapar($nomesTipos[$tipo]) ?></p>
                <h1><?= catalogoEscapar($obra['titulo']) ?></h1>
                <?php if (!empty($obra['autor'])): ?><p><strong><?= $tipo === 'livro' ? 'Autor(a)' : ($tipo === 'serie' ? 'Criação/Direção' : 'Direção') ?>:</strong> <?= catalogoEscapar($obra['autor']) ?></p><?php endif; ?>
                <?php if (!empty($obra['genero'])): ?><p><strong>Gênero:</strong> <?= catalogoEscapar($obra['genero']) ?></p><?php endif; ?>
                <?php if (!empty($obra['detalhe'])): ?><p><strong><?= $tipo === 'livro' ? 'Editora' : ($tipo === 'serie' ? 'Streaming' : 'Lançamento') ?>:</strong> <?= catalogoEscapar($obra['detalhe']) ?></p><?php endif; ?>
                <?php if (!empty($obra['extra'])): ?><p><strong><?= $tipo === 'livro' ? 'Páginas' : ($tipo === 'serie' ? 'Temporadas' : 'Duração') ?>:</strong> <?= catalogoEscapar($obra['extra']) ?></p><?php endif; ?>
                <?php if ($temasObra): ?><div class="temas-obra"><strong>Temas relacionados:</strong><ul><?php foreach ($temasObra as $tema): ?><li><?= catalogoEscapar($tema) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if (!empty($obra['ano'])): ?><p><strong>Ano:</strong> <?= (int) $obra['ano'] ?></p><?php endif; ?>
                <?php if (!empty($obra['sinopse'])): ?><p class="nota-detalhe"><strong>Sinopse:</strong> <?= catalogoEscapar($obra['sinopse']) ?></p><?php endif; ?>
                <?php if (!empty($obra['imagem_credito'])): ?><p class="credito-imagem">Crédito da imagem: <?php if (!empty($obra['imagem_fonte_url'])): ?><a href="<?= catalogoEscapar($obra['imagem_fonte_url']) ?>" target="_blank" rel="noopener noreferrer"><?= catalogoEscapar($obra['imagem_credito']) ?></a><?php else: ?><?= catalogoEscapar($obra['imagem_credito']) ?><?php endif; ?><?php if (!empty($obra['licenca_imagem'])): ?> · <?= catalogoEscapar($obra['licenca_imagem']) ?><?php endif; ?></p><?php endif; ?>
                <?php if (!empty($obra['fonte_dados'])): ?><p class="fonte-obra">Fonte: <?php if (!empty($obra['url_fonte'])): ?><a href="<?= catalogoEscapar($obra['url_fonte']) ?>" target="_blank" rel="noopener noreferrer"><?= catalogoEscapar($obra['fonte_dados']) ?></a><?php else: ?><?= catalogoEscapar($obra['fonte_dados']) ?><?php endif; ?></p><?php endif; ?>

                <?php if ($mensagem): ?><p class="feedback-detalhe" role="status"><?= catalogoEscapar($mensagem) ?></p><?php endif; ?>
                <section class="acoes-obra" aria-labelledby="acoes-obra-titulo">
                    <h2 id="acoes-obra-titulo">Minha Estante</h2>
                    <?php if ($idUsuario <= 0): ?>
                        <p><a href="<?= bvEscapar(bvLinkComRetorno('../Conta/login.html')) ?>">Entre na sua conta</a> ou <a href="<?= bvEscapar(bvLinkComRetorno('../Conta/Cad.html')) ?>">cadastre-se</a> para salvar esta obra e organizar seu estudo.</p>
                    <?php elseif (!$estanteDisponivel): ?>
                        <p>A estante será habilitada após a configuração do banco.</p>
                    <?php else: ?>
                        <p><?= $vinculo && !empty($vinculo['status']) ? 'Status atual: ' . catalogoEscapar($statusRotulos[$vinculo['status']] ?? $vinculo['status']) : 'Esta obra ainda não tem status na sua estante.' ?></p>
                        <form class="acoes-obra-form" action="../Conta/acao_estante.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= catalogoEscapar(bvTokenCsrf()) ?>">
                            <input type="hidden" name="origem" value="detalhe">
                            <input type="hidden" name="tipo" value="<?= catalogoEscapar($tipo) ?>">
                            <input type="hidden" name="id_obra" value="<?= $id ?>">
                            <label for="status-obra">Status de acompanhamento</label>
                            <select id="status-obra" name="status">
                                <?php foreach ($statusRotulos as $valor => $rotulo): ?><option value="<?= catalogoEscapar($valor) ?>" <?= ($vinculo['status'] ?? '') === $valor ? 'selected' : '' ?>><?= catalogoEscapar($rotulo) ?></option><?php endforeach; ?>
                            </select>
                            <button class="botao-principal" type="submit" name="operacao" value="status">Salvar na estante</button>
                            <input type="hidden" name="favorito" value="<?= !empty($vinculo['favorito']) ? '0' : '1' ?>">
                            <button class="botao-favorito" type="submit" name="operacao" value="favorito" aria-pressed="<?= !empty($vinculo['favorito']) ? 'true' : 'false' ?>"><?= !empty($vinculo['favorito']) ? '★ Remover dos favoritos' : '☆ Adicionar aos favoritos' ?></button>
                            <?php if (!empty($vinculo['status'])): ?><button class="botao-secundario" type="submit" name="operacao" value="retirar_status">Remover status da estante</button><?php endif; ?>
                        </form>
                    <?php endif; ?>
                </section>
                <a class="botao-principal voltar-detalhe" href="catalogo.php">Voltar ao catálogo</a>
            </div>
        </article>
    <?php endif; ?>
</main>
<footer class="catalogo-rodape">Biblioteca Virtual · Cultura que vira argumento <div class="credito-tmdb"><a href="https://www.themoviedb.org" target="_blank" rel="noopener"><img src="https://www.themoviedb.org/assets/2/v4/logos/blue_short.svg" alt="The Movie Database"></a><span>This product uses the TMDB API but is not endorsed or certified by TMDB.</span></div></footer>
    <script src="../scripts/busca-sugestoes.js?v=1" defer></script>
</body>
</html>
