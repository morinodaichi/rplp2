<?php

/**
 * Versalles RP - API: Mover Item do Deck do Mestre
 * * Backend da funcionalidade "Drag and Drop" (Módulo 4).
 * * Pega um item do 'master_deck_items' e o injeta no 'data_json' de uma 'sheet'.
 * * Requer que o usuário logado seja o MESTRE da campanha e o DONO do item.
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

$item_id = $data['item_id'] ?? null;
$sheet_id = $data['sheet_id'] ?? null; // A ficha do JOGADOR

if (empty($item_id) || empty($sheet_id)) {
    jsonResponse(400, ['status' => 'error', 'message' => 'item_id e sheet_id são obrigatórios.']);
}

// 3. Lógica de Backend (Transação)
try {
    $pdo->beginTransaction();

    // 3a. Validar Permissão (Segurança MÁXIMA)
    $master_id = $_SESSION['user_id']; // O usuário logado DEVE ser o mestre
    
    // Esta query busca todos os dados e validações de uma vez:
    // 1. Pega os dados do jogador (s.data_json)
    // 2. Pega os dados do item (mdi.sheet_data_json)
    // 3. Pega o ID do mestre da campanha (c.master_id)
    // 4. Pega o ID do dono do item (mdi.master_id)
    $sql_perm = "SELECT 
                    s.data_json as player_data_json,
                    c.master_id as campaign_master_id,
                    mdi.sheet_data_json as item_data_json,
                    mdi.master_id as item_owner_id
                 FROM sheets s
                 JOIN campaigns c ON s.campaign_id = c.id
                 JOIN master_deck_items mdi ON mdi.id = ?
                 WHERE s.id = ?";
    
    $stmt_perm = $pdo->prepare($sql_perm);
    $stmt_perm->execute([$item_id, $sheet_id]);
    $data = $stmt_perm->fetch();

    if (!$data) {
        $pdo->rollBack();
        jsonResponse(404, ['status' => 'error', 'message' => 'Ficha ou Item não encontrado.']);
    }

    // Validação de Segurança 1: O usuário logado é o Mestre da campanha do jogador?
    if ($data['campaign_master_id'] != $master_id) {
        $pdo->rollBack();
        jsonResponse(403, ['status' => 'error', 'message' => 'Acesso negado: Você não é o Mestre desta campanha.']);
    }
    
    // Validação de Segurança 2: O usuário logado é o Dono do item?
    if ($data['item_owner_id'] != $master_id) {
        $pdo->rollBack();
        jsonResponse(403, ['status' => 'error', 'message' => 'Acesso negado: Você não é o dono deste item.']);
    }

    // 3b. Preparar os dados
    $player_data = json_decode($data['player_data_json'], true);
    if (!is_array($player_data)) {
        $player_data = []; // Inicia se estiver vazio
    }
    
    $item_data = json_decode($data['item_data_json'], true);
    if (!is_array($item_data)) {
        $pdo->rollBack();
        jsonResponse(500, ['status' => 'error', 'message' => 'Item no Deck do Mestre está corrompido (JSON inválido).']);
    }

    // 3c. Injetar o Item no Inventário do Jogador
    // **IMPORTANTE**: Assumindo que o inventário é $player_data['inventory']
    // Se a estrutura for $player_data['equipamentos']['bolsa'], ajuste aqui.
    if (!isset($player_data['inventory']) || !is_array($player_data['inventory'])) {
        $player_data['inventory'] = []; // Garante que o inventário exista como array
    }
    
    // Adiciona o item (do mestre) ao array de inventário (do jogador)
    $player_data['inventory'][] = $item_data;

    // 3d. Salvar a ficha atualizada do jogador
    $new_player_data_json = json_encode($player_data);
    
    $sql_update = "UPDATE sheets SET data_json = ? WHERE id = ?";
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->execute([$new_player_data_json, $sheet_id]);

    // 3e. Comitar a transação
    $pdo->commit();

    // 4. Enviar Resposta de Sucesso
    jsonResponse(200, [
        'status' => 'success',
        'message' => 'Item movido para o inventário do jogador.',
        'new_inventory_count' => count($player_data['inventory'])
    ]);

} catch (Exception $e) {
    // 5. Tratar erros
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro em api/move_deck_item.php: " . $e->getMessage());
    jsonResponse(500, ['status' => 'error', 'message' => 'Erro interno do servidor.']);
}
?>