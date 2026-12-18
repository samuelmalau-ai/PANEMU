<?php

namespace App\Http\Controllers;

use App\Models\FarmerProfile;
use App\Models\ResellerProfile;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SellerApplicationReviewedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSellerApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdministrator($request->user());

        return view('admin.seller-applications', [
            'farmerApplications' => FarmerProfile::query()
                ->where('review_status', 'pending')
                ->with('user')
                ->oldest()
                ->get(),
            'resellerApplications' => ResellerProfile::query()
                ->where('review_status', 'pending')
                ->with('user')
                ->oldest()
                ->get(),
        ]);
    }

    public function approve(Request $request, string $sellerType, int $profile): RedirectResponse
    {
        return $this->review($request, $sellerType, $profile, 'approved');
    }

    public function reject(Request $request, string $sellerType, int $profile): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->review($request, $sellerType, $profile, 'rejected', $validated['review_note'] ?? null);
    }

    private function review(
        Request $request,
        string $sellerType,
        int $profileId,
        string $decision,
        ?string $reviewNote = null,
    ): RedirectResponse {
        $admin = $request->user();
        $this->ensureAdministrator($admin);
        abort_unless(in_array($sellerType, ['farmer', 'reseller'], true), 404);

        DB::transaction(function () use ($admin, $sellerType, $profileId, $decision, $reviewNote): void {
            $model = $sellerType === 'farmer' ? FarmerProfile::class : ResellerProfile::class;
            $profile = $model::query()->lockForUpdate()->findOrFail($profileId);

            if ($profile->review_status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'Pengajuan ini sudah pernah ditinjau.',
                ]);
            }

            $profile->forceFill([
                'review_status' => $decision,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'review_note' => $reviewNote,
            ])->save();

            if ($decision === 'approved') {
                $role = Role::query()->where('slug', $sellerType)->firstOrFail();
                $profile->user->roles()->syncWithoutDetaching([$role->id]);
            }

            $profile->user->notify(new SellerApplicationReviewedNotification(
                $sellerType,
                $decision,
                $reviewNote,
            ));
        });

        return redirect()->route('admin.seller-applications.index')->with(
            'status',
            $decision === 'approved'
                ? 'Pengajuan penjual disetujui. Peran penjual telah diaktifkan.'
                : 'Pengajuan penjual ditolak.',
        );
    }

    private function ensureAdministrator(User $user): void
    {
        abort_unless($user->roles()->where('slug', 'admin')->exists(), 403);
    }
}
