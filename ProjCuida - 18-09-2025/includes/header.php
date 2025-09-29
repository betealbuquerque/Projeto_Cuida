<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="<?php echo htmlspecialchars($_SESSION['theme'] ?? 'light'); ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ProjCuida</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/style.css">

    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>
</head>

<body>

    <nav class="navbar navbar-expand-lg bg-body-tertiary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="/cuidadores/index.php">ProjCuida</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <?php if (isset($_SESSION['usuario_id'])): ?>
                    <ul class="navbar-nav ms-auto align-items-center">

                        <?php if (isset($_SESSION['nivel_acesso']) && $_SESSION['nivel_acesso'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/cuidadores/index.php">Cuidadores</a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a class="nav-link" href="/dashboard/index.php">Meu Dashboard</a>
                        </li>

                        <li class="nav-item ms-lg-2">
                            <button class="btn nav-link" id="theme-toggle" title="Alterar tema">
                                <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
                                    <i class="bi bi-sun-fill"></i>
                                <?php else: ?>
                                    <i class="bi bi-moon-fill"></i>
                                <?php endif; ?>
                            </button>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="/auth/logout.php">Sair</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container mt-4">