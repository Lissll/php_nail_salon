document.addEventListener('DOMContentLoaded', function () {
    const modalElement = document.getElementById('deleteUserModal');
    if (!modalElement) return;

    const deleteUserModal = new bootstrap.Modal(modalElement);
    const deleteUserName = document.getElementById('delete-user-name');
    const confirmDeleteBtn = document.getElementById('confirm-delete-user-btn');
    let targetFormId = null;

    document.querySelectorAll('.open-delete-user-modal').forEach(button => {
        button.addEventListener('click', function () {
            targetFormId = this.dataset.formId;
            deleteUserName.textContent = this.dataset.userName || 'этого пользователя';
            deleteUserModal.show();
        });
    });

    confirmDeleteBtn.addEventListener('click', function () {
        if (!targetFormId) return;
        const targetForm = document.getElementById(targetFormId);
        if (targetForm) targetForm.submit();
    });
});