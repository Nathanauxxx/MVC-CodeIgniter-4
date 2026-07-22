<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // Seed Clientes
        $this->db->table('clientes')->insertBatch([
            [
                'nome'       => 'João Silva',
                'email'      => 'joao.silva@email.com',
                'documento'  => '52998224725', // CPF válido
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'nome'       => 'Empresa XPTO Ltda',
                'email'      => 'contato@xpto.com.br',
                'documento'  => '11222333000181', // CNPJ válido
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ]);

        // Seed Propostas
        $this->db->table('propostas')->insertBatch([
            [
                'cliente_id'   => 1,
                'produto'      => 'Seguro de Vida Premium',
                'valor_mensal' => 299.90,
                'status'       => 'DRAFT',
                'origem'       => 'SITE',
                'versao'       => 1,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ],
            [
                'cliente_id'   => 1,
                'produto'      => 'Plano de Saúde Família',
                'valor_mensal' => 899.50,
                'status'       => 'SUBMITTED',
                'origem'       => 'APP',
                'versao'       => 2,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ],
            [
                'cliente_id'   => 2,
                'produto'      => 'Consórcio Imobiliário',
                'valor_mensal' => 1500.00,
                'status'       => 'APPROVED',
                'origem'       => 'API',
                'versao'       => 3,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ],
        ]);

        // Seed Auditoria
        $this->db->table('auditoria_propostas')->insertBatch([
            [
                'proposta_id' => 1,
                'actor'       => 'system',
                'evento'      => 'CREATED',
                'payload'     => json_encode(['produto' => 'Seguro de Vida Premium', 'valor_mensal' => 299.90]),
                'created_at'  => date('Y-m-d H:i:s'),
            ],
            [
                'proposta_id' => 2,
                'actor'       => 'user:123',
                'evento'      => 'STATUS_CHANGED',
                'payload'     => json_encode(['old_status' => 'DRAFT', 'new_status' => 'SUBMITTED']),
                'created_at'  => date('Y-m-d H:i:s'),
            ],
            [
                'proposta_id' => 3,
                'actor'       => 'user:456',
                'evento'      => 'STATUS_CHANGED',
                'payload'     => json_encode(['old_status' => 'SUBMITTED', 'new_status' => 'APPROVED']),
                'created_at'  => date('Y-m-d H:i:s'),
            ],
        ]);
    }
}
