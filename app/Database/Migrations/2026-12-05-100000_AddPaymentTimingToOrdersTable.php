<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentTimingToOrdersTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('orders', [
            'payment_timing' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'null'       => true,
                'after'      => 'payment_method',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('orders', 'payment_timing');
    }
}
