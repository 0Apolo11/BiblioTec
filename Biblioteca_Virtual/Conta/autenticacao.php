<?php


declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function bvIniciarSessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function bvUsuarioId(): int
{
    bvIniciarSessao();
    $id = $_SESSION['id_cliente'] ?? 0;
    return is_int($id) && $id > 0 ? $id : 0;
}

function bvEscapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bvTokenCsrf(): string
{
    bvIniciarSessao();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function bvValidarCsrf($token): bool
{
    bvIniciarSessao();
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Aceita apenas caminhos internos do próprio site (ex.: /Biblioteca_Virtual/Conta/estante.php?x=1).
 * Qualquer outra coisa (URL externa, "//dominio", barras invertidas, caracteres de controle,
 * páginas de login/cadastro) é descartada, evitando redirecionamento para sites de terceiros.
 */
function bvRetornoSeguro($valor): string
{
    if (!is_string($valor)) {
        return '';
    }
    $valor = trim($valor);
    if ($valor === '' || strlen($valor) > 500 || $valor[0] !== '/') {
        return '';
    }
    if (isset($valor[1]) && ($valor[1] === '/' || $valor[1] === '\\')) {
        return '';
    }
    if (preg_match('/[\x00-\x1F\x7F\\\\]/', $valor)) {
        return '';
    }
    $caminho = parse_url($valor, PHP_URL_PATH);
    if (!is_string($caminho) || $caminho === '') {
        return '';
    }
    $bloqueadas = ['login.html', 'cad.html', 'form_login.php', 'form_cad.php', 'sair.php', 'logout.php', 'escolher_apelido.php', 'acao_estante.php'];
    if (in_array(strtolower(basename($caminho)), $bloqueadas, true)) {
        return '';
    }
    return $valor;
}

/** Monta o link para a tela de login/cadastro levando junto a página atual como retorno. */
function bvLinkComRetorno(string $url): string
{
    $retorno = bvRetornoSeguro($_SERVER['REQUEST_URI'] ?? '');
    return $retorno === '' ? $url : $url . '?retorno=' . rawurlencode($retorno);
}

function bvExigirLogin(string $loginUrl = 'login.html'): int
{
    $id = bvUsuarioId();
    if ($id <= 0) {
        // Só páginas abertas por GET podem ser retomadas depois do login (um POST não pode ser repetido).
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $destino = $metodo === 'GET' ? bvLinkComRetorno($loginUrl) : $loginUrl;
        header('Location: ' . $destino, true, 303);
        exit;
    }
    return $id;
}

/* ---------------------------------------------------------------------
   Senhas
   O formato guardado é detectado pelo próprio valor: hash (bcrypt) ou
   texto puro de contas antigas. Isso permite migrar sem apagar contas.
--------------------------------------------------------------------- */

/** Tamanho (em caracteres) da coluna cadastro.senha, lido do banco SEM alterá-lo. null = não foi possível ler. */
function bvTamanhoColunaSenha(mysqli $conexao): ?int
{
    static $tamanho = false;
    if ($tamanho !== false) {
        return $tamanho;
    }
    $tamanho = null;
    try {
        $resultado = mysqli_query($conexao, "SHOW COLUMNS FROM `cadastro` LIKE 'senha'");
        $campo = $resultado ? mysqli_fetch_assoc($resultado) : null;
        $tipo = is_array($campo) ? (string) ($campo['Type'] ?? '') : '';
        if (preg_match('/^(?:var)?char\((\d+)\)/i', $tipo, $m)) {
            $tamanho = (int) $m[1];
        } elseif (preg_match('/text|blob/i', $tipo)) {
            $tamanho = 65535;
        }
    } catch (Throwable $erro) {
        $tamanho = null;
    }
    return $tamanho;
}

/** O hash bcrypt tem 60 caracteres: só dá para guardá-lo se a coluna comportar. */
function bvColunaSenhaAceitaHash(mysqli $conexao): bool
{
    $tamanho = bvTamanhoColunaSenha($conexao);
    return $tamanho !== null && $tamanho >= 60;
}

/** Maior senha aceita em novos cadastros: 72 bytes (limite do bcrypt) ou o tamanho da coluna, se ela ainda for curta. */
function bvLimiteSenha(mysqli $conexao): int
{
    if (bvColunaSenhaAceitaHash($conexao)) {
        return 72;
    }
    return bvTamanhoColunaSenha($conexao) ?? 10;
}

function bvSenhaEhHash(string $valor): bool
{
    $info = password_get_info($valor);
    return !empty($info['algo']);
}

/** Valor a gravar em cadastro.senha: hash bcrypt quando a coluna comporta; senão, o texto original (situação antiga). */
function bvPrepararSenhaParaSalvar(mysqli $conexao, string $senha): string
{
    return bvColunaSenhaAceitaHash($conexao) ? password_hash($senha, PASSWORD_BCRYPT) : $senha;
}

function bvVerificarSenha(string $informada, string $armazenada): bool
{
    if ($armazenada === '') {
        return false;
    }
    if (bvSenhaEhHash($armazenada)) {
        return password_verify($informada, $armazenada);
    }
    return hash_equals($armazenada, $informada);
}

/** Depois de um login válido, troca senhas antigas em texto puro por hash (só quando a coluna comporta). */
function bvAtualizarSenhaSeNecessario(mysqli $conexao, int $usuarioId, string $informada, string $armazenada): void
{
    if (!bvColunaSenhaAceitaHash($conexao)) {
        return;
    }
    if (bvSenhaEhHash($armazenada) && !password_needs_rehash($armazenada, PASSWORD_BCRYPT)) {
        return;
    }
    try {
        $stmt = bvBindExecute($conexao,
            'UPDATE cadastro SET senha = ? WHERE id_cliente = ?',
            [password_hash($informada, PASSWORD_BCRYPT), $usuarioId], 'si');
        mysqli_stmt_close($stmt);
    } catch (Throwable $erro) {
        error_log('Falha ao atualizar o hash da senha: ' . $erro->getMessage());
    }
}

function bvCarregarUsuario(mysqli $conexao, int $id): ?array
{
    $stmt = mysqli_prepare($conexao, 'SELECT id_cliente, nome_cliente, email, nome_usuario FROM cadastro WHERE id_cliente = ? LIMIT 1');
    if (!$stmt) {
        throw new RuntimeException('Não foi possível preparar a consulta do perfil.');
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $usuario = $resultado ? mysqli_fetch_assoc($resultado) : null;
    mysqli_stmt_close($stmt);
    return $usuario ?: null;
}

function bvPegarObra(mysqli $conexao, string $tipo, int $id): ?array
{
    $temTipoMidia = bvColunaExiste($conexao, 'filmes/documentários', 'tipo_midia');
    $consultas = [
        'livro' => ['SELECT id_liv AS id, nome_liv AS titulo FROM livros WHERE id_liv = ?', 'i'],
        'serie' => ['SELECT id_serie AS id, nome_serie AS titulo FROM `séries` WHERE id_serie = ?', 'i'],
        'filme' => ['SELECT id_filme AS id, nome_filme AS titulo FROM `filmes/documentários` WHERE id_filme = ?' . ($temTipoMidia ? " AND (tipo_midia = 'filme' OR tipo_midia IS NULL)" : ''), 'i'],
        'documentario' => ["SELECT id_filme AS id, nome_filme AS titulo FROM `filmes/documentários` WHERE id_filme = ? AND tipo_midia = 'documentario'", 'i'],
    ];
    if ($tipo === 'documentario' && !$temTipoMidia) {
        return null;
    }
    if (!isset($consultas[$tipo])) {
        return null;
    }
    [$sql, $bind] = $consultas[$tipo];
    $stmt = mysqli_prepare($conexao, $sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível preparar a consulta da obra.');
    }
    mysqli_stmt_bind_param($stmt, $bind, $id);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $obra = $resultado ? mysqli_fetch_assoc($resultado) : null;
    mysqli_stmt_close($stmt);
    return $obra ?: null;
}

function bvColunaExiste(mysqli $conexao, string $tabela, string $coluna): bool
{
    $permitidas = ['livros', 'séries', 'filmes/documentários', 'cadastro', 'estante_obras'];
    if (!in_array($tabela, $permitidas, true)) {
        return false;
    }
    try {
        $resultado = mysqli_query($conexao, 'SHOW COLUMNS FROM `' . str_replace('`', '``', $tabela) . '`');
    } catch (Throwable $erro) {
        return false;
    }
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

function bvTabelaExiste(mysqli $conexao, string $tabela): bool
{
    $permitidas = ['estante_obras', 'temas', 'livros_temas', 'series_temas', 'midias_temas'];
    if (!in_array($tabela, $permitidas, true)) {
        return false;
    }
    try {
        $nome = mysqli_real_escape_string($conexao, $tabela);
        $resultado = mysqli_query($conexao, "SHOW TABLES LIKE '{$nome}'");
        return $resultado instanceof mysqli_result && mysqli_num_rows($resultado) > 0;
    } catch (Throwable $erro) {
        return false;
    }
}

function bvBindExecute(mysqli $conexao, string $sql, array $valores, string $tipos): mysqli_stmt
{
    $stmt = mysqli_prepare($conexao, $sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível preparar a operação.');
    }
    if ($valores) {
        $args = [$tipos];
        foreach ($valores as $indice => $valor) {
            $args[] = &$valores[$indice];
        }
        if (!call_user_func_array([$stmt, 'bind_param'], $args)) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Não foi possível vincular os dados.');
        }
    }
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Não foi possível concluir a operação.');
    }
    return $stmt;
}

function bvObterVinculo(mysqli $conexao, int $usuarioId, string $tipo, int $obraId): ?array
{
    try {
        $stmt = bvBindExecute($conexao,
            'SELECT status, favorito FROM estante_obras WHERE id_cliente = ? AND tipo_midia = ? AND id_obra = ? LIMIT 1',
            [$usuarioId, $tipo, $obraId], 'isi');
        $resultado = mysqli_stmt_get_result($stmt);
        $vinculo = $resultado ? mysqli_fetch_assoc($resultado) : null;
        mysqli_stmt_close($stmt);
        return $vinculo ?: null;
    } catch (Throwable $erro) {
        return null;
    }
}
