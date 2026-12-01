<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Shipment $s, array $over = []): array
    {
        return array_merge([
            'shipment_id' => $s->id, 'method' => 'CARD', 'amount' => '1.500.000',
            'card_number' => '4242 4242 4242 4242', 'card_name' => 'Budi Santoso', 'card_expiry' => '12/39', 'card_cvv' => '123',
        ], $over);
    }

    public function test_pages_open_even_when_empty(): void
    {
        $u = User::factory()->customer()->create();
        $this->actingAs($u)->get('/pembayaran')->assertOk()->assertSee('Belum ada data pengiriman');
        $this->get('/transaksi')->assertOk()->assertSee('Belum ada data');
    }

    public function test_card_payment_succeeds_and_never_stores_card_number_or_cvv(): void
    {
        $u = User::factory()->customer()->create();
        $s = Shipment::factory()->create(['customer_id' => $u->id]);
        $this->actingAs($u)->get('/pembayaran')->assertOk()->assertSee($s->shipment_number);
        $this->post('/pembayaran', $this->payload($s))->assertSessionHasNoErrors();
        $p = Payment::first();
        $this->assertSame('SUCCESS', $p->status);
        $this->assertSame('4242', $p->card_last4);
        $this->assertSame('Visa', $p->card_brand);
        $this->assertSame(1500000.0, $p->amount);
        $this->assertMatchesRegularExpression('/^TRX-\d{6}$/', $p->transaction_code);
        $dump = json_encode(\DB::table('payments')->get());
        $this->assertStringNotContainsString('4242424242424242', $dump);
        $this->assertStringNotContainsString('"123"', $dump);
        $this->get('/transaksi')->assertOk()->assertSee($p->transaction_code)->assertSee('Berhasil')->assertSee('Rp 1.500.000')->assertSee('Detail');
        $this->get("/transaksi/{$p->id}")->assertOk()->assertSee('4242');
    }

    public function test_declined_card_is_failed(): void
    {
        $u = User::factory()->customer()->create();
        $s = Shipment::factory()->create(['customer_id' => $u->id]);
        $this->actingAs($u)->post('/pembayaran', $this->payload($s, ['card_number' => '4000000000000002']))->assertRedirect();
        $this->assertSame('FAILED', Payment::first()->status);
        $this->get('/transaksi?status=FAILED')->assertOk()->assertSee('Gagal');
    }

    public function test_card_validation(): void
    {
        $u = User::factory()->customer()->create();
        $s = Shipment::factory()->create(['customer_id' => $u->id]);
        $this->actingAs($u);
        $this->post('/pembayaran', $this->payload($s, ['card_number' => '1234567890123456']))->assertSessionHasErrors('card_number');
        $this->post('/pembayaran', $this->payload($s, ['card_expiry' => '01/20']))->assertSessionHasErrors('card_expiry');
        $this->post('/pembayaran', $this->payload($s, ['card_expiry' => '13/30']))->assertSessionHasErrors('card_expiry');
        $this->post('/pembayaran', $this->payload($s, ['card_cvv' => '1']))->assertSessionHasErrors('card_cvv');
        $this->post('/pembayaran', $this->payload($s, ['card_name' => '']))->assertSessionHasErrors('card_name');
        $this->post('/pembayaran', $this->payload($s, ['amount' => '5']))->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::count());
    }

    public function test_bank_transfer_and_qris_are_pending_then_confirmable(): void
    {
        $u = User::factory()->customer()->create();
        $s = Shipment::factory()->create(['customer_id' => $u->id]);
        $this->actingAs($u);
        $this->post('/pembayaran', ['shipment_id' => $s->id, 'method' => 'BANK_TRANSFER', 'amount' => '250000', 'bank_name' => 'BCA'])->assertSessionHasNoErrors();
        $this->post('/pembayaran', ['shipment_id' => $s->id, 'method' => 'QRIS', 'amount' => '300000'])->assertSessionHasNoErrors();
        $bank = Payment::where('method', 'BANK_TRANSFER')->first();
        $qris = Payment::where('method', 'QRIS')->first();
        $this->assertSame('PENDING', $bank->status);
        $this->assertStringStartsWith('8808', $bank->va_number);
        $this->assertNotEmpty($qris->qris_ref);
        $this->get("/transaksi/{$bank->id}")->assertOk()->assertSee($bank->va_number)->assertSee('Menunggu');
        $this->get("/transaksi/{$qris->id}")->assertOk()->assertSee('QRIS');
        $this->post("/transaksi/{$bank->id}/konfirmasi")->assertSessionHasNoErrors();
        $this->assertSame('SUCCESS', $bank->fresh()->status);
        $qris->update(['expires_at' => now()->subMinute()]);
        $this->post("/transaksi/{$qris->id}/konfirmasi")->assertSessionHasErrors('payment');
        $this->assertSame('FAILED', $qris->fresh()->status);
        $bad = $this->post('/pembayaran', ['shipment_id' => $s->id, 'method' => 'BANK_TRANSFER', 'amount' => '250000', 'bank_name' => 'XYZ']);
        $bad->assertSessionHasErrors('bank_name');
    }

    public function test_customer_cannot_pay_or_see_others(): void
    {
        $a = User::factory()->customer()->create();
        $b = User::factory()->customer()->create();
        $sb = Shipment::factory()->create(['customer_id' => $b->id]);
        $this->actingAs($a)->post('/pembayaran', $this->payload($sb))->assertForbidden();
        $this->actingAs($b)->post('/pembayaran', $this->payload($sb))->assertSessionHasNoErrors();
        $p = Payment::first();
        $this->actingAs($a)->get("/transaksi/{$p->id}")->assertForbidden();
        $this->post("/transaksi/{$p->id}/konfirmasi")->assertForbidden();
        $this->get('/transaksi')->assertOk()->assertDontSee($p->transaction_code);
        $this->actingAs(User::factory()->admin()->create())->get('/transaksi')->assertOk()->assertSee($p->transaction_code);
        $this->get('/transaksi?q='.$sb->shipment_number.'&method=CARD&status=SUCCESS')->assertOk()->assertSee($p->transaction_code);
        $this->get('/transaksi?status=ZZZ')->assertSessionHasErrors('status');
    }

    public function test_seeded_demo_payments_show(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->assertGreaterThan(0, Payment::count());
        foreach (['admin', 'operator', 'customer'] as $r) {
            $u = User::where('role', $r)->first();
            $this->actingAs($u)->get('/transaksi')->assertOk();
            $this->get('/pembayaran')->assertOk();
        }
        $this->actingAs(User::where('role', 'admin')->first());
        foreach (Payment::all() as $p) {
            $this->get("/transaksi/{$p->id}")->assertOk();
        }
    }
}
