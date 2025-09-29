document.addEventListener('DOMContentLoaded', function () {

    // --- CÓDIGO DA API DE CEP ---
    const cepInput = document.getElementById('cep');
    if (cepInput) {
        cepInput.addEventListener('blur', function () {
            const cep = this.value.replace(/\D/g, '');
            if (cep.length === 8) {
                fetch(`https://viacep.com.br/ws/${cep}/json/`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data.erro) {
                            document.getElementById('logradouro').value = data.logradouro;
                            document.getElementById('bairro').value = data.bairro;
                            document.getElementById('cidade').value = data.localidade;
                            document.getElementById('estado').value = data.uf;
                        }
                    })
                    .catch(error => console.error('Erro ao buscar CEP:', error));
            }
        });
    }

    // --- CÓDIGO PARA O REGISTRO DE PONTO (COM AJAX E GEOLOCALIZAÇÃO) ---
    const formPonto = document.getElementById('form-ponto');
    if (formPonto) {
        let isSubmitting = false;

        formPonto.addEventListener('submit', function (event) {
            event.preventDefault();

            if (isSubmitting) {
                return;
            }

            // Mostra uma mensagem de "Aguarde" no botão
            const btn = this.querySelector('button[type="submit"]');
            const originalBtnText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'A obter localização...';
            isSubmitting = true;

            // 1. Tenta obter a geolocalização
            if (!navigator.geolocation) {
                alert('A geolocalização não é suportada pelo seu navegador.');
                btn.disabled = false;
                btn.innerHTML = originalBtnText;
                isSubmitting = false;
                return;
            }

            navigator.geolocation.getCurrentPosition(
                // Função de SUCESSO (conseguiu a localização)
                (position) => {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    btn.innerHTML = 'A registar ponto...';

                    // 2. Envia os dados para o servidor, incluindo as coordenadas
                    fetch('/horas/registrar_ponto.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ latitude: lat, longitude: lon })
                    })
                        .then(response => response.json())
                        .then(data => {
                            displayStatusMessage(data.message, data.type);
                        })
                        .catch(error => {
                            console.error('Erro ao registrar o ponto:', error);
                            displayStatusMessage('Ocorreu um erro. Tente novamente.', 'danger');
                        })
                        .finally(() => {
                            btn.disabled = false;
                            btn.innerHTML = originalBtnText;
                            isSubmitting = false;
                        });
                },
                // Função de ERRO (não conseguiu a localização)
                (error) => {
                    let errorMessage = 'Não foi possível obter a sua localização. ';
                    switch (error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage += "Você negou o pedido de Geolocalização.";
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage += "A informação de localização não está disponível.";
                            break;
                        case error.TIMEOUT:
                            errorMessage += "O pedido para obter a localização expirou.";
                            break;
                        default:
                            errorMessage += "Ocorreu um erro desconhecido.";
                            break;
                    }
                    alert(errorMessage + ' Por favor, permita o acesso à localização para registar o ponto.');
                    btn.disabled = false;
                    btn.innerHTML = originalBtnText;
                    isSubmitting = false;
                }
            );
        });
    }


    // Função para mostrar a mensagem de status na página
    function displayStatusMessage(message, type) {
        const container = document.getElementById('status-message-container');
        if (!container) return;

        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.role = 'alert';
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;

        container.innerHTML = '';
        container.appendChild(alertDiv);
    }

    // --- CÓDIGO PARA MOSTRAR/ESCONDER SENHA ---
    const toggleButton = document.getElementById('toggle-senha');
    const senhaInput = document.getElementById('senha');

    if (toggleButton && senhaInput) {
        toggleButton.addEventListener('click', function () {
            const type = senhaInput.getAttribute('type') === 'password' ? 'text' : 'password';
            senhaInput.setAttribute('type', type);

            const icon = this.querySelector('i');
            if (type === 'password') {
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            } else {
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            }
        });
    }

    // --- CÓDIGO PARA O SELETOR DE TEMA CLARO/ESCURO ---
    const themeToggleButton = document.getElementById('theme-toggle');

    // Função para inicializar o ícone do botão de tema
    function setInitialThemeIcon() {
        if (!themeToggleButton) return;
        const currentTheme = document.documentElement.getAttribute('data-bs-theme');
        const icon = themeToggleButton.querySelector('i');
        if (currentTheme === 'dark') {
            icon.classList.remove('bi-moon-fill');
            icon.classList.add('bi-sun-fill');
        } else {
            icon.classList.remove('bi-sun-fill');
            icon.classList.add('bi-moon-fill');
        }
    }

    setInitialThemeIcon(); // Chama a função para corrigir o ícone no carregamento da página

    if (themeToggleButton) {
        themeToggleButton.addEventListener('click', function () {
            const currentTheme = document.documentElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            localStorage.setItem('theme', newTheme);
            document.documentElement.setAttribute('data-bs-theme', newTheme);
            setInitialThemeIcon(); // Reutiliza a função para trocar o ícone

            const isUserLoggedIn = document.querySelector('a[href="/auth/logout.php"]');
            if (isUserLoggedIn) {
                fetch('/api/salvar_tema.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ theme: newTheme })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status !== 'success') console.error('Erro ao salvar o tema.');
                    })
                    .catch(error => console.error('Erro de conexão ao salvar o tema:', error));
            }
        });
    }
});