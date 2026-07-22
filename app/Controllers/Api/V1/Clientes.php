<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use App\Models\ClienteModel;

class Clientes extends BaseController
{
    use ResponseTrait;

    protected $model;

    public function __construct()
    {
        $this->model = new ClienteModel();
    }

    public function create()
    {
        $data = $this->request->getJSON(true);

        if ($this->model->insert($data)) {
            $data['id'] = $this->model->getInsertID();
            return $this->respondCreated($data, 'Cliente criado com sucesso.');
        }

        return $this->failValidationErrors($this->model->errors());
    }

    public function show($id = null)
    {
        $cliente = $this->model->find($id);

        if ($cliente) {
            return $this->respond($cliente);
        }

        return $this->failNotFound('Cliente não encontrado.');
    }
}
