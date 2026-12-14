document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('combo-form');
    if (!form) return;
    const slotsUrl = form.dataset.slotsUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const submitBtn = document.getElementById('submit-btn');

    const services = {
        1: { id: Number(form.dataset.service1Id), master: 'master_id_1', date: 'appointment_date_1', time: 'appointment_time_1' },
        2: { id: Number(form.dataset.service2Id), master: 'master_id_2', date: 'appointment_date_2', time: 'appointment_time_2' },
    };

    const durations = { 1: Number(form.dataset.duration1), 2: Number(form.dataset.duration2) };

    function timeToMinutes(time) {
        const [hours, minutes] = time.split(':').map(Number);
        return hours * 60 + minutes;
    }

    function slotsOverlap(time1, duration1, time2, duration2) {
        const start1 = timeToMinutes(time1);
        const end1 = start1 + duration1;
        const start2 = timeToMinutes(time2);
        const end2 = start2 + duration2;

        return start1 < end2 && end1 > start2;
    }

    function getOtherSelection(currentKey) {
        const otherKey = currentKey === '1' ? '2' : '1';
        const otherCfg = services[otherKey];

        return {
            masterId: document.getElementById(otherCfg.master).value,
            date: document.getElementById(otherCfg.date).value,
            time: document.getElementById(otherCfg.time).value,
            duration: durations[otherKey],
        };
    }

    function filterConflictingSlots(slots, serviceKey) {
        const cfg = services[serviceKey];
        const other = getOtherSelection(serviceKey);
        const myMaster = document.getElementById(cfg.master).value;
        const myDate = document.getElementById(cfg.date).value;

        if (!other.masterId || !other.date || !other.time) {
            return slots;
        }

        if (myMaster !== other.masterId || myDate !== other.date) {
            return slots;
        }

        return slots.filter(slot => !slotsOverlap(slot, durations[serviceKey], other.time, other.duration));
    }

    function checkFormComplete() {
        const allFilled = Object.values(services).every(cfg => {
            const master = document.getElementById(cfg.master).value;
            const date = document.getElementById(cfg.date).value;
            const time = document.getElementById(cfg.time).value;
            return master && date && time;
        });
        const clientInput = document.getElementById('client_id');
        submitBtn.disabled = !(allFilled && (form.dataset.adminManager !== '1' || (clientInput && clientInput.value)));
    }

    async function loadSlots(serviceKey, preserveSelection = false) {
        const cfg = services[serviceKey];
        const masterId = document.getElementById(cfg.master).value;
        const date = document.getElementById(cfg.date).value;
        const timeSelect = document.getElementById(cfg.time);
        const previousValue = preserveSelection ? timeSelect.value : '';

        if (!masterId || !date) {
            timeSelect.innerHTML = '<option value="">-- Сначала выберите мастера и дату --</option>';
            timeSelect.disabled = true;
            checkFormComplete();
            return;
        }

        try {
            const response = await fetch(slotsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    master_id: masterId,
                    date: date,
                    service_id: cfg.id,
                }),
            });

            let slots = await response.json();
            slots = filterConflictingSlots(slots, serviceKey);

            timeSelect.innerHTML = '<option value="">-- Выберите время --</option>';

            if (slots.length > 0) {
                slots.forEach(slot => {
                    timeSelect.innerHTML += `<option value="${slot}">${slot}</option>`;
                });
                timeSelect.disabled = false;

                if (previousValue && slots.includes(previousValue)) {
                    timeSelect.value = previousValue;
                } else if (previousValue) {
                    timeSelect.value = '';
                }
            } else {
                timeSelect.innerHTML = '<option value="">-- Нет свободного времени --</option>';
                timeSelect.disabled = true;
            }
        } catch (error) {
            timeSelect.innerHTML = '<option value="">-- Ошибка загрузки --</option>';
            timeSelect.disabled = true;
        }

        checkFormComplete();
    }

    function reloadBothSlots(changedKey, preserveSelection = false) {
        loadSlots(changedKey, preserveSelection);
        const otherKey = changedKey === '1' ? '2' : '1';
        loadSlots(otherKey, true);
    }

    Object.keys(services).forEach(key => {
        const cfg = services[key];
        document.getElementById(cfg.master).addEventListener('change', () => reloadBothSlots(key));
        document.getElementById(cfg.date).addEventListener('change', () => reloadBothSlots(key));
        document.getElementById(cfg.time).addEventListener('change', () => {
            const otherKey = key === '1' ? '2' : '1';
            loadSlots(otherKey, true);
            checkFormComplete();
        });
    });

    const clientInput = document.getElementById('client_id');
    if (clientInput) clientInput.addEventListener('change', checkFormComplete);

    Object.keys(services).forEach(key => {
        const cfg = services[key];
        if (document.getElementById(cfg.master).value && document.getElementById(cfg.date).value) {
            loadSlots(key);
        }
    });
});