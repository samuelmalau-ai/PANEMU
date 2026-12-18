<?php

namespace App\Services\Concerns;

use App\Models\CheckoutTransaction;

/**
 * Potongan payload Midtrans yang identik untuk Snap dan Core API QRIS,
 * agar nominal item selalu sama dengan transaction_details.gross_amount.
 */
trait BuildsMidtransPayload
{
    /**
     * @return array<int, array{id: string, price: int, quantity: int, name: string}>
     */
    protected function midtransItemDetails(CheckoutTransaction $checkout): array
    {
        $itemDetails = [];
        foreach ($checkout->orders as $order) {
            foreach ($order->items as $item) {
                $itemDetails[] = [
                    'id' => 'product-'.$item->product_id,
                    'price' => $item->line_total_idr,
                    'quantity' => 1,
                    'name' => mb_substr(
                        $item->product_name_snapshot.' · '.$item->quantity.' '.$item->unit_code_snapshot,
                        0,
                        50,
                    ),
                ];
            }

            if ((int) $order->shipping_fee_idr > 0) {
                $itemDetails[] = [
                    'id' => 'shipping-order-'.$order->id,
                    'price' => (int) $order->shipping_fee_idr,
                    'quantity' => 1,
                    'name' => mb_substr('Ongkir '.$order->seller_name_snapshot, 0, 50),
                ];
            }
        }

        return $itemDetails;
    }

    protected function midtransCustomerDetails(CheckoutTransaction $checkout): array
    {
        $customerDetails = [
            'first_name' => mb_substr($checkout->buyer->name, 0, 50),
            'email' => $checkout->buyer->email,
            'shipping_address' => [
                'address' => mb_substr($checkout->shipping_address_snapshot, 0, 200),
                'country_code' => 'IDN',
            ],
        ];
        if (filled($checkout->buyer->phone)) {
            $customerDetails['phone'] = (string) $checkout->buyer->phone;
        }

        return $customerDetails;
    }

    /**
     * Nominal Midtrans selalu dikirim dengan dua angka desimal (contoh "15500.00").
     */
    protected function amountMatches(string $grossAmount, int $expectedAmount): bool
    {
        if (! preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/', $grossAmount, $matches)) {
            return false;
        }

        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return $fraction === '00' && $matches[1] === (string) $expectedAmount;
    }
}
