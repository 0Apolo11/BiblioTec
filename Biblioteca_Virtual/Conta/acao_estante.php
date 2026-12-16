<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';

function bvVoltar(string $origem, string $tipo, int $obraId, string $categoria, string $resultado): void
{
    if ($origem === 'estante') {
        $categorias = ['quero_estudar', 'estudando', 'estudado', 'favoritos', 'repertorios'];
        if (!in_array($categoria, $categorias, true)) $categoria = 'quero_estudar';
        header('Location: estante.php?categoria=' . rawurlencode($categoria) . '&resultado=' . rawurlencode($resultado), true, 303);
        exit;
    }
    header('Location: ../Catálogo/detalhes.php?tipo=' . rawurlencode($tipo) . '&id=' . $obraId . '&resultado=' . rawurlencode($resultado), true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: estante.php', true, 303);
    exit;
}

$usuarioId = bvExigirLogin();
$origem = is_string($_POST['origem'] ?? null) && $_POST['origem'] === 'estante' ? 'estante' : 'detalhe';
$tipo = $_POST['tipo'] ?? '';
$idRecebido = $_POST['id_obra'] ?? '';
$categoria = is_string($_POST['categoria'] ?? null) ? $_POST['categoria'] : 'quero_estudar';
$obraId = is_string($idRecebido) && ctype_digit($idRecebido) ? (int) $idRecebido : 0;

if (!bvValidarCsrf($_POST['csrf_token'] ?? null)) {
    bvVoltar($origem, is_string($tipo) ? $tipo : '', $obraId, $categoria, 'csrf');
}
if (!is_string($tipo) || !in_array($tipo, ['livro', 'filme', 'serie', 'documentario'], true) || $obraId <= 0 || !bvPegarObra($conexao, $tipo, $obraId)) {
    bvVoltar($origem, is_string($tipo) ? $tipo : '', max(0, $obraId), $categoria, 'obra');
}

$operacao = $_POST['operacao'] ?? '';
try {
    if ($operacao === 'status') {
        $status = $_POST['status'] ?? '';
        if (!is_string($status) || !in_array($status, ['quero_estudar', 'estudando', 'estudado'], true)) {
            bvVoltar($origem, $tipo, $obraId, $categoria, 'dados');
        }
        $stmt = bvBindExecute($conexao,
            'INSERT INTO estante_obras (id_cliente, tipo_midia, id_obra, status) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)',
            [$usuarioId, $tipo, $obraId, $status], 'isis');
        mysqli_stmt_close($stmt);
    } elseif ($operacao === 'retirar_status') {
        $stmt = bvBindExecute($conexao,
            'UPDATE estante_obras SET status = NULL WHERE id_cliente = ? AND tipo_midia = ? AND id_obra = ?',
            [$usuarioId, $tipo, $obraId], 'isi');
        mysqli_stmt_close($stmt);
        $stmt = bvBindExecute($conexao,
            'DELETE FROM estante_obras WHERE id_cliente = ? AND tipo_midia = ? AND id_obra = ? AND favorito = 0 AND status IS NULL',
            [$usuarioId, $tipo, $obraId], 'isi');
        mysqli_stmt_close($stmt);
    } elseif ($operacao === 'favorito') {
        $favorito = ($_POST['favorito'] ?? '') === '1' ? 1 : 0;
        if ($favorito) {
            $stmt = bvBindExecute($conexao,
                'INSERT INTO estante_obras (id_cliente, tipo_midia, id_obra, favorito) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE favorito = 1',
                [$usuarioId, $tipo, $obraId], 'isi');
        } else {
            $stmt = bvBindExecute($conexao,
                'UPDATE estante_obras SET favorito = 0 WHERE id_cliente = ? AND tipo_midia = ? AND id_obra = ?',
                [$usuarioId, $tipo, $obraId], 'isi');
        }
        mysqli_stmt_close($stmt);
        if (!$favorito) {
            $stmt = bvBindExecute($conexao,
                'DELETE FROM estante_obras WHERE id_cliente = ? AND tipo_midia = ? AND id_obra = ? AND favorito = 0 AND status IS NULL',
                [$usuarioId, $tipo, $obraId], 'isi');
            mysqli_stmt_close($stmt);
        }
    } else {
        bvVoltar($origem, $tipo, $obraId, $categoria, 'dados');
    }
    bvVoltar($origem, $tipo, $obraId, $categoria, 'salvo');
} catch (Throwable $erro) {
    error_log('Falha ao atualizar a estante: ' . $erro->getMessage());
    bvVoltar($origem, $tipo, $obraId, $categoria, 'migracao');
}
