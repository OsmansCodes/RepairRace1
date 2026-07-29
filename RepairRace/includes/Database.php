<?php
class Database {
    private $conn;
    
    // Constructor
    public function __construct() {
        // Require DB config using an absolute path relative to this file to avoid include_path issues
        require_once __DIR__ . '/../config/db_config.php';
        $this->conn = $conn;
    }
    
    // Execute a query
    public function query($sql) {
        return mysqli_query($this->conn, $sql);
    }
    
    // Get a single row
    public function fetchOne($sql) {
        $result = $this->query($sql);
        return mysqli_fetch_assoc($result);
    }
    
    // Get multiple rows
    public function fetchAll($sql) {
        $result = $this->query($sql);
        $rows = array();
        
        while($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        
        return $rows;
    }
    
    // Insert a record
    public function insert($table, $data) {
        $columns = implode(", ", array_keys($data));

        // Escape values to avoid SQL injection
        $escapedValues = array();
        foreach ($data as $value) {
            $escapedValues[] = "'" . $this->escape($value) . "'";
        }

        $values = implode(", ", $escapedValues);

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$values})";
        return $this->query($sql);
    }
    
    // Update a record
    public function update($table, $data, $where) {
        $sets = array();
        foreach($data as $column => $value) {
            $sets[] = "{$column} = '{$value}'";
        }
        
        $sql = "UPDATE {$table} SET " . implode(", ", $sets) . " WHERE {$where}";
        return $this->query($sql);
    }
    
    // Delete a record
    public function delete($table, $where) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        return $this->query($sql);
    }
    
    // Escape string
    public function escape($string) {
        return mysqli_real_escape_string($this->conn, $string);
    }
    
    // Get last inserted ID
    public function getLastId() {
        return mysqli_insert_id($this->conn);
    }

    // Get last error message from MySQL
    public function lastError() {
        return mysqli_error($this->conn);
    }
    
    // Close connection
    public function close() {
        mysqli_close($this->conn);
    }
}
?>