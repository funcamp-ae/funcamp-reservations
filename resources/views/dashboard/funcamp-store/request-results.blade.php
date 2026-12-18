@php
    $filterUrl = route('funcamp-catalog.requests');
    $currentFilters = Arr::except($filters, ['order']);
    $filtersOnPage = $currentFilters + ($orders->currentPage() > 1 ? ['page' => $orders->currentPage()] : []);
@endphp

<div class="store-requests-stats" data-store-refresh="stats">
    @foreach (['total' => 'layer-group', 'new' => 'file-alt', 'in_progress' => 'box', 'delivered' => 'check-circle'] as $status => $icon)
        <div class="store-requests-card store-requests-stat" data-status="{{ $status }}">
            <i class="fas fa-{{ $icon }}" aria-hidden="true"></i>
            <div>
                <span>{{ __('store_requests.'.$status) }}</span>
                <strong>{{ number_format($summary[$status] ?? 0) }}</strong>
            </div>
        </div>
    @endforeach
</div>

<div class="store-requests-grid">
    <section class="store-requests-card store-requests-list" aria-label="{{ __('store_requests.tab') }}">
        <form class="store-requests-filters" action="{{ $filterUrl }}" method="get">
            <div class="store-requests-search">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                    placeholder="{{ __('store_requests.search') }}" aria-label="{{ __('store_requests.search') }}">
            </div>
            <select name="status" aria-label="{{ __('store_requests.status') }}">
                <option value="">{{ __('store_requests.all_statuses') }}</option>
                @foreach (['new', 'in_progress', 'in_transit', 'delivered', 'awaiting_payment'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('store_requests.'.$status) }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="{{ __('store_requests.date') }}">
            @if (! empty($filters['late']))
                <input type="hidden" name="late" value="1">
            @endif
            <button class="store-requests-control" type="submit">
                <i class="fas fa-filter" aria-hidden="true"></i>{{ __('store_requests.filter') }}
            </button>
            <div data-store-refresh="late">
                <a class="store-requests-late store-requests-control" @if (! empty($filters['late'])) aria-current="true" @endif
                    href="{{ route('funcamp-catalog.requests', empty($filters['late']) ? array_merge($currentFilters, ['late' => 1]) : Arr::except($currentFilters, 'late')) }}">
                    <i class="far fa-clock" aria-hidden="true"></i>{{ __('store_requests.late', ['count' => $summary['late']]) }}
                </a>
            </div>
        </form>

        <div data-store-refresh="orders">
            <div class="store-requests-table-wrap">
                <table class="store-requests-table">
                    <thead>
                        <tr>
                            @foreach (['order', 'camp', 'reservation_details', 'amount', 'payment', 'status', 'duration'] as $column)
                                <th scope="col">{{ __('store_requests.'.$column) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr @class(['is-late' => $order->late, 'is-selected' => $order->id === $selected?->id]) data-store-order-row="{{ $order->id }}">
                                <th scope="row">
                                    <a href="{{ route('funcamp-catalog.requests', $filtersOnPage + ['order' => $order->id]) }}"
                                        @if ($order->id === $selected?->id) aria-current="true" @endif>
                                        @if ($order->display_status === 'new')
                                            <span data-store-unread="{{ $order->id }}" hidden>
                                                <span class="store-requests-new-dot" aria-hidden="true"></span>
                                                <span class="visually-hidden">{{ __('store_requests.unread_order') }}</span>
                                            </span>
                                        @endif
                                        <bdi>#{{ $order->id }}</bdi>
                                    </a>
                                </th>
                                <td><bdi>{{ $order->camp ?: __('store_requests.camp_fallback', ['id' => $order->icamp_order_id]) }}</bdi></td>
                                <td>
                                    <button type="button" class="store-requests-control" data-store-details
                                        aria-haspopup="dialog" aria-controls="store-order-dialog-{{ $order->id }}"
                                        aria-label="{{ __('store_requests.view_details', ['id' => $order->id]) }}">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </td>
                                <td><bdi>{{ number_format($order->total_amount, 2) }}</bdi></td>
                                <td>
                                    <i @class(['fas', 'fa-check' => $order->payment === 'paid', 'fa-times' => $order->payment === 'unpaid']) aria-hidden="true"></i>
                                    {{ __('store_requests.'.$order->payment) }}
                                </td>
                                <td><span class="store-requests-status" data-status="{{ $order->display_status }}">{{ __('store_requests.'.$order->display_status) }}</span></td>
                                <td class="store-requests-duration">
                                    <i class="far fa-clock" aria-hidden="true"></i> <bdi>{{ $order->age }}</bdi>
                                    @if ($order->late)<span class="visually-hidden">{{ __('store_requests.overdue') }}</span>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="store-requests-empty">{{ __('store_requests.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @foreach ($orders as $order)
                <dialog class="store-requests-dialog" id="store-order-dialog-{{ $order->id }}"
                    aria-labelledby="store-order-dialog-title-{{ $order->id }}">
                    <h2 id="store-order-dialog-title-{{ $order->id }}">{{ __('store_requests.reservation_details') }}</h2>
                    <dl>
                        <dt>{{ __('store_requests.reservation_id') }}</dt>
                        <dd><bdi>{{ $order->icamp_order_id ? '#'.$order->icamp_order_id : '—' }}</bdi></dd>
                        <dt>{{ __('store_requests.reservation_date') }}</dt>
                        <dd><bdi>{{ $order->reservation_date ?? '—' }}</bdi></dd>
                        <dt>{{ __('store_requests.customer_name') }}</dt>
                        <dd><bdi>{{ $order->customer?->name ?: '—' }}</bdi></dd>
                        <dt>{{ __('store_requests.customer_id') }}</dt>
                        <dd><bdi>{{ $order->icamp_customer_id ?? '—' }}</bdi></dd>
                        <dt>{{ __('store_requests.customer_email') }}</dt>
                        <dd><bdi>{{ $order->customer?->email ?: '—' }}</bdi></dd>
                        <dt>{{ __('store_requests.camp') }}</dt>
                        <dd><bdi>{{ $order->camp ?: __('store_requests.camp_fallback', ['id' => $order->icamp_order_id]) }}</bdi></dd>
                    </dl>
                    <form method="dialog">
                        <button class="store-requests-control" type="submit" autofocus>{{ __('dashboard.close') }}</button>
                    </form>
                </dialog>
            @endforeach
            @if ($orders->total())
                <div class="store-requests-pagination">
                    @if ($orders->count())
                        <span>{{ __('store_requests.range', ['first' => $orders->firstItem(), 'last' => $orders->lastItem(), 'total' => $orders->total()]) }}</span>
                    @endif
                    @if ($orders->hasPages())
                        <nav class="store-requests-pages" aria-label="{{ __('store_requests.tab') }}">
                            @if ($orders->previousPageUrl())
                                <a class="store-requests-control" href="{{ $orders->previousPageUrl() }}">{{ __('dashboard.previous') }}</a>
                            @endif
                            @foreach ($orders->getUrlRange(max(1, $orders->currentPage() - 1), min($orders->lastPage(), $orders->currentPage() + 1)) as $number => $url)
                                <a class="store-requests-control" href="{{ $url }}" @if ($number === $orders->currentPage()) aria-current="page" @endif>{{ $number }}</a>
                            @endforeach
                            @if ($orders->nextPageUrl())
                                <a class="store-requests-control" href="{{ $orders->nextPageUrl() }}">{{ __('dashboard.next') }}</a>
                            @endif
                        </nav>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <div data-store-refresh="details" data-selected-order="{{ $selected?->id }}">
        @if ($selected)
            <aside class="store-requests-card store-requests-details" aria-labelledby="store-request-details-title">
                <header>
                    <h2 id="store-request-details-title">{{ __('store_requests.reservation_details') }}</h2>
                    <button class="store-requests-control store-requests-print" type="button" data-store-print aria-label="{{ __('store_requests.print') }}">
                        <i class="fas fa-print" aria-hidden="true"></i>
                    </button>
                </header>
                <div class="store-requests-detail-body">
                    <div class="store-requests-detail-heading">
                        <div>
                            <strong><bdi>#{{ $selected->id }}</bdi></strong>
                            <div><bdi>{{ $selected->camp ?: __('store_requests.camp_fallback', ['id' => $selected->icamp_order_id]) }}</bdi></div>
                        </div>
                        @if ($selected->late)
                            <span class="store-requests-late"><i class="far fa-clock" aria-hidden="true"></i> <bdi>{{ $selected->age }}</bdi> {{ __('store_requests.overdue') }}</span>
                        @endif
                    </div>
                    @if ($customer?->name || $customer?->phone)
                        <div class="store-requests-contact">
                            @if ($customer->name)
                                <div><i class="far fa-user" aria-hidden="true"></i> <bdi>{{ $customer->name }}</bdi></div>
                            @endif
                            @if ($customer->phone)
                                <div><i class="fas fa-phone" aria-hidden="true"></i> <bdi>{{ $customer->phone }}</bdi></div>
                            @endif
                        </div>
                    @endif
                    <ul class="store-requests-items" aria-label="{{ __('store_catalog.request_items') }}">
                        @foreach ($lines as $line)
                            <li>
                                @if (! empty($line->image_url))
                                    <img src="{{ asset($line->image_url) }}" alt="" width="40" height="40">
                                @else
                                    <i class="fas fa-{{ $line->item_type === 'product' ? 'box' : 'concierge-bell' }}" aria-hidden="true"></i>
                                @endif
                                <bdi>{{ $line->item_name_snapshot }}</bdi>
                                <bdi>× {{ $line->quantity }}</bdi>
                            </li>
                        @endforeach
                    </ul>
                    <div class="store-requests-total">
                        <span>{{ __('store_catalog.request_total') }}</span>
                        <strong><bdi>{{ $selected->currency }} {{ number_format($selected->total_amount, 2) }}</bdi></strong>
                    </div>
                    @can('store.manage')
                        @if ($nextStatus)
                            <form method="post" action="{{ route('funcamp-catalog.requests.advance', ['id' => $selected->id] + $filtersOnPage) }}">
                                @csrf
                                <input type="hidden" name="from" value="{{ $selected->display_status }}">
                                <button class="store-requests-action" type="submit">
                                    <i class="fas fa-{{ $nextStatus === 'delivered' ? 'check' : 'box' }}" aria-hidden="true"></i>
                                    {{ __('store_requests.action_'.$nextStatus) }}
                                </button>
                            </form>
                        @endif
                    @endcan
                </div>
            </aside>
        @endif
    </div>
</div>
