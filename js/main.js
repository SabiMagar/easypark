// EasyPark - Main JS

document.addEventListener('DOMContentLoaded', () => {
    const yearEl = document.getElementById('year');
    if (yearEl) {
        yearEl.textContent = new Date().getFullYear().toString();
    }

    // Simple front-end validation hook
    const forms = document.querySelectorAll('form[novalidate]');
    forms.forEach(form => {
        form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                alert('Please fill in all required fields correctly.');
            }
        });
    });

    // Booking modal behavior
    const modal = document.getElementById('booking-modal');
    if (modal) {
        const backdrop = modal.querySelector('.modal-backdrop');
        const closeBtn = modal.querySelector('.modal-close');
        const spaceIdInput = document.getElementById('modal-space-id');
        const spaceNameHeading = document.getElementById('modal-space-name');
        const vehicleTypeSelect = document.getElementById('modal-vehicle-type');

        const openButtons = document.querySelectorAll('.open-booking-modal');

        const closeModal = () => {
            modal.classList.add('hidden');
        };

        openButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-space-id');
                const name = btn.getAttribute('data-space-name');
                const vt = btn.getAttribute('data-space-vehicle');

                if (spaceIdInput && id) {
                    spaceIdInput.value = id;
                }
                if (spaceNameHeading && name) {
                    spaceNameHeading.textContent = `Book: ${name}`;
                }
                if (vehicleTypeSelect && vt) {
                    // If parking only allows Bike or Car, preselect that
                    if (vt === 'Car' || vt === 'Bike') {
                        vehicleTypeSelect.value = vt;
                    } else {
                        vehicleTypeSelect.value = 'Car';
                    }
                }

                modal.classList.remove('hidden');
            });
        });

        if (backdrop) {
            backdrop.addEventListener('click', closeModal);
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }
    }

    // Simple search from home quick search -> redirect with params to dashboard (user must be logged in)
    const quickSearchForm = document.getElementById('quick-search-form');
    if (quickSearchForm) {
        quickSearchForm.addEventListener('submit', e => {
            e.preventDefault();
            const location = quickSearchForm.querySelector('[name="location"]').value.trim();
            const vehicle = quickSearchForm.querySelector('[name="vehicle_type"]').value;
            const params = new URLSearchParams();
            if (location) params.set('location', location);
            if (vehicle) params.set('vehicle_type', vehicle);
            window.location.href = 'dashboard.php?' + params.toString();
        });
    }
});

