<?php

namespace Tests\Feature;

use Tests\TestCase;

class CheckoutPaymentPreviewTest extends TestCase
{
    public function test_checkout_preview_matches_the_stitch_sections_and_marks_sample_values_as_demo(): void
    {
        $this->get(route('design-preview.checkout'))
            ->assertOk()
            ->assertSee('Checkout & Pengiriman')
            ->assertSee('Alamat Pengiriman')
            ->assertSee('Rincian Pengiriman per Seller')
            ->assertSee('Kelompok Tani Contoh')
            ->assertSee('Koperasi Contoh')
            ->assertSee('Total contoh')
            ->assertSee('Tidak terhubung ke keranjang, pesanan, atau payment gateway.');
    }

    public function test_payment_preview_and_each_payment_state_are_explicitly_non_transactional(): void
    {
        $this->get(route('design-preview.payment'))
            ->assertOk()
            ->assertSee('Pilih Metode Pembayaran')
            ->assertSee('QRIS')
            ->assertSee('Virtual Account')
            ->assertSee('E-Wallet')
            ->assertSee('Lihat instruksi (DEMO)');

        foreach (['pending', 'verifying', 'success', 'failed', 'expired'] as $state) {
            $this->get(route('design-preview.payment.instruction', [
                'method' => 'qris',
                'state' => $state,
            ]))
                ->assertOk()
                ->assertSee('Status preview:')
                ->assertSee('DEMO-0001');
        }

        $this->get(route('design-preview.payment.instruction', ['state' => 'success']))
            ->assertOk()
            ->assertSee('Tidak ada pembayaran yang diterima atau diverifikasi.');

        $this->get(route('design-preview.payment.instruction'))
            ->assertOk()
            ->assertSee('src="'.asset('images/panemu-logo.png').'"', false)
            ->assertSee('aria-label="Emblem QRIS"', false);

        $this->get(route('design-preview.payment.instruction', ['method' => 'va:BNI']))
            ->assertOk()
            ->assertSee('BNI Virtual Account')
            ->assertSee('aria-label="Emblem BNI Virtual Account"', false)
            ->assertSee('DEMO — NOMOR TIDAK AKTIF');

        $this->get(route('design-preview.payment.instruction', ['method' => 'ewallet:DANA']))
            ->assertOk()
            ->assertSee('DANA')
            ->assertSee('aria-label="Emblem DANA"', false)
            ->assertDontSee('images/gopay-logo.svg')
            ->assertSee('Integrasi aplikasi e-wallet belum tersedia.');

        $this->get(route('design-preview.payment.instruction', [
            'method' => 'ewallet:GoPay',
            'state' => 'failed',
        ]))
            ->assertOk()
            ->assertSee('src="'.asset('images/gopay-logo.svg').'"', false)
            ->assertSee('alt="Logo GoPay"', false)
            ->assertSee('aria-label="Emblem GoPay"', false)
            ->assertSee('class="h-10 w-10 shrink-0 object-contain"', false)
            ->assertDontSee('gopay-app-preview.webp');
    }

    public function test_payment_preview_rejects_unknown_method_or_state_values(): void
    {
        $this->from(route('design-preview.payment'))
            ->get(route('design-preview.payment.instruction', ['method' => 'unknown']))
            ->assertRedirect(route('design-preview.payment'))
            ->assertSessionHasErrors('method');

        $this->from(route('design-preview.payment'))
            ->get(route('design-preview.payment.instruction', ['state' => 'paid']))
            ->assertRedirect(route('design-preview.payment'))
            ->assertSessionHasErrors('state');
    }
}
