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
