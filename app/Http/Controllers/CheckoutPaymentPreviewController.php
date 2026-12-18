<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutPaymentPreviewController extends Controller
{
    private const METHODS = [
        'qris',
        'va:BCA',
        'va:Mandiri',
        'va:BNI',
        'va:BRI',
        'ewallet:GoPay',
        'ewallet:OVO',
        'ewallet:DANA',
        'ewallet:ShopeePay',
    ];

    private const BANKS = ['BCA', 'Mandiri', 'BNI', 'BRI'];

    private const WALLETS = ['GoPay', 'OVO', 'DANA', 'ShopeePay'];

    private const STATES = ['pending', 'verifying', 'success', 'failed', 'expired'];

    public function checkout(): View
    {
        return view('checkout-preview.checkout', $this->previewOrder());
    }

    public function payment(): View
    {
        return view('checkout-preview.payment', $this->previewOrder());
    }

    public function instruction(Request $request): View
    {
        $selection = $request->validate([
            'method' => ['nullable', 'string', Rule::in(self::METHODS)],
            'state' => ['nullable', 'string', Rule::in(self::STATES)],
        ]);
        $method = $selection['method'] ?? 'qris';
        [$methodType, $methodOption] = array_pad(explode(':', $method, 2), 2, null);

        return view('checkout-preview.instruction', array_merge(
            $this->previewOrder(),
            [
                'method' => $method,
                'methodType' => $methodType,
                'bank' => $methodType === 'va' ? $methodOption : 'BCA',
                'wallet' => $methodType === 'ewallet' ? $methodOption : 'GoPay',
                'methodLabel' => match ($methodType) {
                    'va' => $methodOption.' Virtual Account',
                    'ewallet' => $methodOption,
                    default => 'QRIS',
                },
                'state' => $selection['state'] ?? 'pending',
                'states' => [
                    'pending' => 'Menunggu pembayaran',
                    'verifying' => 'Sedang memverifikasi',
                    'success' => 'Berhasil (DEMO)',
                    'failed' => 'Gagal (DEMO)',
                    'expired' => 'Kedaluwarsa (DEMO)',
                ],
            ],
        ));
    }

    private function previewOrder(): array
    {
        return [
            'address' => [
                'recipient' => 'Penerima Contoh',
                'phone' => '+62 812-0000-0000',
                'full' => 'Alamat contoh untuk pratinjau desain, Kebon Jeruk, Jakarta Barat.',
            ],
            'sellerGroups' => [
                [
                    'seller' => 'Kelompok Tani Contoh',
                    'location' => 'Bandung Barat',
                    'quantity' => '40 kg',
                    'shippingOptions' => [
                        ['name' => 'Pengiriman dingin (contoh)', 'eta' => '1 hari • DEMO', 'fee' => 85000],
                        ['name' => 'Pengiriman reguler (contoh)', 'eta' => '1–2 hari • DEMO', 'fee' => 60000],
                    ],
                    'products' => [
                        [
                            'name' => 'Cabai Merah Keriting',
                            'quantity' => '30 kg',
                            'unitPrice' => 39500,
                            'subtotal' => 1185000,
                        ],
                        [
                            'name' => 'Tomat Merah Segar',
                            'quantity' => '10 kg',
                            'unitPrice' => 14500,
                            'subtotal' => 145000,
                        ],
                    ],
                ],
                [
                    'seller' => 'Koperasi Contoh',
                    'location' => 'Klaten',
                    'quantity' => '100 kg',
                    'shippingOptions' => [
                        ['name' => 'Pengiriman partai besar (contoh)', 'eta' => '2 hari • DEMO', 'fee' => 100000],
                    ],
                    'products' => [
                        [
                            'name' => 'Beras Putih Organik',
                            'quantity' => '100 kg',
                            'unitPrice' => 14500,
                            'subtotal' => 1450000,
                        ],
                    ],
                ],
            ],
            'items' => [
                ['name' => 'Cabai Merah Keriting', 'quantity' => '30 kg', 'subtotal' => 1185000],
                ['name' => 'Tomat Merah Segar', 'quantity' => '10 kg', 'subtotal' => 145000],
                ['name' => 'Beras Putih Organik', 'quantity' => '100 kg', 'subtotal' => 1450000],
            ],
            'subtotal' => 2780000,
            'shippingTotal' => 185000,
            'discount' => 75000,
            'total' => 2890000,
            'banks' => self::BANKS,
            'wallets' => self::WALLETS,
        ];
    }
}
