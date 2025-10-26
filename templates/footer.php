<?php
/**
 * Versalles RP - Template Footer
 * * Fecha as tags abertas pelo 'header.php'.
 * * Inclui os scripts JavaScript globais que rodam em todas as páginas.
 */
?>

        </main> <?php // Fecha a tag <main class="main-content"> aberta no header.php ?>

        <?php
            /**
             * Copyright Notice - Adicionado conforme solicitado.
             * Idealmente, o ano seria dinâmico com date('Y').
             */
        ?>
        <footer class="app-footer" style="text-align: center; padding: 15px 0; margin-top: auto; font-size: 0.8em; color: var(--gray-whisper); border-top: 1px solid var(--border-color);">
            <p>&copy; <?php echo date('Y'); ?> Versalles RP. Todos os direitos reservados.</p>
        </footer>

    </div> <?php // Fecha a tag <div class="app-container"> aberta no header.php ?>

    <?php // Inclui o JavaScript principal que roda em todas as páginas ?>
    <script src="assets/js/main.js" defer></script>

    <?php
        // Inclui scripts JS específicos da página, se necessário
        // (Exemplo: Se houver um 'assets/js/home.js', ele seria incluído na home.php)
        // $currentPage = basename($_SERVER['PHP_SELF']);
        // if (file_exists('assets/js/' . str_replace('.php', '.js', $currentPage))) {
        //     echo '<script src="assets/js/' . str_replace('.php', '.js', $currentPage) . '" defer></script>';
        // }
    ?>

</body>
</html>