function setupUsersPage() {
    if ($('#allrequest').length) {
        $('#allrequest').DataTable({
         "responsive": false,
         "lengthChange": true,
         "autoWidth": false,
         "scrollX": true,
        });
    }
}

function openNav5(btn){
    $("#mySidebars5").css("width","100%");

    let obj = $.parseJSON($(btn).attr("data-json"));

    $("#applicationno").text(obj.application_no);
    $("#department_name").text(obj.department_name);
    $("#designation").text(obj.designation);
    $("#report_offname").text(obj.officer_name);
    $("#report_offemail").text(obj.official_email2);
    $("#report_offmobile").text(obj.officer_mobile);
    $("#gpfepfnos").text(obj.pf_id);
    $("#official_add").text(obj.address);
    $('#dept_remark').text(obj.remark);

    
    $("#common_name").text(obj.common_name);
    $("#dob").text(obj.dob);
    $("#city").text(obj.city);
    $("#pin_code").text(obj.pin_code);
    $('#prfd_email').text(obj.official_email1);
    $('#altrnt_email').text(obj.personal_email);
    $("#appcnt_mobile").text(obj.mobile);
    $("#appcnt_telno").text(obj.landline);
    $('#viewpdf').attr('src', 'http://192.168.10.178:5003/uploads/' + obj.upload_file);
    

    // if PDF present
    $("#mySidebars5 iframe").attr("src", obj.upload_file);
}

function closeNav5(){
    $("#mySidebars5").css("width","0");
}


$('.appApproved').on('click', function () {
  const itemId = $(this).data('id');
  Swal.fire({
    title: 'Are you sure?',
    text: 'Are you sure you want to Create this Mail ID?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, Create!'
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire({ title: 'Creating...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

      $.ajax({
        url: '/items/' + itemId,
        method: 'SUCCESS',
        success: function (resp) {
          Swal.fire('Approved!', 'Item has been Approved.', 'success');
          $('#row-' + itemId).remove();
        },
        error: function (xhr) {
          Swal.fire('Error', 'Could not Approve this application.', 'error');
        }
      });
    }
  });
});