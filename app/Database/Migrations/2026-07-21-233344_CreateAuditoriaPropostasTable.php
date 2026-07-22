<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditoriaPropostasTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'proposta_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'actor' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
            ],
            'evento' => [
                'type'       => 'ENUM',
                'constraint' => ['CREATED', 'UPDATED_FIELDS', 'STATUS_CHANGED', 'DELETED_LOGICAL'],
            ],
            'payload' => [
                'type' => 'TEXT', // Will store JSON
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('proposta_id', 'propostas', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('auditoria_propostas');
    }

    public function down()
    {
        $this->forge->dropTable('auditoria_propostas');
    }
}
