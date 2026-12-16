<?php
/** Busca unificada do catálogo. Este arquivo é incluído por catalogo.php. */
require_once __DIR__ . '/../config.php';

function catalogoEscapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function catalogoTabelaExiste(mysqli $conexao, string $nome): bool
{
    $nomeSeguro = mysqli_real_escape_string($conexao, $nome);
    $resultado = mysqli_query($conexao, "SHOW TABLES LIKE '{$nomeSeguro}'");
    return $resultado instanceof mysqli_result && mysqli_num_rows($resultado) > 0;
}

function catalogoColunaExiste(mysqli $conexao, string $tabela, string $coluna): bool
{
    $tabelaSegura = str_replace('`', '``', $tabela);
    $resultado = mysqli_query($conexao, "SHOW COLUMNS FROM `{$tabelaSegura}`");
    if (!$resultado) {
        return false;
    }
    while ($campo = mysqli_fetch_assoc($resultado)) {
        if ($campo['Field'] === $coluna) {
            return true;
        }
    }
    return false;
}

function catalogoExecutar(mysqli $conexao, string $sql, array $valores = [], string $tipos = ''): mysqli_stmt
{
    $stmt = mysqli_prepare($conexao, $sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível preparar a consulta do catálogo.');
    }
    if ($valores) {
        $tipos = $tipos ?: str_repeat('s', count($valores));
        $args = [$tipos];
        foreach ($valores as $i => $valor) {
            $args[] = &$valores[$i];
        }
        if (!call_user_func_array([$stmt, 'bind_param'], $args)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Não foi possível vincular os filtros do catálogo.');
        }
    }
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Não foi possível executar a busca do catálogo.');
    }
    return $stmt;
}

$catalogoTiposValidos = ['livro', 'filme', 'serie', 'documentario'];
$catalogoOrdenacoes = [
    'relevancia' => 'titulo ASC, tipo ASC',
    'titulo_asc' => 'titulo ASC, tipo ASC',
    'titulo_desc' => 'titulo DESC, tipo ASC',
    'ano_desc' => 'ano DESC, titulo ASC',
    'ano_asc' => 'ano ASC, titulo ASC',
];
$catalogoTiposDisponiveis = ['livro', 'filme', 'serie'];
$catalogoTemasDisponiveis = false;
$catalogoGeneros = [];
$catalogoTemas = [];
$catalogoErro = '';
$catalogoResultados = [];
$catalogoTotal = 0;
$catalogoPorPagina = 12;

$tipoRecebido = $_GET['tipo'] ?? '';
$pesquisaRecebida = $_GET['pesquisa'] ?? '';
$generoRecebido = $_GET['genero'] ?? '';
$temaRecebido = $_GET['tema'] ?? '';
$ordemRecebida = $_GET['ordem'] ?? 'relevancia';
$paginaRecebida = $_GET['pagina'] ?? '1';

$catalogoTipo = is_string($tipoRecebido) && in_array($tipoRecebido, $catalogoTiposValidos, true) ? $tipoRecebido : '';
$catalogoPesquisa = is_string($pesquisaRecebida) ? trim(mb_substr($pesquisaRecebida, 0, 120, 'UTF-8')) : '';
$catalogoGenero = is_string($generoRecebido) ? trim(mb_substr($generoRecebido, 0, 80, 'UTF-8')) : '';
$catalogoTema = (is_string($temaRecebido) && ctype_digit($temaRecebido) && (int) $temaRecebido > 0) ? (int) $temaRecebido : 0;
$catalogoOrdem = is_string($ordemRecebida) && isset($catalogoOrdenacoes[$ordemRecebida]) ? $ordemRecebida : 'relevancia';
$catalogoPagina = (is_string($paginaRecebida) && ctype_digit($paginaRecebida) && (int) $paginaRecebida > 0) ? min((int) $paginaRecebida, 100000) : 1;

try {
    $temTipoMidia = catalogoColunaExiste($conexao, 'filmes/documentários', 'tipo_midia');
    if ($temTipoMidia) {
        $catalogoTiposDisponiveis[] = 'documentario';
    }
    $temasEstruturados = catalogoTabelaExiste($conexao, 'temas')
        && catalogoTabelaExiste($conexao, 'livros_temas')
        && catalogoTabelaExiste($conexao, 'series_temas')
        && catalogoTabelaExiste($conexao, 'midias_temas');
    $catalogoTemasDisponiveis = $temasEstruturados;

    $ramos = [];
    $ramos[] = "SELECT id_liv AS id_obra, 'livro' AS tipo, nome_liv AS titulo,
        autor_liv AS autor, ano_publicacao AS ano, sinopse,
        `gênero_liv` AS genero, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, CONCAT_WS(' · ', NULLIF(CONCAT('Editora: ', editora), 'Editora: '), CASE WHEN paginas > 0 THEN CONCAT(paginas, ' páginas') END) AS complemento
        FROM livros";
    $ramos[] = "SELECT id_serie AS id_obra, 'serie' AS tipo, nome_serie AS titulo,
        diretor_serie AS autor, ano_lancamento AS ano, sinopse,
        genero_serie AS genero, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, CONCAT_WS(' · ', CASE WHEN temporadas_serie > 0 THEN CONCAT('Temporadas: ', temporadas_serie) END, NULLIF(streaming_serie, '')) AS complemento
        FROM `séries`";
    // Registros antigos sem classificação continuam visíveis como filmes.
    $filtroDocumentario = $temTipoMidia ? " WHERE tipo_midia = 'filme' OR tipo_midia IS NULL" : '';
    $ramos[] = "SELECT id_filme AS id_obra, 'filme' AS tipo, nome_filme AS titulo,
        direcao AS autor, COALESCE(ano_lancamento, CASE WHEN dt_lanca REGEXP '^[0-9]{4}' THEN CAST(LEFT(dt_lanca, 4) AS UNSIGNED) ELSE NULL END) AS ano,
        sinopse, genero AS genero, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, NULLIF(CONCAT('Duração: ', duracao), 'Duração: ') AS complemento
        FROM `filmes/documentários`{$filtroDocumentario}";
    if ($temTipoMidia) {
        $ramos[] = "SELECT id_filme AS id_obra, 'documentario' AS tipo, nome_filme AS titulo,
            direcao AS autor, COALESCE(ano_lancamento, CASE WHEN dt_lanca REGEXP '^[0-9]{4}' THEN CAST(LEFT(dt_lanca, 4) AS UNSIGNED) ELSE NULL END) AS ano,
            sinopse, genero AS genero, imagem_url AS imagem, imagem_credito, licenca_imagem, imagem_fonte_url, fonte_dados, url_fonte, NULLIF(CONCAT('Duração: ', duracao), 'Duração: ') AS complemento
            FROM `filmes/documentários` WHERE tipo_midia = 'documentario'";
    }
    $baseSql = implode(" UNION ALL ", $ramos);

    $sqlGeneros = "SELECT TRIM(genero) AS genero FROM (" . implode(' UNION ALL ', array_map(static function ($ramo) {
        return "SELECT genero FROM ({$ramo}) AS fonte_genero";
    }, $ramos)) . ") AS generos WHERE genero IS NOT NULL AND TRIM(genero) <> '' GROUP BY TRIM(genero) ORDER BY TRIM(genero)";
    $generosStmt = catalogoExecutar($conexao, $sqlGeneros);
    $generosResult = mysqli_stmt_get_result($generosStmt);
    while ($linha = mysqli_fetch_assoc($generosResult)) {
        $valor = trim((string) $linha['genero']);
        if ($valor !== '') $catalogoGeneros[] = $valor;
    }
    mysqli_stmt_close($generosStmt);
    $catalogoGeneros = ['Ação','Animação','Aventura','Comédia','Crime','Documentário','Drama','Família','Fantasia','Fábula','Faroeste','Ficção','Ficção científica','Guerra','História','Literatura infantojuvenil','Mistério','Música','Não ficção','Novela','Poesia','Romance','Sátira','Suspense','Thriller'];
    if (!in_array($catalogoGenero, $catalogoGeneros, true)) $catalogoGenero = '';

    if ($temasEstruturados) {
        $temasStmt = catalogoExecutar($conexao, "SELECT id_tema, CASE id_tema WHEN 1 THEN 'Feminismo' WHEN 4 THEN 'Direito à moradia' WHEN 9 THEN 'Desigualdade social' WHEN 11 THEN 'Violência' WHEN 18 THEN 'Direitos humanos' WHEN 22 THEN 'Sociedade' WHEN 28 THEN 'Racismo' WHEN 29 THEN 'Antirracismo' WHEN 171 THEN 'Educação' END AS nome_tema FROM temas WHERE id_tema IN (1,4,9,11,18,22,28,29,171) ORDER BY nome_tema");
        $temasResult = mysqli_stmt_get_result($temasStmt);
        while ($linha = mysqli_fetch_assoc($temasResult)) $catalogoTemas[] = $linha;
        mysqli_stmt_close($temasStmt);
        if ($catalogoTema && !in_array($catalogoTema, array_map(static fn($t) => (int) $t['id_tema'], $catalogoTemas), true)) $catalogoTema = 0;
    } else {
        $catalogoTema = 0;
    }

    $where = [];
    $parametros = [];
    $tiposParametros = '';
    if ($catalogoTipo !== '') {
        if (in_array($catalogoTipo, $catalogoTiposDisponiveis, true)) {
            $where[] = 'tipo = ?';
            $parametros[] = $catalogoTipo;
            $tiposParametros .= 's';
        } else {
            $where[] = '1 = 0';
        }
    }
    if ($catalogoPesquisa !== '') {
        $where[] = '(titulo LIKE ? OR autor LIKE ? OR sinopse LIKE ? OR genero LIKE ? OR complemento LIKE ?)';
        $termo = '%' . $catalogoPesquisa . '%';
        array_push($parametros, $termo, $termo, $termo, $termo, $termo);
        $tiposParametros .= 'sssss';
    }
    if ($catalogoGenero !== '') {
        $where[] = "LOWER(genero) LIKE CONCAT('%', LOWER(?), '%')";
        $parametros[] = $catalogoGenero;
        $tiposParametros .= 's';
    }
    if ($catalogoTema && $temasEstruturados) {
        $where[] = "((tipo = 'livro' AND EXISTS (SELECT 1 FROM livros_temas lt WHERE lt.id_liv = obras.id_obra AND lt.id_tema = ?))
            OR (tipo = 'serie' AND EXISTS (SELECT 1 FROM series_temas st WHERE st.id_serie = obras.id_obra AND st.id_tema = ?))
            OR (tipo IN ('filme','documentario') AND EXISTS (SELECT 1 FROM midias_temas mt WHERE mt.id_filme = obras.id_obra AND mt.tipo_midia = obras.tipo AND mt.id_tema = ?)))";
        array_push($parametros, $catalogoTema, $catalogoTema, $catalogoTema);
        $tiposParametros .= 'iii';
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $sqlBaseFinal = "SELECT * FROM ({$baseSql}) AS obras" . $whereSql;

    $countStmt = catalogoExecutar($conexao, "SELECT COUNT(*) AS total FROM ({$sqlBaseFinal}) AS contagem", $parametros, $tiposParametros);
    $countResult = mysqli_stmt_get_result($countStmt);
    $catalogoTotal = (int) (mysqli_fetch_assoc($countResult)['total'] ?? 0);
    mysqli_stmt_close($countStmt);

    $totalPaginas = max(1, (int) ceil($catalogoTotal / $catalogoPorPagina));
    if ($catalogoPagina > $totalPaginas) $catalogoPagina = $totalPaginas;
    $offset = ($catalogoPagina - 1) * $catalogoPorPagina;
    $sqlResultados = $sqlBaseFinal . ' ORDER BY ' . $catalogoOrdenacoes[$catalogoOrdem] . ' LIMIT ? OFFSET ?';
    $parametrosResultados = $parametros;
    $parametrosResultados[] = $catalogoPorPagina;
    $parametrosResultados[] = $offset;
    $stmtResultados = catalogoExecutar($conexao, $sqlResultados, $parametrosResultados, $tiposParametros . 'ii');
    $resultado = mysqli_stmt_get_result($stmtResultados);
    while ($linha = mysqli_fetch_assoc($resultado)) $catalogoResultados[] = $linha;
    mysqli_stmt_close($stmtResultados);
} catch (Throwable $erro) {
    error_log('Erro no catálogo unificado: ' . $erro->getMessage());
    $catalogoErro = 'Não foi possível carregar o catálogo agora. Tente novamente em instantes.';
}

$catalogoTotalPaginas = max(1, (int) ceil($catalogoTotal / $catalogoPorPagina));



