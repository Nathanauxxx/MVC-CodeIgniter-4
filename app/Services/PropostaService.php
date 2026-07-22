<?php

namespace App\Services;

use App\Models\PropostaModel;
use App\Models\AuditoriaPropostaModel;

class PropostaService
{
    protected PropostaModel $propostaModel;
    protected AuditoriaPropostaModel $auditoriaModel;
    protected $cache;

    /**
     * Valid status transitions (State Machine).
     */
    protected const STATUS_TRANSITIONS = [
        'DRAFT'     => ['SUBMITTED', 'CANCELED'],
        'SUBMITTED' => ['APPROVED', 'REJECTED', 'CANCELED'],
        'APPROVED'  => [],
        'REJECTED'  => [],
        'CANCELED'  => [],
    ];

    /**
     * Final (immutable) states.
     */
    protected const FINAL_STATES = ['APPROVED', 'REJECTED', 'CANCELED'];

    public function __construct()
    {
        $this->propostaModel  = new PropostaModel();
        $this->auditoriaModel = new AuditoriaPropostaModel();
        $this->cache          = \Config\Services::cache();
    }

    /**
     * Creates a new Proposta with idempotency check.
     */
    public function createProposta(array $data, string $idempotencyKey, string $actor = 'system'): array
    {
        // 1. Check Idempotency Key
        $cacheKey = 'idempotency_create_' . md5($idempotencyKey);
        $cached = $this->cache->get($cacheKey);
        if ($cached) {
            return ['status' => 'conflict', 'message' => 'Requisição duplicada. Idempotency-Key já foi processada.'];
        }

        // 2. Initialize defaults
        $data['status'] = 'DRAFT';
        $data['versao'] = 1;

        // 3. Insert
        $id = $this->propostaModel->insert($data);
        if (!$id) {
            return ['status' => 'error', 'errors' => $this->propostaModel->errors()];
        }

        // 4. Audit log
        $this->logAuditoria($id, $actor, 'CREATED', $data);

        // 5. Save idempotency key in cache (24h TTL)
        $this->cache->save($cacheKey, $id, 86400);

        return ['status' => 'success', 'data' => $this->propostaModel->find($id)];
    }

    /**
     * Updates editable fields of a Proposta with optimistic lock.
     */
    public function updateProposta(int $id, array $data, int $versaoAtual, string $actor = 'system'): array
    {
        $proposta = $this->propostaModel->find($id);
        if (!$proposta) {
            return ['status' => 'not_found', 'message' => 'Proposta não encontrada.'];
        }

        // Block changes on final states
        if (in_array($proposta['status'], self::FINAL_STATES)) {
            return ['status' => 'error', 'message' => 'Proposta em estado final não pode ser alterada.'];
        }

        // Optimistic Lock check
        if ((int)$proposta['versao'] !== (int)$versaoAtual) {
            return ['status' => 'conflict', 'message' => 'Conflito de versão. A proposta foi modificada por outro processo. Recarregue os dados.'];
        }

        // Track changed fields for audit
        $changedFields = [];
        foreach ($data as $key => $value) {
            if (isset($proposta[$key]) && $proposta[$key] != $value) {
                $changedFields[$key] = ['old' => $proposta[$key], 'new' => $value];
            }
        }

        // Increment version
        $data['versao'] = (int)$proposta['versao'] + 1;

        if (!$this->propostaModel->update($id, $data)) {
            return ['status' => 'error', 'errors' => $this->propostaModel->errors()];
        }

        // Audit log with detailed changes
        $this->logAuditoria($id, $actor, 'UPDATED_FIELDS', $changedFields);

        return ['status' => 'success', 'data' => $this->propostaModel->find($id)];
    }

    /**
     * Changes the status of a Proposta following the state machine rules.
     * Supports optional idempotency key (required for submit).
     */
    public function changeStatus(int $id, string $novoStatus, int $versaoAtual, string $actor = 'system', ?string $idempotencyKey = null): array
    {
        // Idempotency check (for submit)
        if ($idempotencyKey !== null) {
            $cacheKey = 'idempotency_submit_' . md5($idempotencyKey);
            $cached = $this->cache->get($cacheKey);
            if ($cached) {
                return ['status' => 'conflict', 'message' => 'Requisição duplicada. Idempotency-Key já foi processada.'];
            }
        }

        $proposta = $this->propostaModel->find($id);
        if (!$proposta) {
            return ['status' => 'not_found', 'message' => 'Proposta não encontrada.'];
        }

        // Validate state transition
        $statusAtual = $proposta['status'];
        if (!isset(self::STATUS_TRANSITIONS[$statusAtual]) || !in_array($novoStatus, self::STATUS_TRANSITIONS[$statusAtual])) {
            return ['status' => 'error', 'message' => "Transição inválida de {$statusAtual} para {$novoStatus}."];
        }

        // Optimistic Lock check
        if ((int)$proposta['versao'] !== (int)$versaoAtual) {
            return ['status' => 'conflict', 'message' => 'Conflito de versão. A proposta foi modificada por outro processo. Recarregue os dados.'];
        }

        $updateData = [
            'status' => $novoStatus,
            'versao' => (int)$proposta['versao'] + 1,
        ];

        if (!$this->propostaModel->update($id, $updateData)) {
            return ['status' => 'error', 'errors' => $this->propostaModel->errors()];
        }

        // Audit log
        $this->logAuditoria($id, $actor, 'STATUS_CHANGED', [
            'old_status' => $statusAtual,
            'new_status' => $novoStatus,
        ]);

        // Save idempotency key if provided
        if ($idempotencyKey !== null) {
            $this->cache->save('idempotency_submit_' . md5($idempotencyKey), $id, 86400);
        }

        return ['status' => 'success', 'data' => $this->propostaModel->find($id)];
    }

    /**
     * Soft-deletes a Proposta and logs auditing.
     */
    public function deleteProposta(int $id, string $actor = 'system'): array
    {
        $proposta = $this->propostaModel->find($id);
        if (!$proposta) {
            return ['status' => 'not_found', 'message' => 'Proposta não encontrada.'];
        }

        $this->propostaModel->delete($id);

        $this->logAuditoria($id, $actor, 'DELETED_LOGICAL', [
            'proposta_id' => $id,
            'status_at_deletion' => $proposta['status'],
        ]);

        return ['status' => 'success', 'data' => ['message' => 'Proposta excluída com sucesso (soft delete).']];
    }

    /**
     * Inserts a record in the auditoria_propostas table.
     */
    protected function logAuditoria(int $propostaId, string $actor, string $evento, array $payload = []): void
    {
        $this->auditoriaModel->insert([
            'proposta_id' => $propostaId,
            'actor'       => $actor,
            'evento'      => $evento,
            'payload'     => json_encode($payload),
        ]);
    }
}
