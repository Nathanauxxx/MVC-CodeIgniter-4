<?php

namespace App\Models;

use CodeIgniter\Model;

class ClienteModel extends Model
{
    protected $table            = 'clientes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['nome', 'email', 'documento'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules      = [
        'nome'      => 'required|min_length[3]|max_length[255]',
        'email'     => 'required|valid_email|is_unique[clientes.email]',
        'documento' => 'required|validDocumento',
    ];
    protected $validationMessages   = [
        'documento' => [
            'validDocumento' => 'Documento deve ser um CPF ou CNPJ válido.',
        ],
    ];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;
}
