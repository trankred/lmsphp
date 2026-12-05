<?php
declare(strict_types=1);

abstract class BaseModel {
    protected PDO $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    protected function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->pdo->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $stmt->bindValue($i + 1, $value, match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }
        $stmt->execute();
        return $stmt;
    }
    protected function fetchOne(string $sql, array $params = []): ?array {
        return $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    protected function fetchAll(string $sql, array $params = []): array {
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }
    protected function execute(string $sql, array $params = []): int {
        return $this->query($sql, $params)->rowCount();
    }
}
