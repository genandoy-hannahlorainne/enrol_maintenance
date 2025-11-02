<?php
class Database {
	private PDO $pdo;

	public function __construct(array $config) {
		$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
			$config['host'], $config['port'], $config['database'], $config['charset']
		);
		$options = [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		];
		$this->pdo = new PDO($dsn, $config['username'], $config['password'], $options);
		// Ensure proper collation per connection
		if (!empty($config['collation'])) {
			$this->pdo->exec('SET NAMES ' . $config['charset'] . ' COLLATE ' . $config['collation']);
		}
	}

	public function pdo(): PDO { return $this->pdo; }

	public function listTables(): array {
		$stmt = $this->pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
		return $stmt->fetchAll(PDO::FETCH_NUM);
	}

	public function getColumns(string $table): array {
		$stmt = $this->pdo->prepare('SHOW FULL COLUMNS FROM `' . str_replace('`','',$table) . '`');
		$stmt->execute();
		return $stmt->fetchAll();
	}

	public function getPrimaryKey(string $table): ?string {
		$stmt = $this->pdo->prepare('SHOW KEYS FROM `' . str_replace('`','',$table) . '` WHERE Key_name = "PRIMARY"');
		$stmt->execute();
		$row = $stmt->fetch();
		return $row ? $row['Column_name'] : null;
	}

	public function getForeignKeys(string $table): array {
		// Returns map: column => [ref_table, ref_column]
		$sql = 'SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
			FROM information_schema.KEY_COLUMN_USAGE
			WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL';
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([$table]);
		$result = [];
		foreach ($stmt->fetchAll() as $r) {
			$result[$r['COLUMN_NAME']] = [ $r['REFERENCED_TABLE_NAME'], $r['REFERENCED_COLUMN_NAME'] ];
		}
		return $result;
	}
}


