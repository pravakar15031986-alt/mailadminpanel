<?php
include_once(__DIR__ ."/include.php");
$_SESSION["currentPage"] = "Dashboard";
?>
<div class="row">
   <div class="col-8">
      <h4 class="subheading">Dashboard</h4>
   </div>
   <div class="col-4 text-right">
        <!-- <button type="button" data-bs-toggle="modal" data-bs-target="#myModal" class="btn btn-primary btn-sm adminonly" onclick="openGroupCreateForm();"><span class="innerclass">Create</span></button> -->
   </div>
   <div class="col-12">
        <!-- Welcome Section -->
        <div class="content-card p-4 mb-4 fade-in">
            <h1 class="mb-3">
                <i class="bi bi-house-door-fill me-2"></i>
                Welcome back, <?php echo htmlspecialchars(explode('@', $admin_username)[0]); ?>!
            </h1>
            <p class="mb-0">
                Last login: <?php echo date('F j, Y \a\t g:i A', $login_time); ?>
            </p>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card fade-in">
                    <div class="card-body text-center">
                        <i class="bi bi-envelope-fill display-4 mb-3"></i>
                        <h5 class="card-title">Total Emails</h5>
                        <p class="display-4">1,234</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card fade-in" style="animation-delay: 0.1s;">
                    <div class="card-body text-center">
                        <i class="bi bi-people-fill display-4 mb-3"></i>
                        <h5 class="card-title">Active Users</h5>
                        <p class="display-4">567</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card fade-in" style="animation-delay: 0.2s;">
                    <div class="card-body text-center">
                        <i class="bi bi-graph-up display-4 mb-3"></i>
                        <h5 class="card-title">Open Rate</h5>
                        <p class="display-4">89%</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card fade-in" style="animation-delay: 0.3s;">
                    <div class="card-body text-center">
                        <i class="bi bi-shield-check display-4 mb-3"></i>
                        <h5 class="card-title">Security Score</h5>
                        <p class="display-4">A+</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Cards -->
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="content-card p-4 fade-in">
                    <h5 class="mb-3">
                        <i class="bi bi-activity me-2"></i>Recent Activity
                    </h5>
                    <div class="">
                        <p>📧 Email campaign "Summer Sale" sent to 1,250 subscribers</p>
                        <p>👤 New user registration: john.doe@example.com</p>
                        <p>🔒 Security update applied successfully</p>
                        <p>📊 Monthly analytics report generated</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 mb-4">
                <div class="content-card p-4 fade-in">
                    <h5 class="mb-3">
                        <i class="bi bi-calendar-event me-2"></i>Quick Actions
                    </h5>
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary">
                            <i class="bi bi-plus-circle me-2"></i>Create Email
                        </button>
                        <button class="btn btn-outline-primary">
                            <i class="bi bi-person-plus me-2"></i>Add User
                        </button>
                        <button class="btn btn-outline-primary">
                            <i class="bi bi-file-earmark-plus me-2"></i>New Template
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Content Area -->
        <div class="content-card p-4 fade-in">
            <h5 class="mb-3">
                <i class="bi bi-grid-3x3-gap me-2"></i>System Overview
            </h5>
            <div class="row text-center">
                <div class="col-md-4">
                    <div class="">
                        <i class="bi bi-server display-5 mb-2"></i>
                        <h6 class="">Server Status</h6>
                        <span class="badge bg-success">Online</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="">
                        <i class="bi bi-database display-5 mb-2"></i>
                        <h6 class="">Database</h6>
                        <span class="badge bg-success">Connected</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="">
                        <i class="bi bi-cloud display-5 mb-2"></i>
                        <h6 class="">Cloud Backup</h6>
                        <span class="badge bg-warning">Syncing</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>