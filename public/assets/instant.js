function locate(form, status) {
    const preview = form.querySelector('[data-instant-preview-location]');
    if (preview && (sessionStorage.getItem('instant-preview-location')
        ?? (preview.hasAttribute('data-instant-location-default') ? 'amman' : 'real')) === 'amman') {
        form.elements.latitude.value = '31.950000';
        form.elements.longitude.value = '35.910000';
        status.textContent = 'تم تحديد موقع عمّان التجريبي.';
        return Promise.resolve();
    }
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) return reject();
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            if (form.dataset.instantLocationManual) return resolve();
            form.elements.latitude.value = coords.latitude.toFixed(6);
            form.elements.longitude.value = coords.longitude.toFixed(6);
            status.textContent = 'تم تحديد الموقع.';
            resolve();
        }, reject, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
    });
}

function locationUnavailable(status, error) {
    const messages = {
        1: 'المتصفح منع الوصول للموقع. اسمح بالموقع من إعدادات الصفحة وحاول مرة ثانية.',
        2: 'الجهاز ما قدر يحدّد موقعك. تأكّد إن خدمة الموقع مفعّلة، أو افتح الصفحة مباشرةً في Chrome أو Edge.',
        3: 'انتهت مهلة تحديد الموقع. تأكّد إن خدمة الموقع مفعّلة وحاول مرة ثانية.',
    };
    status.textContent = messages[error?.code] ?? 'الموقع غير متاح في هذا المتصفح. افتح الصفحة مباشرةً في Chrome أو Edge.';
}

function updateAvailability(form, available) {
    form.dataset.available = String(available);
    form.querySelector('[data-instant-availability-toggle]').checked = available;
    form.querySelector('[data-instant-availability-label]').textContent = available
        ? 'متاح لاستقبال الطلبات'
        : 'غير متاح حالياً';
    const hero = document.querySelector('[data-instant-availability-hero]');
    if (hero) {
        hero.dataset.available = String(available);
        hero.classList.toggle('is-available', available);
        hero.classList.toggle('is-unavailable', !available);
        hero.querySelector('[data-instant-availability-hero-label]').textContent = available
            ? 'متاح لاستقبال الطلبات'
            : 'غير متاح حالياً';
    }
}

function updateLocationTimestamp(form, timestamp) {
    const updated = form.querySelector('[data-instant-location-updated]');
    if (!updated) return;
    if (!timestamp) {
        updated.removeAttribute('datetime');
        updated.textContent = 'لم يُحدّث الموقع بعد';
        return;
    }
    const date = new Date(timestamp);
    if (Number.isNaN(date.getTime())) return;
    updated.dateTime = date.toISOString();
    updated.textContent = new Intl.DateTimeFormat('ar-JO', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(date);
}

for (const form of document.querySelectorAll('[data-instant-availability]')) {
    const toggle = form.querySelector('[data-instant-availability-toggle]');
    const status = form.querySelector('[data-instant-location-status]');
    const manualLocationKey = `instant-vendor-manual-location:${form.dataset.instantAvailability}`;
    let updating = false;
    if (toggle.checked && form.elements.latitude.value && form.elements.longitude.value && sessionStorage.getItem(manualLocationKey)) {
        form.dataset.instantLocationManual = 'true';
    }

    form.addEventListener('change', async (event) => {
        if (event.target !== toggle || updating) return;
        const previousState = form.dataset.available === 'true';
        const nextState = toggle.checked;
        updating = true;
        toggle.disabled = true;
        status.textContent = nextState ? 'جارٍ تحديد موقعك وتفعيل الاستقبال…' : 'جارٍ إيقاف استقبال الطلبات…';
        try {
            if (nextState && !form.dataset.instantLocationManual) await locate(form, status);
            const data = new FormData(form);
            data.set('instant_available', nextState ? '1' : '0');
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            let result = {};
            try {
                result = await response.json();
            } catch {
                result = {};
            }
            if (!response.ok || result.available !== nextState) {
                const validationMessage = Object.values(result.errors ?? {}).flat()[0];
                if (validationMessage) throw new Error(validationMessage);
                if (response.status === 419) throw new Error('انتهت صلاحية الجلسة. حدّث الصفحة وحاول مرة ثانية.');
                throw new Error('تعذّر تحديث حالة الاستقبال. حدّث الصفحة وحاول مرة ثانية.');
            }
            updateAvailability(form, nextState);
            updateLocationTimestamp(form, result.location_updated_at);
            if (nextState && form.dataset.instantLocationManual) {
                sessionStorage.setItem(manualLocationKey, 'true');
            } else {
                sessionStorage.removeItem(manualLocationKey);
            }
            status.textContent = nextState ? 'أصبحت متاحًا لاستقبال الطلبات.' : 'تم إيقاف استقبال الطلبات.';
        } catch (error) {
            updateAvailability(form, previousState);
            if (typeof error?.code === 'number' || !navigator.geolocation) {
                locationUnavailable(status, error);
            } else {
                status.textContent = error?.message || 'تعذّر الاتصال بالخادم. تحقّق من اتصالك وحاول مرة ثانية.';
            }
        } finally {
            updating = false;
            toggle.disabled = false;
        }
    });
}

const locationSubmissions = new WeakSet();
const completedServiceSubmissions = new WeakSet();
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.elements.namedItem('action')?.value !== 'complete') return;
    if (completedServiceSubmissions.has(form)) {
        event.preventDefault();
        return;
    }
    completedServiceSubmissions.add(form);
});
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('[data-instant-location]')) return;
    if (locationSubmissions.has(form)) {
        event.preventDefault();
        return;
    }
    if (form.elements.latitude.value && form.elements.longitude.value) return;

    event.preventDefault();
    locationSubmissions.add(form);
    form.dataset.instantDraft = 'true';
    const status = form.querySelector('[data-instant-location-status]');
    status.textContent = 'جارٍ تحديد الموقع…';
    try {
        await locate(form, status);
    } catch (error) {
        locationUnavailable(status, error);
        return;
    } finally {
        locationSubmissions.delete(form);
    }
    setTimeout(() => form.requestSubmit(event.submitter ?? undefined), 0);
}, true);

document.addEventListener('click', (event) => {
    const previewButton = event.target.closest('[data-instant-preview-location]');
    const previewForm = previewButton?.closest('[data-instant-location]');
    if (previewForm) {
        delete previewForm.dataset.instantLocationManual;
        sessionStorage.setItem('instant-preview-location', 'amman');
        previewForm.dataset.instantDraft = 'true';
        locate(previewForm, previewForm.querySelector('[data-instant-location-status]'));
        return;
    }
    const button = event.target.closest('[data-instant-locate]');
    const form = button?.closest('[data-instant-location]');
    if (!form) return;
    delete form.dataset.instantLocationManual;
    if (form.querySelector('[data-instant-preview-location]')) {
        sessionStorage.setItem('instant-preview-location', 'real');
        form.elements.latitude.value = '';
        form.elements.longitude.value = '';
    }
    form.dataset.instantDraft = 'true';
    const status = form.querySelector('[data-instant-location-status]');
    status.textContent = 'جارٍ تحديد الموقع…';
    locate(form, status).catch((error) => locationUnavailable(status, error));
});

for (const form of document.querySelectorAll('[data-instant-refresh-location]')) {
    const status = form.querySelector('[data-instant-location-status]');
    if (form.dataset.instantRefreshLocation) {
        let updating = false;
        const refresh = async () => {
            if (document.hidden || updating) return;
            const availabilityToggle = form.querySelector('[data-instant-availability-toggle]');
            if (availabilityToggle && (!availabilityToggle.checked || availabilityToggle.disabled)) return;
            updating = true;
            try {
                if (!availabilityToggle || !form.dataset.instantLocationManual) await locate(form, status);
                const data = new FormData(form);
                data.set('instant_available', '1');
                data.set('refresh_location', '1');
                const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
                if (response.ok) {
                    const result = await response.json();
                    updateLocationTimestamp(form, result.location_updated_at);
                }
                status.textContent = response.ok ? 'تم تحديث موقعك.' : 'تعذّر تحديث الموقع. حدّث الصفحة وحاول مرة ثانية.';
            } catch (error) {
                if (typeof error?.code === 'number' || !navigator.geolocation) {
                    locationUnavailable(status, error);
                } else {
                    status.textContent = 'تعذّر إرسال تحديث الموقع. تأكّد من اتصالك وحاول مرة ثانية.';
                }
            } finally {
                updating = false;
            }
        };
        refresh();
        setInterval(refresh, Number(form.dataset.instantRefreshLocation) * 1000);
        document.addEventListener('visibilitychange', refresh);
    }
}

function enableDictation(form) {
    const Recognition = window.SpeechRecognition ?? window.webkitSpeechRecognition;
    if (!Recognition) return;

    const description = form.elements.description;
    const button = form.querySelector('[data-instant-dictation]');
    const label = button.querySelector('[data-instant-dictation-label]');
    const status = form.querySelector('[data-instant-dictation-status]');
    const recognition = new Recognition();
    recognition.lang = 'ar-JO';
    recognition.interimResults = false;
    recognition.continuous = false;
    button.hidden = false;

    let listening = false;
    let receivedResult = false;
    function setListening(active) {
        listening = active;
        button.setAttribute('aria-pressed', String(active));
        label.textContent = active ? 'أوقف الاستماع' : 'احكي المشكلة';
    }

    recognition.onresult = ({ results, resultIndex }) => {
        const transcript = Array.from(results).slice(resultIndex)
            .filter(result => result.isFinal)
            .map(result => result[0].transcript.trim()).filter(Boolean).join(' ');
        if (!transcript) return;

        const existing = description.value.trimEnd();
        const separator = existing ? ' ' : '';
        const available = description.maxLength - existing.length - separator.length;
        receivedResult = true;
        if (available <= 0) {
            status.textContent = 'الوصف وصل للحد الأقصى. اختصره قبل ما تضيف كلام جديد.';
            return;
        }
        description.value = existing + separator + transcript.slice(0, available);
        description.dispatchEvent(new Event('input', { bubbles: true }));
        status.textContent = transcript.length > available
            ? 'انضاف النص لحد الطول المسموح. راجعه قبل ما تطلب الاقتراح.'
            : 'انضاف كلامك للوصف. راجعه واضغط «اقترح خدمة من الوصف».';
    };

    recognition.onerror = ({ error }) => {
        const messages = {
            'not-allowed': 'اسمح باستخدام الميكروفون من إعدادات المتصفح، أو اكتب الوصف.',
            'service-not-allowed': 'الإملاء الصوتي مش متاح بهالمتصفح. بتقدر تكتب الوصف.',
            'audio-capture': 'ما قدرنا نوصل للميكروفون. تأكّد إنه متصل، أو اكتب الوصف.',
            'no-speech': 'ما التقطنا كلام. جرّب مرة ثانية أو اكتب الوصف.',
            'language-not-supported': 'المتصفح ما بيدعم الإملاء بالعربي. بتقدر تكتب الوصف.',
        };
        status.textContent = messages[error] ?? 'تعذّر تحويل الصوت لنص. جرّب مرة ثانية أو اكتب الوصف.';
    };

    recognition.onend = () => {
        setListening(false);
        button.disabled = false;
        if (!receivedResult && status.textContent === 'عم نستمع… احكي المشكلة.') {
            status.textContent = 'انتهى الاستماع. إذا ما ظهر نص، جرّب مرة ثانية.';
        }
    };

    button.addEventListener('click', () => {
        if (listening) {
            button.disabled = true;
            recognition.stop();
            return;
        }

        try {
            receivedResult = false;
            recognition.start();
            setListening(true);
            status.textContent = 'عم نستمع… احكي المشكلة.';
        } catch {
            status.textContent = 'تعذّر تشغيل الميكروفون. جرّب مرة ثانية أو اكتب الوصف.';
        }
    });
    window.addEventListener('pagehide', () => { if (listening) recognition.abort(); });
}

const aiForm = document.querySelector('[data-instant-ai]');
if (aiForm) {
    enableDictation(aiForm);
    const button = aiForm.querySelector('[data-instant-suggest]');
    const status = aiForm.querySelector('[data-instant-suggestion]');
    const description = aiForm.elements.description;
    const selection = aiForm.elements.service_id;
    const category = aiForm.querySelector('[data-instant-category]');
    const serviceOptions = [...selection.querySelectorAll('optgroup option')].map(option => ({
        option,
        categoryId: option.parentElement.dataset.categoryId,
    }));
    const showServices = (categoryId, serviceId = '') => {
        category.value = categoryId;
        const placeholder = new Option(categoryId ? 'اختار الخدمة' : 'اختار القسم أولًا', '');
        selection.replaceChildren(placeholder, ...serviceOptions
            .filter(service => service.categoryId === categoryId)
            .map(service => service.option));
        selection.value = serviceId;
    };
    const restored = serviceOptions.find(service => service.option.value === selection.value);
    showServices(restored?.categoryId ?? '', restored?.option.value);
    category.closest('[data-instant-category-field]').hidden = false;
    const defaultLabel = button.textContent;
    let suggestedValue = '';
    category.addEventListener('change', () => {
        showServices(category.value);
        suggestedValue = '';
        status.textContent = '';
    });
    selection.addEventListener('change', () => { suggestedValue = ''; });
    description.addEventListener('input', () => {
        if (suggestedValue && selection.value === suggestedValue) {
            selection.value = '';
            suggestedValue = '';
            status.textContent = '';
        }
    });
    button.addEventListener('click', async () => {
        const problem = description.value.trim();
        if (!problem) { status.textContent = 'اكتب وصف المشكلة أولًا.'; return; }
        const previousSelection = selection.value;
        const previousCategory = category.value;
        button.disabled = true;
        status.textContent = 'جارٍ البحث عن خدمة مناسبة…';
        try {
            const data = new FormData();
            data.set('_token', aiForm.elements._token.value);
            data.set('problem', problem);
            const response = await fetch(aiForm.dataset.instantAi, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (description.value.trim() !== problem) {
                status.textContent = 'تغيّر الوصف. اضغط زر الاقتراح مرة ثانية.';
                return;
            }
            const service = serviceOptions.find(item => item.option.value === String(result.service_id));
            button.textContent = result.status === 'clarify' ? 'أعد الاقتراح بعد إضافة التفاصيل' : defaultLabel;
            if (result.status === 'matched' && service) {
                if (selection.value === previousSelection && category.value === previousCategory) {
                    showServices(service.categoryId, service.option.value);
                    suggestedValue = service.option.value;
                }
                status.textContent = 'الخدمة المقترحة: ' + service.option.textContent.trim();
                return;
            }
            status.textContent = result.message ?? 'اختار الخدمة يدويًا.';
            if (result.status === 'clarify') description.focus();
        } catch {
            status.textContent = 'تعذّر تحميل الاقتراح. اختار الخدمة يدويًا.';
        } finally {
            button.disabled = false;
        }
    });
}

const liveSections = [...document.querySelectorAll('[data-instant-live]')];
if (liveSections.length) {
    const status = document.querySelector('[data-instant-live-status]');
    let busy = false;
    let submitting = false;
    const isEditing = (live) => live.contains(document.activeElement)
        && document.activeElement.matches('input:not([type="hidden"]), textarea, select')
        || live.querySelector('form[data-instant-draft], .instant-request-details[open]');
    liveSections.forEach((live) => {
        live.addEventListener('submit', (event) => { if (!event.defaultPrevented) submitting = true; });
        live.addEventListener('input', ({ target }) => {
            const form = target.closest('form');
            if (form) form.dataset.instantDraft = 'true';
        });
    });
    const refresh = async () => {
        if (busy || submitting || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(location.href, { cache: 'no-store' });
            if (!response.ok) throw new Error();
            const documentUpdate = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incoming = documentUpdate.querySelectorAll('[data-instant-live]');
            if (incoming.length !== liveSections.length) throw new Error();
            const currentNotifications = document.querySelector('.notification-dropdown');
            const newNotifications = documentUpdate.querySelector('.notification-dropdown');
            if (currentNotifications && newNotifications && currentNotifications.innerHTML !== newNotifications.innerHTML) {
                newNotifications.open = currentNotifications.open;
                currentNotifications.replaceWith(newNotifications);
            }
            liveSections.forEach((live, index) => {
                const update = incoming[index];
                if (!submitting && !isEditing(live) && live.innerHTML !== update.innerHTML) {
                    live.replaceChildren(...update.childNodes);
                }
            });
            status.textContent = '';
        } catch {
            status.textContent = 'تعذّر تحديث البيانات. رح نحاول مرة ثانية.';
        } finally {
            busy = false;
        }
    };
    setInterval(refresh, 5000);
    window.addEventListener('online', refresh);
    document.addEventListener('visibilitychange', refresh);
    liveSections.forEach((live) => live.addEventListener('focusout', () => setTimeout(refresh, 0)));
}

function previewFils(value) {
    if (!/^\d+(\.\d{1,3})?$/.test(value)) return null;
    const [whole, fraction = ''] = value.split('.');
    return Number(whole) * 1000 + Number(fraction.padEnd(3, '0'));
}

document.addEventListener('input', ({ target }) => {
    if (!target.matches('input[name="service_amount"]')) return;
    const preview = target.form.querySelector('[data-resolution-preview]');
    if (!preview) return;
    const approved = previewFils(target.value);
    if (approved === null || !target.validity.valid) {
        preview.textContent = '';
        return;
    }
    const collected = previewFils(preview.dataset.collected) - previewFils(preview.dataset.refunded);
    const vendor = Math.floor((approved * 85 + 50) / 100);
    const money = (fils) => (fils / 1000).toFixed(3);
    preview.textContent = `الفني ${money(vendor)} د.أ · المنصة ${money(approved - vendor)} د.أ · الاسترداد ${money(Math.max(0, collected - approved))} د.أ · المتبقي للدفع ${money(Math.max(0, approved - collected))} د.أ`;
});
