
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se o usuário está conectado
function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../../login.php');
        exit;
    }
}

// Verificar se o usuário possui um dos perfis permitidos
function exigirPerfil(array $perfis): void
{
    exigirLogin();

    $tipo = $_SESSION['tipo'] ?? '';

    if (!in_array($tipo, $perfis, true)) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}

// Verificar se o usuário é administrador
function exigirAdmin(): void
{
    exigirPerfil(['admin']);
}

// Verificar se o usuário é administrador ou professor
function exigirAdminOuProfessor(): void
{
    exigirPerfil(['admin', 'professor']);
}

// Verificar se o usuário é aluno
function exigirAluno(): void
{
    exigirPerfil(['aluno']);
}

?>

