<?php

/**
 * Versalles RP - Bootstrap
 * * Este arquivo é o ponto de entrada de todo o backend.
 * Ele carrega configurações, inicia a sessão e prepara o ambiente.
 */

// -------------------------------------------------
// 1. Configuração de Erros (Para Desenvolvimento)
// -------------------------------------------------
// Mostra todos os erros. Em produção, isso deve ser desativado.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// -------------------------------------------------
// 2. Início da Sessão (CRÍTICO)
// -------------------------------------------------
// Deve ser chamado antes de qualquer saída HTML.
// Verifica se uma sessão já não foi iniciada.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// -------------------------------------------------
// 3. Definição de Constantes Globais
// -------------------------------------------------
// Define o caminho raiz do projeto (a pasta acima de /core)
// Isso nos ajuda a chamar arquivos de forma confiável (ex: /templates/header.php)
define('PROJECT_ROOT', dirname(__DIR__));

// -------------------------------------------------
// 4. Carregador do .env (Lógica Pura PHP)
// -------------------------------------------------

/**
 * Lê o arquivo .env e carrega as variáveis no ambiente (getenv(), $_ENV).
 *
 * @param string $path O caminho absoluto para o arquivo .env
 */
function loadDotEnv($path) {
    // Verifica se o arquivo .env existe.
    if (!file_exists($path)) {
        // Erro fatal. Sem o .env, nada funciona.
        die("Erro Crítico: O arquivo .env não foi encontrado. Por favor, crie o .env na raiz do projeto.");
    }

    // Lê o arquivo linha por linha
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Ignora linhas que são comentários (começam com #)
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // =================================================================
        // INÍCIO DA CORREÇÃO
        // =================================================================
        
        // Verifica se a linha realmente contém um '='. 
        // Se não tiver, ignora (evita o erro em linhas em branco/inválidas).
        if (strpos($line, '=') !== false) {
            
            // Divide a linha no primeiro "="
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remove aspas (simples ou duplas) do valor, se existirem
            if (preg_match('/^"(.*)"$/', $value, $matches) || preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }

            // Define a variável de ambiente para que getenv() funcione
            putenv("$key=$value");
            // Também define em $_ENV e $_SERVER por garantia
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
            }
            if (!array_key_exists($key, $_SERVER)) {
                $_SERVER[$key] = $value;
            }
        }
        // =================================================================
        // FIM DA CORREÇÃO
        // =================================================================
    }
}

// Executa a função para carregar o .env
// (PROJECT_ROOT foi definido acima como a raiz do projeto)
$envPath = PROJECT_ROOT . '/.env';
loadDotEnv($envPath);


// -------------------------------------------------
// 5. Configurações de Ambiente
// -------------------------------------------------
// Define o fuso horário padrão (importante para logs e datas)
date_default_timezone_set('America/Sao_Paulo');

?>