<?php
error_reporting(E_ALL);
if (!function_exists('getEnvValue')) {
    require_once __DIR__ . '/../include.php';
}

$disableArchive      = (bool)getEnvValue("CREATE_ARCHIVE", "0");
$BASE_PATH      =  getEnvValue("APPLICATION_PATH", "/admin-pravas/");
class Database
{
    private string $db_host;
    private string $db_user;
    private string $db_pass;
    private string $db_name;
    private int $db_port;


    public mysqli $con;
    public array $result = [];
    public string $myQuery = "";
    public int $numResults = 0;

    public function __construct()
    {
    // Load DB config from .env
    $this->db_host = getEnvValue("DB_HOST") ?? "localhost";
    $this->db_user = getEnvValue("DB_USER") ?? "root";
    $this->db_pass = getEnvValue("DB_PASS") ?? "";
    $this->db_name = getEnvValue("DB_NAME") ?? "";
    $this->db_port = intval(getEnvValue("DB_PORT") ?? 3306);

    // Connect
    $this->con = $this->connectDB();
    }


    private function connectDB(): mysqli
    {
        $conn = new mysqli($this->db_host, $this->db_user, $this->db_pass, $this->db_name, $this->db_port);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
        return $conn;
    }

    public function escape_string(string $value): string
    {
        return $this->con->real_escape_string($value);
    }

    public function closeConnection(): void
    {
        $this->con->close();
    }

   public function get_query(string $query) 
{
    $this->myQuery = $query;
    $res = $this->con->query($query);
    if ($res === false) {
        die("MySQL Query Failed: " . $this->con->error . " | SQL: $query");
    }
    return $res;
}

    public function getResult()
    {
        $val = $this->result;
        $this->result = array();
        return $val;
    }
    public function getSql(): string
    {
        $val = $this->myQuery;  // Get the last SQL query
        $this->myQuery = '';     // Reset the stored query
        return $val;             // Return the SQL string
    }


    // Insert row
    public function insert(string $table_name, array $params)
    {
        $columns = implode(", ", array_keys($params));
        $values  = implode("','", array_map([$this, 'escape_string'], array_values($params)));
        $sql = "INSERT INTO $table_name ($columns) VALUES ('$values')";
        $res = $this->get_query($sql);
        if ($res) {
            $id = $this->con->insert_id;
         $this->select_first(
    $table_name,
    '*',
    'id = ?',
    [$id],
    'i'   // assuming id is an integer
   );

            return $this->result;
        }
        return 'fail';
    }

    // Update row
    public function update(string $table_name, array $params, string $where): string
    {
        $args = [];
        foreach ($params as $field => $value) {
            $args[] = "$field = '" . $this->escape_string($value) . "'";
        }
        $sql = "UPDATE $table_name SET " . implode(", ", $args) . " WHERE $where";
        return $this->get_query($sql) ? 'success' : 'fail';
    }

    // Delete table or rows
      public function delete(string $table_name, string $where, array $params, string $types): int
    {
    $sql = "DELETE FROM $table_name WHERE $where";

    $stmt = $this->con->prepare($sql);
    if ($stmt === false) {
        error_log('SQL prepare failed: ' . $this->con->error);
        return 0;
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    $affected_rows = $stmt->affected_rows;
    $stmt->close();

    return $affected_rows;
    }

    // Fetch first record
    public function select_first(string $table_name, string $rows = '*', ?string $where = null, array $params = [], string $types = ''): bool
{
    $q = "SELECT $rows FROM $table_name";
    if ($where) $q .= " WHERE $where";
    $q .= " LIMIT 1";

    $stmt = $this->con->prepare($q);
    if ($stmt === false) {
        error_log('SQL prepare failed: ' . $this->con->error);
        $this->result = [];
        return false;
    }

    if ($where && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if ($row) {
        $this->result = $row;
        return true;
    } else {
        $this->result = [];
        return false;
    }
}


    // Select multiple records
    public function select(string $table_name, string $rows = '*', ?string $join_type = null, ?string $join = null, ?string $where = null, ?string $order = null, ?string $limit = null): bool
    {
        $q = "SELECT $rows FROM $table_name";
        if ($join) $q .= " $join_type JOIN $join";
        if ($where) $q .= " WHERE $where";
        if ($order) $q .= " ORDER BY $order";
        if ($limit) $q .= " LIMIT $limit";
        $res = $this->get_query($q);

        $this->result = [];
        $this->numResults = $res->num_rows;
        while ($row = $res->fetch_assoc()) {
            $this->result[] = $row;
        }
        return true;
    }

    // Insert or Update row for MySQL
    public function insertOrUpdate(string $table_name, array $conditions, array $newData = [])
    {
        if (empty($conditions)) {
            // No conditions, just insert
            return $this->insert($table_name, $newData);
        }

        $whereClauses = [];
        foreach ($conditions as $col => $val) {
            $whereClauses[] = "$col = '" . $this->escape_string($val) . "'";
        }
        $whereSQL = " WHERE " . implode(" AND ", $whereClauses);

        $checkQuery = "SELECT * FROM $table_name" . $whereSQL . " LIMIT 1";
        $res = $this->get_query($checkQuery);
        $existingRecord = $res->fetch_assoc();

        if ($existingRecord) {
            $updateFields = [];
            foreach ($newData as $col => $val) {
                $updateFields[] = "$col = '" . $this->escape_string($val) . "'";
            }
            $updateSQL = implode(", ", $updateFields);
            $updateQuery = "UPDATE $table_name SET $updateSQL WHERE id = '" . $existingRecord['id'] . "'";
            $this->get_query($updateQuery);
            $this->select_first($table_name, '*', null, null, "id = '" . $existingRecord['id'] . "'");
            return $this->result;
        } else {
            return $this->insert($table_name, $newData);
        }
    }



    public function __destruct()
    {
        $this->closeConnection();
    }

    public function begin_transaction(): bool
    {
        return $this->con->begin_transaction();
    }

    public function commit(): bool
    {
        return $this->con->commit();
    }

    public function rollback(): bool
    {
        return $this->con->rollback();
    }
    public function affected_rows(): int
    {
        return $this->con->affected_rows;
    }

    public function prepare(string $sql): mysqli_stmt|false
    {
        return $this->con->prepare($sql);
    }

}
