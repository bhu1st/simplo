<?php
namespace Simplo;

class Model
{
    protected $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db;
    }

    public function hasDatabase(): bool
    {
        return $this->db !== null;
    }
}