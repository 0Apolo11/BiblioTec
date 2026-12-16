<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';

bvIniciarSessao();
$idPendente = $_SESSION['id_cliente_apelido_pendente'] ?? 0;
if (!is_int($idPendente) || $idPendente <= 0) {
    header('Location: login.html', true, 303);
    exit;
}

$erro = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bvValidarCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $erro = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $apelido = $_POST['nome_usuario'] ?? '';
        if (!is_string($apelido)) {
            $erro = 'Informe um apelido válido.';
        } else {
            $apelido = trim($apelido);
            if ($apelido === '' || mb_strlen($apelido, 'UTF-8') > 30) {
                $erro = 'O apelido deve ter entre 1 e 30 caracteres.';
            } else {
                try {
                    $stmt = bvBindExecute($conexao,
                        'UPDATE cadastro SET nome_usuario = ? WHERE id_cliente = ?',
                        [$apelido, $idPendente], 'si');
                    mysqli_stmt_close($stmt);

                    session_regenerate_id(true);
                    $_SESSION['id_cliente'] = $idPendente;
                    unset($_SESSION['id_cliente_apelido_pendente']);
                    $retorno = bvRetornoSeguro($_SESSION['retorno_login'] ?? '');
                    unset($_SESSION['retorno_login']);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: ' . ($retorno !== '' ? $retorno : '../logado.php'), true, 303);
                    exit;
                } catch (Throwable $excecao) {
                    error_log('Falha ao salvar apelido: ' . $excecao->getMessage());
                    $erro = 'Não foi possível salvar o apelido. Tente novamente.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escolha seu apelido</title>
    <link rel="stylesheet" href="../CSS/conta.css">
</head>
<body class="texto-ampliado">
    <h1 style="font-size: 48px;">Escolha seu apelido</h1>
    <section>
        <?php if ($erro !== ''): ?>
            <p role="alert"><?= bvEscapar($erro) ?></p>
        <?php endif; ?>
        <form action="escolher_apelido.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= bvEscapar(bvTokenCsrf()) ?>">
            <label for="nome_usuario">Apelido:</label>
            <input id="nome_usuario" name="nome_usuario" type="text" maxlength="30" autocomplete="nickname" required autofocus>
            <br>
            <input type="submit" value="Salvar apelido">
        </form>
    </section>
</body>
</html>
