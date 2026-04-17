var API = (function() {
    'use strict';

    var BASE_URL = detectBaseUrl();
    var TOKEN_STORAGE_KEY = 'fuelgr_jwt_token';

    function beginRequestLoading() {
        if (typeof window.App !== 'undefined' && window.App && typeof window.App.beginLoading === 'function') {
            window.App.beginLoading('Φόρτωση...');
        }
    }

    function endRequestLoading() {
        if (typeof window.App !== 'undefined' && window.App && typeof window.App.endLoading === 'function') {
            window.App.endLoading();
        }
    }

    function detectBaseUrl() {
        var path = window.location.pathname || '/';
        var lastSlashIndex = path.lastIndexOf('/');
        var lastSegment = lastSlashIndex >= 0 ? path.substring(lastSlashIndex + 1) : '';

        if (lastSegment && lastSegment.indexOf('.') !== -1) {
            path = path.substring(0, lastSlashIndex);
        }

        path = path.replace(/\/+$/, '');
        return (path === '' || path === '/') ? '' : path;
    }

    function request(method, endpoint, data, callback) {
        var xhr = new XMLHttpRequest();
        var normalizedEndpoint = endpoint.charAt(0) === '/' ? endpoint : '/' + endpoint;
        var url = BASE_URL + normalizedEndpoint;
        var loadingClosed = false;

        function finalizeLoading() {
            if (!loadingClosed) {
                loadingClosed = true;
                endRequestLoading();
            }
        }

        beginRequestLoading();

        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        
        var token = getToken();
        if (token) {
            xhr.setRequestHeader('Authorization', 'Bearer ' + token);
        }

        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                finalizeLoading();
                var response = null;
                try {
                    response = JSON.parse(xhr.responseText);
                } catch (e) {
                    callback('Μη έγκυρη απάντηση διακομιστή', null);
                    return;
                }

                if (xhr.status >= 200 && xhr.status < 300) {
                    callback(null, response);
                } else {
                    var errorMsg = response && response.message ? response.message : 'Το αίτημα απέτυχε';
                    callback(errorMsg, response);
                }
            }
        };

        xhr.onerror = function() {
            finalizeLoading();
            callback('Σφάλμα δικτύου', null);
        };

        xhr.onabort = function() {
            finalizeLoading();
        };

        if (data && (method === 'POST' || method === 'PUT')) {
            xhr.send(JSON.stringify(data));
        } else {
            xhr.send();
        }
    }

    function get(endpoint, callback) {
        request('GET', endpoint, null, callback);
    }

    function post(endpoint, data, callback) {
        request('POST', endpoint, data, callback);
    }

    function put(endpoint, data, callback) {
        request('PUT', endpoint, data, callback);
    }

    function del(endpoint, callback) {
        request('DELETE', endpoint, null, callback);
    }

    function setToken(token) {
        if (typeof token !== 'string' || token.trim() === '') {
            clearToken();
            return;
        }
        window.localStorage.setItem(TOKEN_STORAGE_KEY, token);
    }

    function getToken() {
        var token = window.localStorage.getItem(TOKEN_STORAGE_KEY);
        return token ? token.trim() : null;
    }

    function clearToken() {
        window.localStorage.removeItem(TOKEN_STORAGE_KEY);
    }

    return {
        get: get,
        post: post,
        put: put,
        del: del,
        request: request,
        setToken: setToken,
        getToken: getToken,
        clearToken: clearToken
    };
})();
