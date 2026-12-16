<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autenticacao.php';

$opcoesAvatar = [
    'leitura' => 'Leitura',
    'ensino' => 'Ensino',
    'ideias' => 'Ideias',
    'escrita' => 'Escrita',
    'tecnologia' => 'Tecnologia',
    'livro' => 'Livro',
    'pesquisa' => 'Pesquisa',
    'conquista' => 'Conquista',
];

$usuarioId = bvExigirLogin();
try {
    $usuario = bvCarregarUsuario($conexao, $usuarioId);
    if ($usuario) {
        $stmt = bvBindExecute($conexao,
            'SELECT Dt_nascimento, sexo, telefone, CPF FROM cadastro WHERE id_cliente = ? LIMIT 1',
            [$usuarioId], 'i');
        $resultado = mysqli_stmt_get_result($stmt);
        $dadosAdicionais = $resultado ? mysqli_fetch_assoc($resultado) : null;
        mysqli_stmt_close($stmt);
        if (!$dadosAdicionais) {
            throw new RuntimeException('Não foi possível carregar os dados adicionais do perfil.');
        }
        $usuario = array_merge($usuario, $dadosAdicionais);
    }
} catch (Throwable $erro) {
    error_log('Falha ao carregar dados para edição: ' . $erro->getMessage());
    $usuario = null;
}
if (!$usuario) {
    bvIniciarSessao();
    $_SESSION = [];
    session_destroy();
    header('Location: login.html', true, 303);
    exit;
}

$nomeCookieAvatar = 'bv_avatar_' . $usuarioId;
$avatarId = $_COOKIE[$nomeCookieAvatar] ?? '';
if (!is_string($avatarId) || !isset($opcoesAvatar[$avatarId])) {
    $avatarId = '';
}
$avatarNavId = $avatarId;
$avatarSelecionadoModal = $avatarId !== '' ? $avatarId : (string) array_key_first($opcoesAvatar);
$nome = (string) $usuario['nome_cliente'];
$apelido = (string) ($usuario['nome_usuario'] ?? '');
$nascimento = (string) ($usuario['Dt_nascimento'] ?? '');
$email = (string) $usuario['email'];
$sexo = (string) ($usuario['sexo'] ?? '');
$telefone = (string) ($usuario['telefone'] ?? '');
$cpf = (string) ($usuario['CPF'] ?? '');
$senhaNova = '';
$limiteSenha = bvLimiteSenha($conexao);
$erro = '';
$mensagem = (($_GET['resultado'] ?? '') === 'avatar') ? 'Sua imagem de perfil foi atualizada.' : '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $acao = $_POST['acao'] ?? 'dados';
    if (!bvValidarCsrf($_POST['csrf_token'] ?? null)) {
        $erro = 'A sessão expirou. Atualize a página e tente novamente.';
    } elseif (!is_string($acao)) {
        $erro = 'Confira os dados informados.';
    } elseif ($acao === 'avatar') {
        $avatarRecebido = $_POST['avatar'] ?? '';
        if (!is_string($avatarRecebido) || !isset($opcoesAvatar[$avatarRecebido])) {
            $erro = 'Selecione uma das imagens disponíveis.';
        } else {
            $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/Conta/editar_perfil.php'));
            $cookiePath = rtrim(dirname(dirname($scriptPath)), '/');
            if ($cookiePath === '' || $cookiePath === '.') {
                $cookiePath = '/';
            }
            setcookie($nomeCookieAvatar, $avatarRecebido, [
                'expires' => time() + 31536000,
                'path' => $cookiePath,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $retorno = $_POST['retorno'] ?? 'editar';
            if (!is_string($retorno) || !in_array($retorno, ['editar', 'perfil'], true)) {
                $retorno = 'editar';
            }
            $destino = $retorno === 'perfil'
                ? 'perfil.php?resultado=avatar'
                : 'editar_perfil.php?resultado=avatar';
            header('Location: ' . $destino, true, 303);
            exit;
        }
    } elseif ($acao !== 'dados') {
        $erro = 'Confira os dados informados.';
    } else {
        $nomeRecebido = $_POST['nome_cliente'] ?? '';
        $apelidoRecebido = $_POST['nome_usuario'] ?? '';
        $nascimentoRecebido = $_POST['Dt_nascimento'] ?? '';
        $emailRecebido = $_POST['email'] ?? '';
        $senhaRecebida = $_POST['senha'] ?? '';
        $sexoRecebido = $_POST['sexo'] ?? '';
        $telefoneRecebido = $_POST['telefone'] ?? '';
        $cpfRecebido = $_POST['CPF'] ?? '';

        $valoresRecebidos = [
            $nomeRecebido, $apelidoRecebido, $nascimentoRecebido, $emailRecebido,
            $senhaRecebida, $sexoRecebido, $telefoneRecebido, $cpfRecebido,
        ];
        foreach ($valoresRecebidos as $valorRecebido) {
            if (!is_string($valorRecebido)) {
                $erro = 'Confira os dados informados.';
                break;
            }
        }

        if ($erro === '') {
            $nome = trim($nomeRecebido);
            $apelido = trim($apelidoRecebido);
            $nascimento = trim($nascimentoRecebido);
            $email = trim($emailRecebido);
            $senhaNova = $senhaRecebida;
            $sexo = trim($sexoRecebido);
            $telefone = trim($telefoneRecebido);
            $cpf = trim($cpfRecebido);

            if ($nome === '' || mb_strlen($nome, 'UTF-8') < 2 || mb_strlen($nome, 'UTF-8') > 60) {
                $erro = 'Informe seu nome completo, com até 60 caracteres.';
            } elseif ($apelido === '' || mb_strlen($apelido, 'UTF-8') > 30) {
                $erro = 'Informe um nome de usuário com até 30 caracteres.';
            } elseif ($nascimento === '') {
                $erro = 'Informe sua data de nascimento.';
            } elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nascimento, $partesData) || !checkdate((int) $partesData[2], (int) $partesData[3], (int) $partesData[1])) {
                $erro = 'Informe uma data de nascimento válida.';
            } elseif ((int) $partesData[1] < 1900) {
                $erro = 'Informe uma data de nascimento válida.';
            } elseif ($nascimento > (new DateTimeImmutable('today'))->format('Y-m-d')) {
                $erro = 'A data de nascimento não pode estar no futuro.';
            } elseif (strlen($email) > 40 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erro = 'Informe um e-mail válido com até 40 caracteres.';
            } elseif ($senhaNova !== '' && strlen($senhaNova) < 6) {
                $erro = 'A nova senha precisa ter pelo menos 6 caracteres.';
            } elseif ($senhaNova !== '' && strlen($senhaNova) > $limiteSenha) {
                $erro = 'A nova senha pode ter no máximo ' . $limiteSenha . ' caracteres.';
            } elseif (!in_array($sexo, ['', 'Masculino', 'Feminino', 'Outro', 'Prefiro não dizer'], true)) {
                $erro = 'Selecione uma das opções de sexo disponíveis.';
            } elseif ($telefone !== '' && (strlen($telefone) > 19 || preg_match('/[^0-9 ()+\-.]/', $telefone) || strlen((string) preg_replace('/\D+/', '', $telefone)) < 8 || strlen((string) preg_replace('/\D+/', '', $telefone)) > 15)) {
                $erro = 'Digite um telefone válido com DDD.';
            } elseif ($cpf !== '' && (strlen($cpf) > 14 || preg_match('/[^0-9.\-]/', $cpf) || strlen((string) preg_replace('/\D+/', '', $cpf)) !== 11)) {
                $erro = 'O CPF precisa ter 11 números.';
            } else {
                try {
                    $stmt = bvBindExecute($conexao,
                        'SELECT id_cliente FROM cadastro WHERE email = ? AND id_cliente <> ? LIMIT 1',
                        [$email, $usuarioId], 'si');
                    $duplicado = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    mysqli_stmt_close($stmt);
                    if ($duplicado) {
                        $erro = 'Este e-mail já está associado a outra conta.';
                    } else {
                        $sexoParaSalvar = $sexo === 'Prefiro não dizer' ? '' : $sexo;
                        $valoresAtualizacao = [
                            $nome,
                            $nascimento,
                            $email,
                            $sexoParaSalvar,
                            $telefone !== '' ? $telefone : null,
                            $cpf !== '' ? $cpf : null,
                            $apelido,
                        ];
                        $sqlAtualizacao = 'UPDATE cadastro SET nome_cliente = ?, Dt_nascimento = ?, email = ?, sexo = ?, telefone = ?, CPF = ?, nome_usuario = ? WHERE id_cliente = ?';
                        $tiposAtualizacao = 'sssssssi';
                        if ($senhaNova !== '') {
                            $senhaParaSalvar = bvPrepararSenhaParaSalvar($conexao, $senhaNova);
                            $sqlAtualizacao = 'UPDATE cadastro SET nome_cliente = ?, Dt_nascimento = ?, email = ?, senha = ?, sexo = ?, telefone = ?, CPF = ?, nome_usuario = ? WHERE id_cliente = ?';
                            array_splice($valoresAtualizacao, 3, 0, [$senhaParaSalvar]);
                            $tiposAtualizacao = 'ssssssssi';
                        }
                        $valoresAtualizacao[] = $usuarioId;
                        $stmt = bvBindExecute($conexao, $sqlAtualizacao, $valoresAtualizacao, $tiposAtualizacao);
                        mysqli_stmt_close($stmt);
                        header('Location: perfil.php?resultado=salvo', true, 303);
                        exit;
                    }
                } catch (Throwable $falha) {
                    error_log('Falha ao atualizar perfil: ' . $falha->getMessage());
                    $erro = 'Não foi possível atualizar seus dados agora.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar perfil | Biblioteca Virtual</title>
    <link rel="stylesheet" href="../CSS/catalogo.css">
    <link rel="stylesheet" href="../CSS/perfil.css">
    <link rel="stylesheet" href="../CSS/busca.css">
</head>
<body>
<header class="catalogo-cabecalho texto-ampliado">
    <a class="marca" href="../logado.php" aria-label="Biblioteca Virtual — página inicial"><img class="logo-imagem" src="../imagens/logo-biblioteca.jpeg" alt="Biblioteca Virtual"></a>
    <form class="pesquisa busca-global" role="search" action="../Catálogo/catalogo.php" method="get" data-suggestions-url="../Catálogo/sugestoes.php" data-detail-url="../Catálogo/detalhes.php">
            <label class="sr-only" for="busca-global-input">Pesquise por livros, filmes, séries ou documentários</label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="busca-global-input" name="pesquisa" type="search" placeholder="Busque um repertório..." autocomplete="off" aria-autocomplete="list" aria-controls="busca-global-lista" aria-expanded="false">
            <button type="submit" aria-label="Pesquisar">Buscar</button>
            <div class="busca-sugestoes" hidden>
                <div class="busca-sugestoes-lista" id="busca-global-lista" role="listbox" aria-label="Sugestões de obras"></div>
                <a class="busca-ver-todos" href="../Catálogo/catalogo.php" hidden>Ver todos os resultados</a>
            </div>
        </form>
    <nav class="links-navegacao" aria-label="Navegação principal"><a href="../Catálogo/catalogo.php">Explore o catálogo</a><a href="estante.php">Minha Estante</a></nav>
    <div class="acoes-cabecalho"><a class="perfil-usuario" href="perfil.php"><span class="icone-usuario" aria-hidden="true"><?php if ($avatarNavId !== ''): ?><span class="avatar-nav-sprite avatar-nav--<?= htmlspecialchars($avatarNavId, ENT_QUOTES, 'UTF-8') ?>"></span><?php else: ?><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg><?php endif; ?></span><span><?= bvEscapar($usuario['nome_usuario'] ?: $usuario['nome_cliente']) ?></span></a><a href="sair.php">Sair</a></div>
</header>
<main class="catalogo-container edicao-container">
    <section class="edicao-intro"><h1>Editar perfil</h1><a href="perfil.php">← Voltar ao perfil</a></section>
    <?php if ($erro !== ''): ?><p class="mensagem-perfil erro-perfil" role="alert"><?= bvEscapar($erro) ?></p><?php endif; ?>
    <?php if ($mensagem !== ''): ?><p class="mensagem-perfil" role="status"><?= bvEscapar($mensagem) ?></p><?php endif; ?>

    <section class="painel-edicao secao-edicao" aria-labelledby="dados-cadastrados-titulo">
        <div class="cabecalho-secao-edicao"><h2 id="dados-cadastrados-titulo">Dados cadastrados</h2><p>Atualize as informações da sua conta.</p></div>
        <form action="editar_perfil.php" method="post" class="form-perfil">
            <input type="hidden" name="csrf_token" value="<?= bvEscapar(bvTokenCsrf()) ?>">
            <input type="hidden" name="acao" value="dados">
            <label for="nome_cliente">Nome completo <span aria-hidden="true">*</span></label>
            <input id="nome_cliente" name="nome_cliente" type="text" maxlength="60" autocomplete="name" required value="<?= bvEscapar($nome) ?>">
            <label for="nome_usuario">Nome de usuário <span aria-hidden="true">*</span></label>
            <input id="nome_usuario" name="nome_usuario" type="text" maxlength="30" autocomplete="nickname" required value="<?= bvEscapar($apelido) ?>">
            <label for="Dt_nascimento">Data de Nascimento <span aria-hidden="true">*</span></label>
            <input id="Dt_nascimento" name="Dt_nascimento" type="date" min="1900-01-01" max="<?= bvEscapar(date('Y-m-d')) ?>" autocomplete="bday" required value="<?= bvEscapar($nascimento) ?>">
            <label for="email">Email <span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" maxlength="40" autocomplete="email" required value="<?= bvEscapar($email) ?>">
            <label for="senha">Senha</label>
            <input id="senha" name="senha" type="password" minlength="6" maxlength="<?= $limiteSenha ?>" autocomplete="new-password" placeholder="Deixe em branco para manter a senha atual" aria-describedby="dica-senha">
            <p class="dica-campo" id="dica-senha">Informe uma nova senha somente se quiser alterá-la.</p>
            <label for="sexo">Sexo <span class="opcional">(opcional)</span></label>
            <select id="sexo" name="sexo">
                <option value="" <?= $sexo === '' ? 'selected' : '' ?>>Prefiro não dizer</option>
                <option value="Masculino" <?= $sexo === 'Masculino' ? 'selected' : '' ?>>Masculino</option>
                <option value="Feminino" <?= $sexo === 'Feminino' ? 'selected' : '' ?>>Feminino</option>
                <option value="Outro" <?= $sexo === 'Outro' ? 'selected' : '' ?>>Outro</option>
            </select>
            <label for="telefone">Telefone <span class="opcional">(opcional)</span></label>
            <input id="telefone" name="telefone" type="tel" maxlength="19" autocomplete="tel" inputmode="tel" value="<?= bvEscapar($telefone) ?>">
            <label for="CPF">CPF <span class="opcional">(opcional)</span></label>
            <input id="CPF" name="CPF" type="text" maxlength="14" inputmode="numeric" value="<?= bvEscapar($cpf) ?>">
            <button type="submit">Salvar alterações</button>
        </form>
    </section>

    <section class="painel-edicao painel-aparencia" aria-labelledby="aparencia-titulo">
        <div class="cabecalho-secao-edicao"><h2 id="aparencia-titulo">Aparência</h2><p>Personalize a imagem exibida no seu perfil.</p></div>
        <button class="avatar-edicao-preview" type="button" data-dialog-open="dialog-avatar-edicao" aria-haspopup="dialog" aria-controls="dialog-avatar-edicao">
            <span class="avatar-preview-circulo" aria-hidden="true">
                <?php if ($avatarId !== ''): ?><span class="avatar-ilustracao avatar-opcao--<?= bvEscapar($avatarId) ?>"></span><?php else: ?><svg viewBox="0 0 64 64"><circle cx="32" cy="23" r="12"></circle><path d="M10 60c2-14 10-21 22-21s20 7 22 21"></path></svg><?php endif; ?>
            </span>
            <span class="avatar-preview-texto"><strong><?= $avatarId !== '' ? bvEscapar($opcoesAvatar[$avatarId]) : 'Imagem padrão' ?></strong><small>Clique na imagem para escolher outra.</small></span>
            <span class="avatar-preview-icone" aria-hidden="true">✎</span>
        </button>
    </section>

    <dialog class="modal-avatar" id="dialog-avatar-edicao" aria-labelledby="titulo-dialog-avatar-edicao">
        <form action="editar_perfil.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= bvEscapar(bvTokenCsrf()) ?>">
            <input type="hidden" name="acao" value="avatar">
            <input type="hidden" name="retorno" value="editar">
            <div class="topo-modal-avatar"><h3 id="titulo-dialog-avatar-edicao">Escolha sua imagem de perfil</h3><button class="fechar-modal-avatar" type="button" data-dialog-close aria-label="Fechar">×</button></div>
            <div class="grade-opcoes-avatar">
                <?php foreach ($opcoesAvatar as $idAvatar => $rotuloAvatar): ?>
                    <label class="opcao-avatar">
                        <input type="radio" name="avatar" value="<?= bvEscapar($idAvatar) ?>" <?= $avatarSelecionadoModal === $idAvatar ? 'checked' : '' ?> required>
                        <span class="conteudo-opcao-avatar"><span class="imagem-opcao-avatar"><span class="avatar-ilustracao avatar-opcao--<?= bvEscapar($idAvatar) ?>" aria-hidden="true"></span></span><span class="rotulo-opcao-avatar"><?= bvEscapar($rotuloAvatar) ?></span></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="acoes-modal-avatar"><button class="botao-cancelar-avatar" type="button" data-dialog-close>Cancelar</button><button class="botao-salvar-avatar" type="submit">Salvar imagem</button></div>
        </form>
    </dialog>
</main>
<footer class="catalogo-rodape">Biblioteca Virtual · Cultura que vira argumento</footer>
<script>
document.querySelectorAll('[data-dialog-open]').forEach((botao) => {
    const dialogo = document.getElementById(botao.dataset.dialogOpen);
    if (dialogo) {
        botao.addEventListener('click', () => {
            if (typeof dialogo.showModal === 'function') dialogo.showModal();
            else dialogo.setAttribute('open', '');
        });
    }
});
document.querySelectorAll('[data-dialog-close]').forEach((botao) => {
    botao.addEventListener('click', () => {
        const dialogo = botao.closest('dialog');
        if (dialogo && typeof dialogo.close === 'function') dialogo.close();
        else if (dialogo) dialogo.removeAttribute('open');
    });
});
</script>
    <script src="../scripts/busca-sugestoes.js?v=1" defer></script>
</body>
</html>
