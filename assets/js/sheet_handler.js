/*
 * Versalles RP - Lógica da Ficha de Personagem
 * * Este script é carregado APENAS no 'sheets.php'.
 * * Lida com:
 * 1. Rolagem de Dados Inteligente (Módulo 3)
 * 2. Feedback de UI (Modal, Flash de Recurso)
 * 3. Salvamento de Customização Visual (Módulo 2)
 */

document.addEventListener('DOMContentLoaded', () => {

    // --- 1. Seletores Globais da Ficha ---
    
    // O container principal da ficha. Esperamos que o PHP imprima o ID aqui.
    // Ex: <div id="sheet-container" data-sheet-id="123">...</div>
    const sheetContainer = document.getElementById('sheet-container');
    if (!sheetContainer) {
        console.error("Erro Crítico: #sheet-container não encontrado. O JS da ficha não vai funcionar.");
        return;
    }
    
    // Pega o ID da ficha. Essencial para todas as chamadas de API.
    const SHEET_ID = sheetContainer.dataset.sheetId;

    // Seletores do Modal de Rolagem (definido em animations.css)
    const rollModal = document.getElementById('roll-modal');
    const rollModalResult = document.getElementById('roll-modal-result');
    const rollModalDetails = document.getElementById('roll-modal-details');
    const rollModalCost = document.getElementById('roll-modal-cost');
    const rollModalClose = document.getElementById('roll-modal-close');

    // --- 2. Funções Helper ---

    /**
     * Exibe o modal de rolagem com os resultados.
     */
    function showRollModal(rollData, resourceSpent) {
        if (!rollModal) return;

        rollModalResult.textContent = rollData.total;
        rollModalDetails.textContent = `Fórmula: ${rollData.formula} | Detalhes: ${rollData.details}`;
        rollModalCost.textContent = `Custo: ${resourceSpent}`;
        
        rollModal.classList.add('is-visible');
    }

    /**
     * Atualiza o valor de um recurso na UI e aplica o feedback visual.
     *
     */
    function updateResourceUI(resourceName, newValue) {
        // Encontra o elemento de recurso pelo nome.
        // Ex: <span id="resource-Mana-value">100</span>
        const resourceElement = document.getElementById(`resource-${resourceName}-value`);
        
        if (resourceElement) {
            resourceElement.textContent = newValue;
            
            // Aplica a animação de flash (de animations.css)
            const parentContainer = resourceElement.closest('.resource-bar'); // Procura um 'pai'
            if (parentContainer) {
                parentContainer.classList.add('resource-flash-feedback');
                // Remove a classe após a animação
                setTimeout(() => {
                    parentContainer.classList.remove('resource-flash-feedback');
                }, 500); // 500ms (duração da animação)
            }
        }
    }

    // --- 3. Event Listener: Rolagem de Dados (Módulo 3) ---
    
    sheetContainer.addEventListener('click', async (event) => {
        // Usa "event delegation" para ouvir todos os cliques por botões de rolagem
        const rollButton = event.target.closest('.roll-button');
        
        if (!rollButton) {
            return; // O clique não foi em um botão de rolagem
        }

        event.preventDefault();
        
        // Pega os dados de rolagem direto do botão
        const formula = rollButton.dataset.formula;
        const resourceName = rollButton.dataset.resourceName || null;
        const resourceCost = parseInt(rollButton.dataset.resourceCost || 0, 10);

        if (!formula) {
            console.error("Botão de rolagem sem 'data-formula'", rollButton);
            alert("Erro: Botão de rolagem mal configurado.");
            return;
        }

        // Desabilita o botão para evitar cliques duplos
        rollButton.disabled = true;
        rollButton.textContent = '...';

        try {
            // Chama a API de Rolagem
            const response = await fetch('api/roll.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    sheet_id: SHEET_ID,
                    roll_formula: formula,
                    resource_name: resourceName,
                    resource_cost: resourceCost
                })
            });

            const data = await response.json();

            if (!response.ok) {
                // Erro do servidor (ex: 400 - Recurso insuficiente)
                throw new Error(data.message || 'Erro do servidor');
            }

            // Sucesso!
            // 1. Mostra o modal
            showRollModal(data.roll, data.resource_spent);

            // 2. Atualiza a UI do recurso (se um recurso foi gasto)
            if (data.new_resource_value !== null && resourceName) {
                updateResourceUI(resourceName, data.new_resource_value);
            }

        } catch (error) {
            console.error("Erro ao rolar dados:", error);
            alert(`Falha na rolagem: ${error.message}`);
        } finally {
            // Reabilita o botão
            rollButton.disabled = false;
            // (O texto do botão deve ser resetado, ex: "Rolar")
            rollButton.textContent = rollButton.dataset.originalText || 'Rolar';
        }
    });

    // Fecha o modal de rolagem
    if (rollModalClose) {
        rollModalClose.addEventListener('click', () => {
            rollModal.classList.remove('is-visible');
        });
    }

    // --- 4. Event Listener: Customização Visual (Módulo 2) ---

    // Função "debounced" para salvar (evita salvar a cada milissegundo)
    let saveVisualTimeout;
    const debouncedSaveVisuals = (config) => {
        clearTimeout(saveVisualTimeout);
        saveVisualTimeout = setTimeout(() => {
            saveVisualChanges(config);
        }, 1000); // Salva 1 segundo após a última mudança
    };

    // Função ASYNC real que salva
    const saveVisualChanges = async (config) => {
        // Ex: <span id="save-status">Salvando...</span>
        const statusEl = document.getElementById('save-status');
        if(statusEl) statusEl.textContent = 'Salvando...';

        try {
            const response = await fetch('api/save_sheet_visuals.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    sheet_id: SHEET_ID,
                    visual_config: config
                })
            });
            
            const data = await response.json();
            if (!response.ok) throw new Error(data.message);

            if(statusEl) statusEl.textContent = 'Salvo!';

        } catch (error) {
            console.error("Erro ao salvar visual:", error);
            if(statusEl) statusEl.textContent = 'Erro ao salvar.';
        }
    };


    // Ouve por mudanças nos seletores de customização
    const bgColorPicker = document.getElementById('sheet-bg-color-picker');
    const lineArtSelector = document.getElementById('sheet-line-art-selector');

    if (bgColorPicker) {
        bgColorPicker.addEventListener('input', (e) => {
            const newColor = e.target.value;
            // 1. Aplica a mudança visual IMEDIATAMENTE no frontend
            sheetContainer.style.backgroundColor = newColor;
            // 2. Envia para salvar no backend (com debounce)
            debouncedSaveVisuals({ background_color: newColor });
        });
    }

    if (lineArtSelector) {
        lineArtSelector.addEventListener('change', (e) => {
            const newLineArtId = e.target.value;
            const newLineArtUrl = e.target.options[e.target.selectedIndex].dataset.imageUrl;
            // 1. Aplica a mudança visual IMEDIATAMENTE no frontend
            // (Ex: <div id="character-art-bg"></div>)
            document.getElementById('character-art-bg').style.backgroundImage = `url(${newLineArtUrl})`;
            // 2. Envia para salvar no backend (com debounce)
            debouncedSaveVisuals({ line_art_pattern_id: newLineArtId });
        });
    }
    
    // NOTA: O 'api/save_sheet_data.php' (salvamento geral da ficha)
    // pode ser chamado por 'input' em campos de texto com "debounce"
    // ou por um botão "Salvar" dedicado.

});