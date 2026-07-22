<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;
use App\Models\ClienteModel;
use App\Models\PropostaModel;

class PropostaApiTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $refresh   = true;
    protected $namespace = 'App';
    protected $clienteId;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test client with valid CPF
        $clienteModel = new ClienteModel();
        $this->clienteId = $clienteModel->insert([
            'nome'      => 'Cliente Teste',
            'email'     => 'teste@email.com',
            'documento' => '52998224725',
        ]);
    }

    // -------------------------------------------------------
    // Test 1: Idempotência na criação de proposta
    // -------------------------------------------------------
    public function testCreatePropostaWithIdempotency()
    {
        $payload = [
            'cliente_id'   => $this->clienteId,
            'produto'      => 'Produto Teste',
            'valor_mensal' => 500.00,
            'origem'       => 'API',
        ];

        // First request — should create successfully
        $result1 = $this->withHeaders([
            'Idempotency-Key' => 'unique-key-abc',
            'X-User'          => 'user:1',
            'Content-Type'    => 'application/json',
        ])->withBody(json_encode($payload))->post('/api/v1/propostas');

        $result1->assertStatus(201);
        $json1 = json_decode($result1->getJSON(), true);
        $this->assertEquals('DRAFT', $json1['data']['status']);

        // Second request with SAME idempotency key — must return conflict
        $result2 = $this->withHeaders([
            'Idempotency-Key' => 'unique-key-abc',
            'X-User'          => 'user:1',
            'Content-Type'    => 'application/json',
        ])->withBody(json_encode($payload))->post('/api/v1/propostas');

        $result2->assertStatus(409);
    }

    // -------------------------------------------------------
    // Test 2: Transições válidas e inválidas de status
    // -------------------------------------------------------
    public function testValidStatusTransition()
    {
        $model = new PropostaModel();
        $id = $model->insert([
            'cliente_id'   => $this->clienteId,
            'produto'      => 'Test',
            'valor_mensal' => 100.00,
            'status'       => 'DRAFT',
            'origem'       => 'API',
            'versao'       => 1,
        ]);

        // DRAFT -> SUBMITTED (valid)
        $result = $this->withHeaders([
            'X-User'          => 'user:1',
            'Idempotency-Key' => 'submit-key-1',
            'Content-Type'    => 'application/json',
        ])->withBody(json_encode(['versao' => 1]))->post("/api/v1/propostas/{$id}/submit");

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertEquals('SUBMITTED', $json['data']['status']);
    }

    public function testInvalidStatusTransition()
    {
        $model = new PropostaModel();
        $id = $model->insert([
            'cliente_id'   => $this->clienteId,
            'produto'      => 'Test',
            'valor_mensal' => 100.00,
            'status'       => 'APPROVED',
            'origem'       => 'API',
            'versao'       => 1,
        ]);

        // APPROVED -> SUBMITTED (invalid — APPROVED is a final state)
        $result = $this->withHeaders([
            'X-User'          => 'user:1',
            'Idempotency-Key' => 'submit-key-2',
            'Content-Type'    => 'application/json',
        ])->withBody(json_encode(['versao' => 1]))->post("/api/v1/propostas/{$id}/submit");

        $result->assertStatus(400);
    }

    // -------------------------------------------------------
    // Test 3: Conflito de versão (Optimistic Lock)
    // -------------------------------------------------------
    public function testOptimisticLockConflict()
    {
        $model = new PropostaModel();
        $id = $model->insert([
            'cliente_id'   => $this->clienteId,
            'produto'      => 'Test',
            'valor_mensal' => 100.00,
            'status'       => 'SUBMITTED',
            'origem'       => 'API',
            'versao'       => 5,
        ]);

        // Try to approve with old version (versao=1 but DB has versao=5)
        $result = $this->withHeaders([
            'X-User'       => 'user:1',
            'Content-Type' => 'application/json',
        ])->withBody(json_encode(['versao' => 1]))->post("/api/v1/propostas/{$id}/approve");

        $result->assertStatus(409);
    }

    // -------------------------------------------------------
    // Test 4: Busca com filtros e paginação
    // -------------------------------------------------------
    public function testSearchWithFiltersAndPagination()
    {
        $model = new PropostaModel();

        // Insert test data
        for ($i = 0; $i < 15; $i++) {
            $model->insert([
                'cliente_id'   => $this->clienteId,
                'produto'      => "Produto {$i}",
                'valor_mensal' => 10.00 * ($i + 1),
                'status'       => ($i % 2 === 0) ? 'DRAFT' : 'SUBMITTED',
                'origem'       => 'API',
                'versao'       => 1,
            ]);
        }

        // Test pagination: page 1, limit 5
        $result = $this->get('/api/v1/propostas?page=1&limit=5');
        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertCount(5, $json['data']);
        $this->assertArrayHasKey('pager', $json);

        // Test filter by status
        $result2 = $this->get('/api/v1/propostas?status=DRAFT');
        $result2->assertStatus(200);
        $json2 = json_decode($result2->getJSON(), true);
        foreach ($json2['data'] as $proposta) {
            $this->assertEquals('DRAFT', $proposta['status']);
        }
    }

    // -------------------------------------------------------
    // Test 5: Full status flow (DRAFT -> SUBMITTED -> APPROVED)
    // -------------------------------------------------------
    public function testFullStatusFlow()
    {
        $model = new PropostaModel();
        $id = $model->insert([
            'cliente_id'   => $this->clienteId,
            'produto'      => 'Full Flow Test',
            'valor_mensal' => 250.00,
            'status'       => 'DRAFT',
            'origem'       => 'SITE',
            'versao'       => 1,
        ]);

        // DRAFT -> SUBMITTED
        $r1 = $this->withHeaders([
            'X-User'          => 'user:1',
            'Idempotency-Key' => 'flow-submit-1',
            'Content-Type'    => 'application/json',
        ])->withBody(json_encode(['versao' => 1]))->post("/api/v1/propostas/{$id}/submit");
        $r1->assertStatus(200);

        // SUBMITTED -> APPROVED
        $r2 = $this->withHeaders([
            'X-User'       => 'user:1',
            'Content-Type' => 'application/json',
        ])->withBody(json_encode(['versao' => 2]))->post("/api/v1/propostas/{$id}/approve");
        $r2->assertStatus(200);
        $json2 = json_decode($r2->getJSON(), true);
        $this->assertEquals('APPROVED', $json2['data']['status']);

        // APPROVED -> anything should fail (final state)
        $r3 = $this->withHeaders([
            'X-User'       => 'user:1',
            'Content-Type' => 'application/json',
        ])->withBody(json_encode(['versao' => 3]))->post("/api/v1/propostas/{$id}/cancel");
        $r3->assertStatus(400);
    }
}
