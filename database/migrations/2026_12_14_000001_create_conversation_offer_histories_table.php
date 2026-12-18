<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conversation_offer_histories')) {
            Schema::create('conversation_offer_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_offer_id')
                    ->constrained('conversation_offers')
                    ->restrictOnDelete();
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('actor_name');
                $table->string('event_type', 20);
                $table->unsignedBigInteger('price_idr');
                $table->decimal('quantity', 12, 3)->unsigned();
                $table->decimal('total_idr', 35, 3)->unsigned();
                $table->unsignedBigInteger('reference_price_idr')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('occurred_at');
            });
        }

        if (! Schema::hasIndex('conversation_offer_histories', 'coh_offer_event_unique', 'unique')) {
            Schema::table('conversation_offer_histories', function (Blueprint $table) {
                $table->unique(['conversation_offer_id', 'event_type'], 'coh_offer_event_unique');
            });
        }

        if (! Schema::hasIndex('conversation_offer_histories', 'coh_offer_occurred_idx')) {
            Schema::table('conversation_offer_histories', function (Blueprint $table) {
                $table->index(['conversation_offer_id', 'occurred_at'], 'coh_offer_occurred_idx');
            });
        }

        $this->backfillExistingOffers();
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_offer_histories');
    }

    private function backfillExistingOffers(): void
    {
        if (! function_exists('bcmul')) {
            throw new RuntimeException('BCMath is required to backfill exact offer totals.');
        }

        $offers = DB::table('conversation_offers')
            ->join('product_conversations', 'product_conversations.id', '=', 'conversation_offers.conversation_id')
            ->join('users as offer_sender', 'offer_sender.id', '=', 'conversation_offers.sender_user_id')
            ->join('users as buyer', 'buyer.id', '=', 'product_conversations.buyer_id')
            ->join('users as seller', 'seller.id', '=', 'product_conversations.seller_id')
            ->select([
                'conversation_offers.*',
                'product_conversations.buyer_id',
                'product_conversations.seller_id',
                'offer_sender.name as offer_sender_name',
                'buyer.name as buyer_name',
                'seller.name as seller_name',
            ])
            ->orderBy('conversation_offers.id')
            ->cursor();

        foreach ($offers as $offer) {
            $price = (string) $offer->price_idr;
            $quantity = (string) $offer->quantity;
            $total = bcmul($price, $quantity, 3);

            DB::table('conversation_offer_histories')->insert([
                'conversation_offer_id' => $offer->id,
                'actor_user_id' => $offer->sender_user_id,
                'actor_name' => $offer->offer_sender_name,
                'event_type' => 'submitted',
                'price_idr' => $price,
                'quantity' => $quantity,
                'total_idr' => $total,
                'reference_price_idr' => null,
                'note' => null,
                'occurred_at' => $offer->created_at,
            ]);

            if (in_array($offer->status, ['accepted', 'rejected', 'countered', 'expired'], true)) {
                $expired = $offer->status === 'expired';
                $actorId = $expired
                    ? null
                    : ($offer->sender_user_id === $offer->buyer_id ? $offer->seller_id : $offer->buyer_id);
                $actorName = $expired
                    ? 'Sistem PANEMU'
                    : ($offer->sender_user_id === $offer->buyer_id ? $offer->seller_name : $offer->buyer_name);

                DB::table('conversation_offer_histories')->insert([
                    'conversation_offer_id' => $offer->id,
                    'actor_user_id' => $actorId,
                    'actor_name' => $actorName,
                    'event_type' => $offer->status,
                    'price_idr' => $price,
                    'quantity' => $quantity,
                    'total_idr' => $total,
                    'reference_price_idr' => null,
                    'note' => null,
                    'occurred_at' => $offer->responded_at ?? $offer->updated_at,
                ]);
            }
        }
    }
};
