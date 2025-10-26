/*
 * Versalles RP - JavaScript Principal (Global)
 * * Este arquivo é carregado em TODAS as páginas (via footer.php).
 * * Contém lógica de UI global, como o controle de navegação.
 */

// Espera o DOM (a página HTML) estar completamente carregado
document.addEventListener('DOMContentLoaded', () => {

    /**
     * Função: Destaque de Link Ativo (Navegação)
     * * Adiciona a classe '.active' ao link de navegação (desktop e mobile)
     * que corresponde à página atual que o usuário está visitando.
     */
    const highlightActiveLink = () => {
        try {
            // Pega o nome do arquivo da página atual (ex: "home.php", "character_creator.php")
            const currentPage = window.location.pathname.split('/').pop();

            // Se estiver na raiz (ex: index.php ou "/"), trata como "home.php"
            const activePage = (currentPage === '' || currentPage === 'index.php') ? 'home.php' : currentPage;

            // Seleciona todos os links de ambas as navegações
            const navLinks = document.querySelectorAll('.nav-desktop-menu a, .nav-mobile-link');

            navLinks.forEach(link => {
                const linkPage = link.getAttribute('href').split('/').pop();

                // Compara o href do link com a página ativa
                if (linkPage === activePage) {
                    link.classList.add('active');
                }
            });

        } catch (e) {
            console.error("Erro ao destacar link ativo:", e);
        }
    };

    // Executa a função ao carregar a página
    highlightActiveLink();

    
    // --- Outras Funções Globais ---
    // (Este é um bom lugar para adicionar, no futuro, a lógica de
    // um modal de notificação global ou um 'loader'.)

});