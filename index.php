<?php
// Etapa 1: Carregar o bootstrap.
require_once 'core/bootstrap.php';

// Etapa 2: Guarda de Autenticação
// Se o usuário JÁ ESTIVER logado, redireciona para o dashboard.
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

// Etapa 3: Carregar variáveis do .env para o Firebase (Necessário para JS)
$firebaseConfig = [
    'apiKey' => getenv('FIREBASE_API_KEY'),
    'authDomain' => getenv('FIREBASE_AUTH_DOMAIN'),
    'projectId' => getenv('FIREBASE_PROJECT_ID'),
    'storageBucket' => getenv('FIREBASE_STORAGE_BUCKET'),
    'messagingSenderId' => getenv('FIREBASE_MESSAGING_SENDER_ID'),
    'appId' => getenv('FIREBASE_APP_ID'),
];

// Define o título da página
$page_title = "Login | Versalles RP";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>

    <?php // Links de CSS e Fontes ?>
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="assets/css/style.css"> <?php // Estilos principais, incluindo os de login ?>
    <link rel="stylesheet" href="assets/css/animations.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Cinzel:wght@700&family=Poppins:wght@200;400;600&display=swap" rel="stylesheet">

</head>
<body>

    <main class="auth-container"> <?php // Container principal como em vestapur ?>

        <div class="auth-card"> <?php // O card translúcido ?>

            <div class="logo-container">
                <h1 class="logo-main">VERSALLES</h1>
                <h2 class="logo-sub">RP</h2> <?php // Mantém o "RP" ?>
            </div>

            <p class="login-notice" style="text-align: center; margin-bottom: 1.5rem; color: var(--gray-whisper);">Faça login com sua conta Versalles padrão.</p>

            <form id="login-form" action="#" method="post" novalidate>
                <div class="form-group">
                    <?php // Campo Email com label flutuante ?>
                    <input type="email" id="email" name="email" required placeholder=" ">
                    <label for="email">Seu Email</label>
                </div>

                <div class="form-group">
                    <?php // Campo Senha com label flutuante ?>
                    <input type="password" id="password" name="password" required placeholder=" ">
                    <label for="password">Sua Senha</label>
                </div>

                <button type="submit" class="submit-button">Entrar</button> <?php // Botão de submit ?>
            </form>

            <div id="login-status-message" class="login-status-message" style="margin-top: 1rem; color: var(--primary-red); text-align: center;"></div>

            <p class="footer-link">
                Ainda não tem conta? <a href="register.php">Crie uma aqui.</a> <?php // Link para registro ?>
            </p>
             <p class="footer-link" style="margin-top: 0.5rem;">
                <a href="#">Esqueceu sua senha?</a> <?php // Link esqueceu senha ?>
            </p>
        </div>

    </main>

    <?php // Scripts Firebase SDKs (com defer) ?>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js" defer></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js" defer></script>

    <?php // Passa a configuração PHP para uma variável JS GLOBAL (necessário antes do script de auth) ?>
    <script>
        // Define a configuração globalmente para o próximo script usar
        const firebaseConfig = <?php echo json_encode($firebaseConfig); ?>;
    </script>

    <?php // Seu script de autenticação (com defer) - Certifique-se que o nome do arquivo está correto ?>
    <script src="assets/js/firebase-auth-email.js" defer></script>

</body>
</html>