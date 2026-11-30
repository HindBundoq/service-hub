@extends('layouts.app')
@section('title', 'صلّحها الآن')
@include('pages.instant.styles')
@section('content')
@include('components.navbar')
<main class="container page-head stack instant-page instant-customer-page">
    @include('pages.instant.hero', ['heading' => 'اطلب فني قريب منك', 'description' => 'اوصف العطل وحدّد الموقع، وبعدين قارن العروض اللي بتوصلك.'])
    @include('pages.instant.steps', ['currentStep' => 0])
    @if(auth()->user()->role === 'vendor')<a href="{{ route('instant.vendor') }}">الطلبات الفورية للفني</a>@endif
    @if(auth()->user()->role === 'admin')<a href="{{ route('admin.instant.index') }}">إدارة الخدمات الفورية</a>@endif
    @include('pages.instant.feedback')
    @if($customerDebts->isNotEmpty())
        <section class="panel">
            <h2>المبالغ المستحقة</h2>
            @foreach($customerDebts as $debt)
                <p><a href="{{ route('instant.booking', $debt->booking_id) }}">{{ $debt->service_name }} · {{ $debt->amount }} د.أ</a> · {{ $debt->reason ?? $debt->description ?? 'دفعة حجز مستحقة' }}</p>
                @if(str_contains((string) $debt->idempotency_key, ':debt:overpayment-'))
                    <form method="POST" action="{{ route('instant.debts.repay', $debt->id) }}">
                        @csrf<button class="btn btn-outline">سداد الدين كاملًا تجريبيًا</button>
                    </form>
                @endif
            @endforeach
            {{ $customerDebts->links('components.pager') }}
        </section>
    @endif
    @if($services->isNotEmpty())
        <form method="POST" action="{{ route('instant.create') }}" enctype="multipart/form-data" data-instant-location data-instant-ai="{{ route('instant.suggest') }}" class="instant-columns instant-customer-layout">
            @csrf
            <section class="panel stack instant-customer-request">
                <div class="instant-description-panel">
                    <div class="field">
                        <label for="now-description">وصف المشكلة</label>
                        <textarea id="now-description" name="description" rows="3" maxlength="2000" placeholder="مثال: المي بتسرّب من تحت مغسلة الحمام" required>{{ old('description') }}</textarea>
                    </div>
                    <div class="instant-description-actions">
                        <button class="btn btn-outline" type="button" data-instant-suggest>اقترح خدمة من الوصف</button>
                        <button class="btn btn-outline" type="button" data-instant-dictation aria-pressed="false" hidden>
                            <span aria-hidden="true">🎙️</span> <span data-instant-dictation-label>احكي المشكلة</span>
                        </button>
                    </div>
                    <p data-instant-dictation-status role="status"></p>
                    <p data-instant-suggestion role="status"></p>
                </div>
                <div class="instant-manual-selection">
                    <h3>اختيار القسم والخدمة</h3>
                    <p class="muted">بتقدر تختارهم يدويًا أو تعدّل اقتراح المساعد.</p>
                    <div class="instant-service-fields">
                @php($serviceGroups = $services->groupBy('category_id'))
                <div class="field" data-instant-category-field hidden>
                    <label for="now-category">قسم الصيانة</label>
                    <select id="now-category" data-instant-category>
                        <option value="">اختار القسم</option>
                        @foreach($serviceGroups as $categoryId => $group)
                            <option value="{{ $categoryId }}">{{ $group->first()->category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label for="now-service">الخدمة</label><select id="now-service" name="service_id" required>
                    <option value="">اختار الخدمة</option>
                    @foreach($serviceGroups as $categoryId => $group)
                        <optgroup label="{{ $group->first()->category->name }}" data-category-id="{{ $categoryId }}">@foreach($group as $service)<option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>{{ $service->name }}</option>@endforeach</optgroup>
                    @endforeach
                </select></div>
                    </div>
                </div>
                <div class="field instant-upload"><label for="now-images">صور المشكلة (اختيارية)</label><x-file-picker><input id="now-images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"></x-file-picker><small>حتى 5 صور، 5 ميغابايت للصورة.</small></div>
                @if($draftImageCount > 0)
                    <input type="hidden" name="draft_request_id" value="{{ $draftRequestId }}">
                    <label><input type="checkbox" name="keep_images" value="1" @checked(old('keep_images'))> استخدم صور الطلب السابق ({{ $draftImageCount }})</label>
                    <small class="muted">اختيار صور جديدة يستبدل الصور السابقة.</small>
                @endif
            </section>
            <section class="panel stack instant-customer-location">
                <h2>موقع الخدمة</h2>
                <div class="field"><label for="now-address">العنوان</label><input id="now-address" name="address" maxlength="255" value="{{ old('address') }}" placeholder="المنطقة والشارع ورقم المبنى" required></div>
                <div class="instant-location-actions">
                    @include('pages.instant.location')
                    @include('pages.instant.location-picker')
                </div>
                <p class="instant-customer-privacy">عنوانك التفصيلي يظهر للفني بعد قبول عرضه فقط.</p>
                <button class="btn btn-yellow instant-customer-submit" type="submit">اطلب فني الآن</button>
            </section>
        </form>
    @else
        <section class="panel instant-customer-request">
            <h2>اطلب خدمة فورية</h2>
            <p class="muted">ما في خدمات فورية مفعّلة حاليًا.</p>
        </section>
    @endif
    <section class="instant-customer-activity" aria-labelledby="instant-activity-title">
        <h2 id="instant-activity-title">نشاطي</h2>
        <div class="instant-columns instant-activity-grid">
            <div data-instant-live>
                <section class="panel">
                    <h3>طلباتي الفورية</h3>
                    @forelse($requests as $instantRequest)
                        <p><a href="{{ route('instant.search', $instantRequest) }}">طلب #{{ $instantRequest->id }} · {{ $instantRequest->created_at->format('Y-m-d H:i') }}</a></p>
                    @empty<p class="muted">لسه ما عندك طلبات فورية.</p>@endforelse
                    {{ $requests->links('components.pager') }}
                </section>
            </div>
            <div data-instant-live>
                @include('pages.instant.history')
            </div>
        </div>
    </section>
    <p class="muted" data-instant-live-status role="status"></p>
</main>
@include('components.footer')
<script type="module" src="{{ asset('assets/instant.js') }}?v={{ filemtime(public_path('assets/instant.js')) }}"></script>
<script type="module" src="{{ asset('assets/instant-location-picker.js') }}?v={{ filemtime(public_path('assets/instant-location-picker.js')) }}"></script>
@endsection
