<?php
namespace NewdichSchema;
// MANUAL INCLUDES (REQUIRED)
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Platform.php';

use NewdichSchema\Settings;
use NewdichSchema\Platform;
use PDO;
use PDOException;
use Exception;
use Throwable;

class Migration{
    private $table;
    private $columns = [];
    private $rows = [];
    private $conn;
    private $conndb;


    public function __construct(?array $columns = null, ?string $table = null)
    {
        // Assign only if provided
        if ($table !== null) {
            $this->table = $table;
        }

        if ($columns !== null) {
            $this->columns = $columns;
        }
        
        $rootDir = Settings::ROOT_DIRECTORY; 

        require __DIR__ . "/Dealer.php";
        $this->conn = $connnewdich;
        $this->conndb = $connnewdichdb;
    }


    public function createDB(string $dbname)
    {
        $dbname = preg_replace('/[^a-zA-Z0-9_]/', '', $dbname);

        $sql = "CREATE DATABASE IF NOT EXISTS `$dbname`
                CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";

        $this->conndb->exec($sql);
        echo "Database $dbname successfully created";
        //exit;
    }



    public function createTB()
    {
        $columns = array_filter($this->columns);

        if (empty($columns)) {
            throw new Exception("No columns supplied");
        }

        $columnsSQL = implode(",\n", $columns);

        $sql = "
            CREATE TABLE IF NOT EXISTS `{$this->table}` (
                $columnsSQL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";

        $this->conn->exec($sql);
        echo "Table " .$this->table. " was created successfully";
        //exit;
    }



    public function getTableColumns(PDO $pdo, string $table): array
    {
        //sanitize table name
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);

        $stmt = $pdo->query("DESCRIBE `$table`");

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }



    public function saveUnique(string $uniqueCol, $uniqueValue, array $rowsInKeyValue)
    {
        try {
            if (empty($rowsInKeyValue)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No data supplied"
                ], JSON_PRETTY_PRINT);
            }

            //get table columns
            $columns = $this->getTableColumns($this->conn, $this->table);
            //print_r($columns);

            //VALIDATE UNIQUE COLUMN
            if (!in_array($uniqueCol, $columns, true)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "Invalid unique column"
                ], JSON_PRETTY_PRINT);
            }

            //FILTER ONLY ALLOWED COLUMNS
            $data = [];
            foreach ($rowsInKeyValue as $col => $val) {
                if (in_array($col, $columns, true)) {
                    $data[$col] = $val;
                }
            }

            if (empty($data)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No valid columns supplied"
                ], JSON_PRETTY_PRINT);
            }

            $table = $this->table;

            //DUPLICATE CHECK
            $check = $this->conn->prepare(
                "SELECT 1 FROM `$table` WHERE `$uniqueCol` = :val LIMIT 1"
            );
            $check->bindValue(':val', $uniqueValue);
            $check->execute();

            if ($check->fetchColumn()) {
                return json_encode([
                    "status" => "failed",
                    "response" => "duplicate entry"
                ], JSON_PRETTY_PRINT);
            }

            //BUILD INSERT
            $cols = array_keys($data);
            $placeholders = array_map(fn($c) => ":$c", $cols);

            $sql = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`)
                    VALUES (" . implode(',', $placeholders) . ")";

            $stmt = $this->conn->prepare($sql);

            foreach ($data as $col => $val) {
                $stmt->bindValue(":$col", $val);
            }

            $stmt->execute();

            return json_encode([
                "status" => "success",
                "response" => "saved successfully",
                "id" => $this->conn->lastInsertId()
            ], JSON_PRETTY_PRINT);

        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }
    

    
    
    
    

 


    public function saveUniqueMulti(array $uniqueCol, array $uniqueValue, array $rowsInKeyValue)
    {
        try {
            if (empty($rowsInKeyValue)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No data supplied"
                ], JSON_PRETTY_PRINT);
            }

            // Columns in table
            $columns = $this->getTableColumns($this->conn, $this->table);

            // Validate unique columns
            foreach ($uniqueCol as $col) {
                if (!in_array($col, $columns, true)) {
                    return json_encode([
                        "status" => "failed",
                        "response" => "Invalid unique column: $col"
                    ], JSON_PRETTY_PRINT);
                }
            }

            // Validate unique values count
            if (count($uniqueCol) !== count($uniqueValue)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "Unique columns and values count mismatch"
                ], JSON_PRETTY_PRINT);
            }

            // Filter only allowed columns
            $data = [];
            foreach ($rowsInKeyValue as $col => $val) {
                if (in_array($col, $columns, true)) {
                    $data[$col] = $val;
                }
            }

            if (empty($data)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No valid columns supplied"
                ], JSON_PRETTY_PRINT);
            }

            $table = $this->table;

            // BUILD DUPLICATE CHECK
            $where = [];
            foreach ($uniqueCol as $col) {
                $where[] = "`$col` = :$col";
            }

            $sqlCheck = "SELECT 1 FROM `$table` WHERE " . implode(' AND ', $where) . " LIMIT 1";
            $check = $this->conn->prepare($sqlCheck);

            foreach ($uniqueCol as $i => $col) {
                $check->bindValue(":$col", $uniqueValue[$i]);
            }

            $check->execute();

            if ($check->fetchColumn()) {
                return json_encode([
                    "status" => "failed",
                    "response" => "duplicate entry"
                ], JSON_PRETTY_PRINT);
            }

            // BUILD INSERT
            $cols = array_keys($data);
            $placeholders = array_map(fn($c) => ":$c", $cols);

            $sqlInsert = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`)
                        VALUES (" . implode(',', $placeholders) . ")";

            $stmt = $this->conn->prepare($sqlInsert);

            foreach ($data as $col => $val) {
                $stmt->bindValue(":$col", $val);
            }

            $stmt->execute();

            return json_encode([
                "status" => "success",
                "response" => "saved successfully",
                "id" => $this->conn->lastInsertId()
            ], JSON_PRETTY_PRINT);

        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }






    public function save(array $rowsInKeyValue)
    {
        try {

            if (empty($rowsInKeyValue)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No data supplied"
                ], JSON_PRETTY_PRINT);
            }

            //get table columns
            $columns = $this->getTableColumns($this->conn, $this->table);

            //FILTER ONLY ALLOWED COLUMNS
            $data = [];
            foreach ($rowsInKeyValue as $col => $val) {
                if (in_array($col, $columns, true)) {
                    $data[$col] = $val;
                }
            }

            if (empty($data)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No valid columns supplied"
                ], JSON_PRETTY_PRINT);
            }


            $table = $this->table;

            //BUILD INSERT
            $cols = array_keys($data);
            $placeholders = array_map(fn($c) => ":$c", $cols);

            $sql = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`)
                    VALUES (" . implode(',', $placeholders) . ")";

            $stmt = $this->conn->prepare($sql);

            foreach ($data as $col => $val) {
                $stmt->bindValue(":$col", $val);
            }

            $stmt->execute();

            return json_encode([
                "status" => "success",
                "response" => "saved successfully"
            ], JSON_PRETTY_PRINT);

        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }



    
    public function get(array $where = [], int $offset = 0, int $limit = 20)
    {
        try {
            $table = $this->table;
            $sql = "SELECT * FROM `$table`";
            $binds = [];
    
            if (!empty($where)) {
                $conditions = [];
    
                foreach ($where as $col => $val) {
    
                    // Detect operators in key
                    if (preg_match('/(.+)\s(>=|<=|>|<|!=)$/', $col, $match)) {
    
                        $column = $match[1];
                        $operator = $match[2];
    
                        $param = str_replace('.', '_', $column);
    
                        $conditions[] = "`$column` $operator :$param";
                        $binds[":$param"] = $val;
    
                    } else {
    
                        $conditions[] = "`$col` = :$col";
                        $binds[":$col"] = $val;
                    }
                }
    
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }
    
            $offset = (int) $offset;
            $limit  = (int) $limit;
    
            $sql .= " ORDER BY `{$table}_id` DESC LIMIT $offset, $limit";
    
            $stmt = $this->conn->prepare($sql);
    
            foreach ($binds as $key => $value) {
                $stmt->bindValue($key, $value);
            }
    
            $stmt->execute();
    
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
            if (!empty($rows)) {
                return json_encode([
                    "status" => "success",
                    "response" => $rows
                ], JSON_PRETTY_PRINT);
            }
    
            return json_encode([
                "status" => "failed",
                "response" => []
            ], JSON_PRETTY_PRINT);
    
        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }

    
    
    
    public function getSpecific(
    array $where = [],
    array $columnsToSelect = [],
    int $offset = 0,
    int $limit = 20,
    string $orderBy = null,
    string $orderDir = "DESC"
    ) {
        try {
            $table = $this->table;
    
            // Get allowed columns
            $allowedColumns = $this->getTableColumns($this->conn, $table);
    
            if (empty($columnsToSelect)) {
                $select = "*";
            } else {
                $validColumns = array_intersect($columnsToSelect, $allowedColumns);
    
                if (empty($validColumns)) {
                    return json_encode([
                        "status" => "failed",
                        "response" => "Invalid columns selected"
                    ], JSON_PRETTY_PRINT);
                }
    
                $select = "`" . implode("`,`", $validColumns) . "`";
            }
    
            $sql = "SELECT $select FROM `$table`";
            $binds = [];
    
            if (!empty($where)) {
                $conditions = [];
    
                foreach ($where as $col => $val) {
    
                    // support operators like: "expires_at >="
                    if (preg_match('/^(.+)\s(>=|<=|>|<|!=)$/', $col, $match)) {
    
                        $column = $match[1];
                        $operator = $match[2];
    
                        if (!in_array($column, $allowedColumns, true)) {
                            continue;
                        }
    
                        $param = ":w_" . str_replace('.', '_', $column);
    
                        $conditions[] = "`$column` $operator $param";
                        $binds[$param] = $val;
    
                    } else {
    
                        if (!in_array($col, $allowedColumns, true)) {
                            continue;
                        }
    
                        $param = ":w_$col";
    
                        $conditions[] = "`$col` = $param";
                        $binds[$param] = $val;
                    }
                }
    
                if (!empty($conditions)) {
                    $sql .= " WHERE " . implode(" AND ", $conditions);
                }
            }
    
            if ($orderBy !== null && in_array($orderBy, $allowedColumns, true)) {
                $orderDir = strtoupper($orderDir) === "ASC" ? "ASC" : "DESC";
                $sql .= " ORDER BY `$orderBy` $orderDir";
            } else {
                // fallback: try common id pattern
                $fallbackId = "{$table}_id";
                if (in_array($fallbackId, $allowedColumns, true)) {
                    $sql .= " ORDER BY `$fallbackId` DESC";
                }
            }
    
            $offset = max(0, (int)$offset);
            $limit  = max(1, (int)$limit);
    
            $sql .= " LIMIT $offset, $limit";
    
            $stmt = $this->conn->prepare($sql);
    
            foreach ($binds as $key => $value) {
                $stmt->bindValue($key, $value);
            }
    
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
            return json_encode([
                "status" => "success",
                "count" => count($rows),
                "response" => $rows
            ], JSON_PRETTY_PRINT);
    
        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    } 
    
    
    
    
    
    
    public function count(array $where = []): string
    {
        try {
            $table = $this->table;
    
            $allowedColumns = $this->getTableColumns($this->conn, $table);
    
            $sql = "SELECT COUNT(*) AS total FROM `$table`";
            $binds = [];
    
            if (!empty($where)) {
                $conditions = [];
    
                foreach ($where as $col => $val) {
    
                    // Support operators: >= <= > < !=
                    if (preg_match('/^(.+)\s(>=|<=|>|<|!=)$/', $col, $match)) {
    
                        $column = $match[1];
                        $operator = $match[2];
    
                        if (!in_array($column, $allowedColumns, true)) {
                            continue;
                        }
    
                        $param = ":c_" . str_replace('.', '_', $column);
    
                        $conditions[] = "`$column` $operator $param";
                        $binds[$param] = $val;
    
                    } else {
    
                        if (!in_array($col, $allowedColumns, true)) {
                            continue;
                        }
    
                        $param = ":c_$col";
    
                        $conditions[] = "`$col` = $param";
                        $binds[$param] = $val;
                    }
                }
    
                if (!empty($conditions)) {
                    $sql .= " WHERE " . implode(" AND ", $conditions);
                }
            }
    
            $stmt = $this->conn->prepare($sql);
    
            foreach ($binds as $key => $value) {
                $stmt->bindValue($key, $value);
            }
    
            $stmt->execute();
    
            $total = (int) $stmt->fetchColumn();
    
            return json_encode([
                "status" => "success",
                "response" => $total
            ], JSON_PRETTY_PRINT);
    
        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }
    
    
    
    
     
    
    
    
    public function sum(array $columnsToSum, array $where = []): string
    {
        try {
            $table = $this->table;
    
            if (empty($columnsToSum)) {
                throw new Exception("No columns provided for SUM");
            }
    
            $allowedColumns = $this->getTableColumns($this->conn, $table);
    
            $selectParts = [];
    
            foreach ($columnsToSum as $col) {
    
                if (!in_array($col, $allowedColumns, true)) {
                    throw new Exception("Invalid column: $col");
                }
    
                $selectParts[] = "SUM(CAST(`$col` AS DECIMAL(15,2))) AS `$col`";
            }
    
            $sql = "SELECT " . implode(", ", $selectParts) . " FROM `$table`";
    
            $binds = [];
            $conditions = [];
    
            foreach ($where as $col => $value) {
    
                // support operators: "amount >="
                if (preg_match('/^(.+)\s(>=|<=|>|<|!=)$/', $col, $match)) {
    
                    $column = $match[1];
                    $operator = $match[2];
    
                    if (!in_array($column, $allowedColumns, true)) {
                        continue;
                    }
    
                    $param = ":s_" . str_replace('.', '_', $column);
    
                    $conditions[] = "`$column` $operator $param";
                    $binds[$param] = $value;
    
                } else {
    
                    if (!in_array($col, $allowedColumns, true)) {
                        continue;
                    }
    
                    $param = ":s_$col";
    
                    $conditions[] = "`$col` = $param";
                    $binds[$param] = $value;
                }
            }
    
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }
    
            $stmt = $this->conn->prepare($sql);
    
            foreach ($binds as $param => $value) {
                $stmt->bindValue($param, $value);
            }
    
            $stmt->execute();
    
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
            foreach ($result as $key => $value) {
                $result[$key] = (float) ($value ?? 0);
            }
    
            return json_encode([
                "status" => "success",
                "response" => $result
            ], JSON_PRETTY_PRINT);
    
        } catch (Throwable $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }
    
    
    
    public function remove(array $where, bool $limitOne = false)
    {
        try {
            $table = $this->table;
    
            $allowedColumns = $this->getTableColumns($this->conn, $table);
    
            $conditions = [];
            $binds = [];
    
            foreach ($where as $col => $val) {
    
                // support operators: "amount >="
                if (preg_match('/^(.+)\s(>=|<=|>|<|!=)$/', $col, $match)) {
    
                    $column = $match[1];
                    $operator = $match[2];
    
                    if (!in_array($column, $allowedColumns, true)) {
                        continue;
                    }
    
                    $param = ":d_" . str_replace('.', '_', $column);
    
                    $conditions[] = "`$column` $operator $param";
                    $binds[$param] = $val;
    
                } else {
    
                    if (!in_array($col, $allowedColumns, true)) {
                        continue;
                    }
    
                    $param = ":d_$col";
    
                    $conditions[] = "`$col` = $param";
                    $binds[$param] = $val;
                }
            }
    
            if (empty($conditions)) {
                return json_encode([
                    "status" => "failed",
                    "response" => "No valid conditions provided"
                ], JSON_PRETTY_PRINT);
            }
    
            $sql = "DELETE FROM `$table` WHERE " . implode(" AND ", $conditions);
    
            if ($limitOne) {
                $sql .= " LIMIT 1";
            }
    
            $stmt = $this->conn->prepare($sql);
    
            foreach ($binds as $key => $value) {
                $stmt->bindValue($key, $value);
            }
    
            $stmt->execute();
    
            return json_encode([
                "status" => "success",
                "response" => "Deleted rows: " . $stmt->rowCount()
            ], JSON_PRETTY_PRINT);
    
        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }
    
    
    
    
    
    public function edit(array $data, array $where, bool $limitOne = false)
    {
        try {
            $table = $this->table;
    
            $set = [];
            foreach ($data as $col => $val) {
                $set[] = "`$col` = :set_$col";
            }
    
            $conditions = [];
            foreach ($where as $col => $val) {
                $conditions[] = "`$col` = :where_$col";
            }
    
            $sql = "UPDATE `$table` SET " . implode(',', $set)
                . " WHERE " . implode(' AND ', $conditions);
    
            // Optional single-row mode
            if ($limitOne) {
                $sql .= " LIMIT 1";
            }
    
            $stmt = $this->conn->prepare($sql);
    
            foreach ($data as $col => $val) {
                $stmt->bindValue(":set_$col", $val);
            }
    
            foreach ($where as $col => $val) {
                $stmt->bindValue(":where_$col", $val);
            }
    
            $stmt->execute();
    
            return json_encode([
                "status" => "success",
                "response" => $stmt->rowCount()
            ], JSON_PRETTY_PRINT);
    
        } catch (PDOException $e) {
            return json_encode([
                "status" => "failed",
                "response" => $e->getMessage()
            ], JSON_PRETTY_PRINT);
        }
    }



    public function removeTable(): bool
    {
        try {
            $table = preg_replace('/[^a-zA-Z0-9_]/', '', $this->table);
            $this->conn->exec("DROP TABLE IF EXISTS `$table`");
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }





    
}
?>