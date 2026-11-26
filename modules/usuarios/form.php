
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

// Receber ID pela URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Dados iniciais do formulário
$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';
$tipoMensagem = '';

// Verificar se está editando um usuário
if ($id) {

    $stmt = $pdo->prepare(
        'SELECT * FROM usuarios WHERE id = :id'
    );

    $stmt->execute([
        'id' => $id
    ]);

    $usuarioEncontrado = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuarioEncontrado) {
        die('Usuário não encontrado.');
    }

    $usuario = $usuarioEncontrado;
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    // Manter os dados preenchidos
    $usuario['nome'] = $nome;
    $usuario['email'] = $email;
    $usuario['tipo'] = $tipo;
    $usuario['status'] = $status;

    // Validar campos
    if (empty($nome) || empty($email)) {

        $mensagem = 'Preencha todos os campos obrigatórios.';
        $tipoMensagem = 'erro';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mensagem = 'Informe um e-mail válido.';
        $tipoMensagem = 'erro';

    } elseif (!$id && empty($senha)) {

        $mensagem = 'Informe uma senha para cadastrar o usuário.';
        $tipoMensagem = 'erro';

    } elseif (!in_array($tipo, ['aluno', 'professor', 'admin'], true)) {

        $mensagem = 'Tipo de usuário inválido.';
        $tipoMensagem = 'erro';

    } elseif (!in_array($status, ['ativo', 'bloqueado'], true)) {

        $mensagem = 'Status inválido.';
        $tipoMensagem = 'erro';

    } else {

        try {

            // Verificar se o e-mail já está cadastrado
            if ($id) {

                $stmt = $pdo->prepare(
                    'SELECT id FROM usuarios
                     WHERE email = :email
                     AND id != :id'
                );

                $stmt->execute([
                    'email' => $email,
                    'id' => $id
                ]);

            } else {

                $stmt = $pdo->prepare(
                    'SELECT id FROM usuarios
                     WHERE email = :email'
                );

                $stmt->execute([
                    'email' => $email
                ]);
            }

            if ($stmt->fetch()) {

                $mensagem = 'Este e-mail já está cadastrado.';
                $tipoMensagem = 'erro';

            } else {

                // EDITAR USUÁRIO
                if ($id) {

                    if (!empty($senha)) {

                        // Atualizar incluindo a senha
                        $senhaHash = password_hash(
                            $senha,
                            PASSWORD_DEFAULT
                        );

                        $stmt = $pdo->prepare(
                            'UPDATE usuarios SET
                                nome = :nome,
                                email = :email,
                                senha = :senha,
                                tipo = :tipo,
                                status = :status
                             WHERE id = :id'
                        );

                        $stmt->execute([
                            'nome' => $nome,
                            'email' => $email,
                            'senha' => $senhaHash,
                            'tipo' => $tipo,
                            'status' => $status,
                            'id' => $id
                        ]);

                    } else {

                        // Atualizar sem alterar a senha
                        $stmt = $pdo->prepare(
                            'UPDATE usuarios SET
                                nome = :nome,
                                email = :email,
                                tipo = :tipo,
                                status = :status
                             WHERE id = :id'
                        );

                        $stmt->execute([
                            'nome' => $nome,
                            'email' => $email,
                            'tipo' => $tipo,
                            'status' => $status,
                            'id' => $id
                        ]);
                    }

                    $mensagem = 'Usuário atualizado com sucesso!';
                    $tipoMensagem = 'sucesso';

                    // Buscar novamente os dados atualizados
                    $stmt = $pdo->prepare(
                        'SELECT * FROM usuarios WHERE id = :id'
                    );

                    $stmt->execute([
                        'id' => $id
                    ]);

                    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

                } else {

                    // CADASTRAR NOVO USUÁRIO

                    $senhaHash = password_hash(
                        $senha,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare(
                        'INSERT INTO usuarios
                        (nome, email, senha, tipo, status)
                        VALUES
                        (:nome, :email, :senha, :tipo, :status)'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'senha' => $senhaHash,
                        'tipo' => $tipo,
                        'status' => $status
                    ]);

                    $mensagem = 'Usuário cadastrado com sucesso!';
                    $tipoMensagem = 'sucesso';

                    // Limpar formulário
                    $usuario = [
                        'nome' => '',
                        'email' => '',
                        'tipo' => 'aluno',
                        'status' => 'ativo'
                    ];
                }
            }

        } catch (PDOException $e) {

            // Verificar erro de e-mail duplicado no banco
            if ($e->getCode() == '23000') {

                $mensagem = 'Este e-mail já está cadastrado.';

            } else {

                $mensagem = 'Erro ao salvar usuário. Tente novamente.';
            }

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

    <title><?= $id ? 'Editar' : 'Novo' ?> usuário</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>
            <?= $id ? 'Editar usuário' : 'Novo usuário' ?>
        </h1>

        <?php if (!empty($mensagem)): ?>

            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">

                <?= htmlspecialchars($mensagem) ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <label>Nome</label>

            <input
                type="text"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome']) ?>"
                required
            >

            <label>E-mail</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email']) ?>"
                required
            >

            <label>
                Senha
                <?= $id ? '(deixe vazia para manter a senha atual)' : '' ?>
            </label>

            <input
                type="password"
                name="senha"
                <?= $id ? '' : 'required' ?>
            >

            <label>Tipo</label>

            <select name="tipo" required>

                <option value="aluno"
                    <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>
                    Aluno
                </option>

                <option value="professor"
                    <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>
                    Professor
                </option>

                <option value="admin"
                    <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>
                    Administrador
                </option>

            </select>

            <label>Status</label>

            <select name="status" required>

                <option value="ativo"
                    <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>
                    Ativo
                </option>

                <option value="bloqueado"
                    <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>
                    Bloqueado
                </option>

            </select>

            <button type="submit">
                Salvar
            </button>

            <a href="index.php">
                Voltar para listagem
            </a>

        </form>

    </div>

</main>

</body>
</html>

