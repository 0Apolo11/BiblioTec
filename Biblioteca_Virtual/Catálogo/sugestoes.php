<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function sugestaoTabelaExiste(mysqli $conexao, string $tabela): bool
{
    $nome = mysqli_real_escape_string($conexao, $tabela);
    $resultado = mysqli_query($conexao, "SHOW TABLES LIKE '{$nome}'");
    return $resultado instanceof mysqli_result && mysqli_num_rows($resultado) > 0;
}

function sugestaoColunaExiste(mysqli $conexao, string $tabela, string $coluna): bool
{
    $tabelaSql = '`' . str_replace('`', '``', $tabela) . '`';
    $resultado = mysqli_query($conexao, "SHOW COLUMNS FROM {$tabelaSql}");
    if (!$resultado) return false;
    while ($campo = mysqli_fetch_assoc($resultado)) {
        if (($campo['Field'] ?? '') === $coluna) return true;
    }
    return false;
}

function buscarSugestoesTabela(mysqli $conexao, string $tabela, string $colunaId, string $colunaTitulo, string $colunaAutor, string $tipo, string $termo, string $filtroSql = ''): array
{
    $tabelaSql = '`' . str_replace('`', '``', $tabela) . '`';
    $idSql = '`' . str_replace('`', '``', $colunaId) . '`';
    $tituloSql = '`' . str_replace('`', '``', $colunaTitulo) . '`';
    $autorSql = '`' . str_replace('`', '``', $colunaAutor) . '`';
    $sql = "SELECT {$idSql} AS id, '{$tipo}' AS tipo, {$tituloSql} AS titulo, COALESCE({$autorSql}, '') AS autor
        FROM {$tabelaSql}
        WHERE ({$tituloSql} LIKE ? OR {$autorSql} LIKE ?) {$filtroSql}
        ORDER BY CASE WHEN LOWER({$tituloSql}) = LOWER(?) THEN 0 WHEN LOWER({$tituloSql}) LIKE LOWER(?) THEN 1 ELSE 2 END, {$tituloSql} ASC
        LIMIT 8";
    $stmt = mysqli_prepare($conexao, $sql);
    if (!$stmt) return [];
    $like = '%' . $termo . '%';
    $prefixo = $termo . '%';
    mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $termo, $prefixo);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return [];
    }
    $resultado = mysqli_stmt_get_result($stmt);
    $itens = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $itens[] = [
            'id' => (int) $linha['id'],
            'tipo' => $tipo,
            'titulo' => (string) $linha['titulo'],
            'autor' => trim((string) $linha['autor']),
        ];
    }
    mysqli_stmt_close($stmt);
    return $itens;
}

$recebido = $_GET['q'] ?? '';
$termo = is_string($recebido) ? trim(mb_substr($recebido, 0, 80, 'UTF-8')) : '';
if ($termo === '') {
    echo json_encode(['resultados' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $resultados = [];
    if (sugestaoTabelaExiste($conexao, 'livros')) {
        $resultados = array_merge($resultados, buscarSugestoesTabela($conexao, 'livros', 'id_liv', 'nome_liv', 'autor_liv', 'livro', $termo));
    }
    if (sugestaoTabelaExiste($conexao, 'séries')) {
        $resultados = array_merge($resultados, buscarSugestoesTabela($conexao, 'séries', 'id_serie', 'nome_serie', 'diretor_serie', 'serie', $termo));
    }
    $tabelaMidia = 'filmes/documentários';
    if (sugestaoTabelaExiste($conexao, $tabelaMidia)) {
        if (sugestaoColunaExiste($conexao, $tabelaMidia, 'tipo_midia')) {
            $resultados = array_merge($resultados, buscarSugestoesTabela($conexao, $tabelaMidia, 'id_filme', 'nome_filme', 'direcao', 'filme', $termo, "AND (tipo_midia = 'filme' OR tipo_midia IS NULL)"));
            $resultados = array_merge($resultados, buscarSugestoesTabela($conexao, $tabelaMidia, 'id_filme', 'nome_filme', 'direcao', 'documentario', $termo, "AND tipo_midia = 'documentario'"));
        } else {
            $resultados = array_merge($resultados, buscarSugestoesTabela($conexao, $tabelaMidia, 'id_filme', 'nome_filme', 'direcao', 'filme', $termo));
        }
    }

    $normalizado = mb_strtolower($termo, 'UTF-8');
    usort($resultados, static function (array $a, array $b) use ($normalizado): int {
        $pontuar = static function (array $item) use ($normalizado): int {
            $titulo = mb_strtolower($item['titulo'], 'UTF-8');
            if ($titulo === $normalizado) return 0;
            if (mb_strpos($titulo, $normalizado, 0, 'UTF-8') === 0) return 1;
            if (mb_strpos($titulo, $normalizado, 0, 'UTF-8') !== false) return 2;
            if (mb_strpos(mb_strtolower($item['autor'], 'UTF-8'), $normalizado, 0, 'UTF-8') !== false) return 3;
            return 4;
        };
        return ($pontuar($a) <=> $pontuar($b)) ?: strcasecmp($a['titulo'], $b['titulo']);
    });
    echo json_encode(['resultados' => array_slice($resultados, 0, 8)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $erro) {
    error_log('Falha ao carregar sugestões de busca: ' . $erro->getMessage());
    http_response_code(500);
    echo json_encode(['resultados' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
