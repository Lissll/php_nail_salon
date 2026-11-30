(() => {
    function initBooking() {
        const root = document.querySelector('.booking-page');
        if (!root || root.dataset.bookingReady === '1') return;
        root.dataset.bookingReady = '1';

        const serviceSelect = document.getElementById('service_id');
        const masterSelect = document.getElementById('master_id');
        const dateInput = document.getElementById('appointment_date');
        const timeInput = document.getElementById('appointment_time');
        const slotGrid = document.getElementById('slot-grid');
        const loading = document.getElementById('slots-loading');
        const serviceInfo = document.getElementById('service-info');
        const masterPreview = document.getElementById('master-preview');
        const submitButton = document.getElementById('submit-btn');
        const dailyInput = document.getElementById('daily_promotion_id');
        const summary = {
            service: document.getElementById('summary-service'),
            master: document.getElementById('summary-master'),
            date: document.getElementById('summary-date'),
            time: document.getElementById('summary-time')
        };
        if (!serviceSelect || !masterSelect || !dateInput || !slotGrid) return;

        let daily = null;
        try { daily = JSON.parse(root.dataset.daily || 'null'); } catch (_) { daily = null; }

        // Подстраховка: услуга из карточки должна быть выбрана даже при повторной загрузке формы.
        const requestedServiceId = root.dataset.selectedService || new URLSearchParams(window.location.search).get('service_id');
        if (requestedServiceId && [...serviceSelect.options].some(option => option.value === String(requestedServiceId))) {
            serviceSelect.value = String(requestedServiceId);
        }

        const chosenService = () => serviceSelect.options[serviceSelect.selectedIndex];
        const chosenMaster = () => masterSelect.options[masterSelect.selectedIndex];

        function updateSummary() {
            const service = chosenService();
            const master = chosenMaster();
            summary.service.textContent = serviceSelect.value ? service.text.split(' — ')[0] : 'Не выбрана';
            summary.master.textContent = masterSelect.value ? master.text : 'Не выбран';
            summary.date.textContent = dateInput.value
                ? new Date(dateInput.value + 'T00:00:00').toLocaleDateString('ru-RU') : 'Не выбрана';
            summary.time.textContent = timeInput.value || 'Не выбрано';
            submitButton.disabled = !(serviceSelect.value && masterSelect.value && dateInput.value && timeInput.value);
        }

        function clearSlots(message) {
            slotGrid.replaceChildren();
            loading.textContent = message || 'Выберите услугу, мастера и дату.';
            loading.classList.remove('d-none');
            timeInput.value = '';
            updateSummary();
        }

        function updateServiceInfo() {
            const option = chosenService();
            if (!serviceSelect.value || !option) {
                serviceInfo.textContent = 'После выбора услуги здесь появятся её длительность и стоимость.';
                dailyInput.value = '';
                return;
            }
            const price = Number(option.dataset.price || 0);
            let html = `<strong>${option.text.split(' — ')[0]}</strong><br>Длительность: ${option.dataset.duration} минут<br>Стоимость: ${price.toLocaleString('ru-RU')} ₽`;
            if (daily && Number(serviceSelect.value) === Number(daily.service_id)) {
                html += `<br><span class="text-success">Скидка услуги дня: ${daily.discount_percent}%</span>`;
                dailyInput.value = daily.id;
            } else {
                dailyInput.value = '';
            }
            serviceInfo.innerHTML = html;
        }

        function showMaster() {
            const option = chosenMaster();
            if (!masterSelect.value || !option) {
                masterPreview.classList.add('d-none');
                masterPreview.replaceChildren();
                return;
            }
            const name = option.text.trim();
            const specialization = option.dataset.specialization || 'Мастер ногтевого сервиса';
            const experience = option.dataset.experience;
            const avatar = document.createElement('div');
            avatar.className = 'master-avatar';
            avatar.textContent = name.charAt(0).toUpperCase();
            const details = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = name;
            const description = document.createElement('div');
            description.className = 'small text-muted';
            description.textContent = specialization + (experience ? ` · Опыт ${experience} лет` : '');
            const link = document.createElement('a');
            link.href = option.dataset.profileUrl || root.dataset.masterUrl.replace('__ID__', masterSelect.value);
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'Открыть профиль мастера';
            details.append(title, description, link);
            masterPreview.replaceChildren(avatar, details);
            masterPreview.classList.remove('d-none');
        }

        async function loadSlots() {
            if (!serviceSelect.value || !masterSelect.value || !dateInput.value) {
                clearSlots();
                return;
            }
            clearSlots('Загружаем расписание…');
            try {
                const response = await fetch(root.dataset.slotsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        master_id: masterSelect.value,
                        date: dateInput.value,
                        service_id: serviceSelect.value
                    })
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const data = await response.json();
                const busy = new Set(data.busy || []);
                const available = new Set(data.available || []);
                const slots = [...busy, ...available].sort();
                slotGrid.replaceChildren();
                loading.classList.toggle('d-none', slots.length > 0);
                if (!slots.length) loading.textContent = 'На эту дату нет доступных интервалов.';

                slots.forEach(slot => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = slot;
                    button.className = 'slot-button' + (busy.has(slot) ? ' busy' : '');
                    button.disabled = busy.has(slot);
                    if (!button.disabled) {
                        button.addEventListener('click', () => {
                            slotGrid.querySelectorAll('.selected').forEach(item => item.classList.remove('selected'));
                            button.classList.add('selected');
                            timeInput.value = slot;
                            updateSummary();
                        });
                    }
                    slotGrid.appendChild(button);
                });
            } catch (error) {
                clearSlots('Не удалось загрузить расписание. Обновите страницу или попробуйте другую дату.');
                console.error('Ошибка загрузки расписания:', error);
            }
            updateSummary();
        }

        serviceSelect.addEventListener('change', () => {
            masterSelect.value = '';
            masterSelect.disabled = !serviceSelect.value;
            dateInput.disabled = !serviceSelect.value;
            timeInput.value = '';
            masterPreview.classList.add('d-none');
            updateServiceInfo();
            clearSlots();
            updateSummary();
        });
        masterSelect.addEventListener('change', () => {
            showMaster();
            timeInput.value = '';
            loadSlots();
            updateSummary();
        });
        dateInput.addEventListener('change', () => {
            timeInput.value = '';
            loadSlots();
            updateSummary();
        });

        if (serviceSelect.value) {
            masterSelect.disabled = false;
            dateInput.disabled = false;
            updateServiceInfo();
            if (masterSelect.value) showMaster();
            loadSlots();
        } else {
            clearSlots();
        }
        updateSummary();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBooking);
    } else {
        initBooking();
    }
})();
