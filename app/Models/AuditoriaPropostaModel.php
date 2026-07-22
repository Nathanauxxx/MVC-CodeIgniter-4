<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditoriaPropostaModel extends Model
{
    protected $table            = 'auditoria_propostas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['proposta_id', 'actor', 'evento', 'payload'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
