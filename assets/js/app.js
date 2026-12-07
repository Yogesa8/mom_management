/*
 * Momos Manager: small shared script for every page.
 * HTML attributes decide what happens, so pages need no JS of their own.
 *
 *   data-api="sales.php"  form or button: sent to /api/sales.php
 *                           data-send = values of a button (JSON)
 *                           data-next = page to open after saving (default: reload this page)
 *                           data-confirm = question to ask first
 *   data-open="id"        open a bottom sheet (data-fill = JSON values, data-title = heading)
 *   data-close            close the sheet
 *   data-go-param="date"  reload the page with ?date=value
 *   data-filter="#list"   search box that hides rows which do not match data-name
 *   data-show-if="a=b"    show only when field a has value b
 *   data-set="a=b"        set field a to b
 */
const $  = (selector, from = document) => from.querySelector(selector);
const $$ = (selector, from = document) => [...from.querySelectorAll(selector)];

// "1,250" becomes 1250, empty becomes 0
const toNumber = text => parseInt(String(text).replace(/\D/g, ''), 10) || 0;
// 125000 becomes ₹1,25,000
const money = amount => (amount < 0 ? '−' : '') + '₹' + Math.abs(amount).toLocaleString('en-IN');


/* ---------- Toast ---------- */

let toastTimer;
function showToast(text) {
    const toast = $('#toast');
    toast.textContent = text;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2200);
}

// Opens a page (or this one again) and shows the toast there
function goWithToast(link, text) {
    sessionStorage.setItem('toast', text);
    location.href = link || location.href;
}
if (sessionStorage.getItem('toast')) {
    showToast(sessionStorage.getItem('toast'));
    sessionStorage.removeItem('toast');
}


/* ---------- Saving ---------- */

// Sends values to /api and returns { success, message, data }
async function callApi(file, values) {
    values.append('csrf', $('meta[name=csrf]').content);
    values.append('page_rehdi', $('meta[name=rehdi]')?.content ?? '');
    try {
        const response = await fetch('api/' + file, { method: 'POST', body: values });
        if (response.status === 401) location.href = '?page=login';
        return await response.json();
    } catch {
        showToast('Server se connect nahi hua. Internet check karo.');
        return { success: false, offline: true, message: 'Server se connect nahi hua. Internet check karo.' };
    }
}

// One-time code for a new entry, so the server never saves the same entry twice
const newRef = () => [...crypto.getRandomValues(new Uint8Array(16))].map(byte => byte.toString(16).padStart(2, '0')).join('');

async function sendForm(form) {
    if (form.dataset.saving === '1') return;
    form.dataset.saving = '1';
    const button = $('button:not([type=button])', form);
    button.disabled = true;      // a double tap must not save twice
    const values = new FormData(form);
    const typed  = new URLSearchParams(values).toString();
    form.ref ??= newRef();
    values.append('client_ref', form.ref);
    const answer = await callApi(form.dataset.api, values);
    delete form.dataset.saving;

    if (answer.offline) {
        form.maybeSaved ??= typed;      // no answer: it may be saved or not, so the next try sends the same code
    } else if (answer.data?.already_saved && form.maybeSaved !== typed) {
        button.disabled = false;        // changed after the first try, but the first one was saved
        return showError(form, 'Pehle wali entry save ho chuki hai. Page refresh karke use edit karo.');
    } else {
        form.ref = form.maybeSaved = null;
    }

    if (answer.success && !('newItem' in form.dataset)) return goWithToast(form.dataset.next, answer.message);
    button.disabled = false;
    if (answer.success) showNewItem(form, answer);
    else showError(form, answer.message);
}

async function sendButton(button) {
    if (button.disabled) return;
    const values = new FormData();
    for (const [name, value] of Object.entries(JSON.parse(button.dataset.send))) values.append(name, value);
    // A button inside an edit sheet (Unlock karo) works on the person in that sheet
    const id = button.form?.elements.id;
    if (id && !values.has('id')) values.append('id', id.value);
    // A switch also sends on or off
    const isSwitch = button.type === 'checkbox';
    if (isSwitch) values.append('is_active', button.checked ? 1 : 0);

    button.disabled = true;
    const answer = await callApi(button.dataset.api, values);
    button.disabled = false;

    if (isSwitch) {
        if (!answer.success) button.checked = !button.checked;
        else return goWithToast(button.dataset.next, answer.message);
        showToast(answer.message);
    } else if (answer.success) {
        goWithToast(button.dataset.next, answer.message);
    } else if (button.form) {
        showError(button.form, answer.message);
    } else {
        showToast(answer.message);
    }
}

// Red line above the form's button
function showError(form, text) {
    let error = $('[data-error]', form);
    if (!error) {
        error = document.createElement('p');
        error.className = 'form-error';
        error.dataset.error = '';
        error.setAttribute('role', 'alert');
        $('button:not([type=button])', form).before(error);
    }
    error.textContent = text;
    error.hidden = !text;
}

// Kharcha page: the new item appears in the list, already selected, and nothing typed is lost
function showNewItem(form, answer) {
    const item  = answer.data;
    const chips = $$('#itemGrid label');
    const chip  = (chips.find(other => $('small', other).textContent === item.category) || chips.at(-1)).cloneNode(true);
    chip.dataset.name = item.name + ' ' + item.category;
    chip.hidden = false;
    $('b', chip).textContent = item.name;
    $('small', chip).textContent = item.category;
    $('input', chip).value = item.id;
    $('#itemGrid .new').before(chip);
    const choice = $('input', chip);
    choice.checked = true;
    if ('pick' in choice.dataset) pickItem(choice);      // add kharcha: the new item gets its amount row too
    form.closest('dialog').close();
    showToast(answer.message);
}


/* ---------- Kharcha: several items at once ---------- */

// A tapped item gets a row with its own amount below the grid. Tapping it again, or ✕, takes it out.
function pickItem(choice) {
    const form = choice.form;
    const list = $('[data-picked-list]', form);
    const old  = $(`[data-item="${choice.value}"]`, list);
    if (!choice.checked) {
        old?.remove();
    } else if (!old) {
        const row  = $('template[data-picked-row]', form).content.firstElementChild.cloneNode(true);
        const name = $('b', choice.closest('label')).textContent;
        row.dataset.item = choice.value;
        $('b', row).textContent = name;
        const amount = $('input', row);
        amount.name = `amounts[${choice.value}]`;
        amount.setAttribute('aria-label', name + ' ka amount');
        $('[data-unpick]', row).setAttribute('aria-label', name + ' hatao');
        list.append(row);      // no focus here: the keyboard would cover the items still to pick
    }
    refreshForm(form);
}

document.addEventListener('change', event => {
    if ('pick' in event.target.dataset) pickItem(event.target);
});
// The browser may keep items ticked after a reload: give them their rows again
$$('[data-pick]:checked').forEach(pickItem);

document.addEventListener('click', event => {
    const button = event.target.closest('[data-unpick]');
    if (!button) return;
    const row    = button.closest('[data-item]');
    const choice = $(`[data-pick][value="${row.dataset.item}"]`, button.form);
    choice.checked = false;
    pickItem(choice);
});


/* ---------- Modals (bottom sheets) ---------- */

function openSheet(id, title, values) {
    const sheet = document.getElementById(id);
    const form  = $('form', sheet);
    if (title) $('h2', sheet).textContent = title;
    if (form) {
        form.reset();
        if ($('[data-error]', form)) showError(form, '');
        if (values) fillForm(form, values);
        refreshForm(form);
    }
    sheet.showModal();
}

// Puts { name: 'Aalu' } into the field called "name"
function fillForm(form, values) {
    for (const [name, value] of Object.entries(values)) {
        const field = form.elements[name];
        if (!field || value === null) continue;
        if (field.type === 'checkbox') field.checked = Number(value) === 1;
        else field.value = value;
    }
}

$$('dialog').forEach(sheet => {
    const locked = 'locked' in sheet.dataset;
    // A tap outside closes it, except when a choice must be made
    sheet.addEventListener('click', event => {
        if (event.target === sheet && !locked) sheet.close();
    });
    sheet.addEventListener('cancel', event => {
        if (locked) event.preventDefault();
    });
});

// Confirm box. Without a question it goes ahead at once.
let afterYes;
function askFirst(question, action) {
    if (!question) return action();
    $('#confirmText').textContent = question;
    afterYes = action;
    $('#confirmBox').showModal();
}
$('#confirmYes').addEventListener('click', () => {
    $('#confirmBox').close();
    afterYes();
});


/* ---------- App icon on the phone ---------- */

// Chrome tells us when it can install the app. Until then the sheet shows the steps.
const installSheet = $('#installSheet');
let installPrompt  = null;
function setInstallPrompt(event) {
    installPrompt = event;
    $('[data-install]', installSheet).hidden = !event;
    $('.steps', installSheet).hidden = Boolean(event);
}
addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    setInstallPrompt(event);
    offerInstall();
});
function installApp() {
    if (!installPrompt) return installSheet.showModal();
    installSheet.close();
    installPrompt.prompt();
    setInstallPrompt(null);     // it works only once
}

// Popup on a phone, until the app is added. Not while typing and not over another popup.
function offerInstall() {
    const seen    = installPrompt ? 'installButtonSeen' : 'installStepsSeen';
    const onPhone = matchMedia('(pointer: coarse)').matches && !matchMedia('(display-mode: standalone)').matches;
    if (!onPhone || sessionStorage.getItem(seen) || !$('.page-login, .page-overview, .page-home')) return;
    if (document.activeElement.matches('input') || $('dialog[open]:not(#installSheet)')) return;
    sessionStorage.setItem(seen, '1');
    if (!installSheet.open) installSheet.showModal();
}
if ($('.page-login')) offerInstall();


/* ---------- Taps ---------- */

document.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const data = button.dataset;

    if (data.open)       openSheet(data.open, data.title, data.fill && JSON.parse(data.fill));
    if (data.api)        askFirst(data.confirm, () => sendButton(button));
    if ('install' in data) installApp();
    if ('close' in data) button.closest('dialog').close();
    if (data.set) {
        const [name, value] = data.set.split('=');
        const form = button.form;
        form.elements[name].value = value;
        refreshForm(form);
    }
    if ('pinToggle' in data) {
        const pin = $('input', button.closest('.pin'));
        pin.type = pin.type === 'password' ? 'text' : 'password';
        drawPin(pin);
    }
});


/* ---------- Forms ---------- */

document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.dataset.api) return;
    event.preventDefault();
    askFirst(form.dataset.confirm, () => sendForm(form));
});

document.addEventListener('input', event => {
    const field = event.target;
    if (field.inputMode === 'numeric') field.value = field.value.replace(/\D/g, '');
    if (field.dataset.max && toNumber(field.value) > Number(field.dataset.max)) field.value = field.dataset.max;
    if (field.dataset.filter) filterList(field);
    if (field.form) refreshForm(field.form);
});

document.addEventListener('change', event => {
    const field = event.target;
    if (field.dataset.goParam && field.value) {
        const link = new URL(location.href);
        link.searchParams.set(field.dataset.goParam, field.value);
        link.searchParams.delete('id');
        location.href = link;
    }
    if (field.dataset.api) sendButton(field);
    if ('submit' in field.dataset && field.form.reportValidity()) field.form.submit();
});

// A tap anywhere on a date field opens the date picker
$$('input[type=date]').forEach(field => field.addEventListener('click', () => {
    if (field.showPicker) field.showPicker();
}));

// Search box: hides what does not match. "Naya" choices have no data-name, so they always stay.
function filterList(field) {
    const text = field.value.trim().toLowerCase();
    $$('[data-name]', $(field.dataset.filter)).forEach(row => {
        row.hidden = !row.dataset.name.toLowerCase().includes(text);
    });
}

// Save tapped without choosing an item while the search hides some: show all choices again,
// otherwise the browser cannot point at the missing choice
document.addEventListener('invalid', event => {
    const list = event.target.closest('[data-name][hidden]')?.parentElement;
    if (!list) return;
    const search = $(`[data-filter="#${list.id}"]`);
    search.value = '';
    filterList(search);
}, true);

// PIN: fills the 4 boxes from the one real input
function drawPin(pin) {
    $$('i', pin.parentElement).forEach((box, index) => {
        const digit = pin.value[index] || '';
        box.textContent = digit && pin.type === 'password' ? '•' : digit;
        box.classList.toggle('current', index === Math.min(pin.value.length, 3));
    });
}

// Updates everything in a form that depends on its fields
function refreshForm(form) {
    const values = new FormData(form);

    // Parts that show only for some choices. Hidden fields are disabled so they are not required.
    $$('[data-show-if]', form).forEach(part => {
        const [name, value] = part.dataset.showIf.split('=');
        part.hidden = String(values.get(name) ?? '') !== value;
        $$('input, select', part).forEach(field => { field.disabled = part.hidden; });
    });

    $$('input[name=pin]', form).forEach(drawPin);

    // Add sale: live total
    const saleTotal = $('[data-sale-total]', form);
    if (saleTotal) saleTotal.textContent = money(toNumber(values.get('cash_amount')) + toNumber(values.get('online_amount')));

    // Add kharcha: total of the picked items, and how many the button will save
    const picked = $('[data-picked]', form);
    if (picked) {
        const amounts = $$('[data-item] input', picked);
        $('[data-picked-empty]', picked).hidden = amounts.length > 0;
        $('[data-picked-total]', picked).hidden = amounts.length < 2;
        $('[data-total]', picked).textContent = money(amounts.reduce((sum, field) => sum + toNumber(field.value), 0));
        $('[data-save-count]', form).textContent = amounts.length > 1 ? ` (${amounts.length} kharche)` : '';
    }

    // Close day and popup: live difference
    const badge = $('[data-difference]', form);
    if (badge) {
        const typed = values.get('actual_cash');
        const gap   = toNumber(typed) - Number(form.dataset.expected);
        badge.className   = 'difference ' + (gap < 0 ? 'less' : 'ok');
        badge.textContent = typed === '' ? '' : gap === 0 ? 'Sab barabar' : gap < 0 ? money(gap) + ' kam' : '+' + money(gap) + ' zyada';
    }
}
$$('form').forEach(refreshForm);


/* ---------- Unclosed day popup on Home ---------- */

// Shows on every app open until the day is closed. After "Edit karna hai" it stays away
// only for that day, and only until the app is opened again.
const popup = $('dialog[data-popup]');
if (popup && sessionStorage.getItem('popupDone') !== popup.dataset.popup) {
    openSheet(popup.id);
    $('a', popup).addEventListener('click', () => sessionStorage.setItem('popupDone', popup.dataset.popup));
}
if ($('.page-login')) sessionStorage.removeItem('popupDone');

// Refresh returning tabs without discarding an unfinished entry or open sheet.
let hasDraft = false;
document.addEventListener('input', event => {
    if (event.target.closest('form[data-api]')) hasDraft = true;
});
document.addEventListener('change', event => {
    if (event.target.closest('form[data-api]')) hasDraft = true;
});
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState !== 'visible') return;
    sessionStorage.removeItem('popupDone');      // the app was opened again, so the unclosed-day popup comes back
    if (hasDraft) {
        showToast('Naya hisaab dekhne ke liye entry save karke refresh karo.');
        return;
    }
    location.reload();
});
