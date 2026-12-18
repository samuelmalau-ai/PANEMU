<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiAssistantException;
use App\Models\Product;
use App\Models\FarmerProfile;
use App\Models\ResellerProfile;
use App\Models\User;
use App\Services\GeminiAssistantService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BuyerDashboardController extends Controller
{
    private const QUERY_STOP_WORDS = [
        'saya', 'aku', 'ingin', 'mau', 'beli', 'tolong', 'carikan', 'cari', 'produk',
        'seller', 'penjual', 'terdekat', 'terdekatnya', 'yang', 'di', 'untuk', 'ada',
        'opsi', 'pilihan', 'tampilkan', 'daerah', 'lokasi', 'dengan', 'berapa', 'harga',
        'murah', 'mahal', 'dan', 'atau', 'ke', 'dari', 'ini', 'itu', 'the', 'a',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->roles()->where('slug', 'admin')->exists()) {
            return redirect()->route('admin.dashboard');
        }

        $farmerProfile = $user->farmerProfile;
        $resellerProfile = $user->resellerProfile;
        $canBuy = $user->hasBuyerAccess();
        $canSell = $user->approvedSellerTypes() !== [];
        $hasSellerApplication = $farmerProfile !== null || $resellerProfile !== null;
        $applicationStatuses = collect([
            $farmerProfile?->review_status,
            $resellerProfile?->review_status,
        ])->filter()->all();

        $locationsByProvince = $canBuy
            ? FarmerProfile::query()
                ->select(['province', 'city'])
                ->get()
                ->concat(ResellerProfile::query()->select(['province', 'city'])->get())
                ->filter(fn ($location) => filled($location->province) && filled($location->city))
                ->groupBy('province')
                ->map(fn (Collection $locations) => $locations->pluck('city')->unique()->sort()->values()->all())
                ->sortKeys()
                ->all()
            : [];

        return view('dashboard.buyer', [
            'user' => $user,
            'canBuy' => $canBuy,
            'canSell' => $canSell,
            'hasSellerApplication' => $hasSellerApplication,
            'hasPendingSellerApplication' => in_array('pending', $applicationStatuses, true),
            'hasRejectedSellerApplication' => in_array('rejected', $applicationStatuses, true),
            'chat' => $canBuy ? $request->session()->get('panemu.assistant_chat', []) : [],
            'geminiConfigured' => filled(config('services.gemini.api_key')),
            'locationsByProvince' => $locationsByProvince,
        ]);
    }

    public function updateLocation(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canBuy($user), 403);

        $validated = $request->validate([
            'preferred_city' => ['required', 'string', 'max:100'],
            'preferred_province' => ['required', 'string', 'max:100'],
        ]);

        $user->forceFill($validated)->save();

        return back()->with('status', 'Lokasi rekomendasi berhasil disimpan.');
    }

    public function askAssistant(
        Request $request,
        GeminiAssistantService $assistant,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($this->canBuy($user), 403);

        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:500'],
        ]);

        if (! $user->preferred_city || ! $user->preferred_province) {
            throw ValidationException::withMessages([
                'prompt' => 'Simpan kota dan provinsi Anda terlebih dahulu agar rekomendasi dapat memprioritaskan penjual sekitar.',
            ]);
        }

        $products = $this->findCandidates($validated['prompt'], $user);

        if ($products->isEmpty()) {
            $chat = $request->session()->get('panemu.assistant_chat', []);
            $chat[] = ['role' => 'user', 'text' => $validated['prompt']];
            $chat[] = [
                'role' => 'assistant',
                'text' => 'Belum ada produk aktif yang cocok dengan permintaan tersebut. Coba nama produk atau kategori lain.',
                'products' => [],
            ];
            $request->session()->put('panemu.assistant_chat', array_slice($chat, -8));

            return back();
        }

        $history = collect($request->session()->get('panemu.assistant_chat', []))
            ->map(fn (array $message) => [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'text' => $message['text'],
            ])
            ->all();

        try {
            $answer = $assistant->reply($validated['prompt'], $products->all(), $history);
        } catch (GeminiAssistantException $exception) {
            return back()->withErrors(['prompt' => $exception->getMessage()]);
        }

        $chat = $request->session()->get('panemu.assistant_chat', []);
        $chat[] = ['role' => 'user', 'text' => $validated['prompt']];
        $chat[] = [
            'role' => 'assistant',
            'text' => $answer,
            'products' => $products->all(),
        ];
        $request->session()->put('panemu.assistant_chat', array_slice($chat, -8));

        return back();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function findCandidates(string $prompt, User $user): Collection
    {
        $terms = collect(preg_split('/[^\p{L}\p{N}]+/u', Str::lower($prompt)) ?: [])
            ->filter(fn (string $term) => mb_strlen($term) >= 3 && ! in_array($term, self::QUERY_STOP_WORDS, true))
            ->unique()
            ->take(6)
            ->values();

        $query = Product::query()
            ->with([
                'category:id,name',
                'farmerProfile:id,farm_name,city,province',
                'resellerProfile:id,store_name,city,province',
            ])
            ->where('moderation_status', 'approved')
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('expires_at', '>', now())
            ->whereColumn('stock_quantity', '>=', 'minimum_purchase_quantity')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));

        if ($terms->isNotEmpty()) {
            $query->where(function (Builder $products) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%'.$term.'%';
                    $products->orWhere('name', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like));
                }
            });
        }

        $query->orderByDesc('published_at');

        $city = Str::lower(trim($user->preferred_city));
        $province = Str::lower(trim($user->preferred_province));

        return $query->limit(100)->get()
            ->map(function (Product $product) use ($city, $province, $terms) {
                $sellerCity = Str::lower(trim((string) $product->sellerCity()));
                $sellerProvince = Str::lower(trim((string) $product->sellerProvince()));
                $locationMatch = $city !== '' && $sellerCity === $city
                    ? 'Kota yang sama'
                    : ($province !== '' && $sellerProvince === $province ? 'Provinsi yang sama' : 'Lokasi berbeda');
                $searchable = Str::lower($product->name.' '.$product->description.' '.$product->category->name);
                $relevance = $terms->sum(fn (string $term) => str_contains($searchable, $term) ? 1 : 0);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category->name,
                    'seller' => $product->sellerName(),
                    'city' => $product->sellerCity(),
                    'province' => $product->sellerProvince(),
                    'price_idr' => $product->price_idr,
                    'unit_code' => $product->unit_code,
                    'stock_quantity' => $product->stock_quantity,
                    'minimum_purchase_quantity' => $product->minimum_purchase_quantity,
                    'location_match' => $locationMatch,
                    '_location_rank' => $locationMatch === 'Kota yang sama' ? 2 : ($locationMatch === 'Provinsi yang sama' ? 1 : 0),
                    '_relevance' => $relevance,
                    '_published_at' => $product->published_at?->timestamp ?? 0,
                ];
            })
            ->sort(function (array $left, array $right) {
                return [$right['_location_rank'], $right['_relevance'], $right['_published_at'], $right['id']]
                    <=> [$left['_location_rank'], $left['_relevance'], $left['_published_at'], $left['id']];
            })
            ->take(5)
            ->map(fn (array $candidate) => collect($candidate)->except(['_location_rank', '_relevance', '_published_at'])->all())
            ->values();
    }

    private function canBuy(User $user): bool
    {
        return $user->hasBuyerAccess();
    }
}
