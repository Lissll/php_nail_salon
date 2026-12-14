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

        if (!serviceSelect || !masterSelect || !dateInput || !slotGrid || !timeInput) return;

        let daily = null;
        try {
            daily = JSON.parse(root.dataset.daily || 'null');
        } catch (_) {
            daily = null;
        }

        // Подстраховка: услуга из карточки / query должна быть выбрана.
        const requestedServiceId = root.dataset.selectedService || new URLSearchParams(window.location.search).get('service_id');
        if (requestedServiceId && [...serviceSelect.options].some(option => option.value === String(requestedServiceId))) {
            serviceSelect.value = String(requestedServiceId);
        }

        const chosenService = () => serviceSelect.options[serviceSelect.selectedIndex];
        const chosenMaster = () => masterSelect.options[masterSelect.selectedIndex];

        function updateSummary() {
            const service = chosenService();
            const master = chosenMaster();
            summary.service.textContent = serviceSelect.value ? String(service.text).split(' — ')[0] : 'Не выбрана';
            summary.master.textContent = masterSelect.value ? String(master.text).trim() : 'Не выбран';
            summary.date.textContent = dateInput.value
                ? new Date(dateInput.value + 'T00:00:00').toLocaleDateString('ru-RU')
                : 'Не выбрана';
            summary.time.textContent = timeInput.value || 'Не выбрано';
            if (submitButton) {
                submitButton.disabled = !(serviceSelect.value && masterSelect.value && dateInput.value && timeInput.value);
            }
        }

        function clearSlots(message) {
            slotGrid.replaceChildren();
            if (loading) {
                loading.textContent = message || 'Выберите услугу, мастера и дату.';
                loading.classList.remove('d-none');
            }
            timeInput.value = '';
            updateSummary();
        }

        function updateServiceInfo() {
            if (!serviceInfo) return;
            const option = chosenService();
            if (!serviceSelect.value || !option) {
                serviceInfo.textContent = 'После выбора услуги здесь появятся её длительность и стоимость.';
                if (dailyInput) dailyInput.value = '';
                return;
            }
            const price = Number(option.dataset.price || 0);
            let html = `<strong>${String(option.text).split(' — ')[0]}</strong><br>Длительность: ${option.dataset.duration} минут<br>Стоимость: ${price.toLocaleString('ru-RU')} ₽`;
            if (daily && Number(serviceSelect.value) === Number(daily.service_id)) {
                html += `<br><span class="text-success">Скидка услуги дня: ${daily.discount_percent}%</span>`;
                if (dailyInput) dailyInput.value = daily.id;
            } else if (dailyInput) {
                dailyInput.value = '';
            }
            serviceInfo.innerHTML = html;
        }

        function showMaster() {
            if (!masterPreview) return;
            const option = chosenMaster();
            if (!masterSelect.value || !option || !option.value) {
                masterPreview.classList.add('d-none');
                masterPreview.replaceChildren();
                return;
            }

            const name = String(option.text).trim();
            const specialization = option.dataset.specialization || 'Мастер ногтевого сервиса';
            const experience = option.dataset.experience;
            const profileUrl = option.dataset.profileUrl
                || (root.dataset.masterUrl ? root.dataset.masterUrl.replace('__ID__', masterSelect.value) : '#');

            const avatarUrl = option.dataset.avatar;
            let avatar;

            if (avatarUrl) {
                avatar = document.createElement('img');
                avatar.className = 'master-avatar master-preview-avatar';
                avatar.src = avatarUrl;
                avatar.alt = `Аватар мастера ${name}`;
                avatar.loading = 'lazy';
                avatar.onerror = () => {
                    const fallback = document.createElement('span');
                    fallback.className = 'master-avatar master-avatar-placeholder';
                    fallback.textContent = name ? name.charAt(0).toUpperCase() : 'М';
                    avatar.replaceWith(fallback);
                };
            } else {
                avatar = document.createElement('span');
                avatar.className = 'master-avatar master-avatar-placeholder';
                avatar.textContent = name ? name.charAt(0).toUpperCase() : 'М';
            }

            const details = document.createElement('div');
            details.className = 'master-preview-details';

            const title = document.createElement('strong');
            title.textContent = name;

            const description = document.createElement('div');
            description.className = 'small text-muted';
            description.textContent = specialization + (experience ? ` · Опыт ${experience} лет` : '');

            const link = document.createElement('a');
            link.href = profileUrl;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = 'Открыть профиль мастера';

            details.append(title, description, link);
            masterPreview.replaceChildren(avatar, details);
            masterPreview.classList.remove('d-none');
        }

        async function loadSlots() {
            if (!serviceSelect.value || !masterSelect.value || !dateInput.value) {
                clearSlots(serviceSelect.value
                    ? 'Выберите мастера и дату.'
                    : 'Выберите услугу, мастера и дату.');
                return;
            }

            clearSlots('Загружаем расписание…');

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const response = await fetch(root.dataset.slotsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        master_id: masterSelect.value,
                        date: dateInput.value,
                        service_id: serviceSelect.value
                    })
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const data = await response.json();
                const busy = new Set(data.busy || []);
                const available = new Set(data.available || []);
                const slots = [...new Set([...busy, ...available])].sort();

                slotGrid.replaceChildren();
                if (loading) {
                    loading.classList.toggle('d-none', slots.length > 0);
                    if (!slots.length) {
                        loading.textContent = 'На эту дату нет доступных интервалов.';
                    }
                }

                slots.forEach(slot => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = slot;
                    const isBusy = busy.has(slot);
                    button.className = 'slot-button' + (isBusy ? ' busy' : '');
                    button.disabled = isBusy;
                    if (!isBusy) {
                        button.addEventListener('click', () => {
                            slotGrid.querySelectorAll('.slot-button.selected').forEach(item => item.classList.remove('selected'));
                            button.classList.add('selected');
                            timeInput.value = slot;
                            updateSummary();
                        });
                    }
                    slotGrid.appendChild(button);
                });

                // Восстановить ранее выбранное время (old input / повторный load)
                if (timeInput.value) {
                    const selected = [...slotGrid.querySelectorAll('.slot-button:not(.busy)')]
                        .find(btn => btn.textContent === timeInput.value);
                    if (selected) {
                        selected.classList.add('selected');
                    } else {
                        timeInput.value = '';
                    }
                }
            } catch (error) {
                clearSlots('Не удалось загрузить расписание. Обновите страницу или попробуйте другую дату.');
                console.error('Ошибка загрузки расписания:', error);
            }

            updateSummary();
        }

        function onServiceChange() {
            masterSelect.value = '';
            masterSelect.disabled = !serviceSelect.value;
            dateInput.disabled = !serviceSelect.value;
            timeInput.value = '';
            if (masterPreview) {
                masterPreview.classList.add('d-none');
                masterPreview.replaceChildren();
            }
            updateServiceInfo();
            clearSlots(serviceSelect.value ? 'Выберите мастера и дату.' : 'Выберите услугу, мастера и дату.');
            updateSummary();
        }

        serviceSelect.addEventListener('change', onServiceChange);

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

        // Инициализация при загрузке (в т.ч. после валидации / preselected service)
        if (serviceSelect.value) {
            masterSelect.disabled = false;
            dateInput.disabled = false;
            updateServiceInfo();
            if (masterSelect.value) {
                showMaster();
            }
            loadSlots();
        } else {
            masterSelect.disabled = true;
            dateInput.disabled = true;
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