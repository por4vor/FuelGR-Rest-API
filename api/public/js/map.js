var MapView = (function() {
    'use strict';

    var map = null;
    var markersLayer = null;
    var stationsData = [];

    function createMarkersLayer() {
        if (typeof L.markerClusterGroup === 'function') {
            return L.markerClusterGroup({
                maxClusterRadius: 50,
                disableClusteringAtZoom: 16,
                showCoverageOnHover: false,
                spiderfyOnMaxZoom: true,
                removeOutsideVisibleBounds: true
            });
        }

        return L.layerGroup();
    }

    function initMap() {
        if (map) return;

        map = L.map('mapContainer').setView([39.6363, 22.4121], 10);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 18
        }).addTo(map);

        markersLayer = createMarkersLayer().addTo(map);

        loadStations();
    }

    function loadFuelTypes(callback) {
        API.get('/fueltypes', function(err, res) {
            var select = document.getElementById('fuelTypeSelect');
            select.innerHTML = '';

            if (err || !res || !res.data) {
                // Fallback fuel types
                var defaults = [
                    {fuelTypeID: 1, fuelNormalName: 'Αμόλυβδη 95'},
                    {fuelTypeID: 2, fuelNormalName: 'Αμόλυβδη 100'},
                    {fuelTypeID: 3, fuelNormalName: 'Σούπερ'},
                    {fuelTypeID: 4, fuelNormalName: 'Πετρέλαιο Κίνησης'},
                    {fuelTypeID: 5, fuelNormalName: 'Πετρέλαιο Θέρμανσης'},
                    {fuelTypeID: 6, fuelNormalName: 'Υγραέριο Κίνησης'}
                ];
                for (var i = 0; i < defaults.length; i++) {
                    var opt = document.createElement('option');
                    opt.value = defaults[i].fuelTypeID;
                    opt.textContent = defaults[i].fuelNormalName;
                    if (defaults[i].fuelTypeID === 1) {
                        opt.selected = true;
                    }
                    select.appendChild(opt);
                }
                if (callback) callback();
                return;
            }

            var types = res.data;
            var addedTypes = {};
            for (var i = 0; i < types.length; i++) {
                if (types[i].fuelNormalName && types[i].fuelNormalName.includes('V-Power')) {
                    continue;
                }
                
                if (types[i].fuelTypeID === 7) {
                    continue;
                }
                
                if (addedTypes[types[i].fuelTypeID]) {
                    continue;
                }
                
                var opt = document.createElement('option');
                opt.value = types[i].fuelTypeID;
                opt.textContent = types[i].fuelNormalName;
                if (types[i].fuelTypeID === 1) {
                    opt.selected = true;
                }
                select.appendChild(opt);
                addedTypes[types[i].fuelTypeID] = true;
            }

            if (callback) callback();
        });
    }

    function loadStations() {
        var fuelTypeID = document.getElementById('fuelTypeSelect').value;
        var minPrice = document.getElementById('filterMinPrice').value;
        var maxPrice = document.getElementById('filterMaxPrice').value;

        if (minPrice !== '' && maxPrice !== '') {
            var minValue = parseFloat(minPrice);
            var maxValue = parseFloat(maxPrice);
            if (!isNaN(minValue) && !isNaN(maxValue) && minValue > maxValue) {
                var temp = minPrice;
                minPrice = maxPrice;
                maxPrice = temp;
                document.getElementById('filterMinPrice').value = minPrice;
                document.getElementById('filterMaxPrice').value = maxPrice;
            }
        }

        if (fuelTypeID === '5') {
            fetchStationsForMultipleTypes(['5', '7'], minPrice, maxPrice);
        } else {
            fetchStationsForType(fuelTypeID, minPrice, maxPrice);
        }

        loadStats(fuelTypeID, minPrice, maxPrice);
    }

    function fetchStationsForType(fuelTypeID, minPrice, maxPrice) {
        var endpoint = '/stations';
        var query = [];
        if (fuelTypeID !== '') {
            query.push('fuelType=' + encodeURIComponent(fuelTypeID));
        }

        if (minPrice !== '') {
            query.push('minPrice=' + encodeURIComponent(minPrice));
        }
        if (maxPrice !== '') {
            query.push('maxPrice=' + encodeURIComponent(maxPrice));
        }
        if (query.length > 0) {
            endpoint += '?' + query.join('&');
        }

        API.get(endpoint, function(err, res) {
            if (err || !res || !res.data) {
                console.error('Αποτυχία φόρτωσης πρατηρίων:', err);
                return;
            }

            stationsData = res.data;
            displayMarkers(stationsData);
        });
    }

    function fetchStationsForMultipleTypes(fuelTypeIDs, minPrice, maxPrice) {
        var allData = [];
        var completed = 0;

        fuelTypeIDs.forEach(function(fuelTypeID) {
            var endpoint = '/stations';
            var query = [];
            query.push('fuelType=' + encodeURIComponent(fuelTypeID));

            if (minPrice !== '') {
                query.push('minPrice=' + encodeURIComponent(minPrice));
            }
            if (maxPrice !== '') {
                query.push('maxPrice=' + encodeURIComponent(maxPrice));
            }
            if (query.length > 0) {
                endpoint += '?' + query.join('&');
            }

            API.get(endpoint, function(err, res) {
                completed++;
                if (!err && res && res.data) {
                    allData = allData.concat(res.data);
                }

                // When all requests are done, display merged results
                if (completed === fuelTypeIDs.length) {
                    stationsData = allData;
                    displayMarkers(stationsData);
                }
            });
        });
    }

    /**
     * Load statistics for a fuel type.
     */
    function loadStats(fuelTypeID, minPrice, maxPrice) {
        var endpoint = '/stats';
        var query = [];
        if (fuelTypeID !== '') {
            query.push('fuelType=' + encodeURIComponent(fuelTypeID));
        }
        if (minPrice !== '') {
            query.push('minPrice=' + encodeURIComponent(minPrice));
        }
        if (maxPrice !== '') {
            query.push('maxPrice=' + encodeURIComponent(maxPrice));
        }
        if (query.length > 0) {
            endpoint += '?' + query.join('&');
        }

        API.get(endpoint, function(err, res) {
            if (err || !res || !res.data) return;

            var stats = res.data;
            document.getElementById('statCount').textContent = stats.stationCount || '--';
            document.getElementById('statMin').textContent = stats.minPrice ? stats.minPrice + ' EUR/lt' : '--';
            document.getElementById('statMax').textContent = stats.maxPrice ? stats.maxPrice + ' EUR/lt' : '--';
            document.getElementById('statAvg').textContent = stats.avgPrice ? stats.avgPrice + ' EUR/lt' : '--';
        });
    }

    /**
     * Display markers on the map.
     */
    function displayMarkers(stations) {
        if (!markersLayer) return;
        markersLayer.clearLayers();

        if (!stations || stations.length === 0) return;

        // Calculate price range for coloring
        var prices = stations.map(function(s) { return parseFloat(s.fuelPrice); });
        var minP = Math.min.apply(null, prices);
        var maxP = Math.max.apply(null, prices);
        var range = maxP - minP || 1;

        // Group by station to avoid duplicate markers
        var stationMap = {};
        for (var i = 0; i < stations.length; i++) {
            var s = stations[i];
            var key = s.gasStationID;
            if (!stationMap[key]) {
                stationMap[key] = {
                    station: s,
                    minPrice: parseFloat(s.fuelPrice),
                    products: []
                };
            }
            stationMap[key].products.push(s);
            var price = parseFloat(s.fuelPrice);
            if (price < stationMap[key].minPrice) {
                stationMap[key].minPrice = price;
            }
        }

        for (var sid in stationMap) {
            if (!stationMap.hasOwnProperty(sid)) continue;
            var entry = stationMap[sid];
            var st = entry.station;
            var lat = parseFloat(st.gasStationLat);
            var lng = parseFloat(st.gasStationLong);

            if (isNaN(lat) || isNaN(lng)) continue;

            // Color based on price position
            var normalized = (entry.minPrice - minP) / range;
            var color = getPriceColor(normalized);

            var logoSrc = 'assets/images/home.png';

            var icon = L.divIcon({
                className: 'custom-marker',
                html: '<div style="width:30px;height:30px;border-radius:50%;background:' + color + ';border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;">' +
                      '<img src="' + logoSrc + '" style="width:18px;height:18px;object-fit:contain;" onerror="this.src=\'assets/images/default.png\'">' +
                      '</div>',
                iconSize: [30, 30],
                iconAnchor: [15, 15],
                popupAnchor: [0, -15]
            });

            var popupContent = buildPopupContent(st, entry.products);

            var marker = L.marker([lat, lng], {icon: icon})
                .bindPopup(popupContent, {maxWidth: 280, minWidth: 200});

            markersLayer.addLayer(marker);
        }
    }

    /**
     * Build popup HTML content.
     */
    function buildPopupContent(station, products) {
        var logoSrc = 'assets/logos/' + station.fuelCompID + '.png';
        var user = App.getUser();
        var minPrice = products.reduce(function(min, p) {
            var pr = parseFloat(p.fuelPrice);
            return pr < min ? pr : min;
        }, Infinity);

        var html = '<div class="map-popup-title">' + escapeHtml(station.gasStationOwner) + '</div>';
        html += '<div class="map-popup-company">';
        html += '<img src="' + logoSrc + '" onerror="this.src=\'assets/images/default.png\'">';
        html += escapeHtml(station.fuelCompNormalName);
        html += '</div>';
        html += '<div style="font-size:0.75rem;color:#757575;margin-bottom:0.3rem;">' + escapeHtml(station.gasStationAddress || '') + '</div>';
        html += '<div class="map-popup-price">' + minPrice.toFixed(3) + ' EUR/lt</div>';
        html += '<div class="map-popup-link" onclick="MapView.loadStationInfo(' + station.gasStationID + ')">Προβολή πλήρους τιμοκαταλόγου</div>';
        if (user && !user.isOwner) {
            html += '<div class="map-popup-link" onclick="MapView.startOrderAtStation(' + station.gasStationID + ')">Κάνε Παραγγελία</div>';
        }

        return html;
    }

    /**
     * Consumer shortcut: open station order panel from popup.
     */
    function startOrderAtStation(gasStationID) {
        var user = App.getUser();
        if (!user) {
            App.showScreen('login');
            return;
        }

        if (user.isOwner) {
            alert('Η καταχώριση παραγγελιών είναι διαθέσιμη μόνο για καταναλωτές.');
            return;
        }

        App.showScreen('map');
        loadStationInfo(gasStationID);

        setTimeout(function() {
            var panel = document.getElementById('stationInfoPanel');
            if (panel && !panel.classList.contains('d-none')) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 200);
    }

    /**
     * Load full station info into sidebar.
     */
    function loadStationInfo(gasStationID) {
        API.get('/stations/' + gasStationID + '/prices', function(err, res) {
            if (err || !res || !res.data) return;

            var station = res.data.station;
            var prices = res.data.prices;
            var panel = document.getElementById('stationInfoPanel');
            var content = document.getElementById('stationInfoContent');

            var logoSrc = 'assets/logos/' + station.fuelCompID + '.png';
            var user = App.getUser();

            var html = '<div class="station-name">' + escapeHtml(station.gasStationOwner) + '</div>';
            html += '<div class="station-company">';
            html += '<img src="' + logoSrc + '" onerror="this.src=\'assets/images/default.png\'">';
            html += escapeHtml(station.fuelCompNormalName);
            html += '</div>';
            html += '<div class="station-address">' + escapeHtml(station.gasStationAddress || 'Μ/Δ') + '</div>';

            if (station.phone1) {
                html += '<div class="station-address"><i class="bi bi-telephone"></i> ' + escapeHtml(station.phone1) + '</div>';
            }

            html += '<table class="price-table">';
            html += '<thead><tr><th>Καύσιμο</th><th>Τιμή</th>';
            if (user) html += '<th></th>';
            html += '</tr></thead><tbody>';

            for (var i = 0; i < prices.length; i++) {
                var p = prices[i];
                html += '<tr>';
                html += '<td>' + escapeHtml(p.fuelName);
                if (parseInt(p.isPremium)) {
                    html += ' <span class="premium-badge">Ενισχυμένο</span>';
                }
                html += '</td>';
                html += '<td class="price-value">' + parseFloat(p.fuelPrice).toFixed(3) + '</td>';
                if (user && !user.isOwner) {
                    html += '<td><button class="btn-order-fuel" onclick="Orders.openOrderModal(' +
                            station.gasStationID + ',' + p.fuelTypeID + ',' + p.fuelSubTypeID + ',\'' +
                            escapeHtml(p.fuelName).replace(/'/g, "\\'") + '\',' + p.fuelPrice + ',\'' +
                            escapeHtml(station.gasStationOwner).replace(/'/g, "\\'") + '\')">Παραγγελία</button></td>';
                } else if (user) {
                    html += '<td></td>';
                }
                html += '</tr>';
            }

            html += '</tbody></table>';

            content.innerHTML = html;
            panel.classList.remove('d-none');
        });
    }

    /**
     * Get color based on normalized price (0=cheapest green, 1=most expensive red).
     */
    function getPriceColor(normalized) {
        var r, g, b;
        if (normalized < 0.5) {
            // Green to Yellow
            r = Math.round(255 * (normalized * 2));
            g = 180;
            b = 50;
        } else {
            // Yellow to Red
            r = 220;
            g = Math.round(180 * (1 - (normalized - 0.5) * 2));
            b = 50;
        }
        return 'rgb(' + r + ',' + g + ',' + b + ')';
    }

    /**
     * Apply price filters.
     */
    function applyFilters() {
        loadStations();
    }

    /**
     * Clear price filters.
     */
    function clearFilters() {
        document.getElementById('filterMinPrice').value = '';
        document.getElementById('filterMaxPrice').value = '';
        loadStations();
    }

    /**
     * Invalidate map size (when container resizes).
     */
    function invalidateSize() {
        if (map) {
            map.invalidateSize();
        }
    }

    /**
     * Escape HTML special characters.
     */
    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    return {
        initMap: initMap,
        loadFuelTypes: loadFuelTypes,
        loadStations: loadStations,
        loadStationInfo: loadStationInfo,
        startOrderAtStation: startOrderAtStation,
        applyFilters: applyFilters,
        clearFilters: clearFilters,
        invalidateSize: invalidateSize
    };
})();
