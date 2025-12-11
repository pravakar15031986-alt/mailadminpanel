document.getElementById('profile-tab').addEventListener('click', function () {
    document.getElementById('createBtn').style.display = 'inline-block';
});

document.getElementById('env-tab').addEventListener('click', function () {
    document.getElementById('createBtn').style.display = 'none';
});

isInitalizedDatatable = true;
function setupSettingUsersPage() {
 if(!isInitalizedDatatable){
    if ($('#usersProfileTable').length) {
        $('#usersProfileTable').DataTable({
        "responsive": false,
        "lengthChange": true,
        "autoWidth": false,
        "scrollX": true,
        });
    }
    isInitalizedDatatable = true;
 }
}


var isBlurred   = true;
function toggleBlur(event){
    const toggleBtn = document.getElementById('toggleLdapBlur');
    const ldapFields = document.getElementById('ldapConfigFields');
    const imapFields = document.getElementById('imapConfigFields');
    const envFields = document.getElementById('envConfigFields');
    const apiRequest = document.getElementById('apiReqlistFields');
    // const dbConfig = document.getElementById('dbConfigFilds');
    isBlurred = !isBlurred;
    if (isBlurred) {
        ldapFields.classList.add('blurred');
        imapFields.classList.add('blurred');
        envFields.classList.add('blurred');
        apiRequest.classList.add('blurred');
        // dbConfig.classList.add('blurred');
        toggleBtn.textContent = 'Show';
    } else {
        ldapFields.classList.remove('blurred');
        imapFields.classList.remove('blurred');
        envFields.classList.remove('blurred');
        apiRequest.classList.remove('blurred');
        // dbConfig.classList.remove('blurred');
        toggleBtn.textContent = 'Hide';
    }
};

function submitEnvUpdateForm(form){
    event.preventDefault();
     const formData = new FormData(form);
     return fetch('./manage/settings.php', {
        method: 'POST',
        body: formData,
    }).then(response => response.text().then(text => ({ ok: response.ok, text })))
    .then(({ ok, text }) => {
        if (ok) {
            Swal.fire({
                icon: 'success',
                title: 'ENV Updated.',
                text: text,
                confirmButtonColor: '#3085d6'
            });
            form.reset();
            document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#settings' } }));
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Failed to Update ENV.',
                text: text || 'Something went wrong.',
                confirmButtonColor: '#d33'
            });
        }
    })
    .catch(error => {
        console.error('Error creating user:', error);
        Swal.fire({
            icon: 'error',
            title: 'Request Failed',
            text: 'An unexpected error occurred. Check console.',
            confirmButtonColor: '#d33'
        });
    });
    return false;
}

function openCreateUserProfileForm() {
    ajaxRequest('GET', "./manage/settings.php?form_name=create", null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Add Profile User";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}

function createProfileUserFormSubmit(form){
    event.preventDefault();
    const formData = new FormData(form);
    formData.append('action', 'ADD_REPLACE_USER');

    fetch('./manage/settings.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => {
        // You can use response.ok to check HTTP status (e.g. 200, 500)
        return response.text().then(text => ({ ok: response.ok, text }));
    })
    .then(({ ok, text }) => {
        if (ok) {
            Swal.fire({
                icon: 'success',
                title: 'User Added / Replaced',
                text: text,
                confirmButtonColor: '#3085d6'
            });
            form.reset();
            document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#settings' } }));
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Failed to Add / Update User',
                text: text || 'Something went wrong.',
                confirmButtonColor: '#d33'
            });
        }
    })
    .catch(error => {
        console.error('Error creating user:', error);
        Swal.fire({
            icon: 'error',
            title: 'Request Failed',
            text: 'An unexpected error occurred. Check console.',
            confirmButtonColor: '#d33'
        });
    });

    return false;
}

function confirmProfileUserDelete(key) {
    Swal.fire({
        title: "Are you sure?",
        text: `This will permanently delete this Profile User with key (${key}) from credentials.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#aaa",
        confirmButtonText: "Yes, delete it!"
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('./manage/settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    key: key,
                    action: 'DELETE_PROFILE_USER'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire("Deleted!", data.message, "success");
                    document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#settings' } }));
                } else {
                    Swal.fire("Error!", data.message, "error");
                }
            })
            .catch(() => {
                Swal.fire("Error!", "Network or server error", "error");
            });
        }
    });
}
