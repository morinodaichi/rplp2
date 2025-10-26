<?php

/**
 * Versalles RP - Validador de Firebase JWT
 * * Este arquivo contém a lógica central para validar um ID Token do Firebase.
 * * Ele depende da biblioteca firebase/php-jwt (v5.5.1).
 */

// -------------------------------------------------
// 1. CARREGAMENTO DA BIBLIOTECA (Dependência)
// -------------------------------------------------
// ESTAS LINHAS CAUSARÃO UM ERRO FATAL ATÉ CRIARMOS OS ARQUIVOS
// NA PASTA /core/vendor/php-jwt/

// Define o namespace da biblioteca (para a v5.x)
use \Firebase\JWT\JWT;
use \Firebase\JWT\ExpiredException;

// Inclui os arquivos da biblioteca
require_once PROJECT_ROOT . '/core/vendor/php-jwt/JWT.php';
require_once PROJECT_ROOT . '/core/vendor/php-jwt/ExpiredException.php';
require_once PROJECT_ROOT . '/core/vendor/php-jwt/BeforeValidException.php';
require_once PROJECT_ROOT . '/core/vendor/php-jwt/SignatureInvalidException.php';


/**
 * Valida um Firebase ID Token (JWT) vindo do frontend.
 *
 * Esta função busca as chaves públicas do Google, verifica a assinatura,
 * o tempo de expiração e as "claims" (aud, iss, sub) do token.
 *
 * @param string $jwt O token (string) enviado pelo Firebase JS.
 * @return stdClass|null O payload decodificado (dados do usuário) se for válido, ou null se for inválido.
 */
function validateFirebaseToken($jwt) {
    
    // 1. O ID do seu projeto Firebase (do .env)
    $firebaseProjectId = getenv('FIREBASE_PROJECT_ID');
    if (empty($firebaseProjectId)) {
        // Erro de configuração no backend.
        error_log("FIREBASE_PROJECT_ID não está definido no .env");
        return null;
    }

    // 2. URL das chaves públicas do Google (JWKS)
    // Este endpoint contém os certificados para verificar a assinatura.
    $jwksUrl = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    // 3. Tentar buscar as chaves
    // NOTA: 'allow_url_fopen' deve estar ATIVADO no Hostinger php.ini
    $jwksJson = @file_get_contents($jwksUrl);
    
    if ($jwksJson === false) {
        // Falha ao buscar chaves (servidor não consegue se conectar ao Google)
        error_log("Falha ao buscar JWKS do Google. Verifique allow_url_fopen.");
        return null;
    }
    
    $jwks = json_decode($jwksJson, true);
    if (empty($jwks)) {
        // Chaves vieram em formato inválido
        error_log("Formato JWKS inválido.");
        return null;
    }

    // 4. Decodificar o token
    try {
        
        // A biblioteca JWT::decode (v5) é inteligente:
        // - Ela aceita o array $jwks inteiro.
        // - Ela mesma olha o 'kid' (Key ID) no header do token.
        // - Ela encontra a chave pública correta dentro do $jwks.
        // - Ela valida a assinatura 'RS256' e o tempo de expiração.
        $decoded = JWT::decode($jwt, $jwks, ['RS256']);

        // 5. Validar as 'Claims' (afirmações) do token
        $issuer = 'https://securetoken.google.com/' . $firebaseProjectId;
        
        if ($decoded->aud !== $firebaseProjectId) {
            return null; // Audience (público) inválido
        }
        if ($decoded->iss !== $issuer) {
            return null; // Issuer (emissor) inválido
        }
        if ($decoded->sub === null || empty($decoded->sub)) {
            return null; // Subject (usuário) não existe
        }
        
        // Se tudo passou, o token é válido.
        return $decoded; // Retorna o payload (que contém user_id, email, etc.)

    } catch (ExpiredException $e) {
        // Token expirou
        error_log("Token expirado: " . $e->getMessage());
        return null;
    } catch (Exception $e) {
        // Assinatura inválida, formato inválido, token do futuro, etc.
        error_log("Erro na validação do JWT: " . $e->getMessage());
        return null;
    }
}

?>