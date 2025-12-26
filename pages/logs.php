<style>
    .log-btn-active {
    box-shadow: 0 0 0 2px rgba(0, 0, 0, 0.2);
    opacity: 0.9;
}

</style>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">NGINX Error Logs</h4>

        <span id="logRefreshStatus" style="font-size: 12px; color:#888;">
      
            Errors → Red ||
            Warnings → Yellow ||
            Notices → Blue ||
            Normal logs → Green
        </span>
        <div class="mb-2">
    <button id="pauseLogs" class="btn btn-warning btn-sm">Pause</button>
    <button id="resumeLogs" class="btn btn-success btn-sm">Resume</button>
    <button id="refreshLogs" class="btn btn-info btn-sm">Refresh</button>
    <button id="clearLogs" class="btn btn-danger btn-sm">Clear</button>

    </div>

    </div>

    <div id="nginxLogContainer"
         style="background:#000; color:#0f0; 
                font-family:monospace; 
                height:85vh; 
                overflow:auto; 
                padding:10px;
                white-space: pre-wrap;">
        Loading logs...
    </div>
</div>




<!-- <script src="./assets/custom/js/logs.js"></script> -->
