<?php
function config(): array {
	static $cfg = null;
	if ($cfg === null) {
		$cfg = require __DIR__ . '/config.php';
	}
	return $cfg;
}

function db(): Database {
	static $db = null;
	if ($db === null) {
		$cfg = config();
		$db = new Database($cfg['db']);
	}
	return $db;
}

function h(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function request_method(): string { return $_SERVER['REQUEST_METHOD'] ?? 'GET'; }

function base_url(): string {
	$script = $_SERVER['SCRIPT_NAME'] ?? '';
	$dir = rtrim(str_replace('\\','/',dirname($script)), '/');
	return $dir === '' ? '/' : $dir . '/';
}

function redirect(string $url): void {
	header('Location: ' . $url);
	exit;
}

function is_assoc(array $arr): bool { return array_keys($arr) !== range(0, count($arr) - 1); }

function parse_int_or_null($value): ?int {
	if ($value === '' || $value === null) return null;
	return is_numeric($value) ? (int)$value : null;
}

function parse_float_or_null($value): ?float {
	if ($value === '' || $value === null) return null;
	return is_numeric($value) ? (float)$value : null;
}

function is_date_column(string $type): bool {
	$type = strtolower($type);
	return str_contains($type, 'date') || str_contains($type, 'time');
}

function humanize_table(string $table): string {
	// Strip common prefixes like tbl, tb, t_
	$name = preg_replace('/^(tbl|tb|t)_?/i', '', $table);
	// Replace underscores with spaces and title case
	$name = str_replace('_', ' ', $name);
	$name = ucwords($name);
	return $name;
}


