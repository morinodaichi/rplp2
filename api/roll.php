<?php

/**
 * Versalles RP - API: Rolagem de Dados Inteligente
 * * Recebe um pedido de rolagem, valida o custo de recurso,
 * atualiza a ficha (data_json), salva o log e retorna o resultado.
 * * Requer que o usuário esteja logado (auth_guard).
 */

// 1. Carregar o Core (Bootstrap, Guarda, DB, Funções)
require_once '../core/bootstrap.php';
require_once '../core/auth_guard.php'; // CRÍTICO: Protege o endpoint
require_once '../core/db_connect.php';
require_once '../core/functions.php';

// -------------------------------------------------
// Helper: Função de Rolagem de Dados (Simples)
// -------------------------------------------------
/**
 * Processa uma string de rolagem simples (ex: "2d20+5", "1d6-1", "1d100").
 * @param string $formula
 * @return array ['total' => int, 'rolls' => array, 'modifier' => int, 'details' => string]
 */
function processDiceRoll($formula) {
    $num_dice = 1;
    $dice_type = 20;
    $modifier = 0;
    $rolls = [];
    $details = "";

    // Regex para "XdY+Z", "XdY-Z", "XdY"
    if (preg_match('/(\d+)[dD](\d+)([\+\-]\d+)?/', $formula, $matches)) {
        $num_dice = (int)$matches[1];
        $dice_type = (int)$matches[2];
        if (isset($matches[3])) {
            $modifier = (int)$matches[3];
        }
    } else if (preg_match('/[dD](\d+)([\+\-]\d+)?/', $formula, $matches)) {
        // Caso de "d20" (assume 1)
        $num_dice = 1;
        $dice_type = (int)$matches[1];
        if (isset($matches[2])) {
            $modifier = (int)$matches[2];
        }
    } else {
        // Fórmula inválida
        return ['total' => 0, 'rolls' => [], 'modifier' => 0, 'details' => 'Fórmula inválida'];
    }

    $total = 0;
    for ($i = 0; $i < $num_dice; $i++) {
        $roll = rand(1, $dice_type);
        $rolls[] = $roll;
        $total += $roll;
    }
    $total += $modifier;
    
    $details = "(" . implode(', ', $rolls) . ")";
    if ($modifier > 0) $details .= " + " . $modifier;
    if ($modifier < 0) $details .= " " . $modifier;

    return [
        'total' => $total,
        'rolls' => $rolls,
        'modifier' => $modifier,
        'details' => $details
    ];
}
// -------------------------------------------------
// Fim do Helper
// -------------------------------------------------


// 2. Validar Método e Input
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['status' => 'error', 'message' => 'Método não permitido.']);
}

$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

$sheet_id = $data['sheet_id'] ?? null;
$roll_formula = $data['roll_formula'] ?? null;

// Gasto de Recurso (Opcional)
$resource_name = $data['resource_name'] ?? null; // Ex: "Mana"
$resource_cost = (int)($data['resource_cost'] ?? 0); // Ex: 5

if (empty($sheet_id) || empty($roll_formula)) {
    jsonResponse(400, ['status' => 'error', 'message' => 'sheet_id e roll_formula são obrigatórios.']);
}

// 3. Lógica de Backend (Transação)
try {
    $pdo->beginTransaction();

    // 3a. Buscar a Ficha e Validar Permissão (Dono ou Mestre)
    $user_id = $_SESSION['user_id'];
    
    // Puxa a ficha E o ID do mestre da campanha
    $sql_perm = "SELECT s.id, s.user_id, s.campaign_id, s.data_json, c.master_id 
                 FROM sheets s
                 JOIN campaigns c ON s.campaign_id = c.id
                 WHERE s.id = ?";
    
    $stmt_perm = $pdo->prepare($sql_perm);
    $stmt_perm->execute([$sheet_id]);
    $sheet = $stmt_perm->fetch();

    if (!$sheet) {
        jsonResponse(404, ['status' => 'error', 'message' => 'Ficha não encontrada.']);
    }

    // Validação de segurança: O usuário logado é o dono da ficha OU o mestre da campanha?
    if ($sheet['user_id'] != $user_id && $sheet['master_id'] != $user_id) {
        $pdo->rollBack(); // Aborta a transação
        jsonResponse(403, ['status' => 'error', 'message' => 'Acesso negado a esta ficha.']);
    }

    // 3b. Processar Gasto de Recurso
    $data_json = json_decode($sheet['data_json'], true);
    $new_resource_value = null; // O que vamos retornar ao frontend
    $cost_log_details = "Nenhum";

    if ($resource_cost > 0 && !empty($resource_name)) {
        // **IMPORTANTE**: Assumindo a estrutura do data_json.
        // Se seu recurso "Mana" estiver em $data_json['recursos']['mana_atual']
        // você deve ajustar o caminho abaixo.
        // Estamos usando $data_json['attributes']['Mana']['value'] como exemplo.
        
        $resource_path_valid = isset($data_json['attributes'][$resource_name]['value']);
        
        if (!$resource_path_valid) {
            $pdo->rollBack();
            jsonResponse(400, ['status' => 'error', 'message' => "Recurso '$resource_name' não encontrado na ficha."]);
        }
        
        $current_value = (int)$data_json['attributes'][$resource_name]['value'];

        if ($current_value < $resource_cost) {
            $pdo->rollBack();
            jsonResponse(400, ['status' => 'error', 'message' => "Recursos insuficientes. ($resource_name: $current_value/$resource_cost)"]);
        }

        // Sucesso! Vamos gastar o recurso
        $new_resource_value = $current_value - $resource_cost;
        $data_json['attributes'][$resource_name]['value'] = $new_resource_value;
        $cost_log_details = "$resource_cost de $resource_name";

        // 3c. Salvar a ficha atualizada
        $new_data_json = json_encode($data_json);
        $sql_update = "UPDATE sheets SET data_json = ? WHERE id = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$new_data_json, $sheet_id]);
    }

    // 3d. Executar a Rolagem
    $roll = processDiceRoll($roll_formula);

    // 3e. Salvar no Log de Rolagens
    $log_details_array = [
        'formula' => $roll_formula,
        'result' => $roll['total'],
        'details' => $roll['details'],
        'cost' => $cost_log_details
    ];
    
    $sql_log = "INSERT INTO roll_logs (campaign_id, sheet_id, user_id, roll_details, created_at) 
                VALUES (?, ?, ?, ?, NOW())";
    
    $stmt_log = $pdo->prepare($sql_log);
    $stmt_log->execute([
        $sheet['campaign_id'],
        $sheet_id,
        $user_id,
        json_encode($log_details_array)
    ]);

    // 3f. Comitar a transação
    $pdo->commit();

    // 4. Enviar Resposta de Sucesso
    jsonResponse(200, [
        'status' => 'success',
        'roll' => $roll, // Contém 'total', 'details', etc.
        'resource_spent' => $cost_log_details,
        'new_resource_value' => $new_resource_value // (Será 'null' se nenhum recurso foi gasto)
    ]);

} catch (Exception $e) {
    // 5. Tratar erros
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro em api/roll.php: " . $e->getMessage());
    jsonResponse(500, ['status' => 'error', 'message' => 'Erro interno do servidor.']);
}
?>