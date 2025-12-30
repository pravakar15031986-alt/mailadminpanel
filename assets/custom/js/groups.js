function setupUsersPage() {
    let groupsList = [];
    try {
        const raw = document.getElementById("allGroupsData")?.value;
        groupsList = JSON.parse(raw) || [];
    } catch (e) {
        console.warn("User data not valid:", e);
    }

    if ($('#example3').length) {
        $('#example3').DataTable({
         "responsive": false,
         "lengthChange": true,
         "autoWidth": false,
         "scrollX": true,
        });
    }
    // Initialize the table with DataTables
    if ($('#group_members_table').length) {
        $('#group_members_table').DataTable({
         "responsive": false,
         "lengthChange": true,
         "autoWidth": false,
         "scrollX": true,
        });
    }
    $('#usersOfManageGroup').select2();

    uploadnewdesign();
}
// Prevent DataTables alert popups
$.fn.dataTable.ext.errMode = function (settings, helpPage, message) {
    console.error("DataTables Error:", message);
};


function openGroupCreateForm() {
    ajaxRequest('GET', "./manage/groups.php?form_name=create", null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Add Group";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}
function openGroupImportForm() {
    ajaxRequest('GET', "./manage/groups.php?form_name=import_form", null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Import List of groups";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}

function openGroupEditModal(uid) {
    ajaxRequest('GET', `./manage/groups.php?form_name=edit&uid=${uid}`, null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Manage Members";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                $('#usersOfManageGroup').select2();
                
                if ($('#group_members_table').length) {
                    $('#group_members_table').DataTable({ "responsive": false, "lengthChange": true, "autoWidth": false, "scrollX": true, });
                }

                setTimeout(() => {
                    hideloader();
                }, 500);
            }, 100);
            
        }
    });
}

function confirmGroupDelete(uid) {
    Swal.fire({
        title: "Are you sure?",
        text: `Do You wan't to Delete this Group (${uid}) ?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, delete it!"
    }).then((result) => {
        if (result.isConfirmed) {
            console.log("Delete Reqest Through AJax needs to be implemented, Once done will close.")
            setTimeout(() => {
                Swal.fire({
                    title: "Deleted!",
                    text: "Your Group has been deleted.",
                    icon: "success"
                });
                document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#groups' } }));

            }, 100);
        }
    });
}


// Below Are Laready Integrated Methods

function createGroupSubmit(form){
    event.preventDefault();
    const groupNameField = form.querySelector('#editGroupCname');

    const group = groupNameField.value.trim();

    clearFieldError(groupNameField);
    if (!group) {
        showFieldError(groupNameField, "Group Name is required");
        setTimeout(() => {
            clearFieldError(groupNameField);
        }, 3000);
        return false; // Prevent default form submission
    }
    const formData = new FormData(form);
    formData.append('action', 'create_group');
    formsvloaderShow();
    fetch('./manage/groups.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Group Created!',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#groups' } }));
                // location.reload(); // Refresh to show updated alias
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Failed to Create Group',
                text: data.message
            });
        }
    })
    .catch(error => {
        console.error('Group Add Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Request Failed',
            text: 'An unexpected error occurred. Please try again later.'
        });
    });

    return false; // Prevent default form submission
}
function addUserToGroup(form){
    event.preventDefault();
    const formData = new FormData(form);
    formData.append('action', 'add_user_to_group');

    fetch('./manage/groups.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'User Added to Group!',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                // document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#groups' } }));
                location.reload(); // Refresh to show updated alias
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Failed to Add user into Group',
                text: data.message
            });
        }
    })
    .catch(error => {
        console.error('User to Group Add Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Request Failed',
            text: 'An unexpected error occurred. Please try again later.'
        });
    });

    return false; // Prevent default form submission
}

function addMultiUsersToGroup(form){
    event.preventDefault();



    const file = document.getElementById('fileGroup').files[0];
    if (!file) return alert("Please select a file");
    const currentGroup = document.getElementById('GroupForBulkAddMembers').value;
    if (!currentGroup) return alert("Please Seleact A group!");

    const formData = new FormData();
    formData.append('file', file);
    formData.append('groupMail', currentGroup);
    formData.append('action', 'add_multiple_users_to_group');
    
    // formsvloaderShow();
    
    fetch('./manage/groups.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'User Added to Group!',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                // document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#groups' } }));
                location.reload(); // Refresh to show updated alias
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Failed to Add user into Group',
                text: data.message
            });
        }
    })
    .catch(error => {
        console.error('User to Group Add Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Request Failed',
            text: 'An unexpected error occurred. Please try again later.'
        });
    });

    return false; // Prevent default form submission
}
function confirmMemberDelete(groupMail, uid) {
    Swal.fire({
        title: "Are you sure?",
        text: `Do you want to remove this (${uid}) from Group  (${groupMail})?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: `Yes, remove it!`
    }).then((result) => {
        if (result.isConfirmed) {
            // Ajax call to backend
            fetch('./manage/groups.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    uid: uid,
                    groupMail: groupMail,
                    action: 'remove_user_from_group',
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: "Removed!",
                        text: `Account (${uid}) has been removed from group (${groupMail}) successfully.`,
                        icon: "success"
                    }).then(() => {
                        // document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#groups' } }));
                        location.reload(); // optionally reload to reflect status change
                    });
                } else {
                    Swal.fire({
                        title: "Error!",
                        text: data.message || "Operation failed.",
                        icon: "error"
                    });
                }
            })
            .catch(() => {
                Swal.fire({
                    title: "Error!",
                    text: "Network or server error. Please try again.",
                    icon: "error"
                });
            });
        }
    });
}

function confirmGroupDelete(groupMail) {
    Swal.fire({
        title: "Are you sure?",
        text: `Do you want to remove this Group  (${groupMail})?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: `Yes, remove it!`
    }).then((result) => {
        if (result.isConfirmed) {
            // Ajax call to backend
            fetch('./manage/groups.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    groupMail: groupMail,
                    action: 'remove_group',
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: "Removed!",
                        text: ` Group ${groupMail} deleted successfully.`,
                        icon: "success"
                    }).then(() => {
                        document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#groups' } }));
                        // location.reload(); // optionally reload to reflect status change
                    });
                } else {
                    Swal.fire({
                        title: "Error!",
                        text: data.message || "Operation failed.",
                        icon: "error"
                    });
                }
            })
            .catch(() => {
                Swal.fire({
                    title: "Error!",
                    text: "Network or server error. Please try again.",
                    icon: "error"
                });
            });
        }
    });
}


function openGroupManagePage(groupMail) {
    console.log("Open Group Manage Page for: ", groupMail);
    renderTarget('#manage_group', groupMail);
    location.hash = `manage_group:${groupMail}`;
}
//Utilities 
function showFieldError(field, message) {
    clearFieldError(field);

    const error = document.createElement('div');
    error.className = 'text-danger small mt-1';
    error.textContent = message;
    field.classList.add('is-invalid');
    field.parentNode.appendChild(error);
}

function clearFieldError(field) {
    field.classList.remove('is-invalid');
    const error = field.parentNode.querySelector('.text-danger');
    if (error) error.remove();
}


// upload csv new design js start
function uploadnewdesign() {
    const fileInput = $('#fileGroup');
    const uploadArea = $('#upload-area');

    $('#showImpfmarea').click(function () {
        $('#addMulitipleUsersToGroupForm').show();
        $('#showImpfmarea').hide();
    });

    $('#hideImpfmarea').click(function () {
        $('#addMulitipleUsersToGroupForm').hide();
        $('#showImpfmarea').show();
    });

    $('#chooseFile').click(function (e) {
        e.preventDefault();
        $('.mainfileimprtbtns').hide();
        $('#progressSection').hide();
        fileInput.click();
    });

    uploadArea.on('dragover', function (e) {
        e.preventDefault();
        uploadArea.addClass('dragover');
    });

    uploadArea.on('dragleave', function () {
        uploadArea.removeClass('dragover');
    });

    uploadArea.on('drop', function (e) {
        e.preventDefault();
        uploadArea.removeClass('dragover');
        const file = e.originalEvent.dataTransfer.files[0];
        handleFile(file);
    });

    fileInput.on('change', function () {
        const file = this.files[0];
        handleFile(file);
    });

    // Formats file size into Bytes, KB, or MB
    function formatFileSize(bytes) {
        if (bytes < 1024) {
            return bytes + ' bytes';
        } else if (bytes < 1024 * 1024) {
            return (bytes / 1024).toFixed(1) + ' KB';
        } else {
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }
    }

    function handleFile(file) {
        if (!file) return;

        const maxSizeMB = 25;
        const validTypes = ['text/csv', 'application/vnd.ms-excel'];

        if (!validTypes.includes(file.type)) {
            alert('Invalid file format. Please upload a CSV file.');
            return;
        }

        const fileSizeMB = file.size / (1024 * 1024);
        if (fileSizeMB > maxSizeMB) {
            alert('File exceeds maximum size of 25MB.');
            return;
        }

        $('#fileName').text(file.name);
        $('#fileSize').text(formatFileSize(file.size));
        $('#progressSection').show();
        simulateProgress();
    }

    function simulateProgress() {
        let progress = 0;
        const interval = setInterval(() => {
            if (progress >= 100) {
                clearInterval(interval);
            } else {
                progress += 5;
                $('#progressBar')
                    .css('width', progress + '%')
                    .attr('aria-valuenow', progress)
                    .text(progress + '%');
                $('.mainfileimprtbtns').show();
            }
        }, 100);
    }
}
// upload csv new design js end