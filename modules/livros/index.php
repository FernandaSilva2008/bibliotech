
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Todos os perfis podem visualizar os livros
exigirLogin();

// Verificar perfil
$podeCadastrar = in_array(
    $_SESSION['tipo'] ?? '',
    ['admin', 'professor'],
    true
);

$mensagem = '';
$tipoMensagem = '';

// Verificar se foi solicitado editar um livro
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$livroEdicao = null;

// Buscar livro para edição
if ($id !== null && $id !== false) {

    $stmt = $pdo->prepare(
        'SELECT * FROM livros WHERE id = :id'
    );

    $stmt->execute([
        'id' => $id
    ]);

    $livroEdicao = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$livroEdicao) {
        die('Livro não encontrado.');
    }

    if (!$podeCadastrar) {
        die('Você não tem permissão para editar livros.');
    }
}

// Processar edição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {

    exigirPerfil(['admin', 'professor']);

    $id = filter_var(
        $_POST['id'],
        FILTER_VALIDATE_INT
    );

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $ano_publicacao = trim($_POST['ano_publicacao'] ?? '');

    $quantidade_total = filter_var(
        $_POST['quantidade_total'] ?? null,
        FILTER_VALIDATE_INT
    );

    $quantidade_disponivel = filter_var(
        $_POST['quantidade_disponivel'] ?? null,
        FILTER_VALIDATE_INT
    );

    // Validar ID
    if ($id === false || $id < 1) {

        $mensagem = 'ID inválido.';
        $tipoMensagem = 'erro';

    // Validar título e autor
    } elseif (empty($titulo) || empty($autor)) {

        $mensagem = 'Preencha o título e o autor.';
        $tipoMensagem = 'erro';

    // Validar quantidade total
    } elseif (
        $quantidade_total === false ||
        $quantidade_total < 1
    ) {

        $mensagem = 'Informe uma quantidade total válida.';
        $tipoMensagem = 'erro';

    // Validar quantidade disponível
    } elseif (
        $quantidade_disponivel === false ||
        $quantidade_disponivel < 0 ||
        $quantidade_disponivel > $quantidade_total
    ) {

        $mensagem = 'A quantidade disponível deve estar entre 0 e a quantidade total.';
        $tipoMensagem = 'erro';

    // Validar ano
    } elseif (
        $ano_publicacao !== '' &&
        (
            filter_var($ano_publicacao, FILTER_VALIDATE_INT) === false ||
            (int) $ano_publicacao < 0
        )
    ) {

        $mensagem = 'Informe um ano válido.';
        $tipoMensagem = 'erro';

    } else {

        try {

            // Atualizar livro
            $stmt = $pdo->prepare(
                'UPDATE livros SET
                    titulo = :titulo,
                    autor = :autor,
                    ano_publicacao = :ano_publicacao,
                    quantidade_total = :quantidade_total,
                    quantidade_disponivel = :quantidade_disponivel
                 WHERE id = :id'
            );

            $stmt->execute([
                'titulo' => $titulo,
                'autor' => $autor,
                'ano_publicacao' => $ano_publicacao !== ''
                    ? $ano_publicacao
                    : null,
                'quantidade_total' => $quantidade_total,
                'quantidade_disponivel' => $quantidade_disponivel,
                'id' => $id
            ]);

            $mensagem = 'Livro atualizado com sucesso!';
            $tipoMensagem = 'sucesso';

            // Limpar modo de edição
            $livroEdicao = null;

        } catch (PDOException $e) {

            $mensagem = 'Erro ao atualizar livro. Tente novamente.';
            $tipoMensagem = 'erro';

        }
    }

    // Recuperar dados para continuar exibindo o formulário
    if ($tipoMensagem === 'erro') {

        $livroEdicao = [
            'id' => $id,
            'titulo' => $titulo,
            'autor' => $autor,
            'ano_publicacao' => $ano_publicacao,
            'quantidade_total' => $quantidade_total,
            'quantidade_disponivel' => $quantidade_disponivel
        ];
    }
}

// Buscar livros cadastrados
$stmt = $pdo->prepare(
    'SELECT
        id,
        titulo,
        autor,
        ano_publicacao,
        quantidade_total,
        quantidade_disponivel
     FROM livros
     ORDER BY titulo'
);

$stmt->execute();

$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Livros - BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="page-title">

        <h1>Acervo de livros</h1>

        <?php if ($podeCadastrar): ?>

            <a class="button" href="form.php">
                Novo livro
            </a>

        <?php endif; ?>

    </div>

    <?php if (!empty($mensagem)): ?>

        <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
            <?= htmlspecialchars($mensagem) ?>
        </div>

    <?php endif; ?>

    <?php if ($livroEdicao && $podeCadastrar): ?>

        <div class="card">

            <h2>Editar livro</h2>

            <form method="POST" action="index.php?id=<?= (int) $livroEdicao['id'] ?>">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $livroEdicao['id'] ?>"
                >

                <label>Título</label>

                <input
                    type="text"
                    name="titulo"
                    value="<?= htmlspecialchars($livroEdicao['titulo']) ?>"
                    required
                >

                <label>Autor</label>

                <input
                    type="text"
                    name="autor"
                    value="<?= htmlspecialchars($livroEdicao['autor']) ?>"
                    required
                >

                <label>Ano de publicação</label>

                <input
                    type="number"
                    name="ano_publicacao"
                    value="<?= htmlspecialchars((string) ($livroEdicao['ano_publicacao'] ?? '')) ?>"
                >

                <label>Quantidade total</label>

                <input
                    type="number"
                    name="quantidade_total"
                    min="1"
                    value="<?= htmlspecialchars((string) $livroEdicao['quantidade_total']) ?>"
                    required
                >

                <label>Quantidade disponível</label>

                <input
                    type="number"
                    name="quantidade_disponivel"
                    min="0"
                    value="<?= htmlspecialchars((string) $livroEdicao['quantidade_disponivel']) ?>"
                    required
                >

                <button type="submit">
                    Salvar alterações
                </button>

                <a href="index.php">
                    Cancelar
                </a>

            </form>

        </div>

    <?php endif; ?>

    <div class="card">

        <table>

            <thead>

                <tr>

                    <th>Título</th>
                    <th>Autor</th>
                    <th>Ano de publicação</th>
                    <th>Quantidade total</th>
                    <th>Quantidade disponível</th>

                    <?php if ($podeCadastrar): ?>
                        <th>Ações</th>
                    <?php endif; ?>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($livros as $livro): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($livro['titulo']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($livro['autor']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars((string) ($livro['ano_publicacao'] ?? '')) ?>
                        </td>

                        <td>
                            <?= (int) $livro['quantidade_total'] ?>
                        </td>

                        <td>
                            <?= (int) $livro['quantidade_disponivel'] ?>
                        </td>

                        <?php if ($podeCadastrar): ?>

                            <td>
                                <a class="button"
                                   href="index.php?id=<?= (int) $livro['id'] ?>">
                                    Editar
                                </a>
                            </td>

                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($livros)): ?>

                    <tr>

                        <td colspan="<?= $podeCadastrar ? 6 : 5 ?>">
                            Nenhum livro cadastrado.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>


