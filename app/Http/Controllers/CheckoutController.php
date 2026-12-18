<?php

namespace App\Http\Controllers;

use App\Models\CheckoutTransaction;
use App\Models\Conversation;
use App\Models\ConversationOffer;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\MidtransQrisService;
use App\Services\MidtransSnapService;
use App\Support\PaymentStatusPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    private const PAYMENT_FILTERS = [
        'all' => 'Semua transaksi',
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Berhasil',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'reconciliation' => 'Dalam pemeriksaan',
    ];

    public function buyerIndex(Request $request): View
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User && $buyer->hasBuyerAccess(), 403);

        $filter = (string) $request->query('status', 'all');
        if (! array_key_exists($filter, self::PAYMENT_FILTERS)) {
            $filter = 'all';
        }

        $checkouts = CheckoutTransaction::query()
            ->where('buyer_id', $buyer->id)
            ->with(['orders', 'payment'])
            ->when($filter !== 'all', fn ($query) => $this->applyPaymentFilter($query, $filter))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('checkout.index', [
            'checkouts' => $checkouts,
            'filters' => self::PAYMENT_FILTERS,
            'activeFilter' => $filter,
        ]);
    }

    public function sellerOrders(Request $request): View
    {
        $seller = $request->user();
        abort_unless($seller instanceof User, 401);

        return view('checkout.seller-orders', [
            'orders' => Order::query()
                ->where('seller_user_id', $seller->id)
                ->with(['checkoutTransaction.buyer', 'items'])
                ->orderByDesc('created_at')
                ->paginate(15),
        ]);
    }

    public function startFromCart(Request $request, CheckoutService $checkoutService): RedirectResponse
    {
        $checkout = $checkoutService->startFromCart($request->user());

        return redirect()->route('checkouts.show', $checkout);
    }

    public function startFromAgreement(
        Request $request,
        Conversation $conversation,
        ConversationOffer $offer,
        CheckoutService $checkoutService,
    ): RedirectResponse {
        abort_unless($offer->conversation_id === $conversation->id, 404);
        $checkout = $checkoutService->startFromAgreement($request->user(), $offer);

        return redirect()->route('checkouts.show', $checkout);
    }

    public function show(Request $request, CheckoutTransaction $checkout): View
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
                && ($checkout->buyer_id === $user->id
                    || $checkout->orders()->where('seller_user_id', $user->id)->exists()),
            404,
        );

        $checkout->load([
            'buyer',
            'orders.seller',
            'orders.items.product',
            'orders.statusHistories',
            'payment',
            'sourceOffer',
        ]);

        return view('checkout.show', [
            'checkout' => $checkout,
            'user' => $user,
        ]);
    }

    /**
     * Halaman pembayaran PANEMU. Status dan nominal selalu dibaca dari database;
     * pembeli tidak pernah diarahkan ke Midtrans dari halaman ini tanpa audit.
     */
    public function payment(Request $request, CheckoutTransaction $checkout): View|RedirectResponse
    {
        $this->authorizeBuyer($request, $checkout);

        $checkout->load(['buyer', 'orders.seller', 'orders.items', 'payment']);
        $state = PaymentStatusPresenter::state($checkout);

        if ($state === PaymentStatusPresenter::SUCCESS) {
            return redirect()->route('checkouts.receipt', $checkout);
        }

        if ($checkout->status === 'awaiting_shipping_confirmation') {
            return redirect()->route('checkouts.show', $checkout)
                ->with('status', 'Halaman pembayaran tersedia setelah semua penjual mengonfirmasi ongkir.');
        }

        return view('checkout.payment', [
            'checkout' => $checkout,
            'payment' => $checkout->payment,
            'state' => $state,
            'stateLabel' => PaymentStatusPresenter::label($state),
            'stateMessage' => PaymentStatusPresenter::message($state),
        ]);
    }

    public function status(Request $request, CheckoutTransaction $checkout): View
    {
        $this->authorizeBuyer($request, $checkout);

        $checkout->load(['payment', 'orders']);
        $state = PaymentStatusPresenter::state($checkout);

        return view('checkout.status', [
            'checkout' => $checkout,
            'payment' => $checkout->payment,
            'state' => $state,
            'stateLabel' => PaymentStatusPresenter::label($state),
            'stateMessage' => PaymentStatusPresenter::message($state),
            'isTerminal' => PaymentStatusPresenter::isTerminal($state),
        ]);
    }

    /**
     * Endpoint polling status. Hanya membaca database.
     */
    public function statusJson(Request $request, CheckoutTransaction $checkout): JsonResponse
    {
        $this->authorizeBuyer($request, $checkout);

        $checkout->load('payment');
        $state = PaymentStatusPresenter::state($checkout);

        return response()->json([
            'state' => $state,
            'label' => PaymentStatusPresenter::label($state),
            'message' => PaymentStatusPresenter::message($state),
            'tone' => PaymentStatusPresenter::tone($state),
            'terminal' => PaymentStatusPresenter::isTerminal($state),
            'paid' => PaymentStatusPresenter::isPaid($checkout),
            'checkout_status' => $checkout->status,
            'payment_status' => $checkout->payment?->status,
            'receipt_url' => PaymentStatusPresenter::isPaid($checkout)
                ? route('checkouts.receipt', $checkout)
                : null,
        ]);
    }

    /**
     * Tombol "Periksa status pembayaran": sinkronisasi server-to-server ke Midtrans.
     * Redirect browser dari Midtrans tidak pernah dianggap bukti pembayaran.
     */
    public function checkStatus(
        Request $request,
        CheckoutTransaction $checkout,
        MidtransSnapService $snap,
    ): RedirectResponse {
        $this->authorizeBuyer($request, $checkout);

        try {
            $snap->reconcilePayment($checkout);
        } catch (RuntimeException $exception) {
            return redirect()->route('checkouts.status', $checkout)
                ->withErrors(['payment' => $exception->getMessage()]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            // 409/422/503 dari verifikasi status Midtrans: tampilkan pesan aman, bukan halaman error.
            $message = $exception->getMessage();
            if ($exception->getStatusCode() >= 500) {
                report($exception);
                $message = 'Status pembayaran belum dapat diperiksa saat ini. Coba lagi beberapa saat lagi.';
            }

            return redirect()->route('checkouts.status', $checkout)
                ->withErrors(['payment' => $message]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('checkouts.status', $checkout)
                ->withErrors(['payment' => 'Status pembayaran belum dapat diperiksa saat ini. Coba lagi beberapa saat lagi.']);
        }

        $checkout->refresh();
        $state = PaymentStatusPresenter::state($checkout);

        return redirect()->route('checkouts.status', $checkout)->with(
            'payment_status',
            PaymentStatusPresenter::message($state),
        );
    }

    /**
     * Bukti transaksi digital. Hanya tersedia setelah pembayaran terverifikasi.
     */
    public function receipt(Request $request, CheckoutTransaction $checkout): View|RedirectResponse
    {
        $this->authorizeBuyer($request, $checkout);

        $checkout->load([
            'buyer',
            'payment',
            'orders.seller',
            'orders.items',
            'orders.statusHistories',
        ]);

        if (! PaymentStatusPresenter::isPaid($checkout)) {
            return redirect()->route('checkouts.status', $checkout)
                ->withErrors(['payment' => 'Bukti transaksi hanya tersedia setelah pembayaran berhasil diverifikasi.']);
        }

        return view('checkout.receipt', [
            'checkout' => $checkout,
            'payment' => $checkout->payment,
            'paidAt' => $checkout->payment?->paid_at ?? $checkout->paid_at,
        ]);
    }

    public function confirmShipping(
        Request $request,
        CheckoutTransaction $checkout,
        Order $order,
        CheckoutService $checkoutService,
    ): RedirectResponse {
        abort_unless($order->checkout_transaction_id === $checkout->id, 404);
        $validated = $request->validate([
            'shipping_method' => ['required', 'string', 'max:80'],
            'shipping_fee_idr' => ['required', 'integer', 'min:0'],
            'estimated_delivery' => ['required', 'string', 'max:120'],
            'shipping_confirmation_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $checkoutService->confirmShipping($request->user(), $order, $validated);

        return redirect()->route('checkouts.show', $checkout)->with(
            'status',
            'Informasi ongkir berhasil dikonfirmasi. Checkout difinalisasi setelah semua penjual mengonfirmasi.',
        );
    }

    /**
     * Membuat (atau memakai ulang) transaksi Snap lalu mengarahkan ke Midtrans.
     * Hanya bisa dipicu dari halaman pembayaran milik pembeli sendiri.
     */
    public function pay(
        Request $request,
        CheckoutTransaction $checkout,
        MidtransSnapService $snap,
    ): RedirectResponse {
        $this->authorizeBuyer($request, $checkout);

        try {
            $redirectUrl = $snap->createPayment($checkout, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()->away($redirectUrl);
    }

    /**
     * Core API QRIS: membuat tagihan QRIS resmi Midtrans lalu menampilkan
     * kode QR langsung di halaman pembayaran PANEMU.
     */
    public function payQris(
        Request $request,
        CheckoutTransaction $checkout,
        MidtransQrisService $qris,
    ): RedirectResponse {
        $this->authorizeBuyer($request, $checkout);

        try {
            $qris->createPayment($checkout, $request->user());
        } catch (RuntimeException $exception) {
            return redirect()->route('checkouts.payment', $checkout)
                ->withErrors(['payment' => $exception->getMessage()]);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return redirect()->route('checkouts.payment', $checkout)
                ->withErrors($exception->errors());
        }

        return redirect()->route('checkouts.payment', $checkout);
    }

    public function notifyMidtrans(Request $request, MidtransSnapService $snap)
    {
        $snap->handleNotification($request->all());

        return response()->json(['received' => true]);
    }

    private function authorizeBuyer(Request $request, CheckoutTransaction $checkout): void
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
                && $checkout->buyer_id === $user->id
                && $user->hasBuyerAccess(),
            404,
        );
    }

    private function applyPaymentFilter($query, string $filter): void
    {
        match ($filter) {
            'pending' => $query->where('status', 'pending_payment'),
            'paid' => $query->where('status', 'paid'),
            'expired' => $query->where('status', 'expired'),
            'failed' => $query->whereIn('status', ['closed_unpaid', 'cancelled']),
            'reconciliation' => $query->where('status', 'reconciliation_required'),
            default => null,
        };
    }
}