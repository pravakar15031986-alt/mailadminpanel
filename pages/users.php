<?php
include_once(__DIR__ . "/include.php");
$_SESSION["currentPage"] = "All Users";
?>
<link href="assets/css/cropper.min.css" rel="stylesheet">
<div class="d-none">
    <form id="exportUsersForm" action="<?=$BASE_PATH;?>manage/users.php" method="post" target="_blank">
        <input type="hidden" name="action" value="export_users">
    </form>
</div>
<div class="row">
   <div class="col-6">
      <h4 class="subheading">Users List</h4>
   </div>
   <div class="col-6 text-right">
      <?php if (check_action_access()) { ?>
         <button type="button" class="btn btn-primary btn-sm adminonly" onclick="openSidebar();openCreateForm();"><i class="fa fa-plus"></i> New User</button>
         <button type="button" class="btn btn-primary btn-sm adminonly" onclick="openImportForm();"><i class="fa fa-upload"></i> Upload Users</button> 
         <button type="button" class="btn btn-primary btn-sm adminonly" onclick="submitExportForm();"><i class="fa fa-download"></i> Download Users List</button> 
      <?php } ?>
   </div>
   <div class="col-12">
      <div class="card">
         <div class="card-body p-3">
            <table id="example3" class="table table-hover my-0 userPhotTbl">
               <thead>
                  <tr>
                    <th>Photo</th>
                    <th>Common Name</th>
                    <th>UID</th>
                    <th>Email & Mobile</th>
                    <th>Desig. & Dept.</th>
                    <th>Aliases</th>
                    <th>ID Status</th>
                    <th>Quota</th>
                    <?php if (check_action_access()) { ?> <th class="text-center">Action</th> <?php } ?>
                  </tr>
               </thead>
               <tbody>
                   <!-- Table body will be loaded via DataTables AJAX -->
               </tbody>
            </table>
         </div>
      </div>
   </div>
</div>


