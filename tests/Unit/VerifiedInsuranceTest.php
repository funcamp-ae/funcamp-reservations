<?php

namespace Tests\Unit;

use App\Models\Order;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

class VerifiedInsuranceTest extends TestCase
{
    public function test_only_verified_insurance_for_this_order_is_counted()
    {
        $resolver = Model::getConnectionResolver();
        $db = new Manager();
        $db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db->bootEloquent();
        try {
            $db->getConnection()->getSchemaBuilder()->create('payments', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('order_id');
                $table->integer('verified');
                $table->string('statement');
                $table->decimal('price');
            });
            $db->getConnection()->table('payments')->insert([
                ['order_id' => 1, 'verified' => 1, 'statement' => 'the_insurance', 'price' => 300],
                ['order_id' => 1, 'verified' => 0, 'statement' => 'the_insurance', 'price' => 500],
                ['order_id' => 1, 'verified' => 1, 'statement' => 'deposit', 'price' => 700],
                ['order_id' => 2, 'verified' => 1, 'statement' => 'the_insurance', 'price' => 900],
            ]);
            $order = new Order();
            $order->id = 1;
            $order->insurance_sum = 800;
            $this->assertSame(1, $order->verifiedInsurance()->count());
            $this->assertCount(1, $order->verifiedInsurance()->get());
            $this->assertEquals(300, $order->verifiedInsuranceAmount());
            $order->id = 3;
            $this->assertEquals(0, $order->verifiedInsuranceAmount());
        } finally {
            if ($resolver) {
                Model::setConnectionResolver($resolver);
            } else {
                Model::unsetConnectionResolver();
            }
        }
    }
}
