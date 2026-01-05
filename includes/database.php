<?php
/**
 * Database Connection and Operations
 */

class Database {
    private PDO $pdo;
    private static ?Database $instance = null;

    public function __construct(array $config) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'], $config['port'], $config['database'], $config['charset']
        );
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        try {
            $this->pdo = new PDO($dsn, $config['username'], $config['password'], $options);
            
            // Set proper collation
            if (!empty($config['collation'])) {
                $this->pdo->exec('SET NAMES ' . $config['charset'] . ' COLLATE ' . $config['collation']);
            }
        } catch (PDOException $e) {
            // Log the error
            error_log('Database connection failed: ' . $e->getMessage());
            throw new PDOException('Unable to connect to database. Please check your database configuration and ensure MySQL is running.', 0, $e);
        }
    }

    public static function getInstance(array $config = null): Database {
        if (self::$instance === null) {
            if ($config === null) {
                throw new InvalidArgumentException('Database config required for first instance');
            }
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    public function pdo(): PDO {
        return $this->pdo;
    }

    public function listTables(): array {
        $stmt = $this->pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        return $stmt->fetchAll(PDO::FETCH_NUM);
    }

    public function getColumns(string $table): array {
        $stmt = $this->pdo->prepare('SHOW FULL COLUMNS FROM `' . str_replace('`', '', $table) . '`');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPrimaryKey(string $table): ?string {
        $stmt = $this->pdo->prepare('SHOW KEYS FROM `' . str_replace('`', '', $table) . '` WHERE Key_name = "PRIMARY"');
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? $row['Column_name'] : null;
    }

    public function getForeignKeys(string $table): array {
        $sql = 'SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL';
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$table]);
        
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['COLUMN_NAME']] = [$row['REFERENCED_TABLE_NAME'], $row['REFERENCED_COLUMN_NAME']];
        }
        return $result;
    }

    public function beginTransaction(): bool {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool {
        return $this->pdo->commit();
    }

    public function rollback(): bool {
        return $this->pdo->rollback();
    }
}