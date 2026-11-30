document.addEventListener('DOMContentLoaded', function() {
    const root = document.querySelector('.promotion-page');
    if (!root) return;
    const allServices = JSON.parse(root.dataset.services || '[]');

    const tabButtons = document.querySelectorAll('#promoTabs button[data-bs-toggle="tab"]');
    tabButtons.forEach(button => {
        button.addEventListener('shown.bs.tab', function() {
            history.replaceState(null, '', '#' + this.id);
        });
    });
    if (location.hash) {
        const targetButton = document.querySelector('#promoTabs button' + location.hash);
        if (targetButton) {
            bootstrap.Tab.getOrCreateInstance(targetButton).show();
        }
    }

    function initComboServiceExclusion(select1Id, select2Id) {
        const select1 = document.getElementById(select1Id);
        const select2 = document.getElementById(select2Id);

        if (!select1 || !select2) {
            return;
        }

        function rebuildSelect(targetSelect, excludeId, selectedId) {
            targetSelect.innerHTML = '<option value="">-- Выберите услугу --</option>';

            allServices.forEach(service => {
                if (String(service.id) === String(excludeId)) {
                    return;
                }

                const option = document.createElement('option');
                option.value = service.id;
                option.textContent = service.name;

                if (String(service.id) === String(selectedId)) {
                    option.selected = true;
                }

                targetSelect.appendChild(option);
            });

            if (selectedId && String(selectedId) === String(excludeId)) {
                targetSelect.value = '';
            }
        }

        function syncFromFirst() {
            rebuildSelect(select2, select1.value, select2.value);
        }

        function syncFromSecond() {
            rebuildSelect(select1, select2.value, select1.value);
        }

        select1.addEventListener('change', syncFromFirst);
        select2.addEventListener('change', syncFromSecond);

        syncFromFirst();
        syncFromSecond();
    }

    initComboServiceExclusion('combo_service_1', 'combo_service_2');
    initComboServiceExclusion('edit_combo_service_1', 'edit_combo_service_2');

    const editModal = new bootstrap.Modal(document.getElementById('editComboModal'));
    const editForm = document.getElementById('edit-combo-form');
    const editSelect1 = document.getElementById('edit_combo_service_1');
    const editSelect2 = document.getElementById('edit_combo_service_2');

    document.querySelectorAll('.edit-combo').forEach(button => {
        button.addEventListener('click', function() {
            editForm.action = `/promotions/combos/${this.dataset.id}`;
            document.getElementById('edit_combo_name').value = this.dataset.name;
            editSelect1.value = this.dataset.serviceId1;
            editSelect2.value = this.dataset.serviceId2;
            document.getElementById('edit_combo_discount').value = this.dataset.discount;

            editSelect1.dispatchEvent(new Event('change'));
            editSelect2.dispatchEvent(new Event('change'));

            editModal.show();
        });
    });

    const deleteForm = document.getElementById('delete-combo-form');
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteComboModal'));
    let deleteAction = null;

    document.querySelectorAll('.delete-combo').forEach(button => {
        button.addEventListener('click', function() {
            deleteAction = `/promotions/combos/${this.dataset.id}`;
            document.getElementById('delete-combo-name').textContent = this.dataset.name;
            deleteModal.show();
        });
    });

    document.getElementById('confirm-delete-combo-btn').addEventListener('click', function() {
        if (!deleteAction) return;
        deleteForm.action = deleteAction;
        deleteForm.submit();
    });
});