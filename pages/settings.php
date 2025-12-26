<?php
include_once(__DIR__ ."/include.php");
$_SESSION["currentPage"] = "Settings";
$allAdminUsersList = getUserList();

?>
<div class="col-12">
    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-2" style="border-bottom: 1px solid #dee2e6;">
                <ul class="nav nav-tabs" id="myTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="env-tab" data-bs-toggle="tab" data-bs-target="#env" type="button" role="tab" aria-controls="env" aria-selected="true">
                            Environment Variables
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab" aria-controls="profile" aria-selected="false" onclick="setupSettingUsersPage();">
                            Profiles
                        </button>
                    </li>
                </ul>

                <button type="button" id="createBtn" style="width: 100px;display:none;" class="btn btn-sm btn-primary" onclick="openSidebar();openCreateUserProfileForm();">
                    <i class="fa fa-plus"></i> Create
                </button>
            </div>

            <div class="tab-content" id="myTabContent">
                <div class="tab-pane fade show active" id="env" role="tabpanel" aria-labelledby="env-tab">
                    <form id="environmentForm" class="p-4" onsubmit="return submitEnvUpdateForm(this);">
                        <h5 class="mb-3" style="color: #0092b5;">LDAP Configuration</h5>
                        <button type="button" onclick="toggleBlur();"  class="btn btn-secondary btn-sm toggle-blur-btn">Show</button>
                        <div class="row blurred" id="ldapConfigFields">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="domain" class="form-label">Domain</label>
                                    <input class="form-control" id="domain" name="domain" type="text" value="<?=getEnvValue('DOMAIN');?>"
                                        placeholder="@tcubemail.com">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="ldaphost" class="form-label">LDAP Host</label>
                                    <input class="form-control" id="ldaphost" name="ldaphost" type="text" value="<?=getEnvValue('LDAPHOST');?>"
                                        placeholder="mail.tcubemail.com">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="ldapadmin_username" class="form-label">LDAP Admin Username</label>
                                    <input class="form-control" id="ldapadmin_username" type="text" name="ldapadmin_username" value="<?=getEnvValue('LDAPADMIN_USERNAME');?>"
                                        placeholder="cn=Directory Manager">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="ldapadmin_password" class="form-label">LDAP Admin Password</label>
                                    <input class="form-control" id="ldapadmin_password" type="text" name="ldapadmin_password" value="<?=getEnvValue('LDAPADMIN_PASSWORD');?>"
                                        placeholder="******">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="base_dn" class="form-label">Base DN</label>
                                    <input class="form-control" id="base_dn" type="text" name="base_dn" value="<?=getEnvValue('BASE_DN');?>"
                                        placeholder="dc=tcubemail,dc=com">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="user_dn" class="form-label">User DN</label>
                                    <input class="form-control" id="user_dn" type="text" name="user_dn" value="<?=getEnvValue('USER_DN');?>"
                                        placeholder="ou=People,dc=tcubemail,dc=com">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="group_dn" class="form-label">Group DN</label>
                                    <input class="form-control" id="group_dn" type="text" name="group_dn" value="<?=getEnvValue('GROUP_DN');?>"
                                        placeholder="ou=Groups,dc=tcubemail,dc=com">
                                </div>
                            </div>
                        </div>
                        
                        <h5 class="mt-4 mb-3" style="color: #0092b5;">IMAP Configuration</h5>
                        <div class="row blurred" id="imapConfigFields">
                             <div class="col-md-6">
                                <div class="form-froup mb-3">
                                    <label for="imaphost" class="form-label">IMAP Host</label>
                                    <input class="form-control" id="imaphost" type="text"  name="imaphost" value="<?=getEnvValue('IMAPHOST');?>"
                                        placeholder="mail.tcubemail.com">
                                </div>
                            </div>

                             <div class="col-md-6">
                                <div class="form-froup mb-3">
                                    <label for="imapport" class="form-label">IMAP PORT
                                        <span>
                                            <b>||</b><i><b>Without SSL</b> : <b>&nbsp;143&nbsp;</b></i> <b>||</b>
                                            <i><b>With SSL</b> : <b>&nbsp;993/imap/ssl/novalidate-cert &nbsp;</b></i><b>||</b>
                                        </span>
                                    </label>
                                    <input class="form-control" id="imapport" type="text"  name="imapport" value="<?=getEnvValue('IMAPPORT');?>"
                                        placeholder="143 or 993/imap/ssl/novalidate-cert">
                                </div>
                            </div>
                             <div class="col-md-6">
                                <div class="form-froup mb-3">
                                    <label for="cyrusadmin_username" class="form-label">Cyrus Admin Username</label>
                                    <input class="form-control" id="cyrusadmin_username" type="text" name="cyrusadmin_username" value="<?=getEnvValue('CYRUSADMIN_USERNAME');?>"
                                        placeholder="cyrusadm">
                                </div>
                            </div>
                             <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="cyrusadmin_password" class="form-label">Cyrus Admin Password</label>
                                    <input class="form-control" id="cyrusadmin_password" type="text"  name="cyrusadmin_password" value="<?=getEnvValue('CYRUSADMIN_PASSWORD');?>"
                                        placeholder="******">
                                </div>
                            </div>
                        </div>
                        <h5 class="mt-4 mb-3" style="color: #0092b5;">ENVIRONMENT Configuration</h5>
                        <div class="row blurred" id="envConfigFields">
                             <div class="col-md-6">
                                <div class="form-froup mb-3">
                                    <label for="env_type" class="form-label">Environment Type</label>
                                    <input class="form-control" id="env_type" type="text"  name="env_type" value="<?=getEnvValue('ENV_TYPE');?>"
                                        placeholder="Production_OMAIL">
                                </div>
                            </div>

                        </div>

                        <!-- <h5 class="mt-4 mb-3" style="color: #0092b5;">Database Configuration</h5>
                        <div class="row blurred" id="dbConfigFilds">
                             <div class="col-md-4">
                                <div class="form-froup mb-3">
                                    <label for="db_host" class="form-label">DB Host</label>
                                    <input class="form-control" id="db_host" type="text"  name="db_host" value="<?=getEnvValue('DB_HOST');?>"
                                        placeholder="DB Host">
                                </div>
                            </div>
                             <div class="col-md-4">
                                <div class="form-froup mb-3">
                                    <label for="db_user" class="form-label">DB User</label>
                                    <input class="form-control" id="db_user" type="text"  name="db_user" value="<?=getEnvValue('DB_USER');?>"
                                        placeholder="DB User">
                                </div>
                            </div>
                             <div class="col-md-4">
                                <div class="form-froup mb-3">
                                    <label for="db_pass" class="form-label">DB Password</label>
                                    <input class="form-control" id="db_pass" type="text"  name="db_pass" value="<?=getEnvValue('DB_PASS');?>"
                                        placeholder="DB Password">
                                </div>
                            </div>
                             <div class="col-md-4">
                                <div class="form-froup mb-3">
                                    <label for="db_name" class="form-label">DB Name</label>
                                    <input class="form-control" id="db_name" type="text"  name="db_name" value="<?=getEnvValue('DB_NAME');?>"
                                        placeholder="DB Name">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-froup mb-3">
                                    <label for="db_port" class="form-label">DB Port</label>
                                    <input class="form-control" id="db_port" type="text"  name="db_port" value="<?=getEnvValue('DB_PORT');?>"
                                        placeholder="DB Port">
                                </div>
                            </div>
                        </div> -->

                        <h5 class="mt-4 mb-3" style="color: #0092b5;">API Configuration</h5>
                        <div class="row blurred" id="apiReqlistFields">
                             <div class="col-md-6">
                                <div class="form-froup mb-3">
                                    <label for="api_reqlist" class="form-label">Request list API</label>
                                    <input class="form-control" id="api_reqlist" type="text"  name="get_applications_url" value="<?=getEnvValue('GET_APPLICATIONS_URL');?>"
                                        placeholder="Request list API">
                                </div>
                            </div>

                        </div>

                        <input type="hidden" name="action" value="UPDATE_ENV" />
                        <button type="submit" class="btn btn-primary">Update</button>
                    </form>
                </div>
                <div class="tab-pane fade" id="profile" role="tabpanel" aria-labelledby="profile-tab">

                    <table class="table table-hover my-0" id="usersProfileTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Role</th>
                                <th>Key</th>
                                <th style="width:50px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $i=1;
                                foreach($allAdminUsersList as $eachAdminUser)
                                {
                            ?>
                                <tr>
                                    <td scope="row">
                                        <?php
                                            echo $i++;
                                        ?>
                                    </td>
                                    <td><?= $eachAdminUser['name']; ?></td>
                                    <td><?= $eachAdminUser['gender']; ?></td>
                                    <td><?= $eachAdminUser['role']; ?></td>
                                    <td><?= $eachAdminUser['key']; ?></td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmProfileUserDelete('<?=$eachAdminUser['key'];?>')" ><i class="fa fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php
                                }
                        ?>
                            
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>



<style>
  .blurred {
    filter: blur(5px);
    pointer-events: none;
    user-select: none;
  }
  .toggle-blur-btn {
    margin-left: 1rem;
    font-size: 0.9rem;
  }
</style>

