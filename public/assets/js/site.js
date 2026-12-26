/* Kings Enterprises — site interactions */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    /* ---------------- Header ---------------- */
    const header = document.querySelector('.site-header');

    if (header) {
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 40);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* ---------------- Mobile menu ---------------- */
    const menu = document.getElementById('mobileMenu');
    const menuToggle = document.querySelector('[data-menu-open]');
    const menuClose = document.querySelector('[data-menu-close]');

    function setMenu(open) {
        if (!menu) return;
        menu.classList.toggle('is-open', open);
        menu.setAttribute('aria-hidden', String(!open));
        document.body.classList.toggle('no-scroll', open);
        if (open) {
            const first = menu.querySelector('.mobile-menu__close');
            if (first) first.focus();
        } else if (menuToggle) {
            menuToggle.focus();
        }
    }

    menuToggle?.addEventListener('click', () => setMenu(true));
    menuClose?.addEventListener('click', () => setMenu(false));
    menu?.querySelectorAll('[data-menu-dismiss]').forEach((el) => {
        el.addEventListener('click', () => setMenu(false));
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu?.classList.contains('is-open')) setMenu(false);
    });

    /* ---------------- Reveal on scroll ---------------- */
    const revealItems = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window && revealItems.length) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.02, rootMargin: '0px 0px -20px 0px' });

        revealItems.forEach((item) => observer.observe(item));

        // Safety net: never leave content hidden if the observer misses it.
        window.setTimeout(() => {
            revealItems.forEach((item) => {
                const rect = item.getBoundingClientRect();
                if (rect.top < window.innerHeight * 1.15) item.classList.add('is-visible');
            });
        }, 900);
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    /* ---------------- Lightbox ---------------- */
    const lightbox = document.getElementById('lightbox');

    if (lightbox) {
        const image = lightbox.querySelector('[data-lightbox-image]');
        const title = lightbox.querySelector('[data-lightbox-title]');
        const caption = lightbox.querySelector('[data-lightbox-caption]');
        let lastFocus = null;

        const close = () => {
            lightbox.classList.remove('is-open');
            lightbox.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('no-scroll');
            if (lastFocus) lastFocus.focus();
        };

        document.querySelectorAll('[data-lightbox]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                lastFocus = trigger;
                image.src = trigger.getAttribute('data-full');
                image.alt = trigger.getAttribute('data-title') || 'Kings Enterprises work';
                title.textContent = trigger.getAttribute('data-title') || '';
                caption.textContent = trigger.getAttribute('data-caption') || '';
                lightbox.classList.add('is-open');
                lightbox.setAttribute('aria-hidden', 'false');
                document.body.classList.add('no-scroll');
                lightbox.querySelector('.lightbox__close')?.focus();
            });
        });

        lightbox.querySelectorAll('[data-lightbox-close]').forEach((el) => {
            el.addEventListener('click', close);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && lightbox.classList.contains('is-open')) close();
        });
    }

    /* ---------------- File inputs ---------------- */
    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const target = document.getElementById(input.getAttribute('data-file-input'));

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];

            if (!target) return;

            if (!file) {
                target.innerHTML = '';
                target.hidden = true;
                return;
            }

            if (!file.type.startsWith('image/')) {
                target.hidden = false;
                target.textContent = file.name;
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                target.hidden = false;
                target.innerHTML = '';
                const img = document.createElement('img');
                img.src = event.target.result;
                img.alt = 'Selected reference image';
                img.style.maxWidth = '180px';
                img.style.border = '1px solid rgba(16,28,50,.15)';
                const label = document.createElement('span');
                label.className = 'small';
                label.style.display = 'block';
                label.style.marginTop = '6px';
                label.textContent = file.name;
                target.append(img, label);
            };
            reader.readAsDataURL(file);
        });
    });

    /* ---------------- Form loading state ---------------- */
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            if (button && !button.disabled) {
                button.classList.add('is-loading');
                button.disabled = true;
            }
        });
    });

    /* ---------------- Booking wizard ---------------- */
    const calendarEl = document.getElementById('bookingCalendar');
    const bookingForm = document.getElementById('bookingForm');

    if (calendarEl && bookingForm) {
        initBooking(JSON.parse(calendarEl.textContent || '[]'));
    }

    function initBooking(calendar) {
        const steps = Array.from(bookingForm.querySelectorAll('.booking-step'));
        const progress = Array.from(document.querySelectorAll('.wizard-step'));
        const dateInput = bookingForm.querySelector('[name="appointment_date"]');
        const dateStrip = document.getElementById('dateStrip');
        const slotGrid = document.getElementById('slotGrid');
        const reviewList = document.getElementById('reviewList');
        const stepCount = steps.length;
        let current = 0;

        const byDate = new Map(calendar.map((day) => [day.date, day]));

        function showStep(index) {
            current = Math.max(0, Math.min(index, stepCount - 1));
            steps.forEach((step, i) => step.classList.toggle('is-active', i === current));
            progress.forEach((item, i) => {
                item.classList.toggle('is-active', i === current);
                item.classList.toggle('is-done', i < current);
            });
            const shell = document.querySelector('.booking-shell');
            if (shell && index > 0) {
                const top = shell.getBoundingClientRect().top + window.scrollY - 160;
                if (window.scrollY > top) window.scrollTo({ top, behavior: 'smooth' });
            }
            if (current === stepCount - 1) updateReview();
        }

        function renderDateStrip() {
            if (!dateStrip) return;
            dateStrip.innerHTML = '';

            if (!calendar.length) {
                const empty = document.createElement('div');
                empty.className = 'slot-empty';
                empty.textContent = 'No appointment dates are open at the moment. Please call us to arrange a time.';
                dateStrip.appendChild(empty);
                return;
            }

            calendar.forEach((day) => {
                const date = new Date(day.date + 'T00:00:00');
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'date-chip';
                button.dataset.date = day.date;
                button.innerHTML = '<span>' + date.toLocaleDateString('en-IN', { weekday: 'short' }) + '</span>'
                    + '<strong>' + date.getDate() + '</strong>'
                    + '<small>' + date.toLocaleDateString('en-IN', { month: 'short' }) + '</small>';
                button.addEventListener('click', () => selectDate(day.date));
                dateStrip.appendChild(button);
            });
        }

        function markSelectedDate(date) {
            dateStrip?.querySelectorAll('.date-chip').forEach((chip) => {
                chip.classList.toggle('is-active', chip.dataset.date === date);
            });
        }

        function selectDate(date) {
            if (dateInput) dateInput.value = date;
            markSelectedDate(date);
            renderSlots(date);
        }

        function renderSlots(date) {
            if (!slotGrid) return;
            const day = byDate.get(date);
            slotGrid.innerHTML = '';

            if (!day) {
                const empty = document.createElement('div');
                empty.className = 'slot-empty';
                empty.textContent = 'This date is not open for appointments. Choose a highlighted date above.';
                slotGrid.appendChild(empty);
                return;
            }

            const preferred = slotGrid.dataset.selected;
            let firstAvailable = null;

            day.slots.forEach((slot) => {
                const label = document.createElement('label');
                label.className = 'slot-chip';
                const input = document.createElement('input');
                input.type = 'radio';
                input.name = 'time_slot_id';
                input.value = slot.id;
                input.disabled = !slot.available;
                if (slot.available && firstAvailable === null) firstAvailable = slot.id;
                if (slot.available && preferred && String(slot.id) === String(preferred)) input.checked = true;

                const text = document.createElement('span');
                text.textContent = slot.label + (slot.available ? '' : ' · ' + (slot.reason || 'Unavailable'));

                label.append(input, text);
                slotGrid.appendChild(label);
            });

            if (!slotGrid.querySelector('input:not(:disabled)')) {
                const empty = document.createElement('div');
                empty.className = 'slot-empty';
                empty.textContent = 'No slots are free on this date. Please choose another date.';
                slotGrid.appendChild(empty);
            }

            slotGrid.dataset.selected = '';
        }

        document.querySelectorAll('[data-step-next]').forEach((button) => {
            button.addEventListener('click', () => {
                const fields = steps[current].querySelectorAll('input, select, textarea');
                for (const field of fields) {
                    if (!field.checkValidity()) {
                        field.reportValidity();
                        return;
                    }
                }
                showStep(current + 1);
            });
        });

        document.querySelectorAll('[data-step-prev]').forEach((button) => {
            button.addEventListener('click', () => showStep(current - 1));
        });

        dateInput?.addEventListener('change', () => {
            if (byDate.has(dateInput.value)) {
                markSelectedDate(dateInput.value);
                renderSlots(dateInput.value);
            } else {
                if (slotGrid) {
                    slotGrid.innerHTML = '<div class="slot-empty">This date is not open for appointments. Choose a highlighted date above.</div>';
                }
                if (dateStrip) markSelectedDate('');
            }
        });

        function readValue(name) {
            const field = bookingForm.elements[name];
            if (!field) return '';
            if (field instanceof RadioNodeList || field.length) {
                const checked = Array.from(field).find((item) => item.checked);
                return checked ? checked.value : '';
            }
            return field.value;
        }

        function serviceLabel() {
            const checked = bookingForm.querySelector('[name="service"]:checked');
            return checked ? checked.closest('.option-card').querySelector('strong').textContent.trim() : '—';
        }

        function slotLabel() {
            const checked = bookingForm.querySelector('[name="time_slot_id"]:checked');
            return checked ? checked.nextElementSibling.textContent.trim() : '—';
        }

        function typeLabel() {
            const checked = bookingForm.querySelector('[name="appointment_type"]:checked');
            return checked ? checked.closest('.option-card').querySelector('strong').textContent.trim() : '—';
        }

        function formatDate(value) {
            if (!value) return '—';
            const date = new Date(value + 'T00:00:00');
            return date.toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        }

        function updateReview() {
            if (!reviewList) return;
            const rows = [
                ['Service', serviceLabel()],
                ['Name', readValue('name') || '—'],
                ['Mobile', readValue('phone') || '—'],
                ['Email', readValue('email') || 'Not provided'],
                ['Organisation', readValue('organisation') || 'Not provided'],
                ['People to measure', readValue('people_count') || '1'],
                ['Date', formatDate(readValue('appointment_date'))],
                ['Time', slotLabel()],
                ['Appointment type', typeLabel()],
                ['Notes', readValue('notes') || 'None'],
            ];

            reviewList.innerHTML = '';
            rows.forEach(([label, value]) => {
                const row = document.createElement('dl');
                row.className = 'review-row';
                const dt = document.createElement('dt');
                dt.textContent = label;
                const dd = document.createElement('dd');
                dd.textContent = value;
                row.append(dt, dd);
                reviewList.appendChild(row);
            });
        }

        renderDateStrip();

        const existingDate = dateInput?.value;
        if (existingDate && byDate.has(existingDate)) {
            selectDate(existingDate);
        } else if (calendar.length) {
            const firstOpen = calendar.find((day) => day.slots.some((slot) => slot.available));
            if (firstOpen) selectDate(firstOpen.date);
        }

        const errorField = bookingForm.querySelector('.has-error');
        if (errorField) {
            const step = errorField.closest('.booking-step');
            const index = steps.indexOf(step);
            showStep(index >= 0 ? index : 0);
        }

        bookingForm.addEventListener('submit', (event) => {
            if (!bookingForm.checkValidity()) {
                event.preventDefault();
                bookingForm.reportValidity();
                return;
            }
            updateReview();
        });
    }

    /* ---------------- Kings Assistant ---------------- */
    const assistant = document.getElementById('kingsAssistant');

    if (assistant) {
        const toggle = assistant.querySelector('[data-assistant-toggle]');
        const panel = assistant.querySelector('[data-assistant-panel]');
        const body = assistant.querySelector('[data-assistant-body]');
        const form = assistant.querySelector('[data-assistant-form]');
        const input = assistant.querySelector('[data-assistant-input]');
        const close = assistant.querySelector('[data-assistant-close]');
        const endpoint = assistant.getAttribute('data-endpoint');
        const phone = assistant.getAttribute('data-phone');
        let sending = false;

        function openPanel() {
            panel.classList.add('is-open');
            panel.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');
            setTimeout(() => input?.focus(), 120);
        }

        function closePanel() {
            panel.classList.remove('is-open');
            panel.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        }

        toggle?.addEventListener('click', () => {
            panel.classList.contains('is-open') ? closePanel() : openPanel();
        });

        close?.addEventListener('click', closePanel);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && panel.classList.contains('is-open')) closePanel();
        });

        function scrollBottom() {
            if (body) body.scrollTop = body.scrollHeight;
        }

        function addMessage(text, who) {
            const message = document.createElement('div');
            message.className = 'assistant-msg assistant-msg--' + who;
            message.textContent = text;
            body.appendChild(message);
            scrollBottom();
            return message;
        }

        function addActions(actions) {
            if (!actions || !actions.length) return;
            const row = document.createElement('div');
            row.className = 'assistant-actions';
            actions.forEach((action) => {
                const link = document.createElement('a');
                link.className = 'assistant-action';
                link.href = action.url;
                link.textContent = action.label;
                if (action.url.startsWith('http')) {
                    link.target = '_blank';
                    link.rel = 'noopener';
                }
                row.appendChild(link);
            });
            body.appendChild(row);
            scrollBottom();
        }

        function addQuickReplies(replies) {
            document.querySelectorAll('.assistant-quick--live').forEach((el) => el.remove());
            if (!replies || !replies.length) return;
            const row = document.createElement('div');
            row.className = 'assistant-quick assistant-quick--live';
            replies.forEach((reply) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = reply.label;
                button.addEventListener('click', () => {
                    if (reply.url) {
                        window.location.href = reply.url;
                        return;
                    }
                    sendMessage(reply.message || reply.label);
                });
                row.appendChild(button);
            });
            body.appendChild(row);
            scrollBottom();
        }

        function showTyping() {
            const typing = document.createElement('div');
            typing.className = 'assistant-typing';
            typing.innerHTML = '<i></i><i></i><i></i>';
            typing.dataset.typing = 'true';
            body.appendChild(typing);
            scrollBottom();
            return typing;
        }

        async function sendMessage(text) {
            const message = (text || '').trim();
            if (!message || sending) return;

            sending = true;
            addMessage(message, 'user');
            if (input) input.value = '';
            document.querySelectorAll('.assistant-quick--live').forEach((el) => el.remove());
            const typing = showTyping();

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ message: message }),
                });

                if (!response.ok) throw new Error('Assistant request failed');

                const data = await response.json();
                typing.remove();
                addMessage(data.reply, 'bot');
                addActions(data.actions);
                addQuickReplies(data.quick_replies);
            } catch (error) {
                typing.remove();
                addMessage('I cannot connect right now. Please call us at ' + (assistant.getAttribute('data-phone-label') || 'the shop') + ' or email us, and our team will help you.', 'bot');
            } finally {
                sending = false;
            }
        }

        form?.addEventListener('submit', (event) => {
            event.preventDefault();
            sendMessage(input?.value);
        });

        document.querySelectorAll('[data-assistant-suggest]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!panel.classList.contains('is-open')) openPanel();
                sendMessage(button.getAttribute('data-assistant-suggest'));
            });
        });

        if (phone) {
            assistant.setAttribute('data-phone', phone);
        }
    }

    /* ---------------- Quote contact panel ---------------- */
    document.querySelectorAll('[data-quote-contact]').forEach((panel) => {
        const base = panel.getAttribute('data-wa-base');
        const message = panel.querySelector('[data-quote-message]');
        const whatsappLink = panel.querySelector('[data-quote-whatsapp]');

        if (!base || !message || !whatsappLink) return;

        const syncWhatsAppLink = () => {
            const text = message.value.trim();
            whatsappLink.href = base + (text ? '?text=' + encodeURIComponent(text) : '');
        };

        message.addEventListener('input', syncWhatsAppLink);
        syncWhatsAppLink();
    });

    /* ---------------- Premium 3D card tilt and hero parallax ---------------- */
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (!reduceMotion && finePointer) {
        document.querySelectorAll('[data-tilt]').forEach((card) => {
            let frame = null;
            const max = Number(card.getAttribute('data-tilt')) || 5;

            card.addEventListener('pointermove', (event) => {
                const rect = card.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const px = (event.clientX - rect.left) / rect.width - 0.5;
                const py = (event.clientY - rect.top) / rect.height - 0.5;
                if (frame) cancelAnimationFrame(frame);
                frame = requestAnimationFrame(() => {
                    card.style.setProperty('--tilt-x', (-py * max * 2).toFixed(2) + 'deg');
                    card.style.setProperty('--tilt-y', (px * max * 2).toFixed(2) + 'deg');
                });
            });

            card.addEventListener('pointerleave', () => {
                if (frame) cancelAnimationFrame(frame);
                card.style.removeProperty('--tilt-x');
                card.style.removeProperty('--tilt-y');
            });
        });
    }

    const hero = document.querySelector('.ph');

    if (hero && !reduceMotion) {
        const glows = hero.querySelectorAll('.ph__glow');
        let ticking = false;

        const updateParallax = () => {
            const offset = Math.min(window.scrollY, 900);
            glows.forEach((glow, index) => {
                glow.style.translate = '0 ' + (offset * (index === 0 ? 0.06 : -0.04)).toFixed(1) + 'px';
            });
            ticking = false;
        };

        window.addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(updateParallax);
        }, { passive: true });
    }

    /* ---------------- Booking reference copy ---------------- */
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy');
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
                const original = button.textContent;
                button.textContent = 'Copied';
                setTimeout(() => { button.textContent = original; }, 1800);
            } catch (error) {
                /* Clipboard is not available; the reference is visible on screen. */
            }
        });
    });
})();
