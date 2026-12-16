<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: Cad.html', true, 303);
    exit;
}

function bvCadCampo(string $nome): string
{
    $valor = $_POST[$nome] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

/**
 * Reexibe o formulário de cadastro (Cad.html) com as mensagens de erro e os dados já digitados,
 * exceto a senha, que nunca volta para a tela.
 */
function bvCadReexibir(array $erros, array $valores, string $retorno): void
{
    $html = @file_get_contents(__DIR__ . '/Cad.html');
    if ($html === false) {
        header('Location: Cad.html?erro=sistema', true, 303);
        exit;
    }
    $estado = json_encode(
        ['erros' => $erros, 'valores' => $valores, 'retorno' => $retorno],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    // O estado vai no <head>, antes de formularios.js (que está no fim do <body>) ser executado.
    $script = '<script>window.BV_ESTADO_FORM = ' . $estado . ';</script>';
    $pos = stripos($html, '</head>');
    $html = $pos === false ? $script . $html : substr_replace($html, $script . "\n", $pos, 0);
    http_response_code(422);
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    exit;
}

$valores = [
    'nome_cliente'  => bvCadCampo('nome_cliente'),
    'Dt_nascimento' => bvCadCampo('Dt_nascimento'),
    'email'         => bvCadCampo('email'),
    'sexo'          => bvCadCampo('sexo'),
    'telefone'      => bvCadCampo('telefone'),
    'CPF'           => bvCadCampo('CPF'),
];
$senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';
$retorno = bvRetornoSeguro($_POST['retorno'] ?? '');
$erros = [];

// Nome
$tamNome = mb_strlen($valores['nome_cliente'], 'UTF-8');
if ($tamNome === 0) {
    $erros['nome_cliente'] = 'Informe seu nome.';
} elseif ($tamNome < 2) {
    $erros['nome_cliente'] = 'O nome precisa ter pelo menos 2 letras.';
} elseif ($tamNome > 60) {
    $erros['nome_cliente'] = 'O nome pode ter no máximo 60 caracteres.';
}

// Data de nascimento
$data = $valores['Dt_nascimento'];
if ($data === '') {
    $erros['Dt_nascimento'] = 'Informe sua data de nascimento.';
} elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $p) || !checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
    $erros['Dt_nascimento'] = 'Data de nascimento inválida.';
} elseif ((int) $p[1] < 1900) {
    $erros['Dt_nascimento'] = 'Data de nascimento inválida.';
} elseif ($data > (new DateTimeImmutable('today'))->format('Y-m-d')) {
    $erros['Dt_nascimento'] = 'A data de nascimento não pode estar no futuro.';
}

// E-mail
$email = $valores['email'];
if ($email === '') {
    $erros['email'] = 'Informe seu e-mail.';
} elseif (strlen($email) > 40) {
    $erros['email'] = 'O e-mail pode ter no máximo 40 caracteres.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros['email'] = 'Digite um e-mail válido, como nome@exemplo.com.';
}

// Senha
$limiteSenha = bvLimiteSenha($conexao);
if ($senha === '') {
    $erros['senha'] = 'Crie uma senha.';
} elseif (strlen($senha) < 6) {
    $erros['senha'] = 'A senha precisa ter pelo menos 6 caracteres.';
} elseif (strlen($senha) > $limiteSenha) {
    $erros['senha'] = 'A senha pode ter no máximo ' . $limiteSenha . ' caracteres.';
}

// Sexo (opcional)
$opcoesSexo = ['', 'Masculino', 'Feminino', 'Outro', 'Prefiro não dizer'];
if (!in_array($valores['sexo'], $opcoesSexo, true)) {
    $erros['sexo'] = 'Selecione uma das opções da lista.';
}

// Telefone (opcional)
if ($valores['telefone'] !== '') {
    $digitos = strlen((string) preg_replace('/\D+/', '', $valores['telefone']));
    if (strlen($valores['telefone']) > 19 || preg_match('/[^0-9 ()+\-.]/', $valores['telefone']) || $digitos < 8 || $digitos > 15) {
        $erros['telefone'] = 'Digite um telefone válido com DDD, por exemplo (19) 91234-5678.';
    }
}

// CPF (opcional)
if ($valores['CPF'] !== '') {
    $digitos = strlen((string) preg_replace('/\D+/', '', $valores['CPF']));
    if (strlen($valores['CPF']) > 14 || preg_match('/[^0-9.\-]/', $valores['CPF']) || $digitos !== 11) {
        $erros['CPF'] = 'O CPF precisa ter 11 números.';
    }
}

if ($erros) {
    bvCadReexibir($erros, $valores, $retorno);
}

// E-mail já cadastrado e gravação (consultas preparadas: os dados nunca entram no SQL como texto)
$cadastrado = false;
try {
    $stmt = bvBindExecute($conexao, 'SELECT 1 FROM cadastro WHERE email = ? LIMIT 1', [$email], 's');
    $res = mysqli_stmt_get_result($stmt);
    $jaExiste = $res && mysqli_num_rows($res) > 0;
    mysqli_stmt_close($stmt);

    if ($jaExiste) {
        bvCadReexibir(['email' => 'Este e-mail já está cadastrado. Entre na sua conta ou use outro e-mail.'], $valores, $retorno);
    }

    $sexoGravar = $valores['sexo'] === 'Prefiro não dizer' ? '' : $valores['sexo'];
    $stmt = bvBindExecute($conexao,
        'INSERT INTO cadastro (nome_cliente, Dt_nascimento, email, senha, sexo, telefone, CPF, nome_usuario) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $valores['nome_cliente'],
            $valores['Dt_nascimento'],
            $email,
            bvPrepararSenhaParaSalvar($conexao, $senha),
            $sexoGravar,
            $valores['telefone'] !== '' ? $valores['telefone'] : null,
            $valores['CPF'] !== '' ? $valores['CPF'] : null,
            '', // apelido: escolhido no primeiro login (escolher_apelido.php)
        ], 'ssssssss');
    mysqli_stmt_close($stmt);
    $cadastrado = true;
} catch (Throwable $erro) {
    error_log('Falha ao cadastrar usuário: ' . $erro->getMessage());
}

if (!$cadastrado) {
    bvCadReexibir(['_geral' => 'Não foi possível concluir o cadastro agora. Tente novamente em instantes.'], $valores, $retorno);
}

$linkLogin = 'login.html?cadastro=ok' . ($retorno !== '' ? '&retorno=' . rawurlencode($retorno) : '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Cadastro </title>
    <link rel="stylesheet" href="../CSS/conta.css">
</head>
<body>
    <style>
        section{
            text-align: center;
            display: flex;
            margin-top: 10%;
        }
    </style>

    <section>
        <h2> Cadastro efetuado com sucesso </h2> <br>
        <a href="<?= bvEscapar($linkLogin) ?>"> <strong> Agora faça seu primeiro login </strong> </a>
        <br><br>
        <a href="../index.html">
            <strong>Voltar ao menu</strong>
        </a>
    </section>

</body>
</html>
