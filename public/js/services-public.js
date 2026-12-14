document.addEventListener('DOMContentLoaded', function () {
    const modalElement = document.getElementById('deleteServiceConfirmModal');
    if (!modalElement) return;

    const deleteModal = new bootstrap.Modal(modalElement);
    const serviceNameElement = document.getElementById('delete-service-public-name');
    const confirmBtn = document.getElementById('confirm-delete-service-public-btn');
    let targetFormId = null;

    document.querySelectorAll('.open-delete-service-modal').forEach(button => {
        button.addEventListener('click', function () {
            targetFormId = this.dataset.formId;
            serviceNameElement.textContent = this.dataset.serviceName || 'без названия';
            deleteModal.show();
        });
    });

    confirmBtn.addEventListener('click', function () {
        if (!targetFormId) return;
        const form = document.getElementById(targetFormId);
        if (form) form.submit();
    });
});