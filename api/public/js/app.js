var App = (function() {
    'use strict';

    var currentScreen = 'map';
    var currentUser = null;
    var loadingCounter = 0;

    function init() {
        checkSession();

        var fuelSelect = document.getElementById('fuelTypeSelect');
        if (fuelSelect) {
            fuelSelect.addEventListener('change', function() {
                MapView.loadStations();
            });
        }

        var navLinks = document.querySelectorAll('[data-screen]');
        for (var i = 0; i < navLinks.length; i++) {
            navLinks[i].addEventListener('click', function(e) {
                e.preventDefault();
                showScreen(this.getAttribute('data-screen'));
            });
        }

        MapView.loadFuelTypes(function() {
            showScreen('map');
            MapView.initMap();
        });
    }

    function showScreen(screenName) {
        var screens = document.querySelectorAll('.screen');
        for (var i = 0; i < screens.length; i++) {
            screens[i].classList.add('d-none');
        }

        var target = document.getElementById('screen' + capitalize(screenName));
        if (target) {
            target.classList.remove('d-none');
        }

        var navLinks = document.querySelectorAll('#navTabs .nav-link');
        for (var j = 0; j < navLinks.length; j++) {
            navLinks[j].classList.remove('active');
            if (navLinks[j].getAttribute('data-screen') === screenName) {
                navLinks[j].classList.add('active');
            }
        }

        currentScreen = screenName;

        if (screenName === 'map') {
            if (typeof MapView !== 'undefined' && MapView.loadStations) {
                MapView.loadStations();
            }
            setTimeout(function() {
                MapView.invalidateSize();
            }, 100);
        } else if (screenName === 'orders') {
            Orders.loadOrders();
        } else if (screenName === 'settings') {
            Settings.loadPrices();
        }
    }

    function setUser(user) {
        currentUser = user;

        var userDisplay = document.getElementById('userDisplay');
        var usernameDisplay = document.getElementById('usernameDisplay');
        var btnLogin = document.getElementById('btnLoginNav');
        var btnLogout = document.getElementById('btnLogoutNav');
        var navOrdersItem = document.getElementById('navOrdersItem');
        var navSettingsItem = document.getElementById('navSettingsItem');
        var btnConsumerStartOrder = document.getElementById('btnConsumerStartOrder');
        var consumerOrderHint = document.getElementById('consumerOrderHint');

        if (user) {
            userDisplay.classList.remove('d-none');
            usernameDisplay.textContent = user.username;
            btnLogin.classList.add('d-none');
            btnLogout.classList.remove('d-none');

            navOrdersItem.classList.remove('d-none');

            if (user.isOwner) {
                navSettingsItem.classList.remove('d-none');
                if (btnConsumerStartOrder) btnConsumerStartOrder.classList.add('d-none');
                if (consumerOrderHint) consumerOrderHint.classList.add('d-none');
            } else {
                navSettingsItem.classList.add('d-none');
                if (btnConsumerStartOrder) btnConsumerStartOrder.classList.remove('d-none');
                if (consumerOrderHint) consumerOrderHint.classList.remove('d-none');
            }
        } else {
            userDisplay.classList.add('d-none');
            usernameDisplay.textContent = '';
            btnLogin.classList.remove('d-none');
            btnLogout.classList.add('d-none');
            navOrdersItem.classList.add('d-none');
            navSettingsItem.classList.add('d-none');
            if (btnConsumerStartOrder) btnConsumerStartOrder.classList.add('d-none');
            if (consumerOrderHint) consumerOrderHint.classList.add('d-none');
        }

        if (typeof MapView !== 'undefined' && MapView.loadStations) {
            MapView.loadStations();
        }
    }

    function getUser() {
        return currentUser;
    }

    function checkSession() {
        API.get('/session', function(err, res) {
            if (!err && res && res.data) {
                setUser(res.data);
            } else {
                API.clearToken();
                setUser(null);
            }
        });
    }

    function beginLoading(message) {
        var overlay = document.getElementById('globalLoadingOverlay');
        var text = document.getElementById('globalLoadingText');
        if (!overlay) return;

        loadingCounter += 1;
        if (text && message) {
            text.textContent = message;
        }

        overlay.classList.remove('d-none');
        overlay.setAttribute('aria-hidden', 'false');
    }

    function endLoading() {
        var overlay = document.getElementById('globalLoadingOverlay');
        var text = document.getElementById('globalLoadingText');
        if (!overlay) return;

        if (loadingCounter > 0) {
            loadingCounter -= 1;
        }

        if (loadingCounter === 0) {
            overlay.classList.add('d-none');
            overlay.setAttribute('aria-hidden', 'true');
            if (text) {
                text.textContent = 'Φόρτωση...';
            }
        }
    }

    function capitalize(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    document.addEventListener('DOMContentLoaded', init);

    return {
        showScreen: showScreen,
        setUser: setUser,
        getUser: getUser,
        checkSession: checkSession,
        beginLoading: beginLoading,
        endLoading: endLoading
    };
})();
