<?php

require_once __DIR__ . "/include.php";
require_once __DIR__ . "/include/db.php";

// require_once __DIR__ . '/./common_function.php';

$con = new Database();
// $common = new CommonFunction();
$executionStartTime = microtime(true);

$actions = $_REQUEST['action'] ?? null;

// Create migration_log table if not exists
$migration_log_sql = " CREATE TABLE IF NOT EXISTS migration_log ( id INT AUTO_INCREMENT PRIMARY KEY, migration_name VARCHAR(255) UNIQUE, migrated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 ";
$con->get_query($migration_log_sql);

$migration_count = 0;

function alreadyMigrated($con, $migration_name)
{
    // Securely query the database using a prepared statement.
    return $con->select_first(
        'migration_log',          // table
        'migration_name',         // rows to select
        'migration_name = ?',     // where clause with placeholder
        [$migration_name],        // params
        's'                       // types
    );
}

function markMigrated($con, $migration_name)
{
    global $migration_count;
    $data = ['migration_name' => $migration_name];
    $success = $con->insert('migration_log', $data);
    if ($success) {
        $migration_count++;
        return true;
    }
    return false;
}
/* ---------------- CREATE users TABLE ---------------- */
if (!alreadyMigrated($con, 'users')) {

    $table_name = 'users';

    $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
        id INT AUTO_INCREMENT PRIMARY KEY,
        uid VARCHAR(150) NULL ,
        first_name VARCHAR(100) NULL,
        last_name VARCHAR(100) NULL,
        common_name VARCHAR(200) NOT NULL,
        designation VARCHAR(150) NULL,
        department VARCHAR(150) NULL,
        mobile VARCHAR(20) NULL,
        assigned_quota BIGINT UNSIGNED DEFAULT 0 COMMENT 'Quota in KB',
        used_quota BIGINT UNSIGNED DEFAULT 0 COMMENT 'Quota used in KB',
        status ENUM('active','locked') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if ($con->get_query($sql)) {
        markMigrated($con, $table_name);
        echo "Table '{$table_name}' created successfully.<br>";
    } else {
        echo "Table '{$table_name}' creation failed.<br>";
    }
}


/* ---------------- CREATE uid_aliases TABLE ---------------- */
if (!alreadyMigrated($con, 'uid_aliases')) {
    $table_name = 'uid_aliases';

    $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        uid VARCHAR(255) NOT NULL ,
        is_primary BOOLEAN NOT NULL DEFAULT FALSE,
        aliases TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if ($con->get_query($sql)) {
        markMigrated($con, $table_name);
        echo " Table '{$table_name}' created successfully.<br>";
    } else {
        echo "Table '{$table_name}' creation failed.<br>";
    }
}

/* ---------------- CREATE groups TABLE ---------------- */
if (!alreadyMigrated($con, 'groups')) {
    $table_name = 'groups';
    // FIX: Added backticks around the table name to handle the reserved keyword.
    $sql = "CREATE TABLE IF NOT EXISTS `{$table_name}` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(255) NOT NULL UNIQUE,
        group_email VARCHAR(255) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if ($con->get_query($sql)) {
        markMigrated($con, $table_name);
        echo "Table '{$table_name}' created successfully.<br>";
    } else {
        echo " Table '{$table_name}' creation failed.<br>";
    }
}
/* ---------------- CREATE group_members TABLE ---------------- */
if (!alreadyMigrated($con, 'group_members')) {
    $table_name = 'group_members';
    $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
        user_id INT NOT NULL,
        group_id INT NOT NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, group_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        -- FIX: Added backticks around the referenced table name 'groups'.
        FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if ($con->get_query($sql)) {
        markMigrated($con, $table_name);
        echo " Table '{$table_name}' created successfully.<br>";
    } else {
        echo " Table '{$table_name}' creation failed.<br>";
    }
}


/* ---------------- CREATE user_photo TABLE ---------------- */
if (!alreadyMigrated($con, 'user_photo')) {
    $table_name = 'user_photo';
    $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        photo LONGBLOB NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if ($con->get_query($sql)) {
        markMigrated($con, $table_name);
        echo "Table '{$table_name}' created successfully.<br>";
    } else {
        echo "Table '{$table_name}' creation failed.<br>";
    }
}


/*----------------------create manage department --------------------------------------*/

if (!alreadyMigrated($con, 'department')) {
    $table_name = 'department';

    $sql = "CREATE TABLE IF NOT EXISTS department(
        id INT AUTO_INCREMENT PRIMARY KEY,
        department_name VARCHAR(200) NOT NULL,
        department_shortname VARCHAR(100) NOT NULL,
        nodalifficer_id VARCHAR(200),
        nodalofficer_emailid VARCHAR(150),
        nodalofficer_name VARCHAR(150),
        nodalofficer_contact VARCHAR(20),
        is_ocac TINYINT(4) DEFAULT 0 
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";

    if ($con->get_query($sql)) {
        markMigrated($con, $table_name);
        echo "Table '{$table_name}' created successfully.<br>";
    } else {
        echo "Table '{$table_name}' creation failed.<br>";
    }
}
if (!alreadyMigrated($con, 'department_alter_constraints')) {

    $sqls = [
        // Unique department name
        "ALTER TABLE department ADD UNIQUE KEY department_name (department_name)",
        //  Unique department short name
        "ALTER TABLE department ADD UNIQUE KEY department_shortname (department_shortname)",
        //  One nodal officer → one department
        "ALTER TABLE department ADD UNIQUE KEY nodalifficer_id (nodalifficer_id)"
    ];

    $success = true;
    foreach ($sqls as $query) {
        if (!$con->get_query($query)) {
            $success = false;
            break;
        }
    }
    if ($success) {
        markMigrated($con, 'department_alter_constraints');
        echo "Department table altered successfully.<br>";
    } else {
        echo "Department table alteration failed.<br>";
    }
}
if (!alreadyMigrated($con, 'notification_tasks')) {
    
    $sqls = [
        " CREATE TABLE IF NOT EXISTS notification_tasks ( 
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            notification_type ENUM('SMS','EMAIL') NOT NULL,
            recipient VARCHAR(255) NOT NULL,
            payload JSON NULL,
            status ENUM('PENDING','SENT','FAILED') DEFAULT 'PENDING',
            retry_count INT DEFAULT 0,
            last_error TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at TIMESTAMP NULL,
            INDEX idx_status (status),
            INDEX idx_type (notification_type)
         ) "
    ];

    $success = true;

    foreach ($sqls as $query) {
        if (!$con->get_query($query)) {
            $success = false;
            break;
        }
    }

    if ($success) {
        markMigrated($con, 'notification_tasks');
        echo "notification_tasks  table Created successfully.<br>";
    } else {
        echo "notification_tasks table Creation failed.<br>";
    }
}

echo "<br>...Migrations complete. Total migrations run in this session: {$migration_count}<br>";
?>
