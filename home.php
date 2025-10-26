<?php
// Etapa 1: Carregar o bootstrap (inicia sessão, carrega .env)
require_once 'core/bootstrap.php';

// Etapa 2: Guarda de Autenticação (CRÍTICO)
// Este 'require_once' protege a página.
// (Nós criaremos o auth_guard.php em breve)
require_once 'core/auth_guard.php';

// Etapa 3: Preparar dados
// Pega o nome do usuário salvo na sessão para saudação.
// Usamos htmlspecialchars para prevenir XSS (Cross-Site Scripting).
$username = isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Jogador';

// Inclui o cabeçalho do HTML
include_once 'templates/header.php';
?>

<div class="app-container">

    <?php include_once 'templates/nav_desktop.php'; ?>

    <?php include_once 'templates/nav_mobile.php'; ?>

    <main class="main-content" id="dashboard-home">
        
        <header class="page-header">
            <h1 class="page-title">Bem-vindo, <?php echo $username; ?>.</h1>
            <p class="page-subtitle">Gerencie suas campanhas e personagens em um só lugar.</p>
        </header>

        <section class="dashboard-section" id="campaigns-list">
            <div class="section-header">
                <h2>Minhas Campanhas</h2>
                </div>
            <div class="card-grid">
                <div class="card-placeholder">
                    <p>Nenhuma campanha encontrada.</p>
                </div>
            </div>
        </section>

        <section class="dashboard-section" id="sheets-list">
            <div class="section-header">
                <h2>Minhas Fichas</h2>
                <a href="character_creator.php" class="btn-primary">
                    <span class="icon-placeholder">+</span> Criar Nova Ficha
                </a>
            </div>
            <div class="card-grid">
                <div class="card-placeholder">
                    <p>Nenhuma ficha encontrada.</p>
                </div>
            </div>
        </section>

    </main> </div> <?php
// Inclui o rodapé (links de JS, etc.)
include_once 'templates/footer.php';
?>