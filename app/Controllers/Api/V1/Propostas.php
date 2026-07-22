<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use App\Services\PropostaService;
use App\Models\PropostaModel;
use App\Models\AuditoriaPropostaModel;

class Propostas extends BaseController
{
    use ResponseTrait;

    protected $service;

    public function __construct()
    {
        $this->service = new PropostaService();
    }

    /**
     * GET /api/v1/propostas
     * Busca avançada com filtros, ordenação e paginação.
     */
    public function index()
    {
        $model = new PropostaModel();
        
        // Pagination
        $page  = (int)($this->request->getGet('page') ?? 1);
        $limit = (int)($this->request->getGet('limit') ?? 10);
        
        // Filters
        $status    = $this->request->getGet('status');
        $origem    = $this->request->getGet('origem');
        $clienteId = $this->request->getGet('cliente_id');
        $produto   = $this->request->getGet('produto');

        if ($status) {
            $model->where('status', $status);
        }
        if ($origem) {
            $model->where('origem', $origem);
        }
        if ($clienteId) {
            $model->where('cliente_id', (int)$clienteId);
        }
        if ($produto) {
            $model->like('produto', $produto);
        }

        // Ordering
        $sortBy    = $this->request->getGet('sort_by') ?? 'created_at';
        $sortOrder = $this->request->getGet('sort_order') ?? 'DESC';
        $allowedSortFields = ['id', 'produto', 'valor_mensal', 'status', 'origem', 'created_at', 'updated_at'];
        
        if (in_array($sortBy, $allowedSortFields)) {
            $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
            $model->orderBy($sortBy, $sortOrder);
        }

        $propostas = $model->paginate($limit, 'default', $page);
        
        return $this->respond([
            'data'  => $propostas,
            'pager' => $model->pager->getDetails(),
        ]);
    }

    /**
     * GET /api/v1/propostas/{id}
     */
    public function show($id = null)
    {
        $model = new PropostaModel();
        $proposta = $model->find($id);

        if ($proposta) {
            return $this->respond(['data' => $proposta]);
        }

        return $this->failNotFound('Proposta não encontrada.');
    }

    /**
     * POST /api/v1/propostas
     * Requer Header: Idempotency-Key
     */
    public function create()
    {
        $data = $this->request->getJSON(true);

        if (empty($data)) {
            return $this->fail('Request body é obrigatório e deve ser JSON válido.', 400);
        }

        $idempotencyKey = $this->request->getHeaderLine('Idempotency-Key');
        if (empty($idempotencyKey)) {
            return $this->fail('Header Idempotency-Key é obrigatório.', 400);
        }

        $actor = $this->request->getHeaderLine('X-User') ?: 'system';
        $result = $this->service->createProposta($data, $idempotencyKey, $actor);

        return $this->handleServiceResult($result, 201);
    }

    /**
     * PATCH /api/v1/propostas/{id}
     * Requer campo "versao" no body (Optimistic Lock).
     */
    public function update($id = null)
    {
        $data = $this->request->getJSON(true);

        if (empty($data)) {
            return $this->fail('Request body é obrigatório e deve ser JSON válido.', 400);
        }

        $versao = $data['versao'] ?? null;
        if ($versao === null) {
            return $this->fail('O campo versao é obrigatório para atualização (Optimistic Lock).', 400);
        }

        // Remove fields that should not be updated directly
        unset($data['status'], $data['versao'], $data['id'], $data['cliente_id']);

        $actor = $this->request->getHeaderLine('X-User') ?: 'system';
        $result = $this->service->updateProposta($id, $data, $versao, $actor);

        return $this->handleServiceResult($result);
    }

    /**
     * DELETE /api/v1/propostas/{id}
     * Exclusão lógica (soft delete) com registro em auditoria.
     */
    public function delete($id = null)
    {
        $actor = $this->request->getHeaderLine('X-User') ?: 'system';
        $result = $this->service->deleteProposta($id, $actor);

        return $this->handleServiceResult($result);
    }

    /**
     * POST /api/v1/propostas/{id}/submit
     * Requer Header: Idempotency-Key (conforme requisito).
     */
    public function submit($id = null)
    {
        $idempotencyKey = $this->request->getHeaderLine('Idempotency-Key');
        if (empty($idempotencyKey)) {
            return $this->fail('Header Idempotency-Key é obrigatório para submit.', 400);
        }

        return $this->changeStatus($id, 'SUBMITTED', $idempotencyKey);
    }

    /**
     * POST /api/v1/propostas/{id}/approve
     */
    public function approve($id = null)
    {
        return $this->changeStatus($id, 'APPROVED');
    }

    /**
     * POST /api/v1/propostas/{id}/reject
     */
    public function reject($id = null)
    {
        return $this->changeStatus($id, 'REJECTED');
    }

    /**
     * POST /api/v1/propostas/{id}/cancel
     */
    public function cancel($id = null)
    {
        return $this->changeStatus($id, 'CANCELED');
    }

    /**
     * GET /api/v1/propostas/{id}/auditoria
     */
    public function auditoria($id = null)
    {
        $model = new AuditoriaPropostaModel();
        $auditoria = $model->where('proposta_id', $id)
                           ->orderBy('created_at', 'DESC')
                           ->findAll();

        return $this->respond(['data' => $auditoria]);
    }

    /**
     * Helper: Process status change with optional idempotency.
     */
    protected function changeStatus($id, $novoStatus, $idempotencyKey = null)
    {
        $data = $this->request->getJSON(true) ?? [];
        $versao = $data['versao'] ?? null;

        if ($versao === null) {
            return $this->fail('O campo versao é obrigatório (Optimistic Lock).', 400);
        }

        $actor = $this->request->getHeaderLine('X-User') ?: 'system';
        $result = $this->service->changeStatus($id, $novoStatus, $versao, $actor, $idempotencyKey);

        return $this->handleServiceResult($result);
    }

    /**
     * Padroniza todas as respostas do Service Layer em um formato consistente.
     */
    protected function handleServiceResult($result, $successCode = 200)
    {
        switch ($result['status']) {
            case 'success':
                return $this->respond([
                    'status' => 'success',
                    'data'   => $result['data'] ?? null,
                ], $successCode);

            case 'conflict':
                return $this->respond([
                    'status'  => 'error',
                    'code'    => 409,
                    'message' => $result['message'],
                ], 409);

            case 'not_found':
                return $this->respond([
                    'status'  => 'error',
                    'code'    => 404,
                    'message' => $result['message'],
                ], 404);

            case 'error':
                $responseBody = [
                    'status'  => 'error',
                    'code'    => 400,
                    'message' => $result['message'] ?? 'Erro de validação.',
                ];
                if (isset($result['errors'])) {
                    $responseBody['errors'] = $result['errors'];
                }
                return $this->respond($responseBody, 400);

            default:
                return $this->respond([
                    'status'  => 'error',
                    'code'    => 500,
                    'message' => 'Erro interno.',
                ], 500);
        }
    }
}
