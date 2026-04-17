var Settings = (function() {
    'use strict';

    function loadPrices() {
        var user = App.getUser();
        if (!user || !user.isOwner) return;

        if (user.stations && user.stations.length > 0) {
            var station = user.stations[0];
            document.getElementById('settingsStationInfo').textContent =
                station.gasStationOwner + ' | ' + station.fuelCompNormalName + ' | ' + (station.gasStationAddress || '');
        }

        API.get('/prices/my', function(err, res) {
            if (err || !res || !res.data) {
                console.error('Αποτυχία φόρτωσης τιμών:', err);
                return;
            }

            renderPricesTable(res.data);
        });
    }

    function renderPricesTable(prices) {
        var tbody = document.getElementById('pricesTableBody');
        var html = '';

        for (var i = 0; i < prices.length; i++) {
            var p = prices[i];
            var rowId = 'price_' + p.gasStationID + '_' + p.fuelTypeID + '_' + p.fuelSubTypeID;

            html += '<tr id="' + rowId + '">';
            html += '<td>';
            html += '<strong>' + escapeHtml(p.fuelName) + '</strong>';
            if (parseInt(p.isPremium)) {
                html += ' <span class="badge bg-warning text-dark" style="font-size:0.65rem;">Ενισχυμένο</span>';
            }
            html += '</td>';
            html += '<td>' + escapeHtml(p.fuelNormalName) + '</td>';
            html += '<td>';
            html += '<input type="number" class="form-control form-control-sm" id="input_' + rowId + '" ' +
                    'value="' + parseFloat(p.fuelPrice).toFixed(3) + '" step="0.001" min="0.001">';
            html += '</td>';
            html += '<td><small class="text-muted">' + escapeHtml(p.dateUpdated) + '</small></td>';
            html += '<td>';
            html += '<button class="btn btn-primary-fuelgr btn-sm" ' +
                    'onclick="Settings.updatePrice(' + p.gasStationID + ',' + p.fuelTypeID + ',' + p.fuelSubTypeID + ',\'' + rowId + '\')">' +
                    'Ενημέρωση</button>';
            html += '</td>';
            html += '</tr>';
        }

        tbody.innerHTML = html;
    }

    function updatePrice(gasStationID, fuelTypeID, fuelSubTypeID, rowId) {
        var input = document.getElementById('input_' + rowId);
        var newPrice = parseFloat(input.value);
        var msgDiv = document.getElementById('settingsMessage');

        if (!newPrice || newPrice <= 0) {
            showMessage('Παρακαλώ εισαγάγετε έγκυρη τιμή', 'danger');
            return;
        }

        API.put('/prices', {
            gasStationID: gasStationID,
            fuelTypeID: fuelTypeID,
            fuelSubTypeID: fuelSubTypeID,
            newPrice: newPrice
        }, function(err, res) {
            if (err) {
                showMessage('Σφάλμα: ' + err, 'danger');
                return;
            }

            showMessage('Η τιμή ενημερώθηκε επιτυχώς', 'success');

            setTimeout(function() {
                loadPrices();
            }, 1000);
        });
    }

    function showMessage(message, type) {
        var msgDiv = document.getElementById('settingsMessage');
        msgDiv.className = 'alert alert-' + type + ' mt-3';
        msgDiv.textContent = message;
        msgDiv.classList.remove('d-none');

        setTimeout(function() {
            msgDiv.classList.add('d-none');
        }, 3000);
    }

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    return {
        loadPrices: loadPrices,
        updatePrice: updatePrice
    };
})();
