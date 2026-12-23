<?php
/**
 * Modèle de base : contient les opérations communes à toutes les tables.
 */
abstract class Model
{
    protected $db;
    protected $table;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all($orderBy = 'id ASC')
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$orderBy}";
        return $this->db->query($sql)->fetchAll();
    }

    public function find($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([(int) $id]);
        return $stmt->fetch();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([(int) $id]);
    }

    public function count()
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
    }
}
