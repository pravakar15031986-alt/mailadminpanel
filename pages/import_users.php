<?php
include_once(__DIR__ . "/include.php");
$_SESSION["currentPage"] = "All Users";
?>

<form id="createUserForm" method="post" enctype="multipart/form-data">
    <div class="card">
        <div class="card-body">
            <div class="imporcsvArea">
                <div id="upload-area" class="upload-box">
                    <input type="file" name="file" id="file" accept=".csv" hidden>
                    <i class="bi bi-upload" style="font-size: 2rem;"></i>
                    <p class="mb-2">Drag and Drop file here or <a href="#" id="chooseFile" class="chosefiles">Choose file</a></p>
                    <small class="text-muted">Supported format: CSV &nbsp; | &nbsp; Maximum size: 30MB</small>
                    <div class="downsampCsv">
                        <a href="<?=$BASE_PATH;?>assets/data/mail_import_sample.csv" download="" title="Download Sample CSV">
                            <i class="fa fa-download"></i> Download Sample CSV! 
                        </a>
                    </div>

                    <div class="progress-container mt-3" id="progressSection">
                        <div class="file-info mb-1">
                            <span id="fileName"></span>
                            <span id="fileSize">0 MB</span>
                        </div>
                    </div>
                    <div class="progress mycustprogres" style="display:none;">
                        <div id="progressBar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                            aria-valuemin="0" aria-valuemax="100">0%
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="prevartrhdng"  style="display:none;">
        <div class="row mb-3">
            <div class="col-6 my-auto">
                <h4 class="subheading mb-0">Preview Area</h4>
            </div>
            <div class="col-6 text-end my-auto">
                <button type="button" class="btn btn-sm btn-success" onclick="confirmCSV()" style="display:none;" id="confirmButton"><i class="fa fa-check"></i> Confirm & Start Import</button>
                <button type="button" class="btn btn-sm btn-success" style="display:none;" id="confirmButton2">Importing... <i class="fa fa-spinner fa-spin"></i></button>
            </div>
        </div>
    </div>
    <div class="card prevartrtxt" style="display:none;">
        <div class="card-body">
            <div id="previewArea"></div>
            <!-- <div class="w-100 text-center">
                <button type="button" class="btn btn-success" onclick="confirmCSV()" style="display:none;" id="confirmButton">Confirm Import</button>
            </div> -->
        </div>
    </div>


        <!-- error Alert -->
         <div id="msgalerterror" style="display:none;">
            <div class="alert-box-container alert-box-error" role="alert" aria-live="assertive">
                <div class="alert-box-icon" aria-hidden="true">
                    <i class="fa fa-exclamation-triangle"></i>
                </div>
                <div class="alert-box-content">
                    <h4 class="alert-box-title">Error</h4>
                    <p class="alert-box-message">Something went wrong. Please try again later.</p>
                </div>
            </div>
        </div>

        <!-- Success Alert -->
         <div id="msgalertsuccess" style="display:none;">
            <div class="alert-box-container alert-box-success" role="alert" aria-live="polite">
                <div class="alert-box-icon" aria-hidden="true">
                    <i class="fa fa-check"></i>
                </div>
                <div class="alert-box-content">
                    <h4 class="alert-box-title">Import Complete</h4>
                    <p class="alert-box-message">Users imported successfully. </p>
                    <hr>
                    <div id="previewAreasucessdata"></div>
                </div>
            </div>
        </div>


        <!-- Warning Alert -->
         <div id="msgalertwarning" style="display:none;">
            <div class="alert-box-container alert-box-warning" role="alert" aria-live="assertive">
            <div class="alert-box-icon" aria-hidden="true">
                <i class="fa fa-warning"></i>
            </div>
            <div class="alert-box-content">
                <h4 class="alert-box-title">Warning</h4>
                <p class="alert-box-message">Some user data is invalid. The filtered data has been automatically downloaded to your system. Please review it and re-upload.</p>
            </div>
        </div>
        

</form>
