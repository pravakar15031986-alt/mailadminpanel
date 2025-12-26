<?php 
include_once(__DIR__ ."/include.php");
$_SESSION["currentPage"] = "Manage Department";

include(__DIR__.'/../common/include/db.php');


// =============================
// Fetch data from LDAP
// =============================

$all_data = [];

$ds = ldap_connect($ldaphost);

if ($ds) {

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ds, LDAP_OPT_REFERRALS, 0);

    if (@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {

        $filter = '(uid=*)';
        $attrs  = ['mail','cn','mobile'];

        $search = ldap_search($ds, $base_dn, $filter, $attrs);

        if ($search !== false) {

            $entries = ldap_get_entries($ds, $search);

            if ($entries && $entries['count'] > 0) {

                for ($i = 0; $i < $entries['count']; $i++) {

                    $all_data[] = [
                        "mail"   => $entries[$i]['mail'][0]   ?? "",
                        "cn"     => $entries[$i]['cn'][0]     ?? "",
                        "mobile" => $entries[$i]['mobile'][0] ?? "",
                    ];
                }
            }
        }

    } else {
        http_response_code(500);
        exit(json_encode(["error" => "Admin bind failed"]));
    }

    ldap_unbind($ds);

} else {
    http_response_code(500);
    exit(json_encode(["error" => "LDAP connection failed"]));
}

?>

	<div class="row mb-2 mb-xl-3">
		<div class="col-auto d-none d-sm-block my-auto">
			<h3><strong>All</strong> Department</h3>
		</div>
		<div class="col-auto ms-auto text-end mt-n1 my-auto">
            <button type="button" onclick="openNav5();" class="btn btn-primary me-2"><i class="fa fa-plus"></i> New Department</button>
		</div>
	</div>



    <div class="card">
        <div class="card-body">
            <table id="departmenttable" class="table table-striped" style="width:100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Department Name</th>
                        <th>Short Name</th>
                        <th>Nodal Officer</th>
                        <th>Contacts</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                     $i = 0;
                     $db = new Database();
                    $result = $db->con->query("SELECT * FROM department ORDER BY id DESC");

                    
                    while ($row = $result->fetch_assoc()) {
                     ?>
                     <tr>
                        <td><?php echo ++$i;?></td>
                        <td><?php echo $row['department_name'];?></td>
                        <td><?php echo $row['department_shortname'];?></td>
                        <td><?php echo $row['nodalofficer_name'];?></td>
                        <td>
                            <div><small><i class="fa fa-envelope"></i> <?php echo $row['nodalofficer_emailid'];?></small></div>
                            <div><small><i class="fa fa-phone"></i> <?php echo $row['nodalofficer_contact'];?></small></div>
                        </td>
                        <td>
                           <button type="button" class="btn btn-sm btn-primary editBtn" data-id="<?= $row['id'] ?>" data-name="<?= $row['department_name'] ?>" data-short="<?= $row['department_shortname'] ?>" data-uid="<?= trim(str_replace(' ', '', $row['nodalifficer_id'])) ?>" data-officer="<?= $row['nodalofficer_name'] ?>" data-email="<?= trim(str_replace(' ', '', $row['nodalofficer_emailid'])) ?>" data-contact="<?= $row['nodalofficer_contact'] ?>" onclick="openNav6();"><i class="fa fa-edit"></i></button>
                            <button type="button" class="btn btn-danger btn-sm delete-button" data-career-id="<?php echo $row['id']; ?>">
                               <i class="fa fa-trash" aria-hidden="true"></i>
                            </button>
                        </td> 
                     </tr>
                     <?php
                        }
                     ?>
                </tbody>
            </table>
        </div>
    </div>


<div id="mySidebars5" class="sidebars">
   <div class="p-3 pb-0">
      <div class="row">
         <div class="col-9 my-auto"><h5 class="card-title mb-0">New Department</h5></div>
         <div class="col-3 text-right"><a href="javascript:void(0)" class="closebtns" onclick="closeNav5()">×</a></div>
      </div>
   </div>

    <form id="createdepartmentfm" class="p-3">
        <div class="form-group mb-3">
            <label class="mb-1">Department Name</label>
            <input type="text" id="department_name" name="department_name" class="form-control" name="">
        </div>
        <div class="form-group mb-3">
            <label class="mb-1">Short Name</label>
            <input type="text" id="department_shortname" name="department_shortname" class="form-control" name="">
        </div>

        <div class="form-group mb-3">
            <label class="mb-1">Nodal Officer Username</label>
                <select class="form-select" name="nodalifficer_id" id="nodalifficer_id" style="width: 100%;">
                    <option value="" data-attribute="" data-aatrib="" selected>Select</option>
                    <?php foreach($all_data as $user){ ?>
                        <option value="<?php echo explode('@', $user['mail'])[0]; ?>" data-attribute="<?php echo $user['cn']; ?>" data-aatrib="<?php echo $user['mobile']; ?>"><?php echo $user['mail']; ?></option>
                    <?php } ?>
                </select>
        </div>
        <input type="hidden" name="nodalofficer_emailid" id="nodalofficer_emailid">
        <div class="form-group mb-3">
            <label class="mb-1">Nodal Officer Name</label>
            <input type="text" id="nodalofficer_name" name="nodalofficer_name" class="form-control" readonly>
        </div>
        <div class="form-group mb-3">
            <label class="mb-1">Contact No.</label>
            <input type="text" id="nodalofficer_contact" name="nodalofficer_contact" class="form-control" readonly>
        </div>
        <div class="form-group text-center">
            <button type="submit" class="btn btn-primary fastbtn">Save</button>
            <button type="button" class="btn btn-primary secondbtn" style="display:none;"><i class="fa fa-spinner fa-spin"></i></button>
        </div>
    </form>

</div>

<div id="mySidebars6" class="sidebars">
   <div class="p-3 pb-0">
      <div class="row">
         <div class="col-9 my-auto"><h5 class="card-title mb-0">Edit Department</h5></div>
         <div class="col-3 text-right"><a href="javascript:void(0)" class="closebtns" onclick="closeNav6()">×</a></div>
      </div>
   </div>

    <form id="editdepartmentfm" class="card-body p-3">
        <div class="form-group mb-3">
            <label class="mb-1">Department Name</label>
            <input type="text" id="edit_departmentname" name="edit_departmentname" class="form-control" name="">
            <input type="hidden" name="edit_departmentid" id="edit_departmentid">
        </div>
        <div class="form-group mb-3">
            <label class="mb-1">Short Name</label>
            <input type="text" id="edit_shortname" name="edit_shortname" class="form-control" name="">
        </div>

        <div class="form-group mb-3">
            <label class="mb-1">Nodal Officer Username</label>
            <select class="form-select" name="edit_nodalofficerusername" id="edit_nodalofficerusername" style="width: 100%;">
                    <option value="" data-attribute2="" data-aatrib2="" selected>Select</option>
                <?php foreach($all_data as $user){ ?>
                    <option value="<?php echo explode('@', $user['mail'])[0]; ?>" data-attribute2="<?php echo $user['cn']; ?>" data-aatrib2="<?php echo $user['mobile']; ?>"><?php echo $user['mail']; ?></option>
                <?php } ?>
            </select>
        </div>
        <input type="hidden" name="edit_nodalofficer_emailid" id="edit_nodalofficer_emailid">
        <div class="form-group mb-3">
            <label class="mb-1">Nodal Officer Name</label>
            <input type="text" id="edit_nodalofficername" name="edit_nodalofficername" class="form-control" name=""readonly>
        </div>
        <div class="form-group mb-3">
            <label class="mb-1">Contact No.</label>
            <input type="text" id="edit_nodalofficercontact" name="edit_nodalofficercontact" class="form-control" name=""readonly>
        </div>
        <div class="form-group text-center">
            <button type="submit" class="btn btn-primary fastbtn">Update</button>
            <button type="button" class="btn btn-primary secondbtn" style="display:none;"><i class="fa fa-spinner fa-spin"></i></button>
        </div>
    </form>

</div>


