
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Todos os perfis podem visualizar os livros
exigirLogin();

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

// Recuperar todos os livros
$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Verificar perfil
$podeCadastrar = in_array(
    $_SESSION['tipo'] ?? '',
    ['admin', 'professor'],
    true
);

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

    <div class="card">

        <table>

            <thead>

                <tr>

                    <th>Título</th>
                    <th>Autor</th>
                    <th>Ano de publicação</th>
                    <th>Quantidade total</th>
                    <th>Quantidade disponível</th>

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

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($livros)): ?>

                    <tr>

                        <td colspan="5">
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

