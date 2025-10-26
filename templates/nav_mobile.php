<?php
/**
 * Versalles RP - Template Navegação Mobile
 * * Esta é a barra de navegação inferior (Bottom Nav Bar).
 * * Ela é incluída pelo 'header.php'.
 * * O CSS (style.css) irá exibi-la apenas em telas pequenas.
 */
?>

<nav class="nav-mobile" id="mobile-navigation">

    <a href="home.php" class="nav-mobile-link">
        <span class="nav-mobile-icon" id="icon-home"></span> <?php // Ícone para Home ?>
        <span class="nav-mobile-label">Home</span>
    </a>

    <a href="character_creator.php" class="nav-mobile-link primary-action">
        <span class="nav-mobile-icon" id="icon-create"></span> <?php // Ícone para Criar ?>
        <span class="nav-mobile-label">Criar</span>
    </a>

    <?php if (isset($_SESSION['is_master']) && $_SESSION['is_master'] == 1): ?>
    <a href="master_deck.php" class="nav-mobile-link">
        <span class="nav-mobile-icon" id="icon-deck"></span> <?php // Ícone para Deck Mestre ?>
        <span class="nav-mobile-label">Mestre</span>
    </a>
    <?php endif; ?>

    <a href="logout.php" class="nav-mobile-link">
        <span class="nav-mobile-icon" id="icon-logout"></span> <?php // Ícone para Sair ?>
        <span class="nav-mobile-label">Sair</span>
    </a>

</nav>