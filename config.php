
<?php

class Database
{
    private $db;

    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "budidaya_ikan";
    private $port = "3306";

    private $lastError = '';

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->db->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->db->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    // Mengambil pesan error terakhir
    public function getLastError()
    {
        return $this->lastError;
    }

    // Menampilkan semua data
    public function show($tabel)
    {
        $query = $this->db->prepare("SELECT * FROM $tabel");
        $query->execute();

        return $query->fetchAll();
    }

    // Menampilkan data berdasarkan kondisi
    public function getWhere($tabel, $where)
    {
        $setCondition = [];
        $values = [];

        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $setCondition);

        $query = $this->db->prepare(
            "SELECT * FROM $tabel WHERE $condition"
        );

        $query->execute($values);

        return $query->fetchAll();
    }

    // Mengambil satu data
    public function get($tabel, $where)
    {
        $setCondition = [];
        $values = [];

        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $setCondition);

        $query = $this->db->prepare(
            "SELECT * FROM $tabel WHERE $condition LIMIT 1"
        );

        $query->execute($values);

        return $query->fetch();
    }

    // Menghitung data
    public function countWhere($tabel, $where = [])
    {
        $values = [];

        $sql = "SELECT COUNT(*) FROM $tabel";

        if (!empty($where)) {
            $setCondition = [];

            foreach ($where as $key => $value) {
                $setCondition[] = "$key = ?";
                $values[] = $value;
            }

            $condition = implode(" AND ", $setCondition);
            $sql .= " WHERE $condition";
        }

        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query->fetchColumn();
    }

    // Menghapus data
    public function del($tabel, $where)
    {
        $setCondition = [];
        $values = [];

        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $setCondition);

        $query = $this->db->prepare(
            "DELETE FROM $tabel WHERE $condition"
        );

        $query->execute($values);

        return $query->rowCount();
    }

    // Menambahkan data
    public function insert($table, $data = [])
    {
        $this->lastError = '';

        try {
            if (empty($data)) {
                throw new Exception("Data yang akan disimpan kosong.");
            }

            $columnsArray = array_keys($data);
            $columnsString = implode(',', $columnsArray);

            $valuesArray = array_values($data);

            $valuesPlaceholder = implode(
                ',',
                array_fill(0, count($valuesArray), '?')
            );

            $query = "INSERT INTO $table ($columnsString)
                      VALUES ($valuesPlaceholder)";

            $statement = $this->db->prepare($query);
            $statement->execute($valuesArray);

            return 1;

        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log("Database Insert Error: " . $this->lastError);

            return 0;
        }
    }

    // Mengubah data
    public function save($tabel, $setvals = [], $condition = [])
    {
        $this->lastError = '';

        try {
            if (empty($setvals) || empty($condition)) {
                throw new Exception("Data update atau kondisi tidak boleh kosong.");
            }

            $setExp = [];
            $values = [];

            foreach ($setvals as $key => $value) {
                $setExp[] = "$key = ?";
                $values[] = $value;
            }

            $setCondition = [];

            foreach ($condition as $key => $value) {
                $setCondition[] = "$key = ?";
                $values[] = $value;
            }

            $setString = implode(", ", $setExp);
            $conditionString = implode(" AND ", $setCondition);

            $stmt = $this->db->prepare(
                "UPDATE $tabel
                 SET $setString
                 WHERE $conditionString"
            );

            $stmt->execute($values);

            return 1;

        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log("Database Update Error: " . $this->lastError);

            return 0;
        }
    }

    // Menjalankan query SQL
    public function sql($sql)
    {
        $query = $this->db->prepare($sql);
        $query->execute();

        return $query->fetchAll();
    }

    // Memulai transaksi
    public function beginTransaction()
    {
        return $this->db->beginTransaction();
    }

    // Menyimpan transaksi
    public function commit()
    {
        return $this->db->commit();
    }

    // Membatalkan transaksi
    public function rollBack()
    {
        if ($this->db->inTransaction()) {
            return $this->db->rollBack();
        }

        return false;
    }

    // Mengambil ID terakhir
    public function lastInsertId()
    {
        return $this->db->lastInsertId();
    }

    // Menjalankan query dengan parameter
    public function execute($sql, $params = [])
    {
        $this->lastError = '';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return $stmt->rowCount();

        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log("Database Execute Error: " . $this->lastError);

            return false;
        }
    }
}

?>