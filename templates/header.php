<?php
/**
 * Versalles RP - Template Header
 * * Inclui todo o <head> HTML, a configuração da viewport mobile-first,
 * links de CSS, e a estrutura de navegação (desktop e mobile).
 *
 * * As páginas que usam este template (ex: home.php, sheets.php)
 * devem ser responsáveis por chamar 'bootstrap.php' e 'auth_guard.php' ANTES de
 * incluírem este arquivo.
 *
 * * Elas também podem definir a variável $page_title.
 */

// Define um título padrão se a página não o fez
if (!isset($page_title)) {
    $page_title = "Recursos de Players"; // Título padrão
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($page_title); ?> | Versalles RP</title>

    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="stylesheet" href="assets/css/animations.css">

    <?php
    // Inclui links para fontes do Google Fonts - ADICIONADO PARA REFORÇAR A IDENTIDADE VERSALLES
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Cinzel:wght@700&family=Poppins:wght@200;400;600&display=swap" rel="stylesheet">

</head>
<body>

    <div class="app-container">

        <?php
        /**
         * NAVEGAÇÃO
         * Incluímos os dois menus. O CSS (em style.css) será
         * responsável por mostrar/esconder o menu correto
         * baseado no tamanho da tela (Media Queries).
         */

        // Navegação Desktop (Ex: Sidebar escura, estilo Persona adaptado)
        include_once 'templates/nav_desktop.php';

        // Navegação Mobile (Ex: Bottom-bar, estilo Ordem adaptado)
        include_once 'templates/nav_mobile.php';

        ?>

        <main class="main-content">
            <?php // O conteúdo principal da página será inserido aqui ?>