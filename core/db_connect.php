<?php

/**
 * Versalles RP - Conector do Banco de Dados
 * * Este arquivo NÃO DEVE ser chamado diretamente.
 * Ele é incluído pelo 'bootstrap.php' ou por outros scripts que já 
 * tenham incluído o 'bootstrap.php'.
 * * Ele cria a variável global $pdo para ser usada em todo o sistema.
 */

// Garante que o bootstrap.php foi carregado (para ter o getenv())
// Isso é uma segurança caso este arquivo seja chamado de forma incorreta.
if (!function_exists('loadDotEnv')) {
    // Tenta carregar o bootstrap se ele ainda não foi.
    require_once __DIR__ . '/bootstrap.php';
}

// 1. Coletar credenciais do ambiente (carregadas pelo bootstrap.php)
$db_host = getenv('DB_HOST');
$db_name = getenv('DB_NAME');
$db_user = getenv('DB_USER');
$db_pass = getenv('DB_PASS');
$charset = 'utf8mb4'; // Recomendado para suporte total a caracteres

// 2. Montar a DSN (Data Source Name)
// Esta string informa ao PDO como se conectar.
$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$charset";

// 3. Definir opções do PDO
$options = [
    // Lança exceções em caso de erros, em vez de warnings.
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    
    // Retorna os resultados como arrays associativos (ex: $row['nome'])
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // Desativa a "emulação" de prepared statements para segurança máxima.
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// 4. Tentar a conexão
try {
    
    /**
     * @var PDO $pdo A variável de conexão global do banco de dados.
     */
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    
} catch (\PDOException $e) {
    // Se a conexão falhar, interrompe o script e exibe o erro.
    // Em um ambiente de produção real, você poderia logar este erro 
    // e mostrar uma página "Em manutenção".
    http_response_code(500); // Erro Interno do Servidor
    die("Erro Crítico de Backend: Não foi possível conectar ao banco de dados. <br><br>Mensagem: " . $e->getMessage());
}

?>