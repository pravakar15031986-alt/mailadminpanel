<?php 
ini_set('max_execution_time', 300);
error_reporting(E_ALL);
ini_set('display_errors', 1);
include_once(__DIR__ ."/include.php");
$_SESSION["currentPage"] = "Request List";
?>
	<div class="row mb-2 mb-xl-3">
		<div class="col-12 d-none d-sm-block my-auto">
			<h3><strong>Request</strong> Application</h3>
		</div>
	</div>



    <div class="card">
        <div class="card-body">
            <table id="allrequest" class="table table-striped" style="width:100%">
                <thead>
                    <tr>
                      <th class="text-center" scope="col"># </th>
                      <th scope="col">Application No.</th>
                      <th scope="col">Name</th>
                      <th scope="col">Preferred Email</th>
                      <th scope="col">Department</th>
                      <th class="text-center" scope="col">Status</th>
                      <th class="text-center" scope="col">Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php

                  $url = getEnvValue("GET_APPLICATIONS_URL") . "/departmentapplicationlist/get_applications";

                  $params = [
                      'status'   => 1,
                      'page'     => 1,
                      'per_page' => 20
                  ];

                  // Build GET URL
                  $url .= '?' . http_build_query($params);

                  // Init curl
                  $ch = curl_init();

                  // GET request options
                  curl_setopt($ch, CURLOPT_URL, $url);
                  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                  // Execute request
                  $response = curl_exec($ch);

                  // Check for errors
                  if (curl_errno($ch)) {
                      error_log('CURL Error: ' . curl_error($ch));
                      curl_close($ch);
                      return;
                  }

                  $data = json_decode($response, true);

                  if (!isset($data['data']) || !is_array($data['data'])) {
                    error_log('No data found in API response');
                    $applications = [];
                  } else {
                      $applications = $data['data'];
                  }


                  // Close curl
                  curl_close($ch);


                $i = 1;
                if (!empty($applications) && is_array($applications)) {
                foreach ($applications as $row) {
                ?>
                <tr>
                    <td class="text-center"><?= $i++; ?></td>

                    <td>
                        <?= $row['application_no']; ?>
                        <div><small>Applied on <?= date('d-m-Y', strtotime($row['created_at'])); ?></small></div>
                    </td>

                    <td>
                        <?= $row['common_name']; ?>
                    </td>

                    <td>
                        <?= $row['official_email1']; ?>
                        <div><small><?= $row['email_type']; ?></small></div>
                    </td>

                    <td>
                        <?= $row['department_name']; ?>
                    </td>

                    <td class="text-center">
                        Approved
                    </td>

                    <td class="text-center table-action">
                        <button class="btn btn-primary btn-sm" title="Edit Application Details" onclick="openNav5(this)" data-json='<?= json_encode($row); ?>'>
                            <i class="fa fa-pencil"></i>
                        </button>
                    </td>

                </tr>
                
                <?php } }
                ?>
                
                </tbody>

            </table>
        </div>
    </div>







<div id="mySidebars5" class="sidebars" data-apiurl="<?=getEnvValue('GET_APPLICATIONS_URL');?>">
   <div class="p-3 pb-0">
      <div class="row">
         <div class="col-9 my-auto"><h5 class="card-title mb-0">Application No. <span id="applicationno"></span></h5></div>
         <div class="col-3 text-right"><a href="javascript:void(0)" class="closebtns" onclick="closeNav5()">×</a></div>
      </div>
   </div>

    <div class="p-3 custytfnts">
        <div class="row">
          <div class="col-md-4">
            <iframe id="viewpdf" style="width:100%; height:90vh;" frameborder="0"></iframe>
          </div>
          <div class="col-md-8">
            <div class="periftSec2">

              <div class="row">

                <div class="col-md-6">
                  <div class="mdldethdng">Official Information</div>
                  <hr class="mb-3">

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Department</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="department_name"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Designation</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="designation"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Reporting Officer Name</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="report_offname"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Reporting Officer Email</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="report_offemail"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Reporting Officer Mobile</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="report_offmobile"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">GPF / EPF / NPS No.</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="gpfepfnos">58359GAO</div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Official Address</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="official_add"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Date of Retirement</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light">25 Nov 2025</div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Department Remark</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="dept_remark"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Status Updated by</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="status_updated_by"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Status Updated on</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="status_updated_at"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Admin Remark</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light">N/A</div></div>
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="mdldethdng">Personal Information</div>
                  <hr class="mb-3">

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Name</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="common_name"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Date of Birth</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="dob"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">City</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="city"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">PIN Code</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="pin_code"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light"> Email Type</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="email_type"></div></div>
                  </div>
                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Preferred Email ID</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="prfd_email"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Alternate Emil ID</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="altrnt_email"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Mobile No.</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="appcnt_mobile"></div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">State</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light">Odisha</div></div>
                  </div>

                  <div class="row custpb-2">
                    <div class="col-5"><span class="text-secondary-light">Telephone No.</span></div>
                    <div class="col-1"><span class="text-secondary-light">:</span></div>
                    <div class="col-6"><div class="text-secondary-light" id="appcnt_telno"></div></div>
                  </div>
                </div>

                <div class="col-12 pt-3">
                  <span class="text-secondary-light">Remark :</span>
                  <textarea id="admin_remark" class="form-control" rows="4" placeholder="Enter remark here..."></textarea>

                </div>

                <div class="col-12 pt-3">
                  <div class="d-flex align-items-center justify-content-center gap-2">
                    <button class="btn btn-primary btn-sm appApproved" id="createMailBtn" >
                              Create Mail ID
                          </button>


                    <!-- <button type="button" class="appReject btn btn-danger">Reject</button> -->
                  </div>
                </div>
              </div>

            </div>
          </div>
        </div>
    </div>

</div>










    
<!-- 

"applications": [ { "active_status": 1, "address": "Patia", "admin_remark": null, "application_no": "ODGOV/GEN/20251209/0001", "application_status": 3, "city": "Bhubaneswar", "common_name": "Arghya Swaroop Nayak", "created_at": "2025-12-09T11:26:21", "department_id": "1", "department_name": "IT", "designation": "Engineer", "dob": "12-10-2004", "employment_type": "Regular Employee", "first_name": "Arghya", "id": 1, "landline": "", "last_name": "Nayak", "mobile": "8249672384", "ocac_remark": null, "officer_email": "", "officer_mobile": "9876543210", "officer_name": "Rishi", "official_email1": "arghya.nayak@odisha.gov.in", "official_email2": null, "personal_email": "arghya@gmail.com", "pf_id": "112233445566", "pin_code": "751024", "remark": "Arghya Remark", "retirement_date": "31-12-2030", "status": 1, "upload_file": "1_application.pdf", "user_type": 0 } ]

<script>
    document.addEventListener("DOMContentLoaded", function() {
        $("#allrequest").DataTable({
            fixedHeader: true,
            responsive: true,
            pageLength: 25
        });
    });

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


$('.appReject').on('click', function () {
  const itemId = $(this).data('id');
  Swal.fire({
    title: 'Are you sure?',
    text: 'Are you sure you want to reject this application?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, Reject it!'
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire({ title: 'Rejecting...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

      $.ajax({
        url: '/items/' + itemId,
        method: 'DELETE',
        success: function (resp) {
          Swal.fire('Rejected!', 'Item has been Rejected.', 'success');
          $('#row-' + itemId).remove();
        },
        error: function (xhr) {
          Swal.fire('Error', 'Could not Reject application.', 'error');
        }
      });
    }
  });
});


</script> -->