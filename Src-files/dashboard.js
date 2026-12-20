// ===== dashboard.js =====

const USE_MOCK = false;

const CURRENT_USER_ID = 1; // fake logged-in user (mock mode only)

const MOCK_CONTACTS = [
  { id: 1, title: 'Mr',  firstname: 'Michael', lastname: 'Scott',   email: 'michael.scott@paper.co',  company: 'The Paper Company',   type: 'Sales Lead', assigned_to: 1 },
  { id: 2, title: 'Mr',  firstname: 'Dwight',  lastname: 'Shrute',  email: 'dwight.schrute@paper.co', company: 'The Paper Company',   type: 'Support',    assigned_to: 2 },
  { id: 3, title: 'Ms',  firstname: 'Pam',     lastname: 'Beesley', email: 'pam.beesley@dunder.co',   company: 'Dunder Mifflin',      type: 'Support',    assigned_to: 1 },
  { id: 4, title: 'Ms',  firstname: 'Angela',  lastname: 'Martin',  email: 'angela.martin@vance.co',  company: 'Vance Refrigeration', type: 'Sales Lead', assigned_to: 2 }
];

// Gets contacts from mock data or from the PHP file
async function getContacts(filter) {
  if (USE_MOCK) {
    return MOCK_CONTACTS.filter(c =>
      filter === 'sales'   ? c.type === 'Sales Lead' :
      filter === 'support' ? c.type === 'Support' :
      filter === 'mine'    ? c.assigned_to === CURRENT_USER_ID : true
    );
  }

  const res = await fetch('get_contacts.php?filter=' + encodeURIComponent(filter));
  if (res.status === 401) {
    window.location.href = 'login.php'; // not logged in
    return [];
  }
  return res.json();
}

// Builds the table rows
async function loadContacts(filter = 'all') {
  const tbody = document.querySelector('#contacts-body');
  tbody.innerHTML = '';

  let contacts = [];
  try {
    contacts = await getContacts(filter);
  } catch (err) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 5;
    td.textContent = 'Could not load contacts. Please try again.';
    tr.appendChild(td);
    tbody.appendChild(tr);
    return;
  }

  // Empty state
  if (contacts.length === 0) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 5;
    td.textContent = 'No contacts found.';
    tr.appendChild(td);
    tbody.appendChild(tr);
    return;
  }

  contacts.forEach(c => {
    const tr = document.createElement('tr');
    const detailsUrl = 'Contact-details.html?id=' + Number(c.id);

    // Name (clickable)
    const nameTd = document.createElement('td');
    const nameLink = document.createElement('a');
    nameLink.href = detailsUrl;
    nameLink.textContent = `${c.title} ${c.firstname} ${c.lastname}`;
    nameTd.appendChild(nameLink);
    tr.appendChild(nameTd);

    // Email + Company
    [c.email, c.company].forEach(text => {
      const td = document.createElement('td');
      td.textContent = text;
      tr.appendChild(td);
    });

    // Type badge
    const typeTd = document.createElement('td');
    const badge = document.createElement('span');
    badge.className = 'badge ' + (c.type === 'Sales Lead' ? 'sales' : 'support');
    badge.textContent = c.type;
    typeTd.appendChild(badge);
    tr.appendChild(typeTd);

    // View link
    const viewTd = document.createElement('td');
    const view = document.createElement('a');
    view.href = detailsUrl;
    view.textContent = 'View';
    viewTd.appendChild(view);
    tr.appendChild(viewTd);

    tbody.appendChild(tr);
  });
}

// Filter links: All / Sales Leads / Support / Assigned to me
document.querySelectorAll('[data-filter]').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('[data-filter]').forEach(l => l.classList.remove('active'));
    link.classList.add('active');
    loadContacts(link.dataset.filter);
  });
});

// Load everything when the page opens
document.addEventListener('DOMContentLoaded', () => loadContacts('all'));

// Logout: call logout.php, then go to the login page
const logoutLink = document.querySelector('#logout-link');
if (logoutLink) {
  logoutLink.addEventListener('click', async e => {
    e.preventDefault();
    try {
      await fetch('logout.php');
    } catch (err) {
      // even if the request fails, still send them to login
    }
    window.location.href = 'login.php';
  });
}
