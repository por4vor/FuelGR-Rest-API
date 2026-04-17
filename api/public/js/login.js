var Auth = (function() {
    'use strict';

    function login(event) {
        event.preventDefault();

        var username = document.getElementById('loginUsername').value.trim();
        var password = document.getElementById('loginPassword').value.trim();
        var errorDiv = document.getElementById('loginError');
        var submitBtn = document.getElementById('btnLoginSubmit');

        if (!username || !password) {
            showError('Παρακαλώ εισαγάγετε όνομα χρήστη και κωδικό');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Γίνεται σύνδεση...';
        errorDiv.classList.add('d-none');

        API.post('/login', {
            username: username,
            password: password
        }, function(err, res) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Σύνδεση';

            if (err) {
                showError(err);
                return;
            }

            if (res && res.status === 'success' && res.data) {
                if (res.token) {
                    API.setToken(res.token);
                }
                
                App.setUser(res.data);

                document.getElementById('loginUsername').value = '';
                document.getElementById('loginPassword').value = '';
                errorDiv.classList.add('d-none');

                App.showScreen('map');
            } else {
                showError('Η σύνδεση απέτυχε. Δοκιμάστε ξανά.');
            }
        });
    }

    function logout() {
        API.post('/logout', {}, function(err, res) {
            API.clearToken();
            
            App.setUser(null);
            App.showScreen('map');
        });
    }

    function showError(message) {
        var errorDiv = document.getElementById('loginError');
        errorDiv.textContent = message;
        errorDiv.classList.remove('d-none');
    }

    return {
        login: login,
        logout: logout
    };
})();
