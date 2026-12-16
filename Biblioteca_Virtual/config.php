<?php
/* Configure estas variáveis no ambiente do servidor; nunca versione credenciais. */
$servidor = getenv('BV_DB_HOST') ?: '';
$usuario = getenv('BV_DB_USER') ?: '';
$senha = getenv('BV_DB_PASSWORD') ?: '';
$bdname = getenv('BV_DB_NAME') ?: '';

if ($servidor === '' || $usuario === '' || $senha === '' || $bdname === '') {
    error_log('Configuração do banco de dados ausente. Defina BV_DB_HOST, BV_DB_USER, BV_DB_PASSWORD e BV_DB_NAME.');
    http_response_code(500);
    exit('Configuração do banco de dados ausente. Consulte o README para configurar o ambiente.');
}

$conexao = mysqli_connect($servidor, $usuario, $senha, $bdname);

if (!$conexao) {
    error_log('Falha na conexão com o banco de dados: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Verifique as configurações de conexão.');
}

mysqli_set_charset($conexao, "utf8mb4");
?>
