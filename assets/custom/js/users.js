
// Only Saearch when not typing for 500 ms
// function setupUsersPage() {
//     var debounceTimer;
//     var table = $('#example3').DataTable({
//         processing: true,
//         serverSide: true,
//         responsive: false,
//         lengthChange: true,
//         autoWidth: false,
//         scrollX: true,
//         pageLength: 10,
//         ajax: {
//             url: BASE_PATH+'manage/users_ajax.php',
//             type: 'POST'
//         }
//     });

//     $('#example3_filter input').off();

//     // Add debounced event for search input
//     $('#example3_filter input').on('input', function() {
//         clearTimeout(debounceTimer);
//         var query = this.value;
//         debounceTimer = setTimeout(function() {
//             table.search(query).draw();
//         }, 500); // 500ms debounce delay
//     });
// }


// function formatName(value) {
//     // Allow only letters
//     value = value.replace(/[^a-zA-Z]/g, ""); // remove numbers & special chars
//     value = value.toLowerCase();              // all lowercase

//     if (!value) return "";

//     return value.charAt(0).toUpperCase() + value.slice(1);
// }

// function updateEmail() {
//     let firstName = $("#editUsergivenName").val();
//     let lastName = $("#editUserSurname").val();

//     firstName = formatName(firstName);
//     lastName = formatName(lastName);

//     $("#editUsergivenName").val(firstName);
//     $("#editUserSurname").val(lastName);

//     if (firstName && lastName) {
//         $("#editUseruserid").val(
//             firstName.toLowerCase() + "." + lastName.toLowerCase()
//         );
//     } else {
//         $("#editUseruserid").val("");
//     }
// }



// Only Saearch When Enter is pressed
function setupUsersPage() {
    var table = $('#example3').DataTable({
        processing: true,
        serverSide: true,
        responsive: false,
        lengthChange: true,
        autoWidth: false,
        scrollX: true,
        pageLength: 10,
        ajax: {
            url: BASE_PATH+'manage/users_ajax.php',
            type: 'POST'
        }
    });

    // Disable default DataTables search
    $('#example3_filter input').off();

    // Search only on Enter key press
    $('#example3_filter input').on('keypress', function (e) {
        if (e.which === 13) { // 13 is the Enter key
            var query = this.value.trim();
            table.search(query).draw();
        }
    });


    // $("#editUsergivenName, #editUserSurname").on("input", updateEmail);
}


function togleviewthis(el) {
    $(el).toggleClass("fa-eye fa-eye-slash");

    let input = $(el).siblings("input");

    if (input.attr("type") === "password") {
        input.attr("type", "text");
    } else {
        input.attr("type", "password");
    }
}

function openCreateForm() {
    ajaxRequest('GET', "./manage/users.php?form_name=create", null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Add User";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}
function openImportForm() {
    renderTarget('#import_users');
    location.hash = `import_users`;
    // ajaxRequest('GET', "./manage/users.php?form_name=import_form", null, (err, res) => {
    //     if (err) {
    //         console.log('Request failed:', err);
    //         setTimeout(() => {
    //             hideloader();
    //         }, 200);
    //     } else {
    //         document.getElementById("modalTitle").innerHTML = "Import List of Users";
    //         document.getElementById("modalBody").innerHTML = res.responseText;
    //         setTimeout(() => {
    //             hideloader();
    //         }, 500);
    //     }
    // });
}

function openUserEditModal(uid) {
    ajaxRequest('GET', `./manage/users.php?form_name=edit&uid=${uid}`, null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Edit User";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}
function openUserEditQuotaModal(uid, Quota) {
    ajaxRequest('GET', `./manage/users.php?form_name=quota&uid=${uid}&quota=${btoa(Quota)}`, null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Edit User Quota";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}
function openManageAlaiasModal(uid, aliases) {
    ajaxRequest('GET', `./manage/users.php?form_name=alias&uid=${uid}&aliases=${aliases}`, null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Manage User Aliases";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}
function openUserChangePasswordModal(uid) {
    ajaxRequest('GET', `./manage/users.php?form_name=change_password&uid=${uid}`, null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Change User's Password";
            document.getElementById("modalBody").innerHTML = res.responseText;
            setTimeout(() => {
                hideloader();
            }, 500);
        }
    });
}

function cropProfile_Image() {
    let cropper;
    const $cropContainer = $('#crop-container');

    // Handle image upload
    $('#inputImage').on('change', function (e) {
        const files = e.target.files;
        if (files && files.length > 0) {
            const file = files[0];
            const url = URL.createObjectURL(file);

            // Remove old image and cropper if any
            $cropContainer.empty();
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }

            // Create image element
            const img = $('<img>').attr('src', url).appendTo($cropContainer);

            // Wait for image to load before initializing cropper
            img.on('load', function () {
                cropper = new Cropper(img[0], {
                    viewMode: 1,
                    aspectRatio: 1,
                    autoCropArea: 1,
                    movable: true,
                    zoomable: true,
                    scalable: false,
                    rotatable: false,
                    background: false,
                    minCropBoxWidth: 300,
                    minCropBoxHeight: 300,
                    cropBoxResizable: false,
                    cropBoxMovable: false,
                    dragMode: 'move',
                    ready: function () {
                        // Set crop box to exactly 300x300 and disable resizing/moving crop box
                        cropper.setCropBoxData({
                            left: 0,
                            top: 0,
                            width: 300,
                            height: 300
                        });
                    }
                });

                //   $('#cropBtn').prop('disabled', false);
                $('#cropBtn').show();

            });
        }
    });

    // Handle crop button click
    $('#cropBtn').on('click', function () {
        if (!cropper) return;

        // Get cropped canvas of size 300x300
        const canvas = cropper.getCroppedCanvas({
            width: 300,
            height: 300,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        // Show result
        const dataURL = canvas.toDataURL('image/png');
        $('#result').html('<img id="croppedImagePreviewFinal" src="' + dataURL + '" />');
        $('#changePhotoSubmit').show();
    });
}

function openChangePhoto(uid, element) {
    ajaxRequest('GET', `./manage/users.php?form_name=change_photo&uid=${uid}`, null, (err, res) => {
        if (err) {
            console.log('Request failed:', err);
            setTimeout(() => {
                hideloader();
            }, 200);
        } else {
            document.getElementById("modalTitle").innerHTML = "Change User's Photo";
            document.getElementById("modalBody").innerHTML = res.responseText;
            let wrapperdiv = document.createElement("div");
            wrapperdiv.classList.add('existing_preview_container');
            wrapperdiv.id = 'existing_preview_container';
            let clonedImg = element.cloneNode(true);

            // Remove unwanted attributes
            clonedImg.removeAttribute('onclick');
            clonedImg.removeAttribute('data-bs-toggle');
            clonedImg.removeAttribute('data-bs-target');

            // Append the cleaned clone to the wrapper
            wrapperdiv.appendChild(clonedImg);
            document.getElementById("modalBody").appendChild(wrapperdiv);

            setTimeout(() => {
                cropProfile_Image();
                hideloader();
            }, 500);
        }
    });
}
function toggleUserLock(uid, toggleType) {
    Swal.fire({
        title: "Are you sure?",
        text: `Do you want to ${toggleType ? 'Lock' : 'Unlock'} this account (${uid})?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: `Yes, ${toggleType ? 'Lock' : 'Unlock'} it!`
    }).then((result) => {
        if (result.isConfirmed) {
            // Ajax call to backend
            fetch('./manage/users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    uid: uid,
                    lock: toggleType ? '1' : '0',  // 1 = lock, 0 = unlock
                    action: 'toggleLock',
                })
            })
                .then(res => res.text()) // handle both JSON and plain text
                .then(text => {
                    let data;
                    try {
                        // Try parsing JSON if possible
                        data = JSON.parse(text);
                    } catch {
                        // Fallback for plain text responses
                        const success = text.toLowerCase().includes("success");
                        data = { success: success, message: text };
                    }

                    if (data.success) {
                        Swal.fire({
                            title: toggleType ? "Locked!" : "Unlocked!",
                            text: data.message || `Account (${uid}) has been ${toggleType ? 'locked' : 'unlocked'} successfully.`,
                            icon: "success"
                        }).then(() => {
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
                .catch(err => {
                    console.error("Fetch error:", err);
                    Swal.fire({
                        title: "Error!",
                        text: "Network or server error. Please try again.",
                        icon: "error"
                    });
                });
        }

    });
}

function confirmUserDelete(uid) {
    Swal.fire({
        title: "Are you sure?",
        text: `This will permanently delete user (${uid}) from LDAP and IMAP.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#aaa",
        confirmButtonText: "Yes, delete it!"
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('./manage/users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    uid: uid,
                    action: 'deleteUser'
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire("Deleted!", data.message, "success");
                        document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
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

function confirmAliasDelete(uid, aliasEmail) {
    Swal.fire({
        title: "Are you sure?",
        text: `Do you want to delete this alias (${aliasEmail}) from user (${uid})?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, delete it!"
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('./manage/users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    uid: uid,
                    aliasname: aliasEmail,
                    action: 'removeAlias'
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: "Deleted!",
                            text: `Alias (${aliasEmail}) has been removed successfully.`,
                            icon: "success"
                        }).then(() => {
                            document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
                            // Optional: Reload the alias list or table
                            // location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: "Error!",
                            text: data.message || "Failed to delete alias.",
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

// Form SUbmits

// function createUserFormSubmit(form) {
//     event.preventDefault();

//     const formData = new FormData(form);
//     formData.append('action', 'createUser');

//     fetch('./manage/users.php', {
//         method: 'POST',
//         body: formData,
//     })
//     .then(response => {
//         // You can use response.ok to check HTTP status (e.g. 200, 500)
//         return response.text().then(text => ({ ok: response.ok, text }));
//     })
//     .then(({ ok, text }) => {
//         if (ok) {
//             Swal.fire({
//                 icon: 'success',
//                 title: 'User Created',
//                 text: text,
//                 confirmButtonColor: '#3085d6'
//             });
//             form.reset();
//         } else {
//             Swal.fire({
//                 icon: 'error',
//                 title: 'Failed to Create User',
//                 text: text || 'Something went wrong.',
//                 confirmButtonColor: '#d33'
//             });
//         }
//     })
//     .catch(error => {
//         console.error('Error creating user:', error);
//         Swal.fire({
//             icon: 'error',
//             title: 'Request Failed',
//             text: 'An unexpected error occurred. Check console.',
//             confirmButtonColor: '#d33'
//         });
//     });

//     return false;
// }







function updateUserFormSubmit(form) {
    event.preventDefault();

    const uidField = form.querySelector('#updateUserUid');
    const firstNameField = form.querySelector('#updateUsergivenName');
    const surnameField = form.querySelector('#updateUserSurname');
    const commonnmField = form.querySelector('#updateUserCname');
    const usderdesigField = form.querySelector('#updateUserDesig');
    const userdepartField = form.querySelector('#updateUserDept');
    const usermobField = form.querySelector('#updateUserMnumber');


    const uid = uidField.value.trim();
    const firstName = firstNameField.value.trim();
    const surname = surnameField.value.trim();
    const commonname = commonnmField.value.trim();
    const userdesignation = usderdesigField.value.trim();
    const userdepartment = userdepartField.value.trim();
    const usermob = usermobField.value.trim();


    // Clear old errors
    clearFieldError(uidField);
    clearFieldError(firstNameField);
    clearFieldError(surnameField);
    clearFieldError(commonnmField);
    clearFieldError(usderdesigField);
    clearFieldError(userdepartField);
    clearFieldError(usermobField);

    let hasError = false;

    if (!firstName) {
        showFieldError(firstNameField, "First Name is required");
        setTimeout(() => clearFieldError(firstNameField), 3000);
        hasError = true;
    } else {
        let hasSpace = /\s/.test(firstName);
        let hasSpecial = /[^A-Za-z0-9]/.test(firstName);
        let hasNumberInMiddleOrStart = /[0-9].*[A-Za-z]/.test(firstName) || /^[0-9]/.test(firstName);
        let validPattern = /^[A-Za-z]+[0-9]*$/;

        if (!validPattern.test(firstName)) {
            if (hasSpace && hasSpecial && hasNumberInMiddleOrStart) {
                showFieldError(firstNameField, "Only alphabets allowed, numbers allowed only at the end, no spaces or special characters");
            } else if (hasSpace) {
                showFieldError(firstNameField, "Spaces are not allowed");
            } else if (hasSpecial) {
                showFieldError(firstNameField, "Special characters are not allowed");
            } else if (hasNumberInMiddleOrStart) {
                showFieldError(firstNameField, "Numbers are allowed only at the end");
            } else {
                showFieldError(firstNameField, "Invalid input");
            }

            setTimeout(() => clearFieldError(firstNameField), 3000);
            hasError = true;
        }
    }





    if (!surname) {
        showFieldError(surnameField, "Last Name is required");
        setTimeout(() => clearFieldError(surnameField), 3000);
        hasError = true;
    } else {
        let hasSpace = /\s/.test(surname);
        let hasSpecial = /[^A-Za-z0-9]/.test(surname);
        let hasNumberInMiddleOrStart = /[0-9].*[A-Za-z]/.test(surname) || /^[0-9]/.test(surname);
        let validPattern = /^[A-Za-z]+[0-9]*$/;

        if (!validPattern.test(surname)) {
            if (hasSpace && hasSpecial && hasNumberInMiddleOrStart) {
                showFieldError(surnameField, "Only alphabets allowed, numbers allowed only at the end, no spaces or special characters");
            } else if (hasSpace) {
                showFieldError(surnameField, "Spaces are not allowed");
            } else if (hasSpecial) {
                showFieldError(surnameField, "Special characters are not allowed");
            } else if (hasNumberInMiddleOrStart) {
                showFieldError(surnameField, "Numbers are allowed only at the end");
            } else {
                showFieldError(surnameField, "Invalid input");
            }

            setTimeout(() => clearFieldError(surnameField), 3000);
            hasError = true;
        }
    }


    if (!commonname) {
        showFieldError(commonnmField, "Common Name is required");
        setTimeout(() => {
            clearFieldError(commonnmField);
        }, 3000);
        hasError = true;
    } else if (!/^[A-Za-z][A-Za-z0-9\s]*$/.test(commonname)) {
        showFieldError(commonnmField, "Special characters are not allowed in this field");
        setTimeout(() => {
            clearFieldError(commonnmField);
        }, 3000);
        hasError = true;
    }

    if (!userdesignation) {
        showFieldError(usderdesigField, "Designation is required");
        setTimeout(() => {
            clearFieldError(usderdesigField);
        }, 3000);
        hasError = true;

    } else if (!/^(?!&)(?!.*&$)[A-Za-z.\s]+(?:&[A-Za-z.\s]+)*$/.test(userdesignation)) {
        showFieldError(
            usderdesigField,
            "Only letters, spaces and dot (.) are allowed. & is allowed only in the middle"
        );
        setTimeout(() => {
            clearFieldError(usderdesigField);
        }, 3000);
        hasError = true;
    }



    if (!userdepartment) {
        showFieldError(userdepartField, "Department is required");
        setTimeout(() => {
            clearFieldError(userdepartField);
        }, 3000);
        hasError = true;
    } else if (!/^[A-Za-z\s]+$/.test(userdepartment)) {
        showFieldError(userdepartField, "Special characters are not allowed in this field");
        setTimeout(() => {
            clearFieldError(userdepartField);
        }, 3000);
        hasError = true;
    }

    if (!usermob) {
        showFieldError(usermobField, "Mobile No. is required");
        setTimeout(() => {
            clearFieldError(usermobField);
        }, 3000);
        hasError = true;
    } else if (!/^\d{10}$/.test(usermob)) {
        showFieldError(usermobField, "Mobile No. must be exactly 10 digits with no letters or special characters");
        setTimeout(() => {
            clearFieldError(usermobField);
        }, 3000);
        hasError = true;
    }

    // Username validation
    const uidRegex = /^[a-z]+(\.[a-z]+)?[0-9]*$/;
    if (!uidRegex.test(uid)) {
        showFieldError(uidField, "Username must start with lowercase letters, may contain one dot in the middle, and numbers are only allowed at the end.");
        setTimeout(() => {
            clearFieldError(uidField);
        }, 6000);
        return false;
    }


    if (hasError) {
        return false;
    }

    const formData = new FormData(form);
    formData.append('action', 'updateUser');
    formsvloaderShow();
    fetch('./manage/users.php', {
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
                    title: 'User Updated',
                    text: text,
                    confirmButtonColor: '#3085d6'
                });

                form.reset();
                document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed to Update User',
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


function updateUserPasswordSubmit(form) {
    event.preventDefault();
    const newPasswordField = form.querySelector('#new_password');
    const newPasswordConfirmationField = form.querySelector('#new_password_confirmation');

    const newPassword = newPasswordField.value.trim();
    const newPasswordConfirmation = newPasswordConfirmationField.value.trim();

    clearFieldError(newPasswordField);
    clearFieldError(newPasswordConfirmationField);

    let hasError = false;

    if (!newPassword) {
        showFieldError(newPasswordField, "New Password is required");
        setTimeout(() => {
            clearFieldError(newPasswordField);
        }, 3000);
        hasError = true;
        return false;
    }

    if (!newPasswordConfirmation) {
        showFieldError(newPasswordConfirmationField, "Confirm Password is required");
        setTimeout(() => {
            clearFieldError(newPasswordConfirmationField);
        }, 3000);
        hasError = true;
        return false;
    }

    const passwordPattern = /^(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;
    if (!passwordPattern.test(newPassword)) {
        showFieldError(newPasswordField, "Password must be at least 8 characters with 1 uppercase letter, 1 number, and 1 special character.");
        setTimeout(() => {
            clearFieldError(newPasswordField);
        }, 3000);
        return false;
    }

    if (newPassword !== newPasswordConfirmation) {
        showFieldError(newPasswordConfirmationField, "Passwords do not match.");
        setTimeout(() => {
            clearFieldError(newPasswordConfirmationField);
        }, 3000);
        return false;
    }


    const formData = new FormData(form);
    formData.append('action', 'updateUserPassword');
    formsvloaderShow();
    fetch('./manage/users.php', {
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
                    title: 'User Password Updated.',
                    text: text,
                    confirmButtonColor: '#3085d6'
                });
                form.reset();
                document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed to Update User\'s Password!',
                    text: text || 'Something went wrong.',
                    confirmButtonColor: '#d33'
                });
            }
        })
        .catch(error => {
            console.error('Error updating  user\'s Password!:', error);
            Swal.fire({
                icon: 'error',
                title: 'Request Failed',
                text: 'An unexpected error occurred. Check console.',
                confirmButtonColor: '#d33'
            });
        });

    return false;
}

function previewPhoto(input) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const preview = document.getElementById('preview');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}

function dataURLtoBlob(dataurl) {
    const arr = dataurl.split(',');
    const mime = arr[0].match(/:(.*?);/)[1];
    const bstr = atob(arr[1]);
    let n = bstr.length;
    const u8arr = new Uint8Array(n);
    while (n--) {
        u8arr[n] = bstr.charCodeAt(n);
    }
    return new Blob([u8arr], { type: mime });
}

function submitPhotoForm(form) {
    event.preventDefault(); // prevent default form submission

    const formData = new FormData(form);
    formData.append('action', 'updatePhoto');
    const img = form.querySelector('#croppedImagePreviewFinal');
    const dataURL = img.src;
    const imageBlob = dataURLtoBlob(dataURL);
    formData.append('file', imageBlob, 'photo.png');

    fetch('./manage/users.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire('Success!', data.message, 'success');
                form.reset();
                const preview = document.getElementById('preview');
                preview.style.display = 'none';
                preview.src = '';
                document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Upload failed:', error);
            Swal.fire('Error', 'Something went wrong!', 'error');
        });

    return false;
}

function addAliasSubmit(form) {
    event.preventDefault();
    const formData = new FormData(form);
    formData.append('action', 'addAlias');

    const uidField = form.querySelector('#alias');
    clearFieldError(uidField);
    const uid = uidField.value.trim();
    // Username validation
    const uidRegex = /^[a-z0-9]+(\.[a-z0-9]+)?$/;
    if (!uidRegex.test(uid)) {
        showFieldError(uidField, "Username must contain only lowercase letters, numbers, and a single dot (.) in the middle.");
        return false;
    }

    fetch('./manage/users.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Alias Added',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
                    // location.reload(); // Refresh to show updated alias
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed to Add Alias',
                    text: data.message
                });
            }
        })
        .catch(error => {
            console.error('Alias Add Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Request Failed',
                text: 'An unexpected error occurred. Please try again later.'
            });
        });

    return false; // Prevent default form submission
}
function updateUserQuota(form) {
    event.preventDefault();
    const formData = new FormData(form);
    formData.append('action', 'updateUserQuota');

    fetch('./manage/users.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Quota Updated',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
                    // location.reload(); // Refresh to show updated alias
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed to Update Quota.',
                    text: data.message
                });
            }
        })
        .catch(error => {
            console.error('Alias Add Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Request Failed',
                text: 'An unexpected error occurred. Please try again later.'
            });
        });

    return false; // Prevent default form submission
}


// File Import Related


function previewCSV() {
    const file = document.getElementById('file').files[0];
    if (!file) return alert("Please select a file");

    const formData = new FormData();
    formData.append('file', file);
    formData.append('action', 'previewCSV');

    fetch('./manage/users.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.text())
        .then(html => {
            document.getElementById('previewArea').innerHTML = html;
            document.getElementById('confirmButton').style.display = 'unset';
            document.querySelector('.prevartrtxt').style.display = 'block';
            document.querySelector('.prevartrhdng').style.display = 'block';
        });
}

function confirmCSV() {
    $('#confirmButton').hide();
    $('#confirmButton2').show();

    const file = document.getElementById('file').files[0];
    if (!file) return alert("Please select a file");

    const formData = new FormData();
    formData.append('file', file);
    formData.append('action', 'importUsersFromCSV');

    fetch('./manage/users.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.failed?.length > 0) {
                downloadFailedUsersCSV(data.failed);
                $('#msgalertwarning').show();
                setTimeout(function () {
                    $('#msgalertwarning').fadeOut();
                    setTimeout(function () {
                        document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#import_users' } }));
                    }, 1000);
                }, 10000);
                $('.prevartrhdng, .prevartrtxt').hide();
            }
            if (data.success && data.details?.length > 0) {
                $('#msgalertsuccess').show();
                setTimeout(function () {
                    $('#msgalertsuccess').fadeOut();
                    setTimeout(function () {
                        document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#import_users' } }));
                    }, 1000);
                }, 10000);
                $('.prevartrhdng, .prevartrtxt').hide();
                let report = data.details.map(u => `<li><strong>${u.uid}</strong>: ${u.result}</li>`).join('');
                document.getElementById('previewAreasucessdata').innerHTML = `<ul class="p-0">${report}</ul>`;
            } else {
                // $('#msgalerterror').show();
                setTimeout(function () {
                    // $('#msgalerterror').fadeOut();
                    setTimeout(function () {
                        document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#import_users' } }));
                    }, 1000);
                }, 10000);
                $('.prevartrhdng, .prevartrtxt').hide();
            }
        });
}

function submitExportForm() {
    document.getElementById("exportUsersForm")?.submit();
}


//  New Updated Form Submit Part with validation






function createUserFormSubmit(form) {
    event.preventDefault();
    const uidField = form.querySelector('#editUseruserid');
    const passwordField = form.querySelector('#editUserpassword');
    const firstNameField = form.querySelector('#editUsergivenName');
    const surnameField = form.querySelector('#editUserSurname');
    const commonnmField = form.querySelector('#editUserCname');
    const usderdesigField = form.querySelector('#editUserdesig');
    const userdepartField = form.querySelector('#editUserDepartment');
    const usermobField = form.querySelector('#editUserMobile');


    const uid = uidField.value.trim();
    const password = passwordField.value.trim();
    const firstName = firstNameField.value.trim();
    const surname = surnameField.value.trim();
    const commonname = commonnmField.value.trim();
    const userdesignation = usderdesigField.value.trim();
    const userdepartment = userdepartField.value.trim();
    const usermob = usermobField.value.trim();


    // Clear old errors
    clearFieldError(uidField);
    clearFieldError(passwordField);
    clearFieldError(firstNameField);
    clearFieldError(surnameField);
    clearFieldError(commonnmField);
    clearFieldError(usderdesigField);
    clearFieldError(userdepartField);
    clearFieldError(usermobField);

    let hasError = false;


    if (!firstName) {
        showFieldError(firstNameField, "First Name is required");
        setTimeout(() => clearFieldError(firstNameField), 3000);
        hasError = true;
    } else {
        let hasSpace = /\s/.test(firstName);
        let hasSpecial = /[^A-Za-z0-9]/.test(firstName);
        let hasNumberInMiddleOrStart = /[0-9].*[A-Za-z]/.test(firstName) || /^[0-9]/.test(firstName);
        let validPattern = /^[A-Za-z]+[0-9]*$/;

        if (!validPattern.test(firstName)) {
            if (hasSpace && hasSpecial && hasNumberInMiddleOrStart) {
                showFieldError(firstNameField, "Only alphabets allowed, numbers allowed only at the end, no spaces or special characters");
            } else if (hasSpace) {
                showFieldError(firstNameField, "Spaces are not allowed");
            } else if (hasSpecial) {
                showFieldError(firstNameField, "Special characters are not allowed");
            } else if (hasNumberInMiddleOrStart) {
                showFieldError(firstNameField, "Numbers are allowed only at the end");
            } else {
                showFieldError(firstNameField, "Invalid input");
            }

            setTimeout(() => clearFieldError(firstNameField), 3000);
            hasError = true;
        }
    }





    if (!surname) {
        showFieldError(surnameField, "Last Name is required");
        setTimeout(() => clearFieldError(surnameField), 3000);
        hasError = true;
    } else {
        let hasSpace = /\s/.test(surname);
        let hasSpecial = /[^A-Za-z0-9]/.test(surname);
        let hasNumberInMiddleOrStart = /[0-9].*[A-Za-z]/.test(surname) || /^[0-9]/.test(surname);
        let validPattern = /^[A-Za-z]+[0-9]*$/;

        if (!validPattern.test(surname)) {
            if (hasSpace && hasSpecial && hasNumberInMiddleOrStart) {
                showFieldError(surnameField, "Only alphabets allowed, numbers allowed only at the end, no spaces or special characters");
            } else if (hasSpace) {
                showFieldError(surnameField, "Spaces are not allowed");
            } else if (hasSpecial) {
                showFieldError(surnameField, "Special characters are not allowed");
            } else if (hasNumberInMiddleOrStart) {
                showFieldError(surnameField, "Numbers are allowed only at the end");
            } else {
                showFieldError(surnameField, "Invalid input");
            }

            setTimeout(() => clearFieldError(surnameField), 3000);
            hasError = true;
        }
    }





    if (!commonname) {
        showFieldError(commonnmField, "Common Name is required");
        setTimeout(() => {
            clearFieldError(commonnmField);
        }, 3000);
        hasError = true;
    } else if (!/^[A-Za-z][A-Za-z0-9\s]*$/.test(commonname)) {
        showFieldError(commonnmField, "Special characters are not allowed in this field");
        setTimeout(() => {
            clearFieldError(commonnmField);
        }, 3000);
        hasError = true;
    }

    if (!userdesignation) {
        showFieldError(usderdesigField, "Designation is required");
        setTimeout(() => {
            clearFieldError(usderdesigField);
        }, 3000);
        hasError = true;

    } else if (!/^(?!&)(?!.*&$)[A-Za-z.\s]+(?:&[A-Za-z.\s]+)*$/.test(userdesignation)) {
        showFieldError(
            usderdesigField,
            "Only letters, spaces and dot (.) are allowed. & is allowed only in the middle"
        );
        setTimeout(() => {
            clearFieldError(usderdesigField);
        }, 3000);
        hasError = true;
    }



    if (!userdepartment) {
        showFieldError(userdepartField, "Department is required");
        setTimeout(() => {
            clearFieldError(userdepartField);
        }, 3000);
        hasError = true;
    } else if (!/^[A-Za-z\s]+$/.test(userdepartment)) {
        showFieldError(userdepartField, "Special characters are not allowed in this field");
        setTimeout(() => {
            clearFieldError(userdepartField);
        }, 3000);
        hasError = true;
    }

    if (!usermob) {
        showFieldError(usermobField, "Mobile No. is required");
        setTimeout(() => {
            clearFieldError(usermobField);
        }, 3000);
        hasError = true;
    } else if (!/^\d{10}$/.test(usermob)) {
        showFieldError(usermobField, "Mobile No. must be exactly 10 digits with no letters or special characters");
        setTimeout(() => {
            clearFieldError(usermobField);
        }, 3000);
        hasError = true;
    }


    if (!password) {
        showFieldError(passwordField, "Password is required");
        setTimeout(() => {
            clearFieldError(passwordField);
        }, 3000);
        hasError = true;
    }
    // Username validation
    const uidRegex = /^[a-z]+(\.[a-z]+)?[0-9]*$/;
    if (!uidRegex.test(uid)) {
        showFieldError(uidField, "Username must start with lowercase letters, may contain one dot in the middle, and numbers are only allowed at the end.");
        setTimeout(() => {
            clearFieldError(uidField);
        }, 6000);
        return false;
    }


    // Password validation
    const passwordPattern = /^(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;
    if (!passwordPattern.test(password)) {
        showFieldError(passwordField, "Password must be at least 8 characters with 1 uppercase letter, 1 number, and 1 special character.");
        setTimeout(() => {
            clearFieldError(passwordField);
        }, 3000);
        return false;
    }

    // Check UID availability (AJAX)
    return checkUsernameAvailability(uid).then(isAvailable => {
        if (!isAvailable) {
            showFieldError(uidField, "Username is already taken.");
            return false;
        }

        // All validations passed — proceed to submit
        if(!hasError){
            return submitCreateUserForm(form);
        }
        return false;
    });

    return false;
}

function checkUsernameAvailability(uid) {
    return fetch('./manage/users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=check_username_availability&uid=${encodeURIComponent(uid)}`
    })
        .then(res => res.json())
        .then(data => data.available === true)
        .catch(err => {
            console.error("Username check failed:", err);
            return false;
        });
}

function submitCreateUserForm(form) {
    const formData = new FormData(form);
    formData.append('action', 'createUser');
    formsvloaderShow();
    return fetch('./manage/users.php', {
        method: 'POST',
        body: formData,
    })

        .then(response => response.text().then(text => ({ ok: response.ok, text })))
        .then(({ ok, text }) => {
            if (ok) {
                Swal.fire({
                    icon: 'success',
                    title: 'User Created',
                    text: text,
                    confirmButtonColor: '#3085d6'
                });
                form.reset();
                document.dispatchEvent(new CustomEvent('refreshTarget', { detail: { target: '#users' } }));
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed to Create User',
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

    return false; // prevent default
}

// === Utilities ===

function showFieldError(field, message) {
    clearFieldError(field);

    const error = document.createElement('div');
    error.className = 'text-danger small mt-1';
    error.textContent = message;
    field.classList.add('is-invalid');
    field.parentNode.appendChild(error);
    return false;
}

function clearFieldError(field) {
    field.classList.remove('is-invalid');
    const error = field.parentNode.querySelector('.text-danger');
    if (error) error.remove();
}

function downloadFailedUsersCSV(failedUsersData) {
    // Create a form
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = './manage/users.php'; // Update with your actual PHP handler path
    form.target = '_blank';
    form.style.display = 'none';

    // Action field
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'export_users_failed';
    form.appendChild(actionInput);

    // Data field (JSON-encoded failed rows)
    const dataInput = document.createElement('input');
    dataInput.type = 'hidden';
    dataInput.name = 'data';
    dataInput.value = JSON.stringify(failedUsersData);
    form.appendChild(dataInput);

    // Append form to body and submit
    document.body.appendChild(form);
    form.submit();

    // Clean up
    document.body.removeChild(form);
}



// upload csv new design js start
function uploadnewdesignuser() {
    const fileInput = $('#file');
    const uploadArea = $('#upload-area');

    $('#chooseFile').click(function (e) {
        e.preventDefault();
        document.getElementById('previewArea').innerHTML = "";
        document.getElementById('confirmButton').style.display = 'none';
        document.querySelector('.prevartrtxt').style.display = 'none';
        document.querySelector('.prevartrhdng').style.display = 'none';
        $('.mycustprogres').hide();
        $('#progressBar')
            .css('width', 0 + '%')
            .attr('aria-valuenow', 0)
            .text(0 + '%');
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
                setTimeout(() => {
                    previewCSV();
                }, 700);
            } else {
                progress += 5;
                $('.mycustprogres').show();
                $('#progressBar')
                    .css('width', progress + '%')
                    .attr('aria-valuenow', progress)
                    .text(progress + '%');
            }
        }, 100);
    }
}
// upload csv new design js end

function updateUid(){
    let fname = document.getElementById("editUsergivenName").value;
    let lname = document.getElementById("editUserSurname").value;
    document.getElementById("editUseruserid").value=(`${fname}.${lname}`).toLowerCase();
}
function capitalizeFirst(el) {
    el.value = el.value.charAt(0).toUpperCase() + el.value.slice(1);
}