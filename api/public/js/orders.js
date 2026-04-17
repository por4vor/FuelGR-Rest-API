var Orders = (function() {
    'use strict';

    var selectedOrder = null;
    var currentOrderData = null;

    function openOrderModal(gasStationID, fuelTypeID, fuelSubTypeID, fuelName, price, stationName) {
        var user = App.getUser();
        if (!user) {
            App.showScreen('login');
            return;
        }

        document.getElementById('orderModalStation').textContent = stationName;
        document.getElementById('orderModalFuel').textContent = fuelName;
        document.getElementById('orderModalPrice').textContent = parseFloat(price).toFixed(3);

        var quantityInput = document.getElementById('orderQuantity');
        quantityInput.value = '';

        document.getElementById('orderTotalPreview').textContent = '0.00 EUR';
        document.getElementById('orderError').classList.add('d-none');
        document.getElementById('orderSuccess').classList.add('d-none');
        document.getElementById('btnPlaceOrder').disabled = false;

        currentOrderData = {
            gasStationID: gasStationID,
            fuelTypeID: fuelTypeID,
            fuelSubTypeID: fuelSubTypeID,
            price: parseFloat(price)
        };

        quantityInput.oninput = function() {
            var qty = parseFloat(this.value) || 0;
            var total = (qty * currentOrderData.price).toFixed(2);
            document.getElementById('orderTotalPreview').textContent = total + ' EUR';
        };

        var modal = new bootstrap.Modal(document.getElementById('orderModal'));
        modal.show();
    }

    function placeOrder() {
        if (!currentOrderData) return;

        var quantity = parseFloat(document.getElementById('orderQuantity').value);
        var errorDiv = document.getElementById('orderError');
        var successDiv = document.getElementById('orderSuccess');

        if (!quantity || quantity <= 0) {
            errorDiv.textContent = 'Παρακαλώ εισαγάγετε έγκυρη ποσότητα';
            errorDiv.classList.remove('d-none');
            return;
        }

        document.getElementById('btnPlaceOrder').disabled = true;
        errorDiv.classList.add('d-none');

        API.post('/orders', {
            gasStationID: currentOrderData.gasStationID,
            fuelTypeID: currentOrderData.fuelTypeID,
            fuelSubTypeID: currentOrderData.fuelSubTypeID,
            quantity: quantity
        }, function(err, res) {
            document.getElementById('btnPlaceOrder').disabled = false;

            if (err) {
                errorDiv.textContent = err;
                errorDiv.classList.remove('d-none');
                return;
            }

            successDiv.textContent = 'Η παραγγελία καταχωρήθηκε επιτυχώς! (Παραγγελία #' + res.data.orderID + ')';
            successDiv.classList.remove('d-none');
            document.getElementById('btnPlaceOrder').disabled = true;

            setTimeout(function() {
                var modal = bootstrap.Modal.getInstance(document.getElementById('orderModal'));
                if (modal) modal.hide();

                // After successful consumer order placement, show the orders list immediately.
                var user = App.getUser();
                if (user && !user.isOwner) {
                    App.showScreen('orders');
                }
            }, 1500);
        });
    }

    function startNewOrder() {
        var user = App.getUser();
        if (!user) {
            App.showScreen('login');
            return;
        }

        if (user.isOwner) {
            return;
        }

        App.showScreen('map');
        alert('Επιλέξτε πρατήριο στον χάρτη και πατήστε "Κάνε Παραγγελία" για άμεση καταχώριση.');
    }

    function loadOrders() {
        var user = App.getUser();
        if (!user) return;

        API.get('/orders', function(err, res) {
            if (err || !res || !res.data) {
                console.error('Αποτυχία φόρτωσης παραγγελιών:', err);
                return;
            }

            renderOrderLists(res.data.pending, res.data.executed);
        });
    }

    function renderOrderLists(pending, executed) {
        var pendingList = document.getElementById('pendingOrdersList');
        var executedList = document.getElementById('executedOrdersList');
        var user = App.getUser();

        document.getElementById('pendingCount').textContent = pending.length;
        document.getElementById('executedCount').textContent = executed.length;

        if (pending.length === 0) {
            pendingList.innerHTML = '<div class="empty-state">Δεν υπάρχουν εκκρεμείς παραγγελίες</div>';
        } else {
            var html = '';
            for (var i = 0; i < pending.length; i++) {
                var o = pending[i];
                html += buildOrderItem(o);
            }
            pendingList.innerHTML = html;
        }

        if (executed.length === 0) {
            executedList.innerHTML = '<div class="empty-state">Δεν υπάρχουν εκτελεσμένες παραγγελίες</div>';
        } else {
            var html2 = '';
            for (var j = 0; j < executed.length; j++) {
                html2 += buildOrderItem(executed[j]);
            }
            executedList.innerHTML = html2;
        }

        var items = document.querySelectorAll('.order-item');
        for (var k = 0; k < items.length; k++) {
            items[k].addEventListener('click', function() {
                selectOrder(this.getAttribute('data-order-id'));
                var allItems = document.querySelectorAll('.order-item');
                for (var m = 0; m < allItems.length; m++) {
                    allItems[m].classList.remove('active');
                }
                this.classList.add('active');
            });
        }
    }

    function buildOrderItem(order) {
        return '<div class="order-item" data-order-id="' + order.orderID + '">' +
               '<div class="order-id">Παραγγελία #' + order.orderID + '</div>' +
               '<div class="order-summary">' + escapeHtml(order.fuelName) + ' - ' +
               order.quantity + ' λτ - ' + order.totalPrice + ' EUR</div>' +
               '</div>';
    }

    function selectOrder(orderID) {
        // Find the order in current data
        API.get('/orders', function(err, res) {
            if (err || !res || !res.data) return;

            var allOrders = res.data.pending.concat(res.data.executed);
            var order = null;
            for (var i = 0; i < allOrders.length; i++) {
                if (allOrders[i].orderID == orderID) {
                    order = allOrders[i];
                    break;
                }
            }

            if (!order) return;

            selectedOrder = order;

            document.getElementById('orderDetailPlaceholder').classList.add('d-none');
            var panel = document.getElementById('orderDetailPanel');
            panel.classList.remove('d-none');

            document.getElementById('orderDetailID').textContent = order.orderID;

            var statusBadge = document.getElementById('orderDetailStatus');
            if (order.status === 'pending') {
                statusBadge.className = 'badge bg-warning text-dark';
                statusBadge.textContent = 'Εκκρεμεί';
            } else {
                statusBadge.className = 'badge bg-success';
                statusBadge.textContent = 'Εκτελέστηκε';
            }

            document.getElementById('orderDetailCustomer').textContent = order.username;
            document.getElementById('orderDetailStation').textContent = (order.gasStationOwner || '') + ' - ' + (order.gasStationAddress || '');
            document.getElementById('orderDetailFuel').textContent = order.fuelName;
            document.getElementById('orderDetailQuantity').textContent = order.quantity + ' λτ';
            document.getElementById('orderDetailPrice').textContent = parseFloat(order.pricePerLiter).toFixed(3) + ' EUR/lt';
            document.getElementById('orderDetailTotal').textContent = parseFloat(order.totalPrice).toFixed(2) + ' EUR';
            document.getElementById('orderDetailDate').textContent = order.orderDate;

            var user = App.getUser();
            var btnExecute = document.getElementById('btnExecuteOrder');
            var btnDelete = document.getElementById('btnDeleteOrder');
            var actionsDiv = document.getElementById('orderDetailActions');

            if (order.status === 'pending') {
                actionsDiv.classList.remove('d-none');
                if (user && user.isOwner) {
                    btnExecute.classList.remove('d-none');
                    btnDelete.classList.remove('d-none');
                } else {
                    btnExecute.classList.add('d-none');
                    btnDelete.classList.remove('d-none'); // consumer can delete own pending
                }
            } else {
                actionsDiv.classList.add('d-none');
            }
        });
    }

    function executeOrder() {
        if (!selectedOrder) return;

        if (!confirm('Να εκτελεστεί η παραγγελία #' + selectedOrder.orderID + ';')) return;

        API.put('/orders/' + selectedOrder.orderID + '/execute', {}, function(err, res) {
            if (err) {
                alert('Σφάλμα: ' + err);
                return;
            }
            loadOrders();
            document.getElementById('orderDetailPanel').classList.add('d-none');
            document.getElementById('orderDetailPlaceholder').classList.remove('d-none');
            selectedOrder = null;
        });
    }

    function deleteOrder() {
        if (!selectedOrder) return;

        if (!confirm('Να διαγραφεί η παραγγελία #' + selectedOrder.orderID + ';')) return;

        API.del('/orders/' + selectedOrder.orderID, function(err, res) {
            if (err) {
                alert('Σφάλμα: ' + err);
                return;
            }
            loadOrders();
            document.getElementById('orderDetailPanel').classList.add('d-none');
            document.getElementById('orderDetailPlaceholder').classList.remove('d-none');
            selectedOrder = null;
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    return {
        openOrderModal: openOrderModal,
        placeOrder: placeOrder,
        loadOrders: loadOrders,
        startNewOrder: startNewOrder,
        executeOrder: executeOrder,
        deleteOrder: deleteOrder
    };
})();
