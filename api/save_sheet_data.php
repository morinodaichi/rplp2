<?php

/**
 * Versalles RP - API: Salvar Dados da Ficha
 * * Recebe o objeto 'data_json' completo e o salva no banco.
 * * Usado para atualizações manuais (ex: mudar nome, HP, inventário).
 * * Requer que o usuário esteja logado (auth_guard).
 */

// 1. Carregar o Core (Bootstrap, Guarda, DB, Funções)
require_once '../core/bootstrap.php';
require_once '../core/auth_guard.php'; // CRÍTICO: Protege o endpoint
require_once '../core/db_connect.php';
require_once '../core/functions.php';

// 2. Validar Método e Input
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['status' => 'error', 'message' => 'Método não permitido.']);
}

$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

$sheet_id = $data['sheet_id'] ?? null;
$sheet_data = $data['sheet_data'] ?? null; // Espera um objeto/array PHP

if (empty($sheet_id) || empty($sheet_data) || !is_array($sheet_data)) {
    jsonResponse(400, ['status' => 'error', 'message' => 'sheet_id e sheet_data (como objeto) são obrigatórios.']);
}

// 3. Lógica de Backend (Transação)
try {
    $pdo->beginTransaction();

    // 3a. Validar Permissão (Dono ou Mestre)
    $user_id = $_SESSION['user_id'];
    
    // Puxa o dono da ficha E o ID do mestre da campanha
    $sql_perm = "SELECT s.id, s.user_id, c.master_id 
                 FROM sheets s
                 LEFT JOIN campaigns c ON s.campaign_id = c.id
                 WHERE s.id = ?";
    
    $stmt_perm = $pdo->prepare($sql_perm);
    $stmt_perm->execute([$sheet_id]);
    $sheet = $stmt_perm->fetch();

    if (!$sheet) {
        $pdo->rollBack();
        jsonResponse(404, ['status' => 'error', 'message' => 'Ficha não encontrada.']);
    }

    // Validação de segurança: O usuário logado é o dono da ficha OU o mestre da campanha?
    // (Se campaign_id for NULL, $sheet['master_id'] será NULL, e a checagem funciona)
    if ($sheet['user_id'] != $user_id && $sheet['master_id'] != $user_id) {
        $pdo->rollBack(); // Aborta a transação
        jsonResponse(403, ['status' => 'error', 'message' 'Acesso negado para salvar esta ficha.']);
    }

    // 3b. Preparar dados para o banco
    // Converte o objeto/array PHP de volta para uma string JSON
    $data_json_string = json_encode($sheet_data);

    // Verifica se o JSON é válido
    if ($data_json_string === false) {
        $pdo->rollBack();
        jsonResponse(400, ['status' => 'error', 'message' 'Dados da ficha (JSON) inválidos.']);
    }
    
    // 3c. Executar o Update
    $sql_update = "UPDATE sheets SET data_json = ? WHERE id = ?";
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->execute([$data_json_string, $sheet_id]);

    // 3d. Comitar a transação
    $pdo->commit();

    // 4. Enviar Resposta de Sucesso
    jsonResponse(200, [
        'status' => 'success',
        'message' => 'Ficha salva com sucesso.'
    ]);

} catch (Exception $e) {
    // 5. Tratar erros
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro em api/save_sheet_data.php: " . $e->getMessage());
    jsonResponse(500, ['status' => 'error', 'message' => 'Erro interno do servidor ao salvar.']);
}
?>