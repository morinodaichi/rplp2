<?php

/**
 * Versalles RP - Guarda de Autenticação
 * * Este script protege páginas que exigem login.
 * * Ele DEVE ser incluído no TOPO de qualquer arquivo PHP 
 * que só possa ser acessado por usuários logados.
 *
 * Exemplo de uso:
 * <?php
 * require_once 'core/bootstrap.php';
 * require_once 'core/auth_guard.php';
 * // O resto do seu código seguro aqui...
 * ?>
 */

// 1. Garantir que o bootstrap (e session_start()) foi carregado.
// (O bootstrap.php define PROJECT_ROOT, então verificamos se ela existe)
if (!defined('PROJECT_ROOT')) {
    // Se o bootstrap não foi carregado, é um erro de configuração.
    // Mas, por segurança, tentamos carregá-lo.
    require_once __DIR__ . '/bootstrap.php';
}

// 2. A Verificação de Segurança (O "Guarda")
// Verifica se a chave 'user_id' NÃO está definida na sessão.
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    
    // 3. Se não estiver logado:
    
    // Limpa qualquer dado de sessão inválida
    session_unset();
    session_destroy();

    // 4. Redireciona para a página de login
    // Usamos 'index.php' como a porta de entrada.
    // (Se o seu .htaccess estiver configurado, 'header('Location: /');' também funcionaria)
    header('Location: index.php');
    
    // 5. Para o script (CRÍTICO)
    // Isso garante que nenhum código da página protegida (ex: home.php)
    // seja executado após o redirecionamento.
    exit;
}

// Se o script chegou até aqui, significa que $_SESSION['user_id'] existe
// e o usuário está logado. A página pode continuar carregando.

?>