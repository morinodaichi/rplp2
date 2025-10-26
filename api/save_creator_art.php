<?php

/**
 * Versalles RP - API: Salvar Arte do Criador de Personagens
 * * Recebe a configuração de camadas (JSON) do Canvas (Módulo 5).
 * * Salva os dados em DUAS tabelas:
 * 1. 'character_layers' (os dados brutos das camadas).
 * 2. 'sheets' (mescla os dados no 'visual_config_json').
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
$art_config = $data['art_config'] ?? null; // Espera o objeto/array das camadas

if (empty($sheet_id) || empty($art_config) || !is_array($art_config)) {
    jsonResponse(400, ['status' => 'error', 'message' => 'sheet_id e art_config (como objeto) são obrigatórios.']);
}

// 3. Lógica de Backend (Transação)
try {
    $pdo->beginTransaction();

    // 3a. Validar Permissão (Dono ou Mestre)
    $user_id = $_SESSION['user_id'];
    
    // Puxa a ficha, o dono, o mestre E a config visual atual
    $sql_perm = "SELECT s.id, s.user_id, s.visual_config_json, c.master_id 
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

    // Validação de segurança
    if ($sheet['user_id'] != $user_id && $sheet['master_id'] != $user_id) {
        $pdo->rollBack(); 
        jsonResponse(403, ['status' => 'error', 'message' => 'Acesso negado para salvar esta ficha.']);
    }

    // 3b. Preparar o JSON das camadas
    $layer_data_json_string = json_encode($art_config);

    if ($layer_data_json_string === false) {
        $pdo->rollBack();
        jsonResponse(400, ['status' => 'error', 'message' => 'Dados de arte (JSON) inválidos.']);
    }

    // 3c. ATUALIZAÇÃO 1: Salvar na tabela 'character_layers'
    // (Usa "UPSERT": Insere se 'sheet_id' não existir, ou atualiza 'layer_data' se existir)
    $sql_upsert = "INSERT INTO character_layers (sheet_id, layer_data) 
                   VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE layer_data = VALUES(layer_data)";
    
    $stmt_upsert = $pdo->prepare($sql_upsert);
    $stmt_upsert->execute([$sheet_id, $layer_data_json_string]);


    // 3d. ATUALIZAÇÃO 2: Mesclar e Salvar na tabela 'sheets'
    
    // Carrega o config visual ATUAL (pode ter cores, line-art, etc.)
    $current_visual_config = json_decode($sheet['visual_config_json'], true);
    if (!is_array($current_visual_config)) {
        $current_visual_config = [];
    }

    // Mescla a nova configuração de arte DENTRO do config visual
    // (Conforme Documento Mestre V2)
    $current_visual_config['character_art_config'] = $art_config;

    // Converte o objeto mesclado de volta para JSON
    $new_visual_config_json = json_encode($current_visual_config);
    
    // Salva na tabela 'sheets'
    $sql_update_sheet = "UPDATE sheets SET visual_config_json = ? WHERE id = ?";
    $stmt_update_sheet = $pdo->prepare($sql_update_sheet);
    $stmt_update_sheet->execute([$new_visual_config_json, $sheet_id]);

    // 3e. Comitar a transação
    $pdo->commit();

    // 4. Enviar Resposta de Sucesso
    jsonResponse(200, [
        'status' => 'success',
        'message' => 'Arte do personagem salva com sucesso.'
    ]);

} catch (Exception $e) {
    // 5. Tratar erros
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro em api/save_creator_art.php: " . $e->getMessage());
    jsonResponse(500, ['status' => 'error', 'message' => 'Erro interno do servidor ao salvar arte.']);
}
?>