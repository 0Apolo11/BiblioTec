<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';

$usuarioId = bvExigirLogin();
try {
    $usuario = bvCarregarUsuario($conexao, $usuarioId);
} catch (Throwable $erro) {
    error_log('Falha ao carregar perfil: ' . $erro->getMessage());
    $usuario = null;
}
if (!$usuario) {
    bvIniciarSessao();
    $_SESSION = [];
    session_destroy();
    header('Location: login.html', true, 303);
    exit;
}

$opcoesAvatar = ['leitura' => 'Leitura', 'ensino' => 'Ensino', 'ideias' => 'Ideias', 'escrita' => 'Escrita', 'tecnologia' => 'Tecnologia', 'livro' => 'Livro', 'pesquisa' => 'Pesquisa', 'conquista' => 'Conquista'];
$avatarCookie = $_COOKIE['bv_avatar_' . $usuarioId] ?? '';
$avatarPerfil = is_string($avatarCookie) && isset($opcoesAvatar[$avatarCookie]) ? $avatarCookie : '';
$avatarNavId = $avatarPerfil;
$estanteDisponivel = bvTabelaExiste($conexao, 'estante_obras');
$totalEstante = null;
$totalFavoritos = null;
if ($estanteDisponivel) {
    try {
        $stmt = bvBindExecute($conexao, 'SELECT COUNT(*) AS total FROM estante_obras WHERE id_cliente = ?', [$usuarioId], 'i');
        $totalEstante = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
        mysqli_stmt_close($stmt);
        $stmt = bvBindExecute($conexao, 'SELECT COUNT(*) AS total FROM estante_obras WHERE id_cliente = ? AND favorito = 1', [$usuarioId], 'i');
        $totalFavoritos = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
        mysqli_stmt_close($stmt);
    } catch (Throwable $erro) {
        error_log('Falha ao calcular resumo da estante: ' . $erro->getMessage());
        $totalEstante = $totalFavoritos = null;
    }
}
$mensagem = (($_GET['resultado'] ?? '') === 'salvo') ? 'Seus dados foram atualizados.' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu perfil | Biblioteca Virtual</title>
    <link rel="stylesheet" href="../CSS/catalogo.css">
    <link rel="stylesheet" href="../CSS/perfil.css">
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
    <nav class="links-navegacao" aria-label="Navegação principal"><a href="../Catálogo/catalogo.php">Explore o catálogo</a><a href="estante.php">Minha Estante</a></nav>
    <div class="acoes-cabecalho"><a class="perfil-usuario" href="perfil.php" aria-current="page"><span class="icone-usuario" aria-hidden="true"><?php if ($avatarNavId !== ''): ?><span class="avatar-nav-sprite avatar-nav--<?= htmlspecialchars($avatarNavId, ENT_QUOTES, 'UTF-8') ?>"></span><?php else: ?><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg><?php endif; ?></span><span><?= bvEscapar($usuario['nome_usuario'] ?: $usuario['nome_cliente']) ?></span></a><a href="sair.php">Sair</a></div>
</header>
<main class="catalogo-container perfil-container">
    <?php if ($mensagem): ?><p class="mensagem-perfil" role="status"><?= bvEscapar($mensagem) ?></p><?php endif; ?>
    <section class="perfil-resumo" aria-label="Dados do perfil">
        <div class="avatar-perfil"><span class="avatar-ilustracao <?= $avatarPerfil !== '' ? 'avatar-opcao--' . bvEscapar($avatarPerfil) : 'avatar-padrao' ?>" aria-hidden="true"><?php if ($avatarPerfil === ''): ?><?= bvEscapar(mb_strtoupper(mb_substr((string) ($usuario['nome_cliente'] ?? 'B'), 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></span><a class="avatar-editar-link" href="editar_perfil.php#aparencia-titulo" aria-label="Alterar imagem de perfil">✎</a></div>
        <div class="dados-resumo"><h1><?= bvEscapar($usuario['nome_cliente']) ?></h1><p class="apelido-resumo">@<?= bvEscapar($usuario['nome_usuario'] ?: 'apelido não definido') ?></p><p><?= bvEscapar($usuario['email']) ?></p></div>
        <a class="botao-editar-perfil" href="editar_perfil.php"><span aria-hidden="true">✎</span> Editar perfil</a>
    </section>

    <section class="secao-perfil" aria-labelledby="resumo-jornada-titulo">
        <h2 id="resumo-jornada-titulo">Resumo da sua jornada</h2>
        <div class="estatisticas-perfil">
            <article><span class="icone-estatistica" aria-hidden="true">▣</span><strong><?= $totalEstante === null ? '—' : $totalEstante ?></strong><span>obras na estante</span></article>
            <article><span class="icone-estatistica" aria-hidden="true">☆</span><strong><?= $totalFavoritos === null ? '—' : $totalFavoritos ?></strong><span>favoritos</span></article>
        </div>
        <?php if (!$estanteDisponivel): ?><p class="nota-perfil">O resumo será exibido após a configuração da estante.</p><?php endif; ?>
    </section>

    <section class="secao-perfil acessos-perfil" aria-labelledby="acessos-rapidos-titulo">
        <h2 id="acessos-rapidos-titulo">Acessos rápidos</h2>
        <div class="grade-acessos-perfil">
            <a href="estante.php"><span aria-hidden="true">▤</span><strong>Minha Estante</strong><small>Organize e acompanhe seu progresso</small></a>
            <a href="estante.php?categoria=favoritos"><span aria-hidden="true">☆</span><strong>Favoritos</strong><small>Veja suas obras favoritas</small></a>
            <a href="../Catálogo/catalogo.php"><span aria-hidden="true">⌕</span><strong>Explorar catálogo</strong><small>Encontre novas referências</small></a>
        </div>
    </section>
</main>
<footer class="catalogo-rodape">Biblioteca Virtual · Cultura que vira argumento</footer>
    <script src="../scripts/busca-sugestoes.js?v=1" defer></script>
</body>
</html>
