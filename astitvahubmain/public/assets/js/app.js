(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const appUrl = (document.querySelector('meta[name="app-url"]')?.content || window.location.origin).replace(/\/$/, '');

    const iconRefresh = () => {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    };

    const post = (path, body) => fetch(`${appUrl}/${path.replace(/^\//, '')}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-TOKEN': csrf
        },
        body: new URLSearchParams(body)
    }).catch(() => null);

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    const renderFields = (target, fields) => {
        if (!target) return;
        if (!fields.length) {
            target.innerHTML = '';
            return;
        }

        target.innerHTML = `<div class="row g-3">${fields.map((field) => {
            const type = field.type || 'text';
            const accept = field.accept ? ` accept="${escapeHtml(field.accept)}"` : '';
            if (type === 'textarea') {
                return `<div class="col-md-6"><label class="form-label">${escapeHtml(field.label)}</label><textarea class="form-control" name="${escapeHtml(field.name)}" rows="3"></textarea></div>`;
            }
            if (type === 'file') {
                return `<div class="col-md-6"><label class="form-label">${escapeHtml(field.label)}</label><input class="form-control" type="file" name="${escapeHtml(field.name)}"${accept}></div>`;
            }
            return `<div class="col-md-6"><label class="form-label">${escapeHtml(field.label)}</label><input class="form-control" type="${escapeHtml(type)}" name="${escapeHtml(field.name)}"></div>`;
        }).join('')}</div>`;
    };

    document.querySelectorAll('[data-category-select]').forEach((select) => {
        select.addEventListener('change', async () => {
            const target = document.querySelector(select.dataset.fieldsTarget);
            if (!select.value) {
                renderFields(target, []);
                return;
            }
            const response = await fetch(`${appUrl}/api/category-fields/${encodeURIComponent(select.value)}`);
            if (!response.ok) return;
            const payload = await response.json();
            renderFields(target, payload.fields || []);
        });
    });

    const reindexGroup = (group) => {
        group.querySelectorAll('[data-repeat-row]').forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/\[\d+]/, `[${index}]`);
            });
        });
    };

    document.addEventListener('click', (event) => {
        const addButton = event.target.closest('[data-add-row]');
        if (addButton) {
            const group = document.querySelector(addButton.dataset.addRow);
            const row = group?.querySelector('[data-repeat-row]:last-child');
            if (!group || !row) return;
            const clone = row.cloneNode(true);
            clone.querySelectorAll('input, textarea, select').forEach((input) => {
                if (input.type === 'number') {
                    input.value = input.name.includes('[level]') ? '80' : '';
                } else {
                    input.value = '';
                }
            });
            group.appendChild(clone);
            reindexGroup(group);
            iconRefresh();
            return;
        }

        const removeButton = event.target.closest('[data-remove-row]');
        if (removeButton) {
            const group = removeButton.closest('[data-repeat-group]');
            const rows = group?.querySelectorAll('[data-repeat-row]');
            if (!group || !rows || rows.length <= 1) return;
            removeButton.closest('[data-repeat-row]').remove();
            reindexGroup(group);
        }
    });

    const themeButtons = document.querySelectorAll('[data-dark-toggle]');
    const updateThemeButtons = () => {
        const mode = document.documentElement.getAttribute('data-bs-theme') === 'light' ? 'light' : 'dark';
        const nextLabel = mode === 'dark' ? 'Switch to light theme' : 'Switch to dark theme';
        const icon = mode === 'dark' ? 'sun' : 'moon';
        themeButtons.forEach((button) => {
            button.setAttribute('title', nextLabel);
            button.setAttribute('aria-label', nextLabel);
            button.dataset.themeMode = mode;
            button.innerHTML = `<i data-lucide="${icon}"></i>`;
        });
        iconRefresh();
    };

    const setThemeMode = (mode, persist = false) => {
        const next = mode === 'light' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        localStorage.setItem('smartprofile-theme-mode', next);
        updateThemeButtons();
        if (persist) {
            post('/api/preferences', { dark_mode: next === 'dark' ? '1' : '0' });
        }
    };

    const savedMode = localStorage.getItem('smartprofile-theme-mode');
    if (savedMode === 'light' || savedMode === 'dark') {
        setThemeMode(savedMode);
    } else {
        updateThemeButtons();
    }

    themeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            setThemeMode(current === 'dark' ? 'light' : 'dark', true);
        });
    });

    document.addEventListener('click', async (event) => {
        const shareButton = event.target.closest('[data-share-url]');
        if (!shareButton) return;
        const shareUrl = shareButton.dataset.shareUrl;
        const profileId = shareButton.dataset.profileId;
        if (shareButton.dataset.track && profileId) {
            post('/api/track', { profile_id: profileId, event: shareButton.dataset.track, label: shareUrl });
        }
        if (shareButton.tagName === 'A') return;
        if (navigator.share) {
            await navigator.share({ title: document.title, url: shareUrl }).catch(() => null);
        } else if (navigator.clipboard) {
            await navigator.clipboard.writeText(shareUrl).catch(() => null);
            shareButton.classList.add('active');
            setTimeout(() => shareButton.classList.remove('active'), 900);
        }
    });

    document.addEventListener('click', (event) => {
        const tracked = event.target.closest('[data-track]');
        if (!tracked || tracked.dataset.shareUrl) return;
        const profileId = tracked.dataset.profileId;
        if (profileId) {
            post('/api/track', { profile_id: profileId, event: tracked.dataset.track, label: tracked.href || '' });
        }
    });

    document.querySelectorAll('[data-print-qr]').forEach((button) => {
        button.addEventListener('click', () => {
            const image = document.querySelector('.qr-image');
            if (!image) return;
            const win = window.open('', '_blank', 'width=520,height=640');
            if (!win) return;
            win.document.write(`<html><head><title>Print QR</title><style>body{display:grid;place-items:center;min-height:100vh;margin:0}img{width:360px;height:auto}</style></head><body><img src="${image.src}" alt="QR code"></body></html>`);
            win.document.close();
            win.focus();
            win.print();
        });
    });

    document.querySelectorAll('[data-upgrade-cart]').forEach((form) => {
        const gstRate = Number(form.dataset.gstRate || '0.18');
        const paymentReady = form.dataset.paymentReady === '1';
        const itemsEl = form.querySelector('[data-cart-items]');
        const subtotalEl = form.querySelector('[data-cart-subtotal]');
        const gstEl = form.querySelector('[data-cart-gst]');
        const totalEl = form.querySelector('[data-cart-total]');
        const submit = form.querySelector('[data-cart-submit]');
        const submitLabel = form.querySelector('[data-cart-submit-label]');
        const clearButton = form.querySelector('[data-cart-clear]');
        const countPill = form.querySelector('[data-cart-count-pill]');
        const navCartBadges = document.querySelectorAll('[data-nav-cart-count]');

        const formatMoney = (amount, currency) => `${currency || 'INR'} ${Number(amount || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        })}`;

        const setEmptyPlan = () => {
            const emptyPlan = Array.from(form.querySelectorAll('[data-cart-plan]')).find((input) => input.value === '');
            if (emptyPlan) emptyPlan.checked = true;
        };

        const findCartInput = (type, value) => {
            const selector = type === 'plan' ? '[data-cart-plan]' : '[data-cart-addon]';
            return Array.from(form.querySelectorAll(selector)).find((input) => input.value === value);
        };

        const selectedItems = () => {
            const items = [];
            const plan = form.querySelector('[data-cart-plan]:checked:not(:disabled)');
            if (plan && plan.value) {
                items.push({
                    type: 'plan',
                    value: plan.value,
                    name: plan.dataset.name || 'Selected plan',
                    price: Number(plan.dataset.price || 0),
                    currency: plan.dataset.currency || 'INR'
                });
            }

            form.querySelectorAll('[data-cart-addon]:checked:not(:disabled)').forEach((addon) => {
                items.push({
                    type: 'addon',
                    value: addon.value,
                    name: addon.dataset.name || 'Add-on service',
                    price: Number(addon.dataset.price || 0),
                    currency: addon.dataset.currency || 'INR'
                });
            });

            return items;
        };

        const updateSelectedCards = () => {
            form.querySelectorAll('.cart-plan-card, .upgrade-addon').forEach((card) => {
                const input = card.querySelector('input');
                const isSelected = !!input?.checked && !input.disabled;
                card.classList.toggle('is-selected', isSelected);
                const addonAction = card.querySelector('.addon-plus');
                if (addonAction && input && !input.disabled) {
                    addonAction.innerHTML = `<i data-lucide="${isSelected ? 'check' : 'plus'}"></i>`;
                }
            });
        };

        const updateCounts = (count) => {
            const label = `${count} item${count === 1 ? '' : 's'}`;
            if (countPill) countPill.textContent = label;
            navCartBadges.forEach((badge) => {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.dataset.count = String(count);
                badge.setAttribute('aria-label', `${label} in cart`);
            });
        };

        const render = () => {
            const items = selectedItems();
            const currency = items[0]?.currency || 'INR';
            const subtotal = items.reduce((sum, item) => sum + item.price, 0);
            const gst = subtotal * gstRate;
            const total = subtotal + gst;

            if (itemsEl) {
                itemsEl.innerHTML = items.length
                    ? items.map((item) => `<div class="upgrade-cart-line">
                        <span><b>${escapeHtml(item.name)}</b><small>${item.type === 'plan' ? 'Plan' : 'Add-on product'}</small></span>
                        <strong>${formatMoney(item.price, item.currency)}</strong>
                        <button class="cart-remove" type="button" data-cart-remove data-cart-type="${escapeHtml(item.type)}" data-cart-value="${escapeHtml(item.value)}" aria-label="Remove ${escapeHtml(item.name)}"><i data-lucide="x"></i></button>
                    </div>`).join('')
                    : '<p class="text-secondary mb-0">Select a plan or add-on service.</p>';
            }

            if (subtotalEl) subtotalEl.textContent = formatMoney(subtotal, currency);
            if (gstEl) gstEl.textContent = formatMoney(gst, currency);
            if (totalEl) totalEl.textContent = formatMoney(total, currency);

            const hasItems = items.length > 0;
            const paidCheckoutBlocked = total > 0 && !paymentReady;
            if (submit) submit.disabled = !hasItems || paidCheckoutBlocked;
            if (clearButton) clearButton.disabled = !hasItems;
            if (submitLabel) {
                submitLabel.textContent = !hasItems
                    ? 'Add item to continue'
                    : (paidCheckoutBlocked ? 'Razorpay not configured' : (total > 0 ? `Pay ${formatMoney(total, currency)} with Razorpay` : 'Activate selected'));
            }

            updateCounts(items.length);
            updateSelectedCards();
            iconRefresh();
        };

        form.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-cart-remove]');
            if (removeButton) {
                const input = findCartInput(removeButton.dataset.cartType, removeButton.dataset.cartValue);
                if (input) {
                    if (removeButton.dataset.cartType === 'plan') {
                        setEmptyPlan();
                    } else {
                        input.checked = false;
                    }
                    render();
                }
                return;
            }

            if (event.target.closest('[data-cart-clear]')) {
                setEmptyPlan();
                form.querySelectorAll('[data-cart-addon]').forEach((addon) => {
                    addon.checked = false;
                });
                render();
            }
        });

        form.addEventListener('change', render);
        render();
    });

    const chartEl = document.getElementById('analyticsChart');
    if (chartEl && window.Chart) {
        const series = JSON.parse(chartEl.dataset.series || '[]');
        const labels = [...new Set(series.map((row) => row.date))];
        const events = [...new Set(series.map((row) => row.event_type))];
        const colors = ['#4f46e5', '#059669', '#e11d48', '#d97706', '#0891b2', '#7c3aed'];
        const datasets = events.map((name, index) => ({
            label: name.replaceAll('_', ' '),
            borderColor: colors[index % colors.length],
            backgroundColor: colors[index % colors.length],
            data: labels.map((date) => {
                const found = series.find((row) => row.date === date && row.event_type === name);
                return found ? Number(found.total) : 0;
            }),
            tension: .3
        }));
        new Chart(chartEl, {
            type: 'line',
            data: { labels, datasets },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
    iconRefresh();
})();
