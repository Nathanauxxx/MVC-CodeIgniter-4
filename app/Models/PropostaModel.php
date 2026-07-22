<?php

namespace App\Models;

use CodeIgniter\Model;

class PropostaModel extends Model
{
    protected $table            = 'propostas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = ['cliente_id', 'produto', 'valor_mensal', 'status', 'origem', 'versao'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [
        'cliente_id'   => 'required|integer',
        'produto'      => 'required|max_length[255]',
        'valor_mensal' => 'required|decimal',
        'status'       => 'required|in_list[DRAFT,SUBMITTED,APPROVED,REJECTED,CANCELED]',
        'origem'       => 'required|in_list[APP,SITE,API]',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;
}
