function setupUsersPage() {

    if ($('#departmenttable').length) {
        $('#departmenttable').DataTable({
         "responsive": false,
         "lengthChange": true,
         "autoWidth": false,
         "scrollX": true,
        });
    }
    // Initialize the table with DataTables
    // if ($('#group_members_table').length) {
    //     $('#group_members_table').DataTable({
    //      "responsive": false,
    //      "lengthChange": true,
    //      "autoWidth": false,
    //      "scrollX": true,
    //     });
    // }

    $('#nodalifficer_id, #edit_nodalofficerusername').select2();

    $('#nodalifficer_id').on('change', function () {
        var email = $(this).find('option:selected').text();
        if(email == "Select"){
            email = "";
        }
        $('#nodalofficer_emailid').val(email);

        var name = $(this).find('option:selected').data('attribute');
        $('#nodalofficer_name').val(name);

        var name = $(this).find('option:selected').data('aatrib');
        $('#nodalofficer_contact').val(name);
    });




        //$('#nodalifficer_id').select2();


    $("#createdepartmentfm").submit(function (event) {
        event.preventDefault();

        // Clear previous errors
        setTimeout(function () {
            $(".error-message").remove();
        }, 3000);


        var isValid = true;

        function showError(inputId, message) {
            $("#" + inputId).after('<span class="error-message" style="color:red; font-size:11px;">' + message + '');
            isValid = false;
        }


        var department_name = $('#department_name').val();
        var department_shortname = $('#department_shortname').val();
        var nodalifficer_id = $('#nodalifficer_id').val() || '';
        var nodalofficer_emailid = $('#nodalofficer_emailid').val() || '';
        var nodalofficer_name = $('#nodalofficer_name').val() || '';
        var nodalofficer_contact = $('#nodalofficer_contact').val() || '';




        if (!department_name) {
            showError("department_name", "Department is required");
        }

        if (!department_shortname) {
            showError("department_shortname", "Short Name is required");
        }

        // if (!nodalifficer_id) {
        //     showError("nodalifficer_id", "Nodal Officer Emial ID is required");
        // }

        // if (!nodalofficer_name) {
        //     showError("nodalofficer_name", "Nodal Officer Name required");
        // }

        // if (!nodalofficer_contact) {
        //     showError("nodalofficer_contact", "Nodal Officer Contact No. is required");
        // }

        if (!isValid) return;

        $.ajax({
        type: 'POST',
        url: 'manage/adddepartmentaction.php',
        data: new FormData(this),
        processData: false,
        contentType: false,
        dataType: 'json',

        success: function (response) {

            if (response.status === 'success') {

                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: response.message || 'Department saved successfully',
                    timer: 2000,
                    showConfirmButton: false
                });

                $('.secondbtn').show();
                $('.fastbtn').hide();

                setTimeout(function () {
                    $('.secondbtn').hide();
                    $('.fastbtn').show();
                    location.reload();
                }, 2000);

            } else {

                Swal.fire({
                    icon: 'warning',
                    title: 'Warning',
                    text: response.message || 'Operation failed'
                });
            }
        },

        error: function (xhr) {

            let msg = 'An unexpected error occurred';

            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }

            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: msg
            });
        }
    });

    });


$(document).on("click", ".delete-button", function(event) {
    event.preventDefault();
    var careersId = $(this).data("career-id");

    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            
            $.ajax({
                url: 'manage/deletedepartmentaction.php?id=' + careersId,
                type: 'GET',
                success: function(response) {
                    let data = JSON.parse(response);

                    if (data.status === "success") {
                        Swal.fire(
                            'Deleted!',
                            'Department has been removed.',
                            'success'
                        ).then(() => {
                            location.reload();   // reload after success
                        });

                    } else {
                        Swal.fire(
                            'Error',
                            'Something went wrong',
                            'error'
                        );
                    }
                }
            });

        }
    });
});



$(document).on("click", ".editBtn", function () {

    $("#edit_departmentid").val($(this).data("id"));
    $("#edit_departmentname").val($(this).data("name"));
    $("#edit_shortname").val($(this).data("short"));
    $("#edit_nodalofficerusername").val($(this).data("uid"));
    $("#edit_nodalofficername").val($(this).data("officer"));
    $("#edit_nodalofficercontact").val($(this).data("contact"));
    $("#edit_nodalofficer_emailid").val($(this).data("email"));
    $("#edit_nodalofficerusername").val($(this).data("uid")).change();


    $('#edit_nodalofficerusername').on('change', function () {
        var email = $(this).find('option:selected').text();
        if(email == "Select"){
            email = "";
        }
        $('#edit_nodalofficer_emailid').val(email);

        var name = $(this).find('option:selected').data('attribute2');
        $('#edit_nodalofficername').val(name);

        var name = $(this).find('option:selected').data('aatrib2');
        $('#edit_nodalofficercontact').val(name);
    });


    $("#editdepartmentfm").submit(function(event){


        event.preventDefault();

        setTimeout(function () {
            $(".error-message").remove();
        }, 3000);


        var isValid = true;

        function showError(inputId, message) {
            $("#" + inputId).after(
                '<span class="error-message" style="color:red; font-size:11px;">' +
                message +
                '</span>'
            );
            isValid = false;
        }

        let editDepartmentName     = $('#edit_departmentname').val();
        let editShortName          = $('#edit_shortname').val();
        let editOfficerUser        = $('#edit_nodalofficerusername').val() || "";
        let editOfficerName        = $('#edit_nodalofficername').val() || "";
        let editOfficerContact     = $('#edit_nodalofficercontact').val() || "";


        if(!editDepartmentName){
            showError('edit_departmentname','Department Name required');
        }
        if(!editShortName){
            showError('edit_shortname','Short Name required');
        }
        // if(!editOfficerUser){
        //     showError('edit_nodalofficerusername','Select Officer');
        // }
        // if(!editOfficerName){
        //     showError('edit_nodalofficername','Name required');
        // }
        // if(!editOfficerContact){
        //     showError('edit_nodalofficercontact','Contact required');
        // }

        if(!isValid) return;


        $.ajax({
            type: 'POST',
            url:"manage/updatedepartmentaction.php?id="+$('#edit_departmentid').val(),
            data: new FormData(this),
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.status === 'success') {
                location.reload();
                } else { alert(response.message); }
            },
            error: function() {
                toastr.error('Error.');
            }
        });




    });


});




}


    function openNav5() {
        document.getElementById("mySidebars5").style.width = "300px";
    }

    function closeNav5() {
        document.getElementById("mySidebars5").style.width = "0";
    }

    function openNav6() {
        document.getElementById("mySidebars6").style.width = "300px";
    }

    function closeNav6() {
        document.getElementById("mySidebars6").style.width = "0";
    }

