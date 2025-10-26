<?php

/**
 * Versalles RP - API: Endpoint de Autenticação
 * * Recebe um Firebase ID Token via POST (JSON), valida-o,
 * encontra ou cria o usuário no banco de dados local,
 * e estabelece uma sessão PHP para esse usuário.
 */

// 1. Carregar o Core (Bootstrap, Funções, DB, Validador)
// (Usamos '../' para subir um nível de diretório)
require_once '../core/bootstrap.php';
require_once '../core/db_connect.php';
require_once '../core/functions.php';
require_once '../core/firebase_jwt_validator.php';

// 2. Definir que este endpoint só aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['status' => 'error', 'message' => 'Método não permitido.']);
}

// 3. Obter o JSON enviado pelo frontend
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

$idToken = $data['idToken'] ?? null;

if (empty($idToken)) {
    jsonResponse(400, ['status' => 'error', 'message' => 'Token não fornecido.']);
}

// 4. Validar o Token do Firebase (A Mágica)
$decodedPayload = validateFirebaseToken($idToken);

if ($decodedPayload === null) {
    // Se a função retornar null, o token é inválido ou expirado.
    jsonResponse(401, ['status' => 'error', 'message' => 'Token inválido ou expirado.']);
}

// 5. Lógica "Find or Create" (UPSERT) no Banco de Dados
try {
    // Token é válido, vamos extrair os dados do usuário
    $firebase_uid = $decodedPayload->sub; // ID único do Firebase
    $email = $decodedPayload->email ?? null;
    $username = $decodedPayload->name ?? 'Novo Jogador'; // Pega o nome do Google

    // Inicia uma transação (garante consistência)
    $pdo->beginTransaction();

    // 5a. PROCURAR o usuário pelo firebase_uid
    $sql_select = "SELECT * FROM users WHERE firebase_uid = ?";
    $stmt_select = $pdo->prepare($sql_select);
    $stmt_select->execute([$firebase_uid]);
    $user = $stmt_select->fetch();

    $user_id = null;

    if ($user) {
        // 5b. ENCONTROU: Atualiza os dados e pega o ID
        $user_id = $user['id'];

        // Atualiza o nome/email caso tenha mudado no Google
        $sql_update = "UPDATE users SET username = ?, email = ? WHERE id = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$username, $email, $user_id]);

        // Carrega os dados atualizados para a sessão
        // (importante pegar o is_master do banco, não sobrescrever)
        $user['username'] = $username; // Atualiza o nome para a sessão

    } else {
        // 5c. NÃO ENCONTROU: Cria um novo usuário
        $sql_insert = "INSERT INTO users (firebase_uid, username, email) VALUES (?, ?, ?)";
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([$firebase_uid, $username, $email]);

        $user_id = $pdo->lastInsertId();

        // Prepara os dados do novo usuário para a sessão
        $user = [
            'id' => $user_id,
            'username' => $username,
            'is_master' => 0 // Novo usuário começa como não-mestre
        ];
    }

    // Confirma a transação no banco de dados
    $pdo->commit();

    // 6. Criar a Sessão PHP (O "Login")
    // (O bootstrap.php já deu session_start())

    // Regenera o ID da sessão por segurança
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['username'];
    $_SESSION['is_master'] = $user['is_master']; // Pega o valor do banco ou o padrão 0
    $_SESSION['firebase_uid'] = $firebase_uid;

    // 7. Enviar resposta de sucesso
    jsonResponse(200, ['status' => 'success', 'message' => 'Login bem-sucedido.']);

} catch (PDOException $e) {
    // 8. Tratar erros de Banco de Dados
    if ($pdo->inTransaction()) { // Verifica se a transação ainda está ativa antes do rollback
        $pdo->rollBack(); // Desfaz a transação em caso de erro
    }

    // Loga o erro real no servidor (para você ver)
    error_log("Erro de DB em auth_login.php: " . $e->getMessage());

    // Envia uma resposta genérica para o usuário
    jsonResponse(500, ['status' => 'error', 'message' => 'Erro interno do servidor.']);
} catch (Exception $e) { // Captura outras exceções gerais
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
     error_log("Erro geral em auth_login.php: " . $e->getMessage());
     jsonResponse(500, ['status' => 'error', 'message' => 'Erro inesperado no servidor.']);
}
?>