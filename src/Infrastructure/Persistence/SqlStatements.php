<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use PDO;
use PDOStatement;

final class SqlStatements
{
    /** @var array<string, string> */
    private array $sources = [];

    public function __construct(private readonly PDO $db) {}

    public function prepare(string $name): PDOStatement
    {
        if (!preg_match('~\A[a-z-]+(?:/[a-z-]+)?\z~', $name)) {
            throw new \LogicException('Invalid SQL name');
        }
        if (!isset($this->sources[$name])) {
            $source = file_get_contents(dirname(__DIR__, 3) . '/sql/' . $name . '.sql');
            if ($source === false) { throw new \RuntimeException('Missing SQL: ' . $name); }
            $this->sources[$name] = $source;
        }
        return $this->db->prepare($this->sources[$name]);
    }

    /** @param array<array-key, int|string|null> $parameters */
    public function execute(string $name, array $parameters = []): PDOStatement
    {
        $stmt = $this->prepare($name);
        $stmt->execute($parameters);
        return $stmt;
    }

    public function transaction(callable $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }
}
