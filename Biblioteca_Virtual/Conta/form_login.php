<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: login.html', true, 303);
    exit;
}

$email = $_POST['email'] ?? '';
$senha = $_POST['senha'] ?? '';
// Página que o usuário tentou abrir antes do login (validada: só caminhos internos do site).
$retorno = bvRetornoSeguro($_POST['retorno'] ?? '');

function bvVoltarAoLogin(string $erro, string $retorno): void
{
    $url = 'login.html?erro=' . rawurlencode($erro);
    if ($retorno !== '') {
        $url .= '&retorno=' . rawurlencode($retorno);
    }
    header('Location: ' . $url, true, 303);
    exit;
}

if (!is_string($email) || !is_string($senha) || $email === '' || $senha === '') {
    bvVoltarAoLogin('campos', $retorno);
}
if (strlen($email) > 40 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    bvVoltarAoLogin('email', $retorno);
}

$usuario = null;
try {
    $stmt = bvBindExecute($conexao,
        'SELECT id_cliente, senha, nome_usuario FROM cadastro WHERE email = ? LIMIT 1',
        [$email], 's');
    $resultado = mysqli_stmt_get_result($stmt);
    $usuario = $resultado ? mysqli_fetch_assoc($resultado) : null;
    mysqli_stmt_close($stmt);
} catch (Throwable $erro) {
    error_log('Falha ao autenticar usuário: ' . $erro->getMessage());
    bvVoltarAoLogin('sistema', $retorno);
}

$senhaValida = $usuario && is_string($usuario['senha']) && bvVerificarSenha($senha, $usuario['senha']);
if (!$senhaValida) {
    // Mesma mensagem para e-mail inexistente e senha errada, para não revelar quais e-mails têm conta.
    bvVoltarAoLogin('credenciais', $retorno);
}

// Login correto: se a senha ainda estiver em texto puro e a coluna comportar, passa a ser guardada como hash.
bvAtualizarSenhaSeNecessario($conexao, (int) $usuario['id_cliente'], $senha, $usuario['senha']);

bvIniciarSessao();
session_regenerate_id(true);
$idCliente = (int) $usuario['id_cliente'];
$apelido = isset($usuario['nome_usuario']) && is_string($usuario['nome_usuario'])
    ? trim($usuario['nome_usuario'])
    : '';

if ($apelido !== '') {
    $_SESSION['id_cliente'] = $idCliente;
    unset($_SESSION['id_cliente_apelido_pendente'], $_SESSION['retorno_login']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: ' . ($retorno !== '' ? $retorno : '../logado.php'), true, 303);
    exit;
}

// Ainda sem apelido: guarda o destino para continuar de onde parou depois de escolhê-lo.
unset($_SESSION['id_cliente']);
$_SESSION['id_cliente_apelido_pendente'] = $idCliente;
$_SESSION['retorno_login'] = $retorno;
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: escolher_apelido.php', true, 303);
exit;
