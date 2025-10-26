/*
 * Versalles RP - Lógica de Autenticação Firebase (Frontend - Email/Senha)
 * * Este script é carregado no 'index.php'.
 * * Ele lida com o envio do formulário de login (#login-form),
 * autentica com Firebase (Email/Senha), e comunica com o backend 'api/auth_login.php'.
 */

// Espera o DOM (a página HTML) estar completamente carregado
document.addEventListener('DOMContentLoaded', () => {

    // ===== ETAPA DE INICIALIZAÇÃO DO FIREBASE =====
    try {
        // Verifica se firebaseConfig foi definido no HTML pelo PHP
        if (typeof firebaseConfig === 'undefined') {
            throw new Error("firebaseConfig não está definida globalmente.");
        }
        // Inicializa o Firebase AQUI, apenas se não foi inicializado ainda
        if (!firebase.apps.length) {
            firebase.initializeApp(firebaseConfig);
            console.log("Firebase App inicializado com sucesso."); // Log de confirmação
        } else {
            firebase.app(); // Pega a app padrão se já inicializada
            console.log("Firebase App já estava inicializado.");
        }
    } catch (error) {
        console.error("Erro CRÍTICO ao inicializar Firebase:", error);
        const status = document.getElementById('login-status-message');
        if (status) {
            status.textContent = "Erro ao conectar com o sistema de autenticação.";
            status.style.display = 'block';
        }
        return; // Impede o resto do script de rodar se a inicialização falhar
    }
    // =======================================

    // 1. Verifica se os SDKs do Firebase foram carregados corretamente
    // (Esta verificação agora deve passar sem problemas)
    if (typeof firebase === 'undefined' || typeof firebase.auth === 'undefined') {
        console.error("Firebase SDK parece não ter sido carregado corretamente.");
        const status = document.getElementById('login-status-message');
        if (status) {
            status.textContent = "Erro crítico ao carregar a autenticação. Recarregue a página.";
            status.style.display = 'block';
        }
        return;
    }

    // 2. Seleciona os elementos da página de login
    const loginForm = document.getElementById('login-form');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const submitButton = loginForm.querySelector('.submit-button');
    const statusMessage = document.getElementById('login-status-message');

    // Função helper para mostrar erros
    const showLoginError = (message) => {
        statusMessage.textContent = message;
        statusMessage.style.display = 'block';
        submitButton.disabled = false; // Reabilita o botão
        submitButton.textContent = 'Entrar'; // Restaura texto do botão
    };

    // 3. Adiciona o Evento de SUBMIT ao FORMULÁRIO
    loginForm.addEventListener('submit', (event) => {
        event.preventDefault(); // Impede o envio padrão do formulário HTML

        // 3a. Inicia o processo de login
        submitButton.disabled = true;
        statusMessage.textContent = 'Autenticando...'; // Mensagem de feedback
        statusMessage.style.display = 'block';

        // 3b. Pega os valores do formulário
        const email = emailInput.value;
        const password = passwordInput.value;

        // 3c. Tenta fazer login com Email e Senha no Firebase
        firebase.auth().signInWithEmailAndPassword(email, password)
            .then((userCredential) => {
                // 4. SUCESSO NO FIREBASE (Email/Senha válidos)
                statusMessage.textContent = 'Verificando sua conta...';

                // 4a. Pega o ID Token (O "Passaporte" do usuário)
                return userCredential.user.getIdToken();
            })
            .then((idToken) => {
                // 5. Envia o Token para o NOSSO BACKEND PHP
                return fetch('api/auth_login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ idToken: idToken })
                });
            })
            .then((response) => {
                // 6. Recebe a Resposta do NOSSO BACKEND PHP
                if (!response.ok) {
                    // Tenta ler a mensagem de erro do nosso backend PHP
                    return response.json().then(errData => {
                         throw new Error(errData.message || `Erro do servidor (${response.status})`);
                    });
                }
                return response.json();
            })
            .then((data) => {
                // 7. Processa o JSON do Backend PHP
                if (data.status === 'success') {
                    // SUCESSO TOTAL!
                    statusMessage.textContent = 'Login bem-sucedido! Redirecionando...';
                    // Redireciona para o Dashboard
                    window.location.href = 'home.php';
                } else {
                    // Se o backend respondeu com status 200 OK mas { status: 'error' }
                    throw new Error(data.message || 'Resposta inesperada do servidor.');
                }
            })
            .catch((error) => {
                // 8. CATCH GERAL (Pega qualquer erro no processo: Firebase, Fetch, Backend)
                console.error('Erro no processo de login:', error);

                // Mapeia códigos de erro comuns do Firebase Auth para Email/Senha
                let friendlyMessage = 'Ocorreu um erro. Tente novamente.';
                if (error.code) { // Erros vindos diretamente do Firebase JS (signInWithEmailAndPassword)
                    switch (error.code) {
                        case 'auth/user-not-found':
                            friendlyMessage = 'Nenhum usuário encontrado com este email.';
                            break;
                        case 'auth/wrong-password':
                            friendlyMessage = 'Senha incorreta.';
                            break;
                        case 'auth/invalid-email':
                            friendlyMessage = 'O formato do email é inválido.';
                            break;
                         case 'auth/too-many-requests':
                            friendlyMessage = 'Muitas tentativas de login. Tente novamente mais tarde.';
                            break;
                        case 'auth/network-request-failed':
                             friendlyMessage = 'Erro de rede ao tentar autenticar. Verifique sua conexão.';
                             break;
                    }
                } else if (error.message) { // Erros vindos do .then (backend ou outros)
                    friendlyMessage = error.message; // Usa a mensagem recebida (ex: do backend)
                }

                showLoginError(friendlyMessage);
            });
    });

});