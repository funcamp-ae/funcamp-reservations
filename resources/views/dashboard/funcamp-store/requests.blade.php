@extends('dashboard.layouts.app')

@section('pageTitle', __('store_requests.title'))

@push('css')
    <link rel="stylesheet" href="{{ asset('css/store-requests.css') }}?v=8">
@endpush

@section('content')
    <div class="container-xxl">
        <section class="store-requests" aria-labelledby="store-requests-title" data-store-viewer="{{ auth()->id() }}">
            <div class="store-requests-nav">
                @include('dashboard.funcamp-store.tabs', ['activeTab' => 'requests'])
            </div>
            <div class="store-requests-heading">
                <div class="store-requests-title">
                    <h1 id="store-requests-title">{{ __('store_requests.title') }}</h1>
                    @if ($orders !== null)
                        <span class="store-requests-live" data-store-live hidden
                            data-live="{{ __('store_requests.live') }}" data-paused="{{ __('store_requests.paused') }}"></span>
                    @endif
                </div>
                @if ($orders !== null)
                    @php($today = now()->toDateString())
                    <a class="store-requests-control" href="{{ route('funcamp-catalog.requests', array_merge(
                        Arr::except($filters, ['date', 'order']), ($filters['date'] ?? null) === $today ? [] : ['date' => $today]
                    )) }}">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        {{ __('store_requests.'.(($filters['date'] ?? null) === $today ? 'all_dates' : 'today')) }}
                    </a>
                @endif
            </div>

            @foreach (['success', 'warning'] as $notice)
                @if (session($notice))
                    <p class="alert alert-{{ $notice }}" role="status">{{ session($notice) }}</p>
                @endif
            @endforeach

            @if ($orders === null)
                <p class="alert alert-warning mb-0">{{ __('store_requests.unavailable') }}</p>
            @else
                @include('dashboard.funcamp-store.request-results')
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/store-requests.js') }}?v=3"></script>
@endpush
