<?php

require_once __DIR__ . '/../config.php';
// Mantém o endereço antigo disponível e encaminha os filtros GET ao catálogo.
$permitidos = ['tipo', 'tema', 'genero', 'pesquisa', 'ordem', 'pagina'];
$parametros = [];
foreach ($permitidos as $chave) {
    if (isset($_GET[$chave]) && is_string($_GET[$chave])) $parametros[$chave] = $_GET[$chave];
}
$destino = 'catalogo.php' . ($parametros ? '?' . http_build_query($parametros) : '');
header('Location: ' . $destino, true, 302);
exit;
