<?php
declare(strict_types=1);

// Carga técnica de execução manual. Não possui rota web nem é chamada pelo catálogo.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';
mysqli_set_charset($conexao, 'utf8mb4');

if (!in_array('--confirmar', $argv ?? [], true)) {
    fwrite(STDERR, "Esta rotina consulta APIs e grava obras no catálogo. Execute com --confirmar para prosseguir.\n");
    exit(2);
}

$obras = [
    'livro' => [
        'Torto Arado', 'Quarto de Despejo', 'Vidas Secas', 'O Cortiço', 'Dom Casmurro',
        'Capitães da Areia', 'A Hora da Estrela', 'Os Sertões', 'Macunaíma', 'Ponciá Vicêncio',
        'O Avesso da Pele', 'Ideias para Adiar o Fim do Mundo', 'A Queda do Céu', 'Ensaio sobre a Cegueira',
        '1984', 'Admirável Mundo Novo', 'A Revolução dos Bichos', 'O Conto da Aia', 'Persépolis',
        'Pequeno Manual Antirracista', 'Racismo Estrutural', 'A Bolsa Amarela', 'O Quinze', 'O Alienista',
        'Morte e Vida Severina',
    ],
    'filme' => [
        'Bacurau', 'Que Horas Ela Volta?', 'Central do Brasil', 'Cidade de Deus', 'O Auto da Compadecida',
        'Estrelas Além do Tempo', 'O Menino que Descobriu o Vento', 'Não Olhe Para Cima', 'Parasita',
        '12 Anos de Escravidão', 'Interestelar', 'WALL·E', 'A Onda', 'Entre os Muros da Escola',
        'Hoje Eu Quero Voltar Sozinho', 'Marighella', 'Cabra Marcado para Morrer', 'Ainda Estou Aqui',
        'O Som ao Redor', 'A Teoria de Tudo', 'O Jogo da Imitação', 'Spotlight', 'Ela', 'Matrix',
        'Sociedade dos Poetas Mortos',
    ],
    'serie' => [
        'Sob Pressão', 'Segunda Chamada', 'Sintonia', '3%', 'Black Mirror', 'Chernobyl', 'The Wire',
        'Years and Years', 'The Handmaid’s Tale', 'Olhos que Condenam', 'Unorthodox', 'The Crown',
        'Maid', 'Euphoria', 'This Is Us', 'Anne with an E', 'Orange Is the New Black', 'The Good Place',
        'Atypical', 'The Last of Us', 'Breaking Bad', 'The Bear', 'Mr. Robot', 'Pose', 'Unbelievable',
    ],
    'documentario' => [
        'Senna', 'Democracia em Vertigem', 'Ilha das Flores', 'A 13ª Emenda', 'O Dilema das Redes',
        'Nosso Planeta', 'Cowspiracy', 'Before the Flood', 'Uma Verdade Inconveniente', 'Oceanos',
        'Terráqueos', 'O Sal da Terra', 'Edifício Master', 'Notícias de uma Guerra Particular',
        'Pro Dia Nascer Feliz', 'AmarElo: É Tudo Pra Ontem', 'The Game Changers', 'Human Flow',
        'Cinco Câmeras Quebradas', 'Citizenfour', 'O Ato de Matar', 'Minimalismo', 'O Começo da Vida',
        'Elena', 'Lixo Extraordinário',
    ],
];

function apiJson(string $url, array $headers = []): ?array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'BibliotecaVirtualCatalog/1.0 (carga inicial educacional)',
        CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $headers),
    ]);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if (!is_string($body) || $status < 200 || $status >= 300) {
        fwrite(STDERR, "API indisponível (HTTP {$status}): " . ($error ?: $url) . "\n");
        return null;
    }
    $json = json_decode($body, true);
    return is_array($json) ? $json : null;
}

function wikidata(string $action, array $params): ?array
{
    $query = http_build_query(array_merge(['action' => $action, 'format' => 'json', 'origin' => '*'], $params));
    return apiJson('https://www.wikidata.org/w/api.php?' . $query);
}

function wikidataEntity(string $qid): ?array
{
    if (!preg_match('/^Q[1-9][0-9]*$/', $qid)) return null;
    $response = apiJson('https://www.wikidata.org/wiki/Special:EntityData/' . $qid . '.json');
    return $response['entities'][$qid] ?? null;
}

function wikiSummary(string $title): ?array
{
    $paginasAlternativas = [
        '1984' => '1984 (livro)',
        'Persépolis' => 'Persépolis (banda desenhada)',
        'Racismo Estrutural' => 'Racismo Estrutural (livro)',
    ];
    $titulosPagina = isset($paginasAlternativas[$title]) ? [$paginasAlternativas[$title], $title] : [$title];
    foreach ($titulosPagina as $tituloPagina) {
        foreach (['pt', 'en'] as $language) {
            $url = 'https://' . $language . '.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode(str_replace(' ', '_', $tituloPagina));
            $result = apiJson($url, ['Api-User-Agent: BibliotecaVirtualCatalog/1.0 (projeto educacional)']);
            if (is_array($result) && !empty($result['extract']) && !empty($result['content_urls']['desktop']['page'])) {
                return $result;
            }
        }
    }
    return null;
}

function imagemCommons(string $arquivo): ?array
{
    $query = http_build_query([
        'action' => 'query', 'format' => 'json', 'prop' => 'imageinfo',
        'iiprop' => 'url|extmetadata', 'iiurlwidth' => 480,
        'titles' => 'File:' . $arquivo,
    ]);
    $response = apiJson('https://commons.wikimedia.org/w/api.php?' . $query, ['Api-User-Agent: BibliotecaVirtualCatalog/1.0 (projeto educacional)']);
    foreach (($response['query']['pages'] ?? []) as $page) {
        $info = $page['imageinfo'][0] ?? null;
        if (!is_array($info)) continue;
        $metadata = $info['extmetadata'] ?? [];
        $license = trim(strip_tags((string) ($metadata['LicenseShortName']['value'] ?? '')));
        if (!preg_match('/^(CC0|Public domain|CC BY(?:-SA)?(?: 3\.0| 4\.0)?)$/i', $license)) continue;
        $artist = trim(strip_tags((string) ($metadata['Artist']['value'] ?? 'Autor não identificado')));
        if (stripos($artist, 'unknown author') !== false) $artist = 'Autor desconhecido';
        $artist = preg_replace('/\s+/u', ' ', $artist) ?? $artist;
        $artist = mb_substr($artist, 0, 250, 'UTF-8');
        return [
            'url' => $info['thumburl'] ?? $info['url'] ?? null,
            'credit' => $artist !== '' ? $artist : 'Autor não identificado',
            'license' => $license,
            'page' => $info['descriptionurl'] ?? null,
        ];
    }
    return null;
}

function gerarCapa(string $tipo, string $chave, string $titulo, string $responsavel): string
{
    $siteRoot = dirname(__DIR__);
    $pasta = $siteRoot . DIRECTORY_SEPARATOR . 'imagens' . DIRECTORY_SEPARATOR . 'capas-geradas';
    if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de imagens de identificação.');
    }
    $nomeArquivo = $tipo . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $chave) . '.svg';
    $tituloSvg = htmlspecialchars($titulo, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $responsavelSvg = htmlspecialchars($responsavel, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $tipoSvg = htmlspecialchars(ucfirst($tipo), ENT_QUOTES | ENT_XML1, 'UTF-8');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 720" role="img" aria-labelledby="t d"><title id="t">' . $tituloSvg . '</title><desc id="d">Arte de identificação criada para a Biblioteca Virtual; não é a capa oficial.</desc><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#123c62"/><stop offset="1" stop-color="#347f9b"/></linearGradient></defs><rect width="480" height="720" fill="url(#g)"/><path d="M35 80h410M35 640h410" stroke="#dcecf2" stroke-opacity=".65"/><text x="42" y="135" fill="#dcecf2" font-family="Arial,sans-serif" font-size="20" letter-spacing="4">' . $tipoSvg . '</text><foreignObject x="42" y="190" width="396" height="300"><div xmlns="http://www.w3.org/1999/xhtml" style="color:#fff;font:bold 42px/1.14 Arial,sans-serif;overflow-wrap:anywhere">' . $tituloSvg . '</div></foreignObject><text x="42" y="535" fill="#e6f2f5" font-family="Arial,sans-serif" font-size="23">' . $responsavelSvg . '</text><text x="42" y="675" fill="#dcecf2" font-family="Arial,sans-serif" font-size="14">ARTE DE IDENTIFICAÇÃO · NÃO OFICIAL</text></svg>';
    file_put_contents($pasta . DIRECTORY_SEPARATOR . $nomeArquivo, $svg, LOCK_EX);
    return '../imagens/capas-geradas/' . $nomeArquivo;
}

function jaExiste(string $tabela, string $titulo, string $fonte, string $idExterno, string $tipo = ''): bool
{
    global $conexao;
    $campoTitulo = $tabela === 'livros' ? 'nome_liv' : ($tabela === 'séries' ? 'nome_serie' : 'nome_filme');
    $tipoSql = $tabela === 'filmes/documentários' ? ' AND tipo_midia = ?' : '';
    $sql = "SELECT 1 FROM `{$tabela}` WHERE (fonte_dados = ? AND id_externo = ?) OR LOWER(TRIM(`{$campoTitulo}`)) = LOWER(TRIM(?)){$tipoSql} LIMIT 1";
    $stmt = mysqli_prepare($conexao, $sql);
    $types = 'sss' . ($tipoSql ? 's' : '');
    $args = [$types, &$fonte, &$idExterno, &$titulo];
    if ($tipoSql) $args[] = &$tipo;
    call_user_func_array([$stmt, 'bind_param'], $args);
    mysqli_stmt_execute($stmt);
    $found = mysqli_stmt_get_result($stmt);
    $exists = $found && mysqli_num_rows($found) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}

function bindValores(mysqli_stmt $stmt, string $tipos, array &$valores): void
{
    $argumentos = [$tipos];
    foreach ($valores as $indice => &$valor) $argumentos[] = &$valor;
    unset($valor);
    if (!call_user_func_array([$stmt, 'bind_param'], $argumentos)) {
        throw new RuntimeException('Não foi possível vincular os dados da obra.');
    }
}

function gravarTemas(string $tipo, int $idObra, array $nomes): void
{
    global $conexao;
    $mapas = ['livro' => ['livros_temas', 'id_liv'], 'serie' => ['series_temas', 'id_serie'], 'filme' => ['midias_temas', 'id_filme'], 'documentario' => ['midias_temas', 'id_filme']];
    if (!isset($mapas[$tipo])) return;
    [$tabela, $campo] = $mapas[$tipo];
    $stmtTema = mysqli_prepare($conexao, 'INSERT INTO temas (nome_tema) VALUES (?) ON DUPLICATE KEY UPDATE id_tema = LAST_INSERT_ID(id_tema)');
    $stmtVinculo = mysqli_prepare($conexao, "INSERT IGNORE INTO `{$tabela}` (`{$campo}`, id_tema" . ($tabela === 'midias_temas' ? ', tipo_midia' : '') . ') VALUES (?,?' . ($tabela === 'midias_temas' ? ',?' : '') . ')');
    foreach (array_unique($nomes) as $nome) {
        $nome = trim(strip_tags((string) $nome));
        if ($nome === '') continue;
        $nome = mb_substr($nome, 0, 100, 'UTF-8');
        mysqli_stmt_bind_param($stmtTema, 's', $nome);
        mysqli_stmt_execute($stmtTema);
        $idTema = (int) mysqli_stmt_insert_id($stmtTema);
        if ($idTema <= 0) continue;
        if ($tabela === 'midias_temas') {
            mysqli_stmt_bind_param($stmtVinculo, 'iis', $idObra, $idTema, $tipo);
        } else {
            mysqli_stmt_bind_param($stmtVinculo, 'ii', $idObra, $idTema);
        }
        mysqli_stmt_execute($stmtVinculo);
    }
    mysqli_stmt_close($stmtTema);
    mysqli_stmt_close($stmtVinculo);
}

function inserirLivro(array $obra): ?int
{
    global $conexao;
    if (jaExiste('livros', $obra['titulo'], $obra['fonte'], $obra['qid'])) return null;
    $sql = 'INSERT INTO livros (nome_liv, autor_liv, paginas, editora, `gênero_liv`, ano_publicacao, sinopse, imagem_url, imagem_credito, licenca_imagem, imagem_fonte_url, idioma, fonte_dados, id_externo, url_fonte) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
    $stmt = mysqli_prepare($conexao, $sql);
    $values = [$obra['titulo'], $obra['autor'], $obra['paginas'], $obra['editora'], $obra['genero'], $obra['ano'], $obra['sinopse'], $obra['imagem'], $obra['imagem_credito'], $obra['licenca'], $obra['imagem_fonte'], $obra['idioma'], $obra['fonte'], $obra['qid'], $obra['fonte_url']];
    bindValores($stmt, 'ssississsssssss', $values);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_stmt_insert_id($stmt);
    mysqli_stmt_close($stmt);
    gravarTemas('livro', $id, $obra['temas']);
    return $id;
}

function inserirAudiovisual(string $tipo, array $obra): ?int
{
    global $conexao;
    $tabela = $tipo === 'serie' ? 'séries' : 'filmes/documentários';
    if (jaExiste($tabela, $obra['titulo'], 'TMDB', (string) $obra['id'], $tipo)) return null;
    if ($tipo === 'serie') {
        $sql = 'INSERT INTO `séries` (nome_serie, genero_serie, temporadas_serie, diretor_serie, streaming_serie, ano_lancamento, sinopse, imagem_url, imagem_credito, licenca_imagem, imagem_fonte_url, idioma, fonte_dados, id_externo, url_fonte) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $values = [$obra['titulo'], $obra['genero'], $obra['temporadas'], $obra['responsavel'], $obra['streaming'], $obra['ano'], $obra['sinopse'], $obra['imagem'], null, null, null, $obra['idioma'], 'TMDB', (string) $obra['id'], $obra['fonte_url']];
        $types = 'ssississsssssss';
    } else {
        $sql = 'INSERT INTO `filmes/documentários` (nome_filme, dt_lanca, genero, duracao, tipo_midia, direcao, ano_lancamento, sinopse, imagem_url, imagem_credito, licenca_imagem, imagem_fonte_url, idioma, fonte_dados, id_externo, url_fonte) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $values = [$obra['titulo'], $obra['data'], $obra['genero'], $obra['duracao'], $tipo, $obra['responsavel'], $obra['ano'], $obra['sinopse'], $obra['imagem'], null, null, null, $obra['idioma'], 'TMDB', (string) $obra['id'], $obra['fonte_url']];
        $types = 'ssssssisssssssss';
    }
    $stmt = mysqli_prepare($conexao, $sql);
        bindValores($stmt, $types, $values);
    mysqli_stmt_execute($stmt);
    $id = (int) mysqli_stmt_insert_id($stmt);
    mysqli_stmt_close($stmt);
    gravarTemas($tipo, $id, $obra['temas']);
    return $id;
}

function normalizar(string $texto): string
{
    $texto = mb_strtolower($texto, 'UTF-8');
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
    return preg_replace('/[^a-z0-9]+/', ' ', $ascii !== false ? $ascii : $texto) ?? '';
}

function anoDe(string $data): ?int
{
    return preg_match('/^([0-9]{4})/', $data, $m) ? (int) $m[1] : null;
}

function importarLivros(array $titulos): int
{
    $ids = [];
    $resumos = [];
    foreach ($titulos as $titulo) {
        $resumo = wikiSummary($titulo);
        $qid = (string) ($resumo['wikibase_item'] ?? '');
        if ($resumo && preg_match('/^Q[1-9][0-9]*$/', $qid)) {
            if (jaExiste('livros', $titulo, 'Wikidata + Wikipedia', $qid)) {
                usleep(1000000);
                continue;
            }
            $ids[$titulo] = $qid;
            $resumos[$qid] = $resumo;
        } else {
            $response = wikidata('wbsearchentities', ['search' => $titulo, 'language' => 'pt', 'uselang' => 'pt', 'type' => 'item', 'limit' => 5]);
            foreach (($response['search'] ?? []) as $candidato) {
                $rotulo = (string) ($candidato['label'] ?? '');
                $descricao = (string) ($candidato['description'] ?? '');
                $igual = normalizar($rotulo) === normalizar($titulo);
                $proximo = str_contains(normalizar($rotulo), normalizar($titulo)) || str_contains(normalizar($titulo), normalizar($rotulo));
                if (($igual || ($proximo && str_contains(normalizar($descricao), 'livro'))) && preg_match('/^Q[1-9][0-9]*$/', (string) ($candidato['id'] ?? ''))) {
                    $ids[$titulo] = $candidato['id'];
                    break;
                }
            }
        }
        usleep(1000000);
    }
    if (!$ids) return 0;
    $entities = wikidata('wbgetentities', ['ids' => implode('|', array_values($ids)), 'props' => 'labels|descriptions|claims|sitelinks', 'languages' => 'pt|en']);
    $entidades = $entities['entities'] ?? [];
    foreach (array_unique(array_values($ids)) as $id) {
        if (!isset($entidades[$id])) {
            $entidade = wikidataEntity($id);
            if ($entidade) $entidades[$id] = $entidade;
            usleep(1000000);
        }
    }
    if (!$entidades) return 0;

    $relatedIds = [];
    foreach ($entidades as $entity) {
        foreach (['P50', 'P123', 'P136', 'P407', 'P921'] as $property) {
            foreach (($entity['claims'][$property] ?? []) as $claim) {
                $qid = $claim['mainsnak']['datavalue']['value']['id'] ?? null;
                if ($qid) $relatedIds[] = $qid;
            }
        }
    }
    $relatedLabels = [];
    foreach (array_chunk(array_values(array_unique($relatedIds)), 50) as $chunk) {
        $related = wikidata('wbgetentities', ['ids' => implode('|', $chunk), 'props' => 'labels', 'languages' => 'pt|en']);
        foreach (($related['entities'] ?? []) as $id => $entity) {
            $relatedLabels[$id] = $entity['labels']['pt']['value'] ?? $entity['labels']['en']['value'] ?? '';
        }
        foreach ($chunk as $id) {
            if (isset($relatedLabels[$id]) && $relatedLabels[$id] !== '') continue;
            $relatedEntity = wikidataEntity($id);
            if ($relatedEntity) {
                $relatedLabels[$id] = $relatedEntity['labels']['pt']['value'] ?? $relatedEntity['labels']['en']['value'] ?? '';
            }
            usleep(1000000);
        }
    }

    $quantidade = 0;
    foreach ($ids as $tituloPedido => $qid) {
        $tituloPedido = (string) $tituloPedido;
        $entity = $entidades[$qid] ?? null;
        if (!$entity) continue;
        $sitelinks = $entity['sitelinks'] ?? [];
        $article = $sitelinks['ptwiki']['title'] ?? $sitelinks['enwiki']['title'] ?? '';
        $language = isset($sitelinks['ptwiki']) ? 'pt' : 'en';
        $summary = $resumos[$qid] ?? ($article !== '' ? wikiSummary($article) : null);
        $synopsis = trim((string) ($summary['extract'] ?? ''));
        if ($synopsis === '') {
            $synopsis = trim((string) ($entity['descriptions']['pt']['value'] ?? $entity['descriptions']['en']['value'] ?? ''));
        }
        if ($synopsis === '') {
            fwrite(STDERR, "Pulado {$tituloPedido}: Wikidata/Wikipedia não fornece resumo verificável.\n");
            continue;
        }
        $claimValue = static function (string $property) use ($entity) {
            return $entity['claims'][$property][0]['mainsnak']['datavalue']['value'] ?? null;
        };
        $authorIds = [];
        foreach (($entity['claims']['P50'] ?? []) as $claim) {
            $authorIds[] = $claim['mainsnak']['datavalue']['value']['id'] ?? '';
        }
        $authors = array_values(array_filter(array_map(static fn($id) => $relatedLabels[$id] ?? '', $authorIds)));
        $genres = [];
        foreach (($entity['claims']['P136'] ?? []) as $claim) {
            $id = $claim['mainsnak']['datavalue']['value']['id'] ?? '';
            if (!empty($relatedLabels[$id])) $genres[] = $relatedLabels[$id];
        }
        $languageId = $claimValue('P407')['id'] ?? '';
        $languageName = $relatedLabels[$languageId] ?? '';
        $subjects = [];
        foreach (($entity['claims']['P921'] ?? []) as $claim) {
            $subjectId = $claim['mainsnak']['datavalue']['value']['id'] ?? '';
            if (!empty($relatedLabels[$subjectId])) $subjects[] = $relatedLabels[$subjectId];
        }
        $pubDate = $claimValue('P577')['time'] ?? '';
        $year = anoDe(ltrim((string) $pubDate, '+'));
        $anosConfirmados = ['Morte e Vida Severina' => 1955, 'Persépolis' => 2000, 'Ponciá Vicêncio' => 2003];
        if (!$year && isset($anosConfirmados[$tituloPedido])) $year = $anosConfirmados[$tituloPedido];
        $publisherId = $claimValue('P123')['id'] ?? '';
        $publisher = $relatedLabels[$publisherId] ?? '';
        $pages = $claimValue('P1104');
        $pages = is_numeric($pages) ? (int) $pages : null;

        $image = null;
        $imageCredit = 'Arte de identificação criada pela Biblioteca Virtual';
        $imageLicense = 'Imagem própria; não é capa oficial';
        $imageSource = null;
        $coverFile = $claimValue('P18');
        if (is_string($coverFile) && $coverFile !== '') {
            $cover = imagemCommons($coverFile);
            if ($cover && !empty($cover['url'])) {
                $image = $cover['url'];
                $imageCredit = $cover['credit'];
                $imageLicense = $cover['license'];
                $imageSource = $cover['page'];
            }
        }
        $autoresConfirmados = ['Persépolis' => 'Marjane Satrapi', 'Ponciá Vicêncio' => 'Conceição Evaristo'];
        $author = $authors ? implode(', ', array_slice($authors, 0, 3)) : ($autoresConfirmados[$tituloPedido] ?? 'Autoria não informada pela fonte');
        if (!$image) $image = gerarCapa('livro', $qid, $tituloPedido, $author);
        $fonteUrl = $summary['content_urls']['desktop']['page'] ?? ('https://www.wikidata.org/wiki/' . $qid);
        $obra = [
            'titulo' => $entity['labels']['pt']['value'] ?? $entity['labels']['en']['value'] ?? $tituloPedido,
            'qid' => $qid,
            'autor' => $author,
            'paginas' => $pages,
            'editora' => $publisher ?: null,
            'genero' => $genres ? implode(', ', array_slice($genres, 0, 3)) : 'Gênero não informado pela fonte',
            'ano' => $year,
            'sinopse' => $synopsis,
            'imagem' => $image,
            'imagem_credito' => $imageCredit,
            'licenca' => $imageLicense,
            'imagem_fonte' => $imageSource,
            'idioma' => $languageName ?: $language,
            'fonte_url' => $fonteUrl,
            'fonte' => $summary ? 'Wikidata + Wikipedia' : 'Wikidata',
            'temas' => $subjects,
        ];
        if (inserirLivro($obra)) $quantidade++;
        usleep(500000);
    }
    return $quantidade;
}

function tmdbBusca(string $tipo, string $titulo, string $token): ?array
{
    $kind = $tipo === 'serie' ? 'tv' : 'movie';
    $search = apiJson('https://api.themoviedb.org/3/search/' . $kind . '?' . http_build_query(['query' => $titulo, 'language' => 'pt-BR', 'include_adult' => 'false']), ['Authorization: Bearer ' . $token]);
    $best = null;
    $bestScore = 0.0;
    foreach (($search['results'] ?? []) as $candidate) {
        $foundTitle = (string) ($candidate['title'] ?? $candidate['name'] ?? '');
        $originalTitle = (string) ($candidate['original_title'] ?? $candidate['original_name'] ?? '');
        similar_text(normalizar($titulo), normalizar($foundTitle), $scoreTitle);
        similar_text(normalizar($titulo), normalizar($originalTitle), $scoreOriginal);
        $score = max($scoreTitle, $scoreOriginal) / 100;
        if (str_contains(normalizar($foundTitle), normalizar($titulo)) || str_contains(normalizar($titulo), normalizar($foundTitle)) || str_contains(normalizar($originalTitle), normalizar($titulo))) $score = max($score, .85);
        if ($score > $bestScore) { $best = $candidate; $bestScore = $score; }
    }
    if (!$best || $bestScore < .48) {
        fwrite(STDERR, "Pulado {$tipo} '{$titulo}': nenhum resultado TMDB correspondeu com segurança.\n");
        return null;
    }
    $details = apiJson('https://api.themoviedb.org/3/' . $kind . '/' . (int) $best['id'] . '?' . http_build_query(['language' => 'pt-BR', 'append_to_response' => 'credits,keywords']), ['Authorization: Bearer ' . $token]);
    $details = $details ?: $best;
    $synopsis = trim((string) ($details['overview'] ?? $best['overview'] ?? ''));
    if ($synopsis === '') {
        fwrite(STDERR, "Pulado {$tipo} '{$titulo}': a fonte não trouxe sinopse.\n");
        return null;
    }
    $genres = array_values(array_filter(array_map(static fn($g) => $g['name'] ?? '', $details['genres'] ?? [])));
    if (!$genres) $genres = ['Gênero não informado pela fonte'];
    $keywordList = $details['keywords']['keywords'] ?? $details['keywords']['results'] ?? [];
    $keywords = array_values(array_filter(array_map(static fn($keyword) => $keyword['name'] ?? '', $keywordList)));
    $responsavel = '';
    if ($tipo === 'serie') {
        $criadores = array_values(array_filter(array_map(static fn($creator) => $creator['name'] ?? '', $details['created_by'] ?? [])));
        $responsavel = $criadores ? implode(', ', array_slice($criadores, 0, 3)) : 'Criação não informada pela fonte';
    } else {
        foreach (($details['credits']['crew'] ?? []) as $crew) {
            if (($crew['job'] ?? '') === 'Director' && !empty($crew['name'])) { $responsavel = $crew['name']; break; }
        }
        if ($responsavel === '') $responsavel = 'Direção não informada pela fonte';
    }
    $mediaTitle = (string) ($details['title'] ?? $details['name'] ?? $best['title'] ?? $best['name'] ?? $titulo);
    $date = (string) ($details['release_date'] ?? $details['first_air_date'] ?? $best['release_date'] ?? $best['first_air_date'] ?? '');
    $poster = (string) ($details['poster_path'] ?? $best['poster_path'] ?? '');
    $pageName = $kind === 'tv' ? 'tv' : 'movie';
    $image = $poster !== '' ? 'https://image.tmdb.org/t/p/w500' . $poster : gerarCapa($tipo, (string) $best['id'], $mediaTitle, $responsavel);
    $data = [
        'id' => (int) $best['id'],
        'titulo' => $mediaTitle,
        'responsavel' => $responsavel,
        'genero' => $genres ? implode(', ', array_slice($genres, 0, 4)) : 'Gênero não informado pela fonte',
        'ano' => anoDe($date),
        'sinopse' => $synopsis,
        'imagem' => $image,
        'idioma' => (string) ($details['original_language'] ?? $best['original_language'] ?? 'Idioma não informado'),
        'fonte_url' => 'https://www.themoviedb.org/' . $pageName . '/' . (int) $best['id'],
        'data' => $date,
        'duracao' => isset($details['runtime']) && (int) $details['runtime'] > 0 ? (int) $details['runtime'] . ' min' : '',
        'temporadas' => isset($details['number_of_seasons']) ? (int) $details['number_of_seasons'] : null,
        'streaming' => implode(', ', array_slice(array_map(static fn($n) => $n['name'] ?? '', $details['networks'] ?? []), 0, 2)),
        'temas' => array_slice($keywords, 0, 12),
    ];
    return $data;
}

function importarAudiovisual(string $tipo, array $titulos, ?string $token): int
{
    if (!$token) {
        fwrite(STDERR, "Pulado {$tipo}: TMDB_ACCESS_TOKEN não está configurado no ambiente desta execução.\n");
        return 0;
    }
    $quantidade = 0;
    foreach ($titulos as $titulo) {
        $obra = tmdbBusca($tipo, $titulo, $token);
        if ($obra && inserirAudiovisual($tipo, $obra)) $quantidade++;
        usleep(250000);
    }
    return $quantidade;
}

try {
    $tokenTmdb = getenv('TMDB_ACCESS_TOKEN') ?: getenv('TMDB_API_KEY') ?: null;
    $contagens = [
        'livros' => (in_array('--somente-audiovisual', $argv ?? [], true) ? 0 : importarLivros($obras['livro'])),
        'filmes' => importarAudiovisual('filme', $obras['filme'], $tokenTmdb),
        'séries' => importarAudiovisual('serie', $obras['serie'], $tokenTmdb),
        'documentários' => importarAudiovisual('documentario', $obras['documentario'], $tokenTmdb),
    ];
    echo "Carga inicial concluída\n";
    foreach ($contagens as $categoria => $total) echo $categoria . ': ' . $total . "\n";
} catch (Throwable $erro) {
    error_log('Falha na carga inicial do catálogo: ' . $erro->getMessage());
    fwrite(STDERR, "A carga foi interrompida. Consulte o log do PHP para o diagnóstico técnico.\n");
    exit(1);
}



