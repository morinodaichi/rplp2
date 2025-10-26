<?php
/**
 * Versalles RP - Template Navegação Desktop
 * * Esta é a barra lateral (Sidebar) fixa.
 * * Ela é incluída pelo 'header.php'.
 * * O CSS (style.css) irá exibi-la apenas em telas grandes (desktop)
 * e estilizá-la com o visual "Persona" (escura, alto contraste,
 * tipografia bold).
 */

// Pega os dados do usuário da sessão para exibição
$username = $_SESSION['user_name'] ?? 'Usuário';
$is_master = $_SESSION['is_master'] ?? 0;
?>

<nav class="nav-desktop" id="desktop-navigation">

    <header class="nav-desktop-header">
        <a href="home.php" class="nav-desktop-logo">
            VERSALLES RP
        </a>
    </header>

    <ul class="nav-desktop-menu">

        <li class="nav-menu-item">
            <a href="home.php" class="nav-menu-link">
                <span class="nav-menu-label">DASHBOARD</span>
            </a>
        </li>

        <li class="nav-menu-item">
            <a href="character_creator.php" class="nav-menu-link">
                <span class="nav-menu-label">CRIADOR</span>
            </a>
        </li>

        <?php if ($is_master == 1): ?>
        <li class="nav-menu-item">
            <a href="master_deck.php" class="nav-menu-link">
                <span class="nav-menu-label">MESTRE</span>
            </a>
        </li>
        <?php endif; ?>

    </ul>

    <footer class="nav-desktop-footer">

        <div class="user-profile-info">
            <span class="username-label"><?php echo htmlspecialchars($username); ?></span>
            <span class="user-role-label"><?php echo $is_master ? 'Mestre' : 'Jogador'; ?></span>
        </div>

        <a href="logout.php" class="nav-menu-link logout-link">
            <span class="nav-menu-label">SAIR</span>
        </a>

    </footer>

</nav>