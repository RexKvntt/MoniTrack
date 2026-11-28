<?php

declare(strict_types=1);

class Database
{
    private string $host;
    private string $port;
    private string $username;
    private string $password;
    private string $dbname;
    private string $dsn;

    protected ?PDO $conn = null;

    public function __construct()
    {
        $localConfig = __DIR__ . '/database.local.php';
        $configPath = is_file($localConfig) ? $localConfig : __DIR__ . '/database.example.php';
        $config = require $configPath;

        if (!is_array($config)) {
            throw new RuntimeException('Database configuration must return an array.');
        }

        foreach (['dsn', 'username', 'password'] as $key) {
            if (!array_key_exists($key, $config) || !is_string($config[$key])) {
                throw new RuntimeException("Database configuration is missing a valid {$key} value.");
            }
        }

        $this->dsn = trim($config['dsn']);
        $this->username = $config['username'];
        $this->password = $config['password'];

        if (!str_starts_with($this->dsn, 'pgsql:')) {
            throw new RuntimeException('MoniTrack requires a PostgreSQL PDO DSN.');
        }

        $dsnOptions = [];
        foreach (explode(';', substr($this->dsn, strlen('pgsql:'))) as $option) {
            $separator = strpos($option, '=');
            if ($separator === false) {
                continue;
            }

            $key = strtolower(trim(substr($option, 0, $separator)));
            $value = trim(substr($option, $separator + 1));
            $dsnOptions[$key] = $value;
        }

        $this->host = $dsnOptions['host'] ?? 'localhost';
        $this->port = $dsnOptions['port'] ?? '5432';
        $this->dbname = $dsnOptions['dbname'] ?? ($dsnOptions['database'] ?? '');

        if ($this->dbname === '') {
            throw new RuntimeException('PostgreSQL database name is missing from the DSN.');
        }
    }

    public function connect(): PDO
    {
        if ($this->conn instanceof PDO) {
            return $this->conn;
        }

        try {
            $this->conn = new PDO($this->dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            error_log('MoniTrack PostgreSQL connection failed; PDO exception code ' . $exception->getCode());
            throw new RuntimeException('Could not connect to the MoniTrack PostgreSQL database.', 0, $exception);
        }

        return $this->conn;
    }
}
