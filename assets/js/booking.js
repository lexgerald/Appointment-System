(function() {
            "use strict";

            // DOM refs
            const dateInput = document.getElementById('date');
            const timeSelect = document.getElementById('time');
            const form = document.getElementById('booking-form');
            const alertBox = document.getElementById('form-alert');

            // ---------- helper: generate time slots (9:00 – 17:00) ----------
            function generateTimeSlots() {
                const slots = [];
                for (let h = 9; h <= 17; h++) {
                    const ampm = h >= 12 ? 'PM' : 'AM';
                    const hour12 = h > 12 ? h - 12 : h;
                    const label = `${hour12}:00 ${ampm}`;
                    const value = `${String(h).padStart(2, '0')}:00`;
                    slots.push({ value, label });
                    // add half-hour slots (except at 17:30 if needed, but we stop at 17:00)
                    if (h < 17) {
                        const halfLabel = `${hour12}:30 ${ampm}`;
                        const halfValue = `${String(h).padStart(2, '0')}:30`;
                        slots.push({ value: halfValue, label: halfLabel });
                    }
                }
                return slots;
            }

            const timeSlots = generateTimeSlots();

            // ---------- populate time dropdown ----------
            function populateTimeDropdown(selectedValue) {
                // clear all except first placeholder
                while (timeSelect.options.length > 1) {
                    timeSelect.remove(1);
                }
                // add new options
                timeSlots.forEach(slot => {
                    const opt = document.createElement('option');
                    opt.value = slot.value;
                    opt.textContent = slot.label;
                    timeSelect.appendChild(opt);
                });
                // set selected if a value is provided
                if (selectedValue) {
                    timeSelect.value = selectedValue;
                }
                // enable
                timeSelect.disabled = false;
            }

            // ---------- reset time when date changes ----------
            function handleDateChange() {
                const dateVal = dateInput.value;
                if (!dateVal) {
                    timeSelect.disabled = true;
                    // keep only placeholder
                    while (timeSelect.options.length > 1) {
                        timeSelect.remove(1);
                    }
                    timeSelect.value = '';
                    return;
                }
                // Check if date is in the past (basic)
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const selectedDate = new Date(dateVal + 'T00:00:00');
                if (selectedDate < today) {
                    // show alert but still populate times (user can decide)
                    showAlert('Please choose a future date.');
                } else {
                    hideAlert();
                }

                // always populate times (enable)
                populateTimeDropdown('');
            }

            // ---------- alert helpers ----------
            function showAlert(msg) {
                alertBox.textContent = msg;
                alertBox.hidden = false;
            }

            function hideAlert() {
                alertBox.hidden = true;
                alertBox.textContent = '';
            }

            // ---------- validate form ----------
            function validateForm() {
                const dateVal = dateInput.value.trim();
                const timeVal = timeSelect.value;
                const nameVal = document.getElementById('name').value.trim();
                const phoneVal = document.getElementById('phone').value.trim();
                const emailVal = document.getElementById('email').value.trim();

                // 1. date
                if (!dateVal) {
                    showAlert('Please select a date.');
                    dateInput.focus();
                    return false;
                }
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const selectedDate = new Date(dateVal + 'T00:00:00');
                if (selectedDate < today) {
                    showAlert('Appointment date must be today or later.');
                    dateInput.focus();
                    return false;
                }

                // 2. time
                if (!timeVal) {
                    showAlert('Please select a time slot.');
                    timeSelect.focus();
                    return false;
                }

                // 3. name
                if (nameVal.length < 2) {
                    showAlert('Full name is required (at least 2 characters).');
                    document.getElementById('name').focus();
                    return false;
                }

                // 4. phone (basic: at least 7 digits or something)
                const phoneDigits = phoneVal.replace(/\D/g, '');
                if (phoneDigits.length < 7) {
                    showAlert('Please enter a valid phone number (at least 7 digits).');
                    document.getElementById('phone').focus();
                    return false;
                }

                // 5. email (optional but if filled, validate)
                if (emailVal && !emailVal.includes('@')) {
                    showAlert('Please enter a valid email address or leave it empty.');
                    document.getElementById('email').focus();
                    return false;
                }

                hideAlert();
                return true;
            }

            // ---------- handle submit ----------
            function handleSubmit(e) {
                e.preventDefault();

                if (!validateForm()) {
                    return;
                }

                // gather data
                const formData = {
                    date: dateInput.value,
                    time: timeSelect.value,
                    name: document.getElementById('name').value.trim(),
                    phone: document.getElementById('phone').value.trim(),
                    email: document.getElementById('email').value.trim(),
                    notes: document.getElementById('notes').value.trim()
                };

                // --- professional demo: show success ---
                // normally you'd send to server, but we show a success state.
                const successMsg = `✅ Appointment booked for ${formData.date} at ${formData.time}.\nWe'll contact ${formData.name} at ${formData.phone}.`;
                showAlert(successMsg);
                // make alert green-ish
                alertBox.style.background = '#e3f3e6';
                alertBox.style.borderColor = '#b7d9c2';
                alertBox.style.color = '#1b4c3b';
                // remove the warning icon
                alertBox.style.setProperty('--alert-icon', 'none');
                // (we override via ::before but we keep it clean)
                // disable submit for a moment
                const btn = document.getElementById('submit-btn');
                btn.textContent = '✓ Done!';
                btn.disabled = true;
                btn.style.opacity = '0.7';
                // after 5s reset (optional)
                setTimeout(() => {
                    btn.textContent = '✓ Book Appointment';
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    // reset alert style after a while? we keep it but user can clear.
                }, 5000);

                // log to console (professional)
                console.log('📋 Appointment Data:', formData);
            }

            // ---------- attach events ----------
            dateInput.addEventListener('change', handleDateChange);
            // also call on page load if date is pre-filled (none)
            window.addEventListener('DOMContentLoaded', function() {
                // set default date to tomorrow? (optional)
                const today = new Date();
                const tomorrow = new Date(today);
                tomorrow.setDate(today.getDate() + 1);
                const year = tomorrow.getFullYear();
                const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
                const day = String(tomorrow.getDate()).padStart(2, '0');
                const defaultDate = `${year}-${month}-${day}`;
                dateInput.value = defaultDate;
                // trigger population
                handleDateChange();
                hideAlert();
            });

            form.addEventListener('submit', handleSubmit);

            // also hide alert when user starts typing
            document.querySelectorAll('input, select, textarea').forEach(el => {
                el.addEventListener('focus', function() {
                    if (!alertBox.hidden) {
                        // only hide if it's not the success message
                        if (!alertBox.textContent.includes('✅')) {
                            hideAlert();
                        }
                    }
                });
            });

            // extra: if time changes and alert is warning, hide
            timeSelect.addEventListener('change', function() {
                if (!alertBox.hidden && !alertBox.textContent.includes('✅')) {
                    hideAlert();
                }
            });

        })();