<?php

namespace App;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    // Singleton PDO connection instance
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        // Create connection if not established
        if (self::$instance === null) {

            // Load DB_FILE from environment (supports test overrides)
            $dbFileName = $_ENV['DB_FILE'] ?? getenv('DB_FILE') ?: 'database.sqlite';
            $dbFile = __DIR__ . '/../' . $dbFileName;

            try {
                self::$instance = new PDO('sqlite:' . $dbFile);

                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

                // Enable SQLite foreign key constraints
                self::$instance->exec('PRAGMA foreign_keys = ON;');

                self::initializeTables(self::$instance);

            } catch (PDOException $e) {
                throw new RuntimeException('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    private static function initializeTables(PDO $pdo): void
    {
        // Initialize schema
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                content TEXT NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );
        ");
    }

    /**
     * Inject a PDO instance (useful for testing)
     */
    public static function setInstance(PDO $pdo): void
    {
        self::$instance = $pdo;
        self::initializeTables($pdo);
    }

    /**
     * Destroy the active connection
     */
    public static function clearInstance(): void
    {
        self::$instance = null;
    }
}
