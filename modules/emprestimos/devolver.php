
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Somente administrador e professor podem registrar devoluções
exigirPerfil(['admin', 'professor']);

$mensagem = '';
$tipoMensagem = '';

// Receber ID do empréstimo
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

try {

    // Iniciar transação
    $pdo->beginTransaction();

    // Buscar empréstimo e bloquear registro
    $stmt = $pdo->prepare(
        'SELECT id, livro_id, status
         FROM emprestimos
         WHERE id = :id
         FOR UPDATE'
    );

    $stmt->execute([
        'id' => $id
    ]);

    $emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar se o empréstimo existe
    if (!$emprestimo) {

        throw new Exception('Empréstimo não encontrado.');

    }

    // Verificar se já foi devolvido
    if ($emprestimo['status'] === 'devolvido') {

        throw new Exception('Este livro já foi devolvido.');

    }

    // Verificar se está ativo ou atrasado
    if (!in_array($emprestimo['status'], ['ativo', 'atrasado'], true)) {

        throw new Exception('Não é possível devolver este empréstimo.');

    }

    // Registrar data real da devolução
    $data_devolucao_real = date('Y-m-d');

    // Atualizar empréstimo
    $stmt = $pdo->prepare(
        "UPDATE emprestimos
         SET status = 'devolvido',
             data_devolucao_real = :data_devolucao_real
         WHERE id = :id"
    );

    $stmt->execute([
        'data_devolucao_real' => $data_devolucao_real,
        'id' => $id
    ]);

    // Aumentar quantidade disponível do livro em 1
    $stmt = $pdo->prepare(
        'UPDATE livros
         SET quantidade_disponivel = quantidade_disponivel + 1
         WHERE id = :livro_id'
    );

    $stmt->execute([
        'livro_id' => $emprestimo['livro_id']
    ]);

    // Verificar se o livro foi atualizado
    if ($stmt->rowCount() !== 1) {

        throw new Exception('Não foi possível atualizar a quantidade do livro.');

    }

    // Confirmar transação
    $pdo->commit();

    $mensagem = 'Devolução registrada com sucesso!';
    $tipoMensagem = 'sucesso';

} catch (PDOException $e) {

    // Desfazer alterações em caso de erro
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $mensagem = 'Erro no banco de dados. Verifique os campos da tabela.';
    $tipoMensagem = 'erro';

} catch (Exception $e) {

    // Desfazer alterações em caso de erro
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $mensagem = $e->getMessage();
    $tipoMensagem = 'erro';

}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Devolução - BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Registrar devolução</h1>

        <?php if (!empty($mensagem)): ?>

            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>

        <?php endif; ?>

        <a class="button" href="index.php">
            Voltar
        </a>

    </div>

</main>

</body>
</html>

