<?php
// core/Database.php

class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        // MySQL defaults work on most hosts. Override them with environment
        // variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) or with an
        // uncommitted config/db.local.php file for local development.
        $local = $GLOBALS['app_local_config'] ?? [];
        $host = getenv('DB_HOST') ?: ($local['host'] ?? '127.0.0.1');
        $port = getenv('DB_PORT') ?: ($local['port'] ?? '3306');
        $db   = getenv('DB_NAME') ?: ($local['name'] ?? 'local_farmer_db');
        $user = getenv('DB_USER') ?: ($local['user'] ?? 'root');
        $passEnv = getenv('DB_PASS');
        $pass = $passEnv !== false ? $passEnv : ($local['pass'] ?? '');

        try {
            $this->pdo = new PDO(
                "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('Database connection failed. Please try again later.');
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->pdo;
    }
}
