document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const modalElement = document.getElementById('deleteAppointmentModal');
    const confirmDeleteButton = document.getElementById('confirm-delete-appointment-btn');
    const deleteModal = modalElement && window.bootstrap ? new bootstrap.Modal(modalElement) : null;
    let selectedDeleteButton = null;

    const statusLabels = {
        pending: 'Ожидает',
        confirmed: 'Подтверждена',
        completed: 'Выполнена',
        cancelled: 'Отменена'
    };

    function showMessage(message, type = 'success') {
        const alert = document.createElement('div');
        alert.className = `alert ${type === 'success' ? 'alert-success' : 'alert-danger'} alert-dismissible fade show`;
        const text = document.createElement('span');
        text.textContent = message;
        alert.append(text);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close';
        close.setAttribute('data-bs-dismiss', 'alert');
        close.setAttribute('aria-label', 'Закрыть');
        alert.append(close);
        document.querySelector('main')?.prepend(alert);
        window.setTimeout(() => alert.remove(), 4000);
    }

    async function readResponse(response) {
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message = data.message || data.error || (response.status === 419
                ? 'Сессия истекла. Обновите страницу и попробуйте снова.'
                : 'Не удалось выполнить действие.');
            throw new Error(message);
        }
        return data;
    }

    document.querySelectorAll('.status-select').forEach(select => {
        select.dataset.previousValue = select.dataset.currentStatus || select.value;

        select.addEventListener('change', async () => {
            const previous = select.dataset.previousValue;
            const status = select.value;
            if (!status || status === previous) return;

            let cancellationReason = '';
            if (status === 'cancelled') {
                const answer = window.prompt('Причина отмены (необязательно):', '');
                if (answer === null) {
                    select.value = previous;
                    return;
                }
                cancellationReason = answer.trim();
            }

            select.disabled = true;
            try {
                const response = await fetch(select.dataset.url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ status, cancellation_reason: cancellationReason || null })
                });
                const data = await readResponse(response);
                if (!data.success) throw new Error(data.message || 'Статус не был изменён.');

                const badge = document.getElementById(`status-badge-${select.dataset.id}`);
                if (badge) {
                    badge.textContent = data.status_text || statusLabels[status];
                    badge.className = `status-badge status-${status}`;
                }

                const statusCell = document.getElementById(`status-cell-${select.dataset.id}`);
                if (statusCell) {
                    statusCell.querySelector('.cancellation-reason')?.remove();
                    if (status === 'cancelled' && data.cancellation_reason) {
                        const reason = document.createElement('small');
                        reason.className = 'd-block text-muted cancellation-reason';
                        reason.textContent = `Причина: ${data.cancellation_reason}`;
                        statusCell.append(reason);
                    }
                }

                select.dataset.previousValue = status;
                select.dataset.currentStatus = status;
                showMessage('Статус записи обновлён.');
                if (status === 'completed' || status === 'cancelled') select.remove();
            } catch (error) {
                select.value = previous;
                showMessage(error.message || 'Ошибка при изменении статуса.', 'error');
            } finally {
                if (select.isConnected) select.disabled = false;
            }
        });
    });

    document.querySelectorAll('.delete-appointment').forEach(button => {
        button.addEventListener('click', () => {
            if (!deleteModal) return;
            selectedDeleteButton = button;
            deleteModal.show();
        });
    });

    confirmDeleteButton?.addEventListener('click', async () => {
        if (!selectedDeleteButton) return;
        const button = selectedDeleteButton;
        confirmDeleteButton.disabled = true;
        button.disabled = true;
        try {
            const response = await fetch(button.dataset.url, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await readResponse(response);
            if (!data.success) throw new Error(data.message || data.error || 'Не удалось удалить запись.');
            document.getElementById(`appointment-row-${button.dataset.id}`)?.remove();
            deleteModal?.hide();
            showMessage(data.message || 'Запись удалена.');
        } catch (error) {
            button.disabled = false;
            showMessage(error.message || 'Ошибка при удалении записи.', 'error');
        } finally {
            confirmDeleteButton.disabled = false;
            selectedDeleteButton = null;
        }
    });
});
