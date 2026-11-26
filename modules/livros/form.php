
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Somente administrador e professor podem cadastrar livros
exigirPerfil(['admin', 'professor']);

$mensagem = '';
$tipoMensagem = '';

// Dados iniciais
$titulo = '';
$autor = '';
$ano_publicacao = '';
$quantidade_total = 1;

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $ano_publicacao = trim($_POST['ano_publicacao'] ?? '');

    $quantidade_total = filter_var(
        $_POST['quantidade_total'] ?? null,
        FILTER_VALIDATE_INT
    );

    // Validar campos obrigatórios
    if (empty($titulo) || empty($autor)) {

        $mensagem = 'Preencha o título e o autor.';
        $tipoMensagem = 'erro';

    } elseif (
        $quantidade_total === false ||
        $quantidade_total < 1
    ) {

        $mensagem = 'Informe uma quantidade válida.';
        $tipoMensagem = 'erro';

    } elseif (
        $ano_publicacao !== '' &&
        (
            filter_var($ano_publicacao, FILTER_VALIDATE_INT) === false ||
            (int) $ano_publicacao < 0
        )
    ) {

        $mensagem = 'Informe um ano de publicação válido.';
        $tipoMensagem = 'erro';

    } else {

        try {

            // Quantidade disponível começa igual à quantidade total
            $quantidade_disponivel = $quantidade_total;

            // Inserir livro no banco
            $stmt = $pdo->prepare(
                'INSERT INTO livros
                (
                    titulo,
                    autor,
                    ano_publicacao,
                    quantidade_total,
                    quantidade_disponivel
                )
                VALUES
                (
                    :titulo,
                    :autor,
                    :ano_publicacao,
                    :quantidade_total,
                    :quantidade_disponivel
                )'
            );

            $stmt->execute([
                'titulo' => $titulo,
                'autor' => $autor,
                'ano_publicacao' => $ano_publicacao !== ''
                    ? $ano_publicacao
                    : null,
                'quantidade_total' => $quantidade_total,
                'quantidade_disponivel' => $quantidade_disponivel
            ]);

            $mensagem = 'Livro cadastrado com sucesso!';
            $tipoMensagem = 'sucesso';

            // Limpar formulário
            $titulo = '';
            $autor = '';
            $ano_publicacao = '';
            $quantidade_total = 1;

        } catch (PDOException $e) {

            $mensagem = 'Erro ao cadastrar livro. Tente novamente.';
            $tipoMensagem = 'erro';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Novo livro - BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Novo livro</h1>

        <?php if (!empty($mensagem)): ?>

            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <label>Título</label>

            <input
                type="text"
                name="titulo"
                value="<?= htmlspecialchars($titulo) ?>"
                required
            >

            <label>Autor</label>

            <input
                type="text"
                name="autor"
                value="<?= htmlspecialchars($autor) ?>"
                required
            >

            <label>Ano de publicação</label>

            <input
                type="number"
                name="ano_publicacao"
                value="<?= htmlspecialchars($ano_publicacao) ?>"
            >

            <label>Quantidade total</label>

            <input
                type="number"
                name="quantidade_total"
                min="1"
                value="<?= htmlspecialchars((string) $quantidade_total) ?>"
                required
            >

            <button type="submit">
                Cadastrar livro
            </button>

            <a href="index.php">
                Voltar para listagem
            </a>

        </form>

    </div>

</main>

</body>
</html>
