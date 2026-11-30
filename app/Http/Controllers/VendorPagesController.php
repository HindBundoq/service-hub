<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Enums\BookingStatus;
use App\Models\PortfolioProject;
use App\Models\Review;
use App\Models\VendorService;
use App\Services\AccountHistory;
use App\Services\VendorOfferImage;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorPagesController extends Controller
{
    public function profile(Request $request, AccountHistory $history): View|RedirectResponse
    {
        $vendorId = $request->integer('vendor');
        if ($request->has('vendor')) {
            abort_unless($vendorId > 0, 404);
        } elseif ($request->has('id')) {
            $vendorId = $this->visibleOffers()->where('offers.id', $request->integer('id'))->value('offers.vendor_id');
            abort_unless($vendorId, 404);
        } else {
            if (!$request->user()) {
                return redirect()->guest(route('login'));
            }
            abort_unless($request->user()->role === 'vendor' && $request->user()->status === 'active', 403);
            $vendorId = $request->user()->id;
        }

        $user = $request->user();
        $ownProfile = $user && (int) $user->id === (int) $vendorId && $user->status === 'active';
        $profile = $this->visibleVendors($ownProfile)->where('users.id', $vendorId)->first([
            'users.id',
            'users.first_name',
            'users.last_name',
            'users.location',
            'users.profile_image',
            'profiles.work_type',
            'profiles.experience_years',
            'profiles.bio',
            'profiles.application_status',
        ]);
        abort_unless($profile, 404);
        $tab = $request->query('tab', 'services');
        $tabs = $ownProfile
            ? ['services' => 'خدماتي', 'portfolio' => 'أعمالي', 'bookings' => 'طلباتي', 'payments' => 'مدفوعاتي', 'income' => 'مستحقاتي']
            : ['services' => 'الخدمات', 'portfolio' => 'معرض الأعمال'];
        abort_unless(is_string($tab) && isset($tabs[$tab]), 404);
        $historyData = $ownProfile ? $history->forTab($user, $tab, $request) : ['entries' => null];

        $rating = Review::where('reviewed_user_id', $vendorId)->where('is_active', true)->avg('rating');
        $projects = $tab === 'portfolio' ? PortfolioProject::with('coverImage')->where('vendor_id', $vendorId)->where('is_active', true)->latest('id')
            ->paginate(8, ['*'], 'projects_page')->withQueryString() : null;
        $services = $tab === 'services' ? $this->visibleOffers()->where('offers.vendor_id', $vendorId)->latest('offers.id')
            ->paginate(8, [
                'offers.id',
                'offers.status',
                'services.name',
                'offers.price',
                'offers.description',
                'offers.duration_minutes',
                'offers.image',
                'services.image as catalog_image',
                'services.description as default_description'
            ], 'services_page')
            ->withQueryString()->through(function ($service) {
                $service->image_url = VendorOfferImage::resolve($service->id, $service->image, $service->catalog_image)[0] ?? null;

                return $service;
            }) : null;

        $catalog = $ownProfile ? DB::table('services')
            ->join('categories', 'categories.id', '=', 'services.category_id')
            ->where('services.approval_status', 'approved')->where('services.is_deleted', false)
            ->where('services.is_active', true)
            ->where('categories.is_deleted', false)
            ->whereNotExists(fn(Builder $offers) => $offers->selectRaw('1')->from('vendor_services')
                ->whereColumn('vendor_services.service_id', 'services.id')
                ->where('vendor_services.vendor_id', $vendorId)->where('vendor_services.status', 'active'))
            ->orderBy('categories.name')->orderBy('services.name')
            ->get(['services.id', 'services.name', 'categories.name as category_name']) : collect();
        $requests = $ownProfile ? VendorService::with('service')->where('vendor_id', $vendorId)
            ->whereIn('status', ['pending', 'rejected'])->latest('updated_at')->latest('id')
            ->paginate(5, ['*'], 'requests_page')->withQueryString()->through(function (VendorService $offer) {
                $offer->image_url = $offer->imageUrl();

                return $offer;
            }) : null;

        $categories = $ownProfile ? DB::table('categories')->where('is_deleted', false)->orderBy('name')->get(['id', 'name']) : collect();

        return view('pages.vendor.vendor-profile', compact('profile', 'ownProfile', 'rating', 'projects', 'services', 'catalog', 'requests', 'categories', 'tab', 'tabs') + $historyData);
    }

    
public function dashboard(Request $request): View
{
    $vendor = $request->user();
    $vendorId = $vendor->id;
    $vendorName = $vendor->first_name;

     
    $bookings = Booking::query()
        ->whereHas('vendorService', function ($offer) use ($vendorId) {
            $offer->where('vendor_id', $vendorId);
        });

    $scheduleNow = now(Booking::SCHEDULE_TIMEZONE);
    $today = $scheduleNow->toDateString();
    $time = $scheduleNow->format('H:i:s');

     
    $upcoming = function ($query) use ($today, $time) {
        return $query
            ->where('status', BookingStatus::Confirmed->value)
            ->where(function ($dates) use ($today, $time) {
                $dates->whereDate('booking_date', '>', $today)
                    ->orWhere(function ($sameDay) use ($today, $time) {
                        $sameDay
                            ->whereDate('booking_date', $today)
                            ->where('start_time', '>=', $time);
                    });
            });
    };

     
    $stats = [
        'pending' => (clone $bookings)
            ->where('status', BookingStatus::Pending->value)
            ->count(),

        'upcoming' => $upcoming(clone $bookings)
            ->count(),

        'completed' => (clone $bookings)
            ->where('status', BookingStatus::Completed->value)
            ->count(),

        'rating' => Review::query()
            ->where('reviewed_user_id', $vendorId)
            ->where('is_active', true)
            ->avg('rating'),
    ];

     
    $pendingBookings = (clone $bookings)
        ->where('status', BookingStatus::Pending->value)
        ->with('customer')
        ->latest('id')
        ->limit(5)
        ->get();

     
    $upcomingBookings = $upcoming(clone $bookings)
        ->with('customer')
        ->orderBy('booking_date')
        ->orderBy('start_time')
        ->limit(5)
        ->get();

    $bookingStatusCounts = (clone $bookings)
        ->selectRaw('status, COUNT(*) AS total')
        ->groupBy('status')
        ->pluck('total', 'status');
    $statusChart = [
        'labels' => $bookingStatusCounts->keys()->map(
            fn (string $status) => BookingStatus::tryFrom($status)?->label() ?? 'حالة غير معروفة'
        )->all(),
        'values' => $bookingStatusCounts->map(fn ($count) => (int) $count)->values()->all(),
    ];
    $chartStart = now()->startOfDay()->subDays(6);
    $dailyCounts = (clone $bookings)
        ->where('created_at', '>=', $chartStart)
        ->where('created_at', '<', $chartStart->copy()->addDays(7))
        ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
        ->groupBy('day')
        ->pluck('total', 'day');
    $bookingChart = ['labels' => [], 'values' => []];
    for ($offset = 0; $offset < 7; $offset++) {
        $day = $chartStart->copy()->addDays($offset);
        $bookingChart['labels'][] = $day->format('m/d');
        $bookingChart['values'][] = (int) ($dailyCounts[$day->toDateString()] ?? 0);
    }
    $applicationStatus = $vendor->vendorProfile?->application_status;

    return view('pages.vendor.vendor-dashboard', compact(
        'vendor',
        'vendorName',
        'stats',
        'pendingBookings',
        'upcomingBookings',
        'bookingStatusCounts',
        'bookingChart',
        'statusChart',
        'applicationStatus'
    ));
}


    public function serviceReviews(Request $request, VendorService $offer): JsonResponse
    {
        $this->authorizeOffer($request, $offer);

        $reviews = Review::query()
            ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
            ->join('users as customer', 'customer.id', '=', 'reviews.reviewer_id')
            ->where('bookings.vendor_service_id', $offer->id)
            ->where('reviews.reviewed_user_id', $offer->vendor_id)
            ->where('reviews.is_active', true)
            ->whereColumn('reviews.reviewer_id', 'bookings.customer_id')
            ->where('bookings.status', BookingStatus::Completed->value)
            ->orderByDesc('reviews.id')
            ->cursorPaginate(8, ['reviews.id', 'reviews.rating', 'reviews.comment', 'reviews.created_at', 'customer.first_name']);

        return response()->json($reviews);
    }

    public function serviceImage(Request $request, VendorService $offer): StreamedResponse
    {
        $user = $request->user();
        $canPreviewRequest = $user && $user->status === 'active'
            && ((int) $user->id === (int) $offer->vendor_id || $user->role === 'admin')
            && in_array($offer->status, ['pending', 'rejected'], true);
        if (! $canPreviewRequest) {
            $this->authorizeOffer($request, $offer);
        }
        $path = VendorOfferImage::resolve($offer->id, $offer->image, $offer->service->image)[1] ?? null;
        abort_unless($path, 404);

        $disk = Storage::disk('public');
        $type = $disk->mimeType($path);
        abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'], true), 404);

        return $disk->response($path, null, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    private function authorizeOffer(Request $request, VendorService $offer): void
    {
        $user = $request->user();
        $ownProfile = $user && (int) $user->id === (int) $offer->vendor_id && $user->status === 'active';
        abort_unless($this->visibleVendors($ownProfile)->where('users.id', $offer->vendor_id)->exists(), 404);
        abort_unless($this->visibleOffers()->where('offers.id', $offer->id)->exists(), 404);
    }

    private function visibleVendors(bool $ownProfile): Builder
    {
        return DB::table('vendor_profiles as profiles')
            ->join('users', 'users.id', '=', 'profiles.user_id')
            ->where('users.role', 'vendor')->where('users.status', 'active')
            ->when(!$ownProfile, fn(Builder $query) => $query->where('profiles.application_status', 'approved'));
    }

    private function visibleOffers(): Builder
    {
        return DB::table('vendor_services as offers')
            ->join('services', 'services.id', '=', 'offers.service_id')
            ->join('categories', 'categories.id', '=', 'services.category_id')
            ->where('offers.status', 'active')
            ->where('services.approval_status', 'approved')
            ->where('services.is_deleted', false)
            ->where('categories.is_deleted', false);
    }
}
