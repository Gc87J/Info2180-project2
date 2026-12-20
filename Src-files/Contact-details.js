// Contact Details + Notes (no page refreshes; uses fetch like app.js)

document.addEventListener('DOMContentLoaded', function () {
    const params = new URLSearchParams(window.location.search);
    const contactId = parseInt(params.get('id'), 10);

    const pageMessage = document.getElementById('page-message');
    const noteMessage = document.getElementById('note-message');
    const assignBtn = document.getElementById('assign-btn');
    const switchBtn = document.getElementById('switch-btn');
    const noteForm = document.getElementById('add-note-form');

    let currentType = '';

    if (!contactId) {
        pageMessage.textContent = 'No contact selected. Go back to the dashboard and choose a contact.';
        return;
    }

    // ---------- helpers ----------
    function formatDate(value) {
        if (!value) return '';
        const date = new Date(value.replace(' ', 'T'));
        return isNaN(date) ? value : date.toLocaleString('en-US', {
            month: 'long', day: 'numeric', year: 'numeric',
            hour: 'numeric', minute: '2-digit'
        });
    }

    function postJSON(action, body) {
        return fetch('dolphins.php?action=' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        }).then(response => response.json());
    }

    // ---------- load contact ----------
    function loadContact() {
        fetch('dolphins.php?action=get_contact&id=' + contactId)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    pageMessage.textContent = data.message;
                    return;
                }

                const c = data.contact;
                currentType = c.type;

                // textContent (not innerHTML) so user data is never run as HTML
                document.getElementById('contact-name').textContent =
                    c.title + ' ' + c.firstname + ' ' + c.lastname;
                document.getElementById('contact-created').textContent =
                    'Created on ' + formatDate(c.created_at) + ' by ' + c.created_by_name;
                document.getElementById('contact-updated').textContent =
                    'Updated on ' + formatDate(c.updated_at);
                document.getElementById('contact-email').textContent = c.email;
                document.getElementById('contact-telephone').textContent = c.telephone;
                document.getElementById('contact-company').textContent = c.company;
                document.getElementById('contact-assigned').textContent =
                    c.assigned_name || 'Unassigned';
                document.getElementById('note-label').textContent =
                    'Add a note about ' + c.firstname;

                switchBtn.textContent =
                    currentType === 'Support' ? 'Switch to Sales Lead' : 'Switch to Support';
            })
            .catch(error => {
                console.error('Error loading contact:', error);
                pageMessage.textContent = 'Could not load this contact.';
            });
    }

    // ---------- load notes ----------
    function loadNotes() {
        fetch('dolphins.php?action=get_notes&contact_id=' + contactId)
            .then(response => response.json())
            .then(data => {
                const list = document.getElementById('notes-list');
                list.textContent = '';

                if (!data.success) {
                    list.textContent = data.message;
                    return;
                }

                if (data.notes.length === 0) {
                    list.textContent = 'No notes yet. Add the first one below.';
                    return;
                }

                data.notes.forEach(note => {
                    const item = document.createElement('article');
                    item.className = 'note';

                    const author = document.createElement('strong');
                    author.textContent = note.author;

                    const comment = document.createElement('p');
                    comment.textContent = note.comment;

                    const date = document.createElement('small');
                    date.textContent = formatDate(note.created_at);

                    item.append(author, comment, date);
                    list.appendChild(item);
                });
            })
            .catch(error => {
                console.error('Error loading notes:', error);
                document.getElementById('notes-list').textContent = 'Could not load notes.';
            });
    }

    // ---------- Assign to me ----------
    assignBtn.addEventListener('click', function () {
        postJSON('assign_to_me', { contact_id: contactId })
            .then(data => {
                pageMessage.textContent = data.message;
                if (data.success) loadContact();
            })
            .catch(() => { pageMessage.textContent = 'Could not assign the contact.'; });
    });

    // ---------- Switch type ----------
    switchBtn.addEventListener('click', function () {
        postJSON('switch_type', { contact_id: contactId })
            .then(data => {
                pageMessage.textContent = data.message;
                if (data.success) loadContact();
            })
            .catch(() => { pageMessage.textContent = 'Could not change the contact type.'; });
    });

    // ---------- Add note ----------
    noteForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const comment = document.getElementById('note-comment').value.trim();

        if (comment === '') {
            noteMessage.textContent = 'Please enter a note before saving.';
            return;
        }

        postJSON('add_note', { contact_id: contactId, comment: comment })
            .then(data => {
                noteMessage.textContent = data.message;
                if (data.success) {
                    noteForm.reset();
                    loadNotes();
                    loadContact(); // refreshes "Updated on"
                }
            })
            .catch(() => { noteMessage.textContent = 'An error occurred while saving the note.'; });
    });

    // ---------- Logout: destroy the session, then go to the login screen ----------
    document.getElementById('logout-link').addEventListener('click', function (event) {
        event.preventDefault();
        fetch('dolphins.php?action=logout')
            .finally(() => { window.location.href = 'User-login.html'; });
    });

    loadContact();
    loadNotes();
});