document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function showMessage(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const alert = document.createElement('div');
        alert.className = `alert ${alertClass} alert-dismissible fade show`;
        alert.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
        const container = document.querySelector('main');
        if (container.firstChild) {
            container.insertBefore(alert, container.firstChild);
        } else {
            container.appendChild(alert);
        }
        setTimeout(() => alert.remove(), 3000);
    }

    function getStatusText(status) {
        const map = {pending: 'Ожидает', confirmed: 'Подтверждена', completed: 'Выполнена', cancelled: 'Отменена'};
        return map[status] || status;
    }

    function getStatusClass(status) {
        const map = {pending: 'status-pending', confirmed: 'status-confirmed', completed: 'status-completed', cancelled: 'status-cancelled'};
        return map[status] || '';
    }

    const statusSelects = document.querySelectorAll('.status-select');
    statusSelects.forEach(select => {
        select.addEventListener('change', function(e) {
            const url = this.dataset.url;
            const appointmentId = this.dataset.id;
            const status = this.value;
            const selectElement = this;
            const originalValue = selectElement.value;

            selectElement.disabled = true;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: status })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById(`status-badge-${appointmentId}`);
                    if (badge) {
                        badge.textContent = data.status_text || getStatusText(status);
                        badge.className = `status-badge ${data.status_class || getStatusClass(status)}`;
                    }
                    showMessage('Статус обновлен', 'success');
                    if (status === 'completed' || status === 'cancelled') {
                        selectElement.remove();
                    }
                } else {
                    showMessage('Ошибка: ' + (data.error || 'неизвестная'), 'error');
                    selectElement.value = originalValue;
                }
                selectElement.disabled = false;
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showMessage('Ошибка сервера', 'error');
                selectElement.value = originalValue;
                selectElement.disabled = false;
            });
        });
    });

    const deleteButtons = document.querySelectorAll('.delete-appointment');
    const deleteAppointmentModal = new bootstrap.Modal(document.getElementById('deleteAppointmentModal'));
    const confirmDeleteAppointmentBtn = document.getElementById('confirm-delete-appointment-btn');
    let selectedDeleteButton = null;

    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            selectedDeleteButton = this;
            deleteAppointmentModal.show();
        });
    });

    confirmDeleteAppointmentBtn.addEventListener('click', function () {
        if (!selectedDeleteButton) return;

        const url = selectedDeleteButton.dataset.url;
        const appointmentId = selectedDeleteButton.dataset.id;
        const row = document.getElementById(`appointment-row-${appointmentId}`);
        const btn = selectedDeleteButton;

        btn.disabled = true;
        confirmDeleteAppointmentBtn.disabled = true;

        fetch(url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (row) row.remove();
                deleteAppointmentModal.hide();
                showMessage('Запись удалена', 'success');
            } else {
                showMessage('Ошибка: ' + (data.error || 'неизвестная'), 'error');
                btn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showMessage('Ошибка сервера', 'error');
            btn.disabled = false;
        })
        .finally(() => {
            confirmDeleteAppointmentBtn.disabled = false;
            selectedDeleteButton = null;
        });
    });
});
