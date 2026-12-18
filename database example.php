
<?php

class Database
{
    private $servername = "YOUR_DB_HOST";
    private $username = "YOUR_DB_USERNAME";
    private $password = "YOUR_DB_PASSWORD";
    private $dbname = "YOUR_DB_NAME";
    private $port = "3306";

    private $connection;

    public function __construct()
    {
        try {
            $this->connection = new PDO(
                "mysql:host={$this->servername};port={$this->port};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->connection->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            throw new PDOException("Koneksi database gagal.");
        }
    }

    public function getConnection()
    {
        return $this->connection;
    }
}

$database = new Database();
$conn = $database->getConnection();

?>
