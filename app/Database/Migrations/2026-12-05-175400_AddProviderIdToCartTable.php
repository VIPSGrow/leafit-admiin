<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProviderIdToCartTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cart', [
            'provider_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'default'    => null,
            ],
        ]);

        $cartTable = $this->db->prefixTable('cart');
        $servicesTable = $this->db->prefixTable('services');
        $this->db->query(
            "UPDATE {$cartTable} c
             JOIN {$servicesTable} s ON s.id = c.service_id
             SET c.provider_id = s.user_id
             WHERE c.provider_id IS NULL"
        );
    }

    public function down()
    {
        $this->forge->dropColumn('cart', 'provider_id');
    }
}
