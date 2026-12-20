// Load users into the Assigned To dropdown.
document.addEventListener('DOMContentLoaded', function () {
    const assignedTo = document.getElementById('assigned_to');

    if (assignedTo) {
        fetch('dolphins.php?action=get_users')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.users.forEach(user => {
                        const option = document.createElement('option');

                        option.value = user.id;
                        option.textContent = user.firstname + ' ' + user.lastname;

                        assignedTo.appendChild(option);
                    });
                }
            })
            .catch(error => {
                console.error('Error loading users:', error);
            });
    }
});

// Submit the contact form without refreshing the page.
const contactForm = document.getElementById('add-contact-form');

if (contactForm) {
    contactForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const formData = new FormData(contactForm);
        const contactData = Object.fromEntries(formData.entries());

        fetch('dolphins.php?action=add_contact', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(contactData)
        })
        .then(response => response.json())
        .then(data => {
            const message = document.getElementById('form-message');

            message.textContent = data.message;

            if (data.success) {
                contactForm.reset();
            }
        })
        .catch(error => {
            console.error('Error saving contact:', error);
            document.getElementById('form-message').textContent =
                'An error occurred while saving the contact.';
        });
    });
}
