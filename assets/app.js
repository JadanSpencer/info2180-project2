'use strict';

const app = document.getElementById('app');
const nav = document.getElementById('nav');
let user = null;
let csrf = null;
let filter = 'all';
let renderId = 0; // lets a slow response be ignored after the user has moved on

/* AJAX helper: GET when there is no body, otherwise POST. */
async function api(path, body) {
    const options = body ? { method: 'POST', body, headers: { 'X-CSRF-Token': csrf || '' } } : {};
    const response = await fetch('api/' + path, options);
    const data = await response.json().catch(() => ({ error: 'The server sent an invalid response.' }));
    if (!response.ok) {
        if (response.status === 401 && user) {
            user = null;
            route();
        }
        throw new Error(data.error || 'Request failed.');
    }
    return data;
}

/* Build an element. Text is always added as text, never as HTML, which prevents XSS. */
function el(tag, props = {}, ...children) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children.filter(child => child !== null));
    return node;
}

const formatDate = value => new Date(value.replace(' ', 'T'))
    .toLocaleString('en-US', { dateStyle: 'long', timeStyle: 'short' });

const message = () => el('p', { className: 'message', role: 'status' });

function show(box, text, isError = false) {
    box.textContent = text;
    box.classList.toggle('error', isError);
}

function field(label, name, props = {}) {
    return el('label', {}, label, el('input', { name, required: true, ...props }));
}

function select(label, name, options) {
    const input = el('select', { name, required: true },
        ...options.map(([value, text]) => el('option', { value }, text)));
    return el('label', {}, label, input);
}

/* Submit any form over AJAX and show success or error feedback. */
function ajaxForm(form, path, onSuccess) {
    const box = message();
    form.append(box);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type=submit]');
        button.disabled = true;
        show(box, '');
        try {
            const data = await api(path, new FormData(form));
            await onSuccess(data, box);
        } catch (error) {
            show(box, error.message, true);
        } finally {
            button.disabled = false;
        }
    });
    return form;
}

const submit = text => el('button', { type: 'submit', className: 'primary' }, text);

const heading = (text, link) => el('div', { className: 'heading' }, el('h1', {}, text), link || null);

function table(headers, rows) {
    return el('div', { className: 'card scroll' },
        el('table', {},
            el('thead', {}, el('tr', {}, ...headers.map(h => el('th', {}, h)))),
            el('tbody', {}, ...rows.map(cells => el('tr', {}, ...cells.map(c => el('td', {}, c)))))));
}

/* ---------- Pages ---------- */

function loginPage() {
    const form = el('form', { className: 'login' },
        el('h1', {}, 'Login'),
        field('Email address', 'email', { type: 'email', autocomplete: 'username' }),
        field('Password', 'password', { type: 'password', autocomplete: 'current-password' }),
        submit('Login'));
    return ajaxForm(form, 'auth.php?action=login', data => {
        ({ user, csrf } = data);
        filter = 'all';
        history.replaceState(null, '', '#/dashboard');
        route();
    });
}

async function dashboardPage() {
    const { contacts } = await api('contacts.php?filter=' + filter);
    const filters = [['all', 'All Contacts'], ['sales', 'Sales Leads'], ['support', 'Support'], ['mine', 'Assigned to me']];
    const bar = el('div', { className: 'filters' }, 'Filter by:',
        ...filters.map(([key, text]) => el('button', {
            type: 'button',
            className: key === filter ? 'active' : '',
            onclick: () => { filter = key; route(); }
        }, text)));
    const rows = contacts.map(c => {
        const href = '#/contacts/' + c.id;
        return [
            el('a', { href, className: 'name' }, `${c.title}. ${c.firstname} ${c.lastname}`),
            c.email,
            c.company,
            el('span', { className: 'badge ' + (c.type === 'Support' ? 'support' : 'sales') }, c.type),
            el('a', { href }, 'View')
        ];
    });
    return [
        heading('Dashboard', el('a', { href: '#/new-contact', className: 'primary' }, '+ Add New Contact')),
        bar,
        table(['Name', 'Email', 'Company', 'Type', ''], rows),
        rows.length ? null : el('p', {}, 'No contacts to show.')
    ];
}

async function usersPage() {
    const { users } = await api('users.php?action=list');
    return [
        heading('Users', el('a', { href: '#/new-user', className: 'primary' }, '+ Add User')),
        table(['Name', 'Email', 'Role', 'Created'],
            users.map(u => [`${u.firstname} ${u.lastname}`, u.email, u.role, formatDate(u.created_at)]))
    ];
}

function newUserPage() {
    const form = el('form', { className: 'card grid' },
        field('First Name', 'firstname', { maxLength: 50 }),
        field('Last Name', 'lastname', { maxLength: 50 }),
        field('Email', 'email', { type: 'email', maxLength: 100 }),
        field('Password', 'password', {
            type: 'password', autocomplete: 'new-password', minLength: 8, maxLength: 72,
            pattern: '(?=.*[A-Z])(?=.*\\d).{8,}', title: 'At least 8 characters, with a number and a capital letter'
        }),
        select('Role', 'role', [['Member', 'Member'], ['Admin', 'Admin']]),
        submit('Save'));
    ajaxForm(form, 'users.php?action=create', (data, box) => {
        form.reset();
        show(box, data.message);
    });
    return [heading('New User'), form];
}

async function newContactPage() {
    const { users } = await api('users.php?action=names');
    const same = list => list.map(item => [item, item]);
    const form = el('form', { className: 'card grid' },
        select('Title', 'title', same(['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'])),
        el('span'),
        field('First Name', 'firstname', { maxLength: 50 }),
        field('Last Name', 'lastname', { maxLength: 50 }),
        field('Email', 'email', { type: 'email', maxLength: 100 }),
        field('Telephone', 'telephone', { type: 'tel', maxLength: 20 }),
        field('Company', 'company', { maxLength: 100 }),
        select('Type', 'type', same(['Sales Lead', 'Support'])),
        select('Assigned To', 'assigned_to', users.map(u => [u.id, `${u.firstname} ${u.lastname}`])),
        submit('Save'));
    ajaxForm(form, 'contacts.php?action=create', (data, box) => {
        form.reset();
        show(box, data.message);
    });
    return [heading('New Contact'), form];
}

async function contactPage(id) {
    let { contact } = await api('contacts.php?action=view&id=' + id);
    const header = el('div');
    const details = el('div', { className: 'card grid' });
    const notes = el('div');
    const status = message();

    async function change(action, extra, button) {
        const body = new FormData();
        body.set('id', contact.id);
        Object.entries(extra).forEach(([key, value]) => body.set(key, value));
        button.disabled = true;
        try {
            ({ contact } = await api('contacts.php?action=' + action, body));
            draw();
            show(status, 'Contact updated.');
        } catch (error) {
            button.disabled = false;
            show(status, error.message, true);
        }
    }

    function draw() {
        const other = contact.type === 'Support' ? 'Sales Lead' : 'Support';
        header.replaceChildren(heading(`${contact.title}. ${contact.firstname} ${contact.lastname}`,
            el('div', { className: 'actions' },
                el('button', { type: 'button', className: 'assign', onclick: e => change('assign', {}, e.target) }, 'Assign to me'),
                el('button', { type: 'button', className: 'switch', onclick: e => change('type', { type: other }, e.target) }, 'Switch to ' + other))),
            el('p', { className: 'muted' }, `Created on ${formatDate(contact.created_at)} by ${contact.creator_name}`),
            el('p', { className: 'muted' }, `Updated on ${formatDate(contact.updated_at)}`));
        details.replaceChildren(...[
            ['Email', contact.email], ['Telephone', contact.telephone], ['Company', contact.company],
            ['Assigned To', contact.assigned_name], ['Type', contact.type]
        ].map(([label, value]) => el('div', {}, el('span', { className: 'muted' }, label), el('div', {}, value))));
    }

    async function loadNotes() {
        const data = await api('notes.php?contact_id=' + contact.id);
        notes.replaceChildren(...data.notes.map(n => el('article', {},
            el('strong', {}, `${n.firstname} ${n.lastname}`),
            el('p', { className: 'comment' }, n.comment),
            el('small', { className: 'muted' }, formatDate(n.created_at)))));
    }

    const form = el('form', {},
        el('input', { type: 'hidden', name: 'contact_id', value: contact.id }),
        el('label', {}, `Add a note about ${contact.firstname}`,
            el('textarea', { name: 'comment', rows: 4, required: true, maxLength: 5000, placeholder: 'Enter details here' })),
        submit('Add Note'));
    ajaxForm(form, 'notes.php?action=create', async (data, box) => {
        form.reset();
        ({ contact } = await api('contacts.php?action=view&id=' + contact.id));
        draw();
        await loadNotes();
        show(box, data.message);
    });

    draw();
    await loadNotes();
    return [header, status, details, el('section', { className: 'card' }, el('h2', {}, 'Notes'), notes, form)];
}

/* ---------- Router: the hash changes, the browser never reloads ---------- */

async function route() {
    const current = ++renderId;
    nav.hidden = !user;
    if (!user) {
        app.replaceChildren(loginPage());
        return;
    }
    document.getElementById('users-link').hidden = user.role !== 'Admin';

    const [, page = 'dashboard', id] = location.hash.split('/');
    const pages = { dashboard: dashboardPage, 'new-contact': newContactPage, contacts: () => contactPage(Number(id)) };
    if (user.role === 'Admin') {
        pages.users = usersPage;
        pages['new-user'] = newUserPage;
    }

    try {
        const content = await (pages[page] || dashboardPage)();
        if (current === renderId) {
            app.replaceChildren(...[content].flat().filter(Boolean));
        }
    } catch (error) {
        if (current === renderId && user) {
            app.replaceChildren(el('p', { className: 'message error' }, error.message));
        }
    }
}

document.getElementById('logout').addEventListener('click', async () => {
    try {
        await api('auth.php?action=logout', new FormData());
    } catch (error) {
        alert(error.message);
        return;
    }
    user = csrf = null;
    history.replaceState(null, '', location.pathname);
    route();
});

window.addEventListener('hashchange', route);

(async () => {
    try {
        ({ user, csrf } = await api('auth.php?action=me'));
        route();
    } catch (error) {
        app.replaceChildren(el('p', { className: 'message error' }, error.message));
    }
})();
