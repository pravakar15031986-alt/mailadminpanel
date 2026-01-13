function setupUsersPage() {
    if ($('#allrequest').length) {
        $('#allrequest').DataTable({
            responsive: false,
            lengthChange: true,
            autoWidth: false,
            scrollX: true
        });
    }
}

/* -----------------------------
   OPEN SIDEBAR (SHOW DETAILS)
------------------------------ */
function openNav5(btn) {

    $("#mySidebars5").css("width", "100%");

    let obj = JSON.parse($(btn).attr("data-json"));
    console.log("Loaded Application:", obj);

    // Correct ID coming from API
    const appId = obj.application_no;
    console.log("Set application ID =", appId);

    // Set the Approve button data-id correctly
    $("#mySidebars5 .appApproved").attr("data-id", appId);

    // Fill sidebar UI
    $("#applicationno").text(obj.application_no);
    $("#department_name").text(obj.department_name);
    $("#designation").text(obj.designation);
    $("#report_offname").text(obj.officer_name);
    $("#report_offemail").text(obj.official_email2);
    $("#report_offmobile").text(obj.officer_mobile);
    $("#gpfepfnos").text(obj.pf_id);
    $("#official_add").text(obj.address);
    $("#dept_remark").text(obj.remark);
    $("#status_updated_by").text(obj.status_updated_by);
    $("#status_updated_at").text(obj.status_updated_at);

    $("#common_name").text(obj.common_name);
    $("#dob").text(obj.dob);
    $("#city").text(obj.city);
    $("#pin_code").text(obj.pin_code);
    $("#email_type").text(obj.email_type);
    $("#prfd_email").text(obj.official_email1);
    $("#altrnt_email").text(obj.personal_email);
    $("#appcnt_mobile").text(obj.mobile);
    $("#appcnt_telno").text(obj.landline);

    let appURL = $("#mySidebars5").data("apiurl");
    // PDF
    $('#viewpdf').attr('src', `${appURL}/uploads/${obj.upload_file}`);
}

function closeNav5() {
    $("#mySidebars5").css("width", "0");
}

/* --------------------------------------------
   APPROVE & CREATE MAIL (EVENT DELEGATION)
--------------------------------------------- */
$(document).on("click", ".appApproved", function () {

    // Always fetch the ID from the button inside the sidebar
    const applicationId = $(this).data('id'); 
    const remark = ($("#admin_remark").val() || "").trim();

    console.log("DEBUG applicationId =", applicationId);
    console.log("DEBUG remark =", remark);

    if (!applicationId) {
        Swal.fire("Error", "Invalid application ID.", "error");
        return;
    }

    if (!remark) {
        Swal.fire("Error", "Please enter remark.", "error");
        return;
    }

    Swal.fire({
        title: 'Are you sure?',
        text: 'Create Mail ID for this user?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Create!'
    }).then((result) => {

        if (result.isConfirmed) {

            Swal.fire({
                title: 'Creating...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: 'api/create_mail.php',
                method: 'POST',
                data: {
                    application_id: applicationId,
                    remark: remark
                },
                dataType: "json",

                success: function (resp) {

                // FULL SUCCESS (mail + status update)
                if (resp.success && resp.status === 3) {

                    Swal.fire({
                    title: 'Created!',
                    html: `
                        <b>Mail ID:</b> ${resp.created_email}<br>
                        <b>Password:</b> <code>${resp.password}</code>
                        <br><br>
                        <small style="color:red;">
                            Please copy and share this password securely.<br>
                            It will not be shown again.
                        </small>
                    `,
                    icon: 'success'
                })
                    .then(() => {

                        // Close sidebar
                        closeNav5();

                        // Reload DataTable
                        if ($.fn.DataTable.isDataTable('#allrequest')) {
                            $('#allrequest').DataTable().ajax.reload(null, false);
                        }
                    });

                }
                // PARTIAL SUCCESS (mail created, status update failed)
                else if (resp.created_email) {

                    Swal.fire(
                        'Warning',
                        resp.message || ('Mail created: ' + resp.created_email + ', but status update failed'),
                        'warning'
                    );

                }
                // COMPLETE FAILURE
                else {

                    Swal.fire(
                        'Error',
                        resp.message || 'Operation failed',
                        'error'
                    );
                }
            }

            ,

                error: function () {
                    Swal.fire('Error', 'API error occurred.', 'error');
                }
            });
        }
    });
});
