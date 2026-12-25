<?php
declare(strict_types=1);

abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::pdo();
    }

    protected function transaction(callable $fn): mixed
    {
        $startedHere = !$this->db->inTransaction();
        if ($startedHere) {
            $this->db->beginTransaction();
        }

        try {
            $result = $fn($this->db);
            if ($startedHere && $this->db->inTransaction()) {
                $this->db->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($startedHere && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
