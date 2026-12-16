<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Conta/autenticacao.php';

$idUsuario = bvExigirLogin('Conta/login.html');
try {
    $usuarioAtual = bvCarregarUsuario($conexao, $idUsuario);
} catch (Throwable $erro) {
    error_log('Falha ao carregar a conta autenticada: ' . $erro->getMessage());
    $usuarioAtual = null;
}
if (!$usuarioAtual) {
    bvIniciarSessao();
    $_SESSION = [];
    session_destroy();
    header('Location: Conta/login.html', true, 303);
    exit;
}
$nome_usuario = trim((string) $usuarioAtual['nome_usuario']) ?: (string) $usuarioAtual['nome_cliente'];
$avatarNavPermitidos = ['leitura','ensino','ideias','escrita','tecnologia','livro','pesquisa','conquista'];
$avatarNavCookie = $_COOKIE['bv_avatar_' . $idUsuario] ?? '';
$avatarNavId = is_string($avatarNavCookie) && in_array($avatarNavCookie, $avatarNavPermitidos, true) ? $avatarNavCookie : '';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#123c62">
    <meta name="description" content="Explore livros, filmes, séries e documentários para ampliar seu repertório cultural e construir argumentos para a redação.">
    <title>Biblioteca Virtual </title>
    <link rel="stylesheet" href="CSS/Home.css">
    <link rel="stylesheet" href="CSS/busca.css">
</head>
<body id="topo" class="texto-ampliado">
    <header class="site-header">
        <a class="logo" href="logado.php" aria-label="Biblioteca Virtual — página inicial">
            <img class="logo-imagem" src="imagens/logo-biblioteca.jpeg" alt="Biblioteca Virtual">
        </a>
        <form class="pesquisa busca-global" role="search" action="Catálogo/catalogo.php" method="get" data-suggestions-url="Catálogo/sugestoes.php" data-detail-url="Catálogo/detalhes.php">
            <label class="sr-only" for="campo-pesquisa">Pesquise por livros, filmes, séries ou documentários</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="campo-pesquisa" name="pesquisa" type="search" placeholder="Busque um repertório..." autocomplete="off" aria-autocomplete="list" aria-controls="sugestoes-catalogo" aria-expanded="false">
            <button type="submit" aria-label="Pesquisar">Buscar</button>
            <div class="busca-sugestoes" hidden>
                <div class="busca-sugestoes-lista" id="sugestoes-catalogo" role="listbox" aria-label="Sugestões de obras"></div>
                <a class="busca-ver-todos" href="Catálogo/catalogo.php" hidden>Ver todos os resultados</a>
            </div>
        </form>

        <nav class="navegacao" aria-label="Navegação principal">
            <details class="menu-dropdown">
                <summary>Encontre seu repertório</summary>
                <div class="menu-dropdown-lista">
                    <a href="Catálogo/catalogo.php?tipo=livro">Livros</a>
                    <a href="Catálogo/catalogo.php?tipo=filme">Filmes</a>
                    <a href="Catálogo/catalogo.php?tipo=serie">Séries</a>
                    <a href="Catálogo/catalogo.php?tipo=documentario">Documentários</a>
                </div>
            </details>
            <details class="menu-dropdown">
                <summary>Temas para redação</summary>
                <div class="menu-dropdown-lista temas-lista">
                    <a href="Catálogo/catalogo.php?tema=29">Antirracismo</a>
                    <a href="Catálogo/catalogo.php?tema=9">Desigualdade social</a>
                    <a href="Catálogo/catalogo.php?tema=4">Direito à moradia</a>
                    <a href="Catálogo/catalogo.php?tema=18">Direitos humanos</a>
                    <a href="Catálogo/catalogo.php?tema=171">Educação</a>
                    <a href="Catálogo/catalogo.php?tema=1">Mulher</a>
                    <a href="Catálogo/catalogo.php?tema=28">Racismo</a>
                    <a href="Catálogo/catalogo.php?tema=22">Sociedade</a>
                    <a href="Catálogo/catalogo.php?tema=11">Violência</a>
                </div>
            </details>
            <a href="Catálogo/catalogo.php">Explore o catálogo</a>
            <a href="Conta/estante.php">Minha Estante</a>
            <a href="Conta/sair.php">Sair</a>
        </nav>

        <div class="acoes-conta">
            <a class="perfil-usuario" href="Conta/perfil.php" aria-label="Abrir perfil de <?= htmlspecialchars($nome_usuario, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($avatarNavId !== ''): ?><span class="foto-perfil avatar-nav-sprite avatar-nav--<?= htmlspecialchars($avatarNavId, ENT_QUOTES, 'UTF-8') ?>"></span><?php else: ?><span class="foto-perfil avatar-nav-padrao"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg></span><?php endif; ?>
                <span><?= htmlspecialchars($nome_usuario, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </header>

    <main>
        <section class="boas-vindas" aria-labelledby="titulo-principal">
            <div class="boas-vindas-conteudo">
                <span class="eyebrow">CULTURA QUE VIRA ARGUMENTO</span>
                <h1 id="titulo-principal">Boas ideias começam com <span>boas referências.</span></h1>
                <p>Encontre histórias, perspectivas e repertórios culturais para levar mais profundidade à sua redação.</p>
                <a class="botao-destaque" href="Catálogo/catalogo.php">Conheça o catálogo <span aria-hidden="true">→</span></a>
            </div>
            <div class="ilustracao-livros"><img src="imagens/Ilustração Mágica do Conhecimento em Aquarela.png" alt="Ilustração de livros, ideias e conhecimento"></div>
        </section>

        <section class="catalogo-section" id="catalogo" aria-labelledby="titulo-catalogo">
            <div class="secao-intro" id="repertorios">
                <div>
                    <span class="eyebrow">UM UNIVERSO DE REFERÊNCIAS</span>
                    <h2 id="titulo-catalogo">Encontre seu repertório</h2>
                </div>
                <p>Explore diferentes formatos e descubra novas perspectivas.</p>
            </div>

            <div class="grade-midias" id="grade-midias">
                <article class="midia-card livros" id="livros" data-search="livros livro leitura literatura obras autores repertório">
                    <div class="card-arte arte-livros"><img src="imagens/destaques/torto_arado.jpg" alt="Capa do livro Torto Arado, de Itamar Vieira Junior"></div>
                    <div class="card-conteudo">
                        <span class="card-categoria">PALAVRAS E IDEIAS</span>
                        <h3>Livros em destaque</h3>
                        <div class="obra-info">
                            <h4>Torto Arado</h4>
                            <p><strong>Autor:</strong> Itamar Vieira Junior</p>
                            <p><strong>Sinopse:</strong> No sertão baiano, as irmãs Bibiana e Belonísia encontram uma faca antiga; um acidente transforma suas vidas e as une numa história de resistência, terra e memória.</p>
                        </div>
                        <a href="Catálogo/catalogo.php?tipo=livro" class="card-link card-link-botao">Explorar livros <span aria-hidden="true">→</span></a>
                    </div>
                </article>

                <article class="midia-card filmes" id="filmes" data-search="filme filmes cinema repertório audiovisual histórias">
                    <div class="card-arte arte-filmes"><img src="imagens/destaques/devoradores_de_estrelas.jpg" alt="Cartaz do filme Devoradores de Estrelas"></div>
                    <div class="card-conteudo">
                        <span class="card-categoria">HISTÓRIAS NA TELA</span>
                        <h3>Filmes em destaque</h3>
                        <div class="obra-info">
                            <h4>Devoradores de Estrelas</h4>
                            <p><strong>Autor:</strong> Andy Weir (romance original)</p>
                            <p><strong>Sinopse:</strong> O professor Ryland Grace desperta sozinho numa nave, sem memória, e precisa descobrir como salvar a Terra quando o Sol começa a perder seu brilho.</p>
                        </div>
                        <a href="Catálogo/catalogo.php?tipo=filme" class="card-link card-link-botao">Explorar filmes <span aria-hidden="true">→</span></a>
                    </div>
                </article>

                <article class="midia-card series" id="series" data-search="série séries seriados episódios repertório audiovisual">
                    <div class="card-arte arte-series"><img src="imagens/destaques/breaking_bread.jpg" alt="Cartaz da série Breaking Bad"></div>
                    <div class="card-conteudo">
                        <span class="card-categoria">NARRATIVAS EM EPISÓDIOS</span>
                        <h3>Séries em destaque</h3>
                        <div class="obra-info">
                            <h4>Breaking Bad</h4>
                            <p><strong>Criador:</strong> Vince Gilligan</p>
                            <p><strong>Sinopse:</strong> Após receber um diagnóstico terminal, o professor de química Walter White passa a produzir e vender metanfetamina com um antigo aluno para garantir o futuro financeiro da família.</p>
                        </div>
                        <a href="Catálogo/catalogo.php?tipo=serie" class="card-link card-link-botao">Explorar séries <span aria-hidden="true">→</span></a>
                    </div>
                </article>

                <article class="midia-card documentarios" id="documentarios" data-search="documentário documentários documentario documentarios fatos realidade repertório">
                    <div class="card-arte arte-documentarios"><img src="imagens/destaques/senna.jpg" alt="Cartaz do documentário Senna"></div>
                    <div class="card-conteudo">
                        <span class="card-categoria">HISTÓRIAS REAIS</span>
                        <h3>Documentários em destaque</h3>
                        <div class="obra-info">
                            <h4>Senna</h4>
                            <p><strong>Direção:</strong> Asif Kapadia</p>
                            <p><strong>Sinopse:</strong> Retrato da trajetória de Ayrton Senna, de sua ascensão na Fórmula 1 à rivalidade com Alain Prost, destacando sua busca pela perfeição e sua relação com o Brasil.</p>
                        </div>
                        <a href="Catálogo/catalogo.php?tipo=documentario" class="card-link card-link-botao">Explorar documentários <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            </div>
            <p class="sem-resultados" id="sem-resultados" hidden>Nenhum tipo de repertório encontrado. Tente outra busca.</p>
        </section>

    </main>


    <script src="scripts/busca-sugestoes.js?v=1" defer></script>
</body>
</html>


