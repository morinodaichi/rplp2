<?php

/**
 * Versalles RP - Funções Globais
 * * Esta é a caixa de ferramentas do projeto.
 * * Incluído pelo 'bootstrap.php' ou usado conforme necessário.
 */

// Garante que o bootstrap.php foi carregado.
if (!defined('PROJECT_ROOT')) {
    require_once __DIR__ . '/bootstrap.php';
}

/**
 * (Dump and Die) - Função de depuração.
 * Exibe o conteúdo de uma variável de forma formatada e para a execução.
 *
 * @param mixed $data A variável ou dados para inspecionar.
 * @return void
 */
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}

/**
 * Envia uma resposta JSON padronizada para endpoints da API.
 * Define os cabeçalhos corretos, codifica os dados e encerra o script.
 *
 * @param int $statusCode O código de status HTTP (ex: 200, 400, 401, 500).
 * @param array $data Os dados para enviar (serão convertidos em JSON).
 * @return void
 */
function jsonResponse($statusCode, $data = []) {
    // Limpa qualquer saída de buffer anterior, se houver.
    ob_clean(); 
    
    // Define o código de resposta HTTP
    http_response_code($statusCode);
    
    // Define o cabeçalho como JSON e UTF-8
    header('Content-Type: application/json; charset=utf-8');
    
    // Codifica os dados e imprime
    echo json_encode($data);
    
    // Para a execução
    exit;
}

/**
 * (Echo Secure) - Atalho para exibir dados no HTML com segurança.
 * Previne ataques XSS (Cross-Site Scripting).
 *
 * @param string|null $string A string para exibir.
 * @return void
 */
function e($string) {
    echo htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

?>