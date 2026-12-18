<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationOffer;
use App\Models\ConversationOfferHistory;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ConversationOfferNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = Conversation::query()
            ->where(function ($query) use ($user): void {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->with([
                'product.category',
                'product.farmerProfile',
                'product.resellerProfile',
                'buyer',
                'seller',
                'latestMessage.sender',
            ])
            ->orderByDesc('last_message_at')
            ->paginate(15);

        return view('dashboard.conversations.index', [
            'user' => $user,
            'conversations' => $conversations,
        ]);
    }

    public function start(Request $request, Product $product): RedirectResponse
    {
        $buyer = $request->user();
        $this->ensureCanStartConversation($buyer);
        $product->loadMissing(['category', 'farmerProfile', 'resellerProfile']);
        $this->ensureProductIsAvailable($product);

        $sellerId = $product->farmerProfile?->user_id ?? $product->resellerProfile?->user_id;
        abort_if($sellerId === null || $sellerId === $buyer->id, 403);

        $conversation = Conversation::query()->firstOrCreate(
            [
                'product_id' => $product->id,
                'buyer_id' => $buyer->id,
            ],
            [
                'seller_id' => $sellerId,
                'last_message_at' => now(),
            ],
        );

        abort_unless($conversation->seller_id === $sellerId, 409);

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();
        $this->ensureParticipant($conversation, $user);

        DB::transaction(function () use ($conversation, $user): void {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->ensureParticipant($lockedConversation, $user);
            $this->expirePendingOffers($lockedConversation);
        });

        $conversation->load([
            'product.category',
            'product.farmerProfile',
            'product.resellerProfile',
            'buyer',
            'seller',
        ]);
        $conversation->load(['messages.sender', 'offers.sender']);

        $entries = $conversation->messages
            ->map(fn (ConversationMessage $message): array => [
                'type' => 'message',
                'created_at' => $message->created_at,
                'record' => $message,
            ])
            ->concat($conversation->offers->map(fn (ConversationOffer $offer): array => [
                'type' => 'offer',
                'created_at' => $offer->created_at,
                'record' => $offer,
            ]))
            ->sortBy('created_at')
            ->values();

        $hasPendingOffer = $conversation->offers->contains(
            fn (ConversationOffer $offer): bool => $offer->status === 'pending' && $offer->expires_at->isFuture(),
        );
        $hasAcceptedOffer = $conversation->offers->contains(
            fn (ConversationOffer $offer): bool => $offer->status === 'accepted',
        );

        return view('dashboard.conversations.show', [
            'user' => $user,
            'conversation' => $conversation,
            'entries' => $entries,
            'canNegotiate' => $this->productIsAvailable($conversation->product) && ! $hasAcceptedOffer,
            'canStartOffer' => $user->id === $conversation->buyer_id
                && $this->productIsAvailable($conversation->product)
                && ! $hasAcceptedOffer,
            'hasPendingOffer' => $hasPendingOffer,
            'minimumQuantity' => $conversation->product->minimum_purchase_quantity,
            'unitCode' => $conversation->product->unit_code,
        ]);
    }

    public function showOffer(Request $request, Conversation $conversation, ConversationOffer $offer): View
    {
        $user = $request->user();
        $this->ensureParticipant($conversation, $user);
        abort_unless($offer->conversation_id === $conversation->id, 404);

        DB::transaction(function () use ($conversation): void {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->expirePendingOffers($lockedConversation);
        });

        $conversation->load([
            'product.category',
            'product.images',
            'product.farmerProfile',
            'product.resellerProfile',
            'buyer',
            'seller',
        ]);
        $offer = $conversation->offers()
            ->with(['sender', 'histories'])
            ->findOrFail($offer->id);
        $firstOffer = $conversation->offers()->oldest('id')->first();
        $referencePrice = $firstOffer?->histories()
            ->where('event_type', 'submitted')
            ->value('reference_price_idr');
        $product = $conversation->product;
        $isSender = $offer->sender_user_id === $user->id;
        $offerIsActive = $offer->status === 'pending' && $offer->expires_at->isFuture();

        return view('dashboard.conversations.offer', [
            'user' => $user,
            'conversation' => $conversation,
            'offer' => $offer,
            'referenceOfferId' => $firstOffer?->id ?? $offer->id,
            'referencePriceIdr' => $referencePrice ?? $product->price_idr,
            'referencePriceCaptured' => $referencePrice !== null,
            'offerTotal' => $this->calculateOfferTotal($offer->price_idr, $offer->quantity),
            'isSender' => $isSender,
            'canRespond' => $offerIsActive && ! $isSender,
            'canCancel' => $offerIsActive && $isSender,
            'canAccept' => $offerIsActive
                && ! $isSender
                && $this->productIsAvailable($product)
                && $this->offerQuantityIsAvailable($offer->quantity, $product),
            'canCounter' => $offerIsActive && ! $isSender && $this->productIsAvailable($product),
            'minimumQuantity' => $product->minimum_purchase_quantity,
            'unitCode' => $product->unit_code,
        ]);
    }

    public function offerHistory(Request $request, Conversation $conversation, ConversationOffer $offer): View
    {
        $user = $request->user();
        $this->ensureParticipant($conversation, $user);
        abort_unless($offer->conversation_id === $conversation->id, 404);

        DB::transaction(function () use ($conversation): void {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->expirePendingOffers($lockedConversation);
        });

        $conversation->load([
            'product.category',
            'product.images',
            'product.farmerProfile',
            'product.resellerProfile',
            'buyer',
            'seller',
        ]);
        $offers = $conversation->offers()->with(['sender', 'histories'])->oldest('id')->get();
        $firstOffer = $offers->first();
        $latestOffer = $offers->last();
        $referencePrice = $firstOffer?->histories
            ->firstWhere('event_type', 'submitted')
            ?->reference_price_idr;
        $events = ConversationOfferHistory::query()
            ->whereHas('offer', fn ($query) => $query->where('conversation_id', $conversation->id))
            ->with(['actor', 'offer.sender'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        return view('dashboard.conversations.offer-history', [
            'user' => $user,
            'conversation' => $conversation,
            'offer' => $offer,
            'offers' => $offers,
            'events' => $events,
            'referenceOfferId' => $firstOffer?->id ?? $offer->id,
            'referencePriceIdr' => $referencePrice ?? $conversation->product->price_idr,
            'referencePriceCaptured' => $referencePrice !== null,
            'latestOffer' => $latestOffer,
            'latestOfferTotal' => $latestOffer
                ? $this->calculateOfferTotal($latestOffer->price_idr, $latestOffer->quantity)
                : null,
            'overallStatus' => $latestOffer?->status ?? 'pending',
            'unitCode' => $conversation->product->unit_code,
        ]);
    }

    public function storeMessage(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $this->ensureParticipant($conversation, $user);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000', 'regex:/\S/u'],
        ]);

        DB::transaction(function () use ($conversation, $user, $validated): void {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->ensureParticipant($lockedConversation, $user);
            $lockedConversation->messages()->create([
                'sender_user_id' => $user->id,
                'body' => trim($validated['body']),
            ]);
            $lockedConversation->update(['last_message_at' => now()]);
        });

        return redirect()->route('conversations.show', $conversation)->with('status', 'Pesan berhasil dikirim.');
    }

    public function storeOffer(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $this->ensureParticipant($conversation, $user);
        abort_unless($user->id === $conversation->buyer_id, 403);
        $conversation->loadMissing(['product.category']);
        $product = $conversation->product;
        $this->ensureProductIsAvailable($product);

        $validated = $request->validate([
            'price_idr' => ['required', 'integer', 'min:1'],
            'quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'min:0.001',
                'gte:'.$product->minimum_purchase_quantity,
                'lte:'.$product->stock_quantity,
            ],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($conversation, $user, $validated): void {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->ensureParticipant($lockedConversation, $user);
            $lockedProduct = $lockedConversation->product()
                ->with('category')
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureProductIsAvailable($lockedProduct);
            $this->ensureOfferQuantityAvailable($validated['quantity'], $lockedProduct);
            $this->expirePendingOffers($lockedConversation);

            if ($lockedConversation->offers()->where('status', 'accepted')->exists()) {
                throw ValidationException::withMessages([
                    'offer' => 'Kesepakatan sudah tercatat untuk percakapan ini.',
                ]);
            }

            if ($lockedConversation->offers()->where('status', 'pending')->where('expires_at', '>', now())->exists()) {
                throw ValidationException::withMessages([
                    'offer' => 'Tanggapi tawaran yang masih berlaku sebelum mengajukan tawaran baru.',
                ]);
            }

            $offer = $lockedConversation->offers()->create([
                'sender_user_id' => $user->id,
                'price_idr' => $validated['price_idr'],
                'quantity' => $validated['quantity'],
                'status' => 'pending',
                'expires_at' => now()->addHours(24),
            ]);
            $referencePrice = $this->referencePrice($lockedConversation, $lockedProduct);
            $this->recordOfferEvent(
                $offer,
                $user,
                'submitted',
                $validated['note'] ?? null,
                $referencePrice,
            );
            $this->notifyOfferParticipant($lockedConversation, $user, 'submitted');
            $lockedConversation->update(['last_message_at' => now()]);
        });

        return redirect()->route('conversations.show', $conversation)->with('status', 'Tawaran berhasil dikirim.');
    }

    public function respondToOffer(
        Request $request,
        Conversation $conversation,
        ConversationOffer $offer,
    ): RedirectResponse {
        $user = $request->user();
        $this->ensureParticipant($conversation, $user);
        abort_unless($offer->conversation_id === $conversation->id, 404);

        $conversation->loadMissing(['product.category']);
        $product = $conversation->product;
        $validated = $request->validate([
            'action' => ['required', Rule::in(['accept', 'reject', 'counter', 'cancel'])],
            'price_idr' => ['exclude_unless:action,counter', 'required', 'integer', 'min:1'],
            'quantity' => [
                'exclude_unless:action,counter',
                'required',
                'numeric',
                'decimal:0,3',
                'min:0.001',
                'gte:'.$product->minimum_purchase_quantity,
                'lte:'.$product->stock_quantity,
            ],
            'note' => ['nullable', 'string', 'max:1000'],
            'return_to' => ['nullable', Rule::in(['conversation', 'offer'])],
        ]);

        if (in_array($validated['action'], ['accept', 'counter'], true)) {
            $this->ensureProductIsAvailable($product);
        }

        $result = DB::transaction(function () use ($conversation, $offer, $user, $validated): array {
            $lockedConversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->ensureParticipant($lockedConversation, $user);
            $lockedOffer = $lockedConversation->offers()->lockForUpdate()->findOrFail($offer->id);

            $isSender = $lockedOffer->sender_user_id === $user->id;
            if (($isSender && $validated['action'] !== 'cancel')
                || (! $isSender && $validated['action'] === 'cancel')) {
                abort(403);
            }

            if ($lockedOffer->status !== 'pending') {
                return ['status' => 'inactive', 'offer' => null];
            }

            if (! $lockedOffer->expires_at->isFuture()) {
                $lockedOffer->update([
                    'status' => 'expired',
                    'responded_at' => now(),
                ]);
                $this->recordOfferEvent($lockedOffer, null, 'expired');

                return ['status' => 'expired', 'offer' => null];
            }

            if ($validated['action'] === 'cancel') {
                $lockedOffer->update([
                    'status' => 'cancelled',
                    'responded_at' => now(),
                ]);
                $this->recordOfferEvent($lockedOffer, $user, 'cancelled', $validated['note'] ?? null);
                $this->notifyOfferParticipant($lockedConversation, $user, 'cancelled');
                $lockedConversation->update(['last_message_at' => now()]);

                return ['status' => 'cancelled', 'offer' => $lockedOffer];
            }

            if ($validated['action'] === 'accept') {
                if ($lockedConversation->offers()
                    ->where('status', 'accepted')
                    ->where('id', '!=', $lockedOffer->id)
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'offer' => 'Kesepakatan sudah tercatat untuk percakapan ini.',
                    ]);
                }

                $lockedProduct = $lockedConversation->product()
                    ->with('category')
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->ensureProductIsAvailable($lockedProduct);
                $this->ensureOfferQuantityAvailable($lockedOffer->quantity, $lockedProduct);
                $lockedOffer->update([
                    'status' => 'accepted',
                    'responded_at' => now(),
                    'agreed_product_id' => $lockedProduct->id,
                    'agreed_seller_user_id' => $lockedConversation->seller_id,
                    'agreed_unit_code' => $lockedProduct->unit_code,
                ]);
                $this->recordOfferEvent($lockedOffer, $user, 'accepted', $validated['note'] ?? null);
                $this->notifyOfferParticipant($lockedConversation, $user, 'accepted', $lockedOffer->sender_user_id);
                $lockedConversation->update(['last_message_at' => now()]);

                return ['status' => 'accepted', 'offer' => $lockedOffer];
            }

            if ($validated['action'] === 'reject') {
                $lockedOffer->update([
                    'status' => 'rejected',
                    'responded_at' => now(),
                ]);
                $this->recordOfferEvent($lockedOffer, $user, 'rejected', $validated['note'] ?? null);
                $this->notifyOfferParticipant(
                    $lockedConversation,
                    $user,
                    'rejected',
                    $lockedOffer->sender_user_id,
                    $validated['note'] ?? null,
                );
                $lockedConversation->update(['last_message_at' => now()]);

                return ['status' => 'rejected', 'offer' => $lockedOffer];
            }

            $lockedProduct = $lockedConversation->product()
                ->with('category')
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureProductIsAvailable($lockedProduct);
            $this->ensureOfferQuantityAvailable($validated['quantity'], $lockedProduct);
            $lockedOffer->update([
                'status' => 'countered',
                'responded_at' => now(),
            ]);
            $this->recordOfferEvent($lockedOffer, $user, 'countered');
            $counterOffer = $lockedConversation->offers()->create([
                'sender_user_id' => $user->id,
                'price_idr' => $validated['price_idr'],
                'quantity' => $validated['quantity'],
                'status' => 'pending',
                'expires_at' => now()->addHours(24),
            ]);
            $this->recordOfferEvent(
                $counterOffer,
                $user,
                'submitted',
                $validated['note'] ?? null,
                $this->referencePrice($lockedConversation, $lockedProduct),
            );
            $this->notifyOfferParticipant($lockedConversation, $user, 'countered');
            $lockedConversation->update(['last_message_at' => now()]);

            return ['status' => 'countered', 'offer' => $counterOffer];
        });

        if ($result['status'] === 'expired') {
            throw ValidationException::withMessages([
                'offer' => 'Tawaran sudah kedaluwarsa dan tidak dapat ditanggapi.',
            ]);
        }

        if ($result['status'] === 'inactive') {
            throw ValidationException::withMessages([
                'offer' => 'Tawaran ini sudah tidak menunggu tanggapan.',
            ]);
        }

        $message = match ($result['status']) {
            'accepted' => 'Kesepakatan berhasil dicatat di riwayat chat.',
            'rejected' => 'Tawaran ditolak.',
            'cancelled' => 'Penawaran berhasil dibatalkan.',
            default => 'Counteroffer berhasil dikirim.',
        };

        if (($validated['return_to'] ?? null) === 'offer') {
            return redirect()
                ->route('conversations.offers.show', [$conversation, $result['offer'] ?? $offer])
                ->with('status', $message);
        }

        return redirect()->route('conversations.show', $conversation)->with('status', $message);
    }

    private function ensureParticipant(Conversation $conversation, User $user): void
    {
        abort_unless($conversation->includes($user), 403);
    }

    private function ensureCanStartConversation(User $user): void
    {
        abort_unless($user->hasBuyerAccess(), 403);
    }

    private function ensureProductIsAvailable(Product $product): void
    {
        if (! $this->productIsAvailable($product)) {
            abort(404);
        }
    }

    private function productIsAvailable(Product $product): bool
    {
        return $product->moderation_status === 'approved'
            && $product->status === 'published'
            && $product->published_at !== null
            && $product->expires_at !== null
            && $product->expires_at->isFuture()
            && (float) $product->stock_quantity >= (float) $product->minimum_purchase_quantity
            && $product->category?->is_active === true;
    }

    private function expirePendingOffers(Conversation $conversation): void
    {
        $offers = $conversation->offers()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->lockForUpdate()
            ->get();

        foreach ($offers as $offer) {
            $offer->update([
                'status' => 'expired',
                'responded_at' => now(),
            ]);
            $this->recordOfferEvent($offer, null, 'expired');
        }
    }

    private function ensureOfferQuantityAvailable(int|float|string $quantity, Product $product): void
    {
        if (! $this->offerQuantityIsAvailable($quantity, $product)) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah penawaran harus memenuhi MOQ dan tidak boleh melebihi stok tersedia.',
            ]);
        }
    }

    private function offerQuantityIsAvailable(int|float|string $quantity, Product $product): bool
    {
        if (! function_exists('bccomp')) {
            throw new \RuntimeException('BCMath harus aktif untuk memvalidasi jumlah penawaran dengan presisi.');
        }

        return bccomp((string) $quantity, (string) $product->minimum_purchase_quantity, 3) >= 0
            && bccomp((string) $quantity, (string) $product->stock_quantity, 3) <= 0;
    }

    private function calculateOfferTotal(int|float|string $price, int|float|string $quantity): string
    {
        if (! function_exists('bcmul')) {
            throw new \RuntimeException('BCMath harus aktif untuk menghitung total penawaran dengan presisi.');
        }

        return bcmul((string) $price, (string) $quantity, 3);
    }

    private function referencePrice(Conversation $conversation, Product $product): int
    {
        $firstOffer = $conversation->offers()->oldest('id')->first();
        $storedReferencePrice = $firstOffer?->histories()
            ->where('event_type', 'submitted')
            ->value('reference_price_idr');

        return (int) ($storedReferencePrice ?? $product->price_idr);
    }

    private function recordOfferEvent(
        ConversationOffer $offer,
        ?User $actor,
        string $eventType,
        ?string $note = null,
        ?int $referencePrice = null,
    ): void {
        $offer->loadMissing('conversation');
        $referencePrice ??= $this->referencePrice($offer->conversation, $offer->conversation->product);

        $offer->histories()->create([
            'actor_user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Sistem PANEMU',
            'event_type' => $eventType,
            'price_idr' => $offer->price_idr,
            'quantity' => $offer->quantity,
            'total_idr' => $this->calculateOfferTotal($offer->price_idr, $offer->quantity),
            'reference_price_idr' => $referencePrice,
            'note' => $note,
            'occurred_at' => now(),
        ]);
    }

    private function notifyOfferParticipant(
        Conversation $conversation,
        User $actor,
        string $eventType,
        ?int $recipientId = null,
        ?string $note = null,
    ): void {
        $recipientId ??= $conversation->buyer_id === $actor->id
            ? $conversation->seller_id
            : $conversation->buyer_id;

        User::query()->findOrFail($recipientId)->notify(new ConversationOfferNotification(
            $eventType,
            $conversation->product->name,
            $actor->name,
            $note,
        ));
    }
}
