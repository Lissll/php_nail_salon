document.addEventListener('DOMContentLoaded', function() {
    const createModal = new bootstrap.Modal(document.getElementById('createServiceModal'));
    document.getElementById('open-create-service-modal').addEventListener('click', function() {
        createModal.show();
    });
    if (document.getElementById('createServiceModal').dataset.openOnLoad === '1') createModal.show();
const editButtons = document.querySelectorAll('.edit-service');
    const editModal = new bootstrap.Modal(document.getElementById('editServiceModal'));
    const editForm = document.getElementById('edit-service-form');

    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const description = this.dataset.description;
            const duration = this.dataset.duration;
            const price = this.dataset.price;

            editForm.action = `/services/${id}`;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description || '';
            document.getElementById('edit_duration').value = duration;
            document.getElementById('edit_price').value = price;

            editModal.show();
        });
    });

    const deleteButtons = document.querySelectorAll('.delete-service');
    const deleteForm = document.getElementById('delete-service-form');
    const deleteServiceModal = new bootstrap.Modal(document.getElementById('deleteServiceModal'));
    const deleteServiceNameElement = document.getElementById('delete-service-name');
    const confirmDeleteServiceBtn = document.getElementById('confirm-delete-service-btn');
    let deleteServiceAction = null;

    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;

            deleteServiceAction = `/services/${id}`;
            deleteServiceNameElement.textContent = name || 'без названия';
            deleteServiceModal.show();
        });
    });

    confirmDeleteServiceBtn.addEventListener('click', function () {
        if (!deleteServiceAction) return;
        deleteForm.action = deleteServiceAction;
        deleteForm.submit();
    });
});