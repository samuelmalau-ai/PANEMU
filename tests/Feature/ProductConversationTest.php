<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\ConversationOffer;
use App\Models\ConversationOfferHistory;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_start_a_product_conversation_and_send_messages(): void
    {
        [$buyer, $seller, $product] = $this->marketplaceParticipants();

        $response = $this->actingAs($buyer)
            ->post(route('conversations.start', $product))
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame($buyer->id, $conversation->buyer_id);
        $this->assertSame($seller->id, $conversation->seller_id);
        $this->assertSame($product->id, $conversation->product_id);
        $response->assertRedirect(route('conversations.show', $conversation));

        $this->actingAs($seller)
            ->post(route('conversations.offers.store', $conversation), [
                'price_idr' => 9000,
                'quantity' => '2',
            ])
            ->assertForbidden();
        $this->assertDatabaseCount('conversation_offers', 0);

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => '<script>alert(1)</script> Apakah tomat masih tersedia?',
            ])
            ->assertRedirect(route('conversations.show', $conversation));

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_user_id' => $buyer->id,
            'body' => '<script>alert(1)</script> Apakah tomat masih tersedia?',
        ]);
        $this->actingAs($seller)
            ->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_only_conversation_participants_can_view_or_write_messages(): void
    {
        [$buyer, , $product] = $this->marketplaceParticipants();
        $otherBuyer = $this->createUserWithRole('buyer');
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();

        $this->actingAs($otherBuyer)
            ->get(route('conversations.show', $conversation))
            ->assertForbidden();

        $this->actingAs($otherBuyer)
            ->post(route('conversations.messages.store', $conversation), ['body' => 'Tidak berhak'])
            ->assertForbidden();

        $this->assertDatabaseCount('conversation_messages', 0);
    }

    public function test_product_owner_cannot_open_a_conversation_with_themselves(): void
    {
        [, $seller, $product] = $this->marketplaceParticipants();

        $this->actingAs($seller)
            ->post(route('conversations.start', $product))
            ->assertForbidden();

        $this->assertDatabaseCount('product_conversations', 0);
    }

    public function test_buyer_and_seller_can_counter_and_accept_an_offer_without_changing_catalog_price(): void
    {
        [$buyer, $seller, $product] = $this->marketplaceParticipants();
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('conversations.offers.store', $conversation), [
                'price_idr' => 9000,
                'quantity' => '2',
                'note' => 'Apakah harga bisa lebih baik untuk pembelian ini?',
                'total_idr' => '1',
            ])
            ->assertRedirect(route('conversations.show', $conversation));

        $firstOffer = ConversationOffer::query()->firstOrFail();
        $initialHistory = $firstOffer->histories()->where('event_type', 'submitted')->firstOrFail();
        $this->assertSame('pending', $firstOffer->status);
        $this->assertSame($buyer->id, $firstOffer->sender_user_id);
        $this->assertSame('18000.000', $initialHistory->total_idr);
        $this->assertSame('Apakah harga bisa lebih baik untuk pembelian ini?', $initialHistory->note);
        $this->assertSame(1, $seller->notifications()->count());
        $this->assertSame(0, $buyer->notifications()->count());
        $this->assertTrue($firstOffer->expires_at->between(now()->addHours(23)->addMinutes(59), now()->addHours(24)->addMinute()));

        $counterResponse = $this->actingAs($seller)
            ->post(route('conversations.offers.respond', [$conversation, $firstOffer]), [
                'action' => 'counter',
                'price_idr' => 10000,
                'quantity' => '2',
                'note' => 'Harga terbaik kami untuk jumlah tersebut.',
                'return_to' => 'offer',
            ]);

        $this->assertSame('countered', $firstOffer->fresh()->status);
        $this->assertSame('countered', $firstOffer->histories()->where('event_type', 'countered')->firstOrFail()->event_type);
        $counterOffer = ConversationOffer::query()->where('status', 'pending')->firstOrFail();
        $counterResponse->assertRedirect(route('conversations.offers.show', [$conversation, $counterOffer]));
        $this->assertSame($seller->id, $counterOffer->sender_user_id);
        $this->assertSame('20000.000', $counterOffer->histories()->where('event_type', 'submitted')->firstOrFail()->total_idr);
        $this->assertSame(1, $buyer->notifications()->count());

        $this->actingAs($buyer)
            ->post(route('conversations.offers.respond', [$conversation, $counterOffer]), [
                'action' => 'accept',
            ])
            ->assertRedirect(route('conversations.show', $conversation));

        $this->assertSame('accepted', $counterOffer->fresh()->status);
        $this->assertTrue($seller->notifications()->get()->contains(
            fn ($notification) => $notification->data['title'] === 'Penawaran Disepakati',
        ));
        $this->assertSame(1, ConversationOfferHistory::query()->where('conversation_offer_id', $counterOffer->id)->where('event_type', 'accepted')->count());
        $this->actingAs($buyer)
            ->post(route('conversations.offers.respond', [$conversation, $counterOffer]), ['action' => 'accept'])
            ->assertSessionHasErrors('offer');
        $this->assertSame(1, ConversationOfferHistory::query()->where('conversation_offer_id', $counterOffer->id)->where('event_type', 'accepted')->count());
        $this->assertSame(12000, $product->fresh()->price_idr);
        $this->actingAs($buyer)
            ->get(route('conversations.show', $conversation))
            ->assertSee('Kesepakatan tercatat')
            ->assertSee('Tidak membuat pesanan');

        $this->actingAs($buyer)
            ->get(route('conversations.offers.history', [$conversation, $counterOffer]))
            ->assertOk()
            ->assertSee('Linimasa Lengkap Negosiasi')
            ->assertSee('Penawaran Diajukan')
            ->assertSee('Harga Balasan Diajukan')
            ->assertSee('Penawaran Diterima')
            ->assertSee('Rp 20.000');
    }

    public function test_offer_detail_shows_role_specific_actions_and_hides_other_users_data(): void
    {
        [$buyer, $seller, $product] = $this->marketplaceParticipants();
        $otherBuyer = $this->createUserWithRole('buyer');
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();
        $this->actingAs($buyer)->post(route('conversations.offers.store', $conversation), [
            'price_idr' => 9000,
            'quantity' => '2',
        ]);
        $offer = ConversationOffer::query()->firstOrFail();

        $this->actingAs($buyer)
            ->get(route('conversations.offers.show', [$conversation, $offer]))
            ->assertOk()
            ->assertSee('Batalkan Penawaran')
            ->assertDontSee('Terima Harga Balasan');

        $this->actingAs($seller)
            ->get(route('conversations.offers.show', [$conversation, $offer]))
            ->assertOk()
            ->assertSee('Terima Penawaran')
            ->assertDontSee('Batalkan Penawaran')
            ->assertSee('Notifikasi, 1 belum dibaca');

        $this->actingAs($seller)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Penawaran Harga Baru')
            ->assertSee($product->name);

        $this->actingAs($otherBuyer)
            ->get(route('conversations.offers.history', [$conversation, $offer]))
            ->assertForbidden();
    }

    public function test_only_offer_sender_can_cancel_and_cancellation_is_audited_and_notified(): void
    {
        [$buyer, $seller, $product] = $this->marketplaceParticipants();
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();
        $this->actingAs($buyer)->post(route('conversations.offers.store', $conversation), [
            'price_idr' => 9000,
            'quantity' => '2',
        ]);
        $offer = ConversationOffer::query()->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('conversations.offers.respond', [$conversation, $offer]), ['action' => 'accept'])
            ->assertForbidden();

        $this->actingAs($seller)
            ->post(route('conversations.offers.respond', [$conversation, $offer]), ['action' => 'cancel'])
            ->assertForbidden();

        $this->actingAs($buyer)
            ->post(route('conversations.offers.respond', [$conversation, $offer]), ['action' => 'cancel'])
            ->assertRedirect(route('conversations.show', $conversation));

        $this->assertSame('cancelled', $offer->fresh()->status);
        $this->assertSame($buyer->id, $offer->histories()->where('event_type', 'cancelled')->firstOrFail()->actor_user_id);
        $this->assertSame(2, $seller->notifications()->count());
        $this->assertSame(0, $buyer->notifications()->count());
        $this->assertTrue($seller->notifications()->get()->contains(
            fn ($notification) => $notification->data['title'] === 'Penawaran Dibatalkan',
        ));
    }

    public function test_rejected_offer_records_reason_and_notifies_its_sender(): void
    {
        [$buyer, $seller, $product] = $this->marketplaceParticipants();
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();
        $this->actingAs($buyer)->post(route('conversations.offers.store', $conversation), [
            'price_idr' => 9000,
            'quantity' => '2',
        ]);
        $offer = ConversationOffer::query()->firstOrFail();

        $this->actingAs($seller)
            ->post(route('conversations.offers.respond', [$conversation, $offer]), [
                'action' => 'reject',
                'note' => 'Harga belum sesuai biaya panen.',
            ])
            ->assertRedirect(route('conversations.show', $conversation));

        $history = $offer->histories()->where('event_type', 'rejected')->firstOrFail();
        $this->assertSame('Harga belum sesuai biaya panen.', $history->note);
        $this->assertSame(1, $buyer->notifications()->count());
        $this->assertSame(1, $seller->notifications()->count());
        $this->assertStringContainsString(
            'Catatan: Harga belum sesuai biaya panen.',
            $buyer->notifications()->firstOrFail()->data['message'],
        );
    }

    public function test_expired_offers_cannot_be_accepted(): void
    {
        [$buyer, $seller, $product] = $this->marketplaceParticipants();
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();
        $offer = ConversationOffer::create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $buyer->id,
            'price_idr' => 9000,
            'quantity' => 2,
            'status' => 'pending',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($seller)
            ->post(route('conversations.offers.respond', [$conversation, $offer]), [
                'action' => 'accept',
            ])
            ->assertSessionHasErrors('offer');

        $this->assertSame('expired', $offer->fresh()->status);
        $this->assertSame(1, $offer->histories()->where('event_type', 'expired')->count());
    }

    public function test_offer_prices_and_quantities_are_validated_against_the_current_product(): void
    {
        [$buyer, , $product] = $this->marketplaceParticipants();
        $this->actingAs($buyer)->post(route('conversations.start', $product));
        $conversation = Conversation::query()->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('conversations.offers.store', $conversation), [
                'price_idr' => 0,
                'quantity' => '0.5',
                'total_idr' => 1,
            ])
            ->assertSessionHasErrors(['price_idr', 'quantity']);

        $this->actingAs($buyer)
            ->post(route('conversations.offers.store', $conversation), [
                'price_idr' => 9000,
                'quantity' => '20.001',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('conversation_offers', 0);
        $this->assertDatabaseCount('conversation_offer_histories', 0);
    }

    public function test_dashboard_chat_lists_only_conversations_for_the_signed_in_user(): void
    {
        [$buyer, , $product] = $this->marketplaceParticipants();
        $this->actingAs($buyer)->post(route('conversations.start', $product));

        $this->actingAs($buyer)
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSee('Chat')
            ->assertSee('Tomat Kebun');
    }

    /**
     * @return array{User, User, Product}
     */
    private function marketplaceParticipants(): array
    {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $buyer = $this->createUserWithRole('buyer');
        $seller = $this->createUserWithRole('farmer');
        $farmerProfile = FarmerProfile::create([
            'user_id' => $seller->id,
            'farm_name' => 'Kebun Uji',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
        ]);
        $product = Product::create([
            'farmer_profile_id' => $farmerProfile->id,
            'category_id' => Category::query()->where('slug', 'sayuran')->value('id'),
            'name' => 'Tomat Kebun',
            'description' => 'Tomat segar untuk pengujian.',
            'unit_code' => 'kg',
            'price_idr' => 12000,
            'stock_quantity' => 20,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now(),
            'expires_at' => now()->addDays(6),
        ]);

        return [$buyer, $seller, $product];
    }

    private function createUserWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());

        return $user;
    }
}
