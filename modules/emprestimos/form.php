
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Somente administrador e professor podem registrar empréstimos
exigirPerfil(['admin', 'professor']);

$mensagem = '';
$tipoMensagem = '';

// Buscar alunos ativos
$usuarios = $pdo->query(
    "SELECT id, nome
     FROM usuarios
     WHERE tipo = 'aluno'
     AND status = 'ativo'
     ORDER BY nome"
)->fetchAll(PDO::FETCH_ASSOC);

// Buscar livros disponíveis
$livros = $pdo->query(
    "SELECT id, titulo, quantidade_disponivel
     FROM livros
     WHERE quantidade_disponivel > 0
     ORDER BY titulo"
)->fetchAll(PDO::FETCH_ASSOC);

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario_id = filter_var(
        $_POST['usuario_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $livro_id = filter_var(
        $_POST['livro_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $data_devolucao_prevista = $_POST['data_devolucao_prevista'] ?? '';

    // Validar campos
    if (
        $usuario_id === false ||
        $usuario_id < 1 ||
        $livro_id === false ||
        $livro_id < 1 ||
        empty($data_devolucao_prevista)
    ) {

        $mensagem = 'Preencha todos os campos corretamente.';
        $tipoMensagem = 'erro';

    } else {

        try {

            // Iniciar transação
            $pdo->beginTransaction();

            // Verificar se o aluno existe e está ativo
            $stmt = $pdo->prepare(
                "SELECT id
                 FROM usuarios
                 WHERE id = :id
                 AND tipo = 'aluno'
                 AND status = 'ativo'"
            );

            $stmt->execute([
                'id' => $usuario_id
            ]);

            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$usuario) {

                throw new Exception('Aluno não encontrado ou inativo.');

            }

            // Buscar livro e bloquear registro durante a operação
            $stmt = $pdo->prepare(
                'SELECT id, quantidade_disponivel
                 FROM livros
                 WHERE id = :id
                 FOR UPDATE'
            );

            $stmt->execute([
                'id' => $livro_id
            ]);

            $livro = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificar se o livro existe
            if (!$livro) {

                throw new Exception('Livro não encontrado.');

            }

            // Verificar disponibilidade
            if ($livro['quantidade_disponivel'] <= 0) {

                throw new Exception('Este livro não possui exemplares disponíveis.');

            }

            // Registrar data atual da retirada
            $data_retirada = date('Y-m-d');

            // Inserir empréstimo
            $stmt = $pdo->prepare(
                'INSERT INTO emprestimos
                (
                    usuario_id,
                    livro_id,
                    data_retirada,
                    data_devolucao_prevista,
                    status
                )
                VALUES
                (
                    :usuario_id,
                    :livro_id,
                    :data_retirada,
                    :data_devolucao_prevista,
                    :status
                )'
            );

            $stmt->execute([
                'usuario_id' => $usuario_id,
                'livro_id' => $livro_id,
                'data_retirada' => $data_retirada,
                'data_devolucao_prevista' => $data_devolucao_prevista,
                'status' => 'ativo'
            ]);

            // Diminuir quantidade disponível em 1
            $stmt = $pdo->prepare(
                'UPDATE livros
                 SET quantidade_disponivel = quantidade_disponivel - 1
                 WHERE id = :id
                 AND quantidade_disponivel > 0'
            );

            $stmt->execute([
                'id' => $livro_id
            ]);

            // Confirmar transação
            $pdo->commit();

            $mensagem = 'Empréstimo registrado com sucesso!';
            $tipoMensagem = 'sucesso';

        } catch (Exception $e) {

            // Desfazer operações em caso de erro
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $mensagem = $e->getMessage();
            $tipoMensagem = 'erro';

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $mensagem = 'Erro ao registrar empréstimo. Tente novamente.';
            $tipoMensagem = 'erro';

        }
    }

    // Atualizar lista de livros disponíveis
    $livros = $pdo->query(
        "SELECT id, titulo, quantidade_disponivel
         FROM livros
         WHERE quantidade_disponivel > 0
         ORDER BY titulo"
    )->fetchAll(PDO::FETCH_ASSOC);

}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Novo empréstimo</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Novo empréstimo</h1>

        <?php if (!empty($mensagem)): ?>

            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <label>Aluno</label>

            <select name="usuario_id" required>

                <option value="">Selecione</option>

                <?php foreach ($usuarios as $usuario): ?>

                    <option value="<?= (int) $usuario['id'] ?>">
                        <?= htmlspecialchars($usuario['nome']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Livro</label>

            <select name="livro_id" required>

                <option value="">Selecione</option>

                <?php foreach ($livros as $livro): ?>

                    <option value="<?= (int) $livro['id'] ?>">
                        <?= htmlspecialchars($livro['titulo']) ?>
                        — <?= (int) $livro['quantidade_disponivel'] ?> disponível(is)
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Data prevista para devolução</label>

            <input
                type="date"
                name="data_devolucao_prevista"
                min="<?= date('Y-m-d') ?>"
                required
            >

            <button type="submit">
                Registrar empréstimo
            </button>

        </form>

    </div>

</main>

</body>
</html>
