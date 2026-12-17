@extends('dashboard.layouts.app')

@section('pageTitle', __('store_catalog.my_requests'))

@section('content')
    <div class="container-xxl">
        @include('dashboard.orders.nav')

        <section class="card" aria-labelledby="reservation-requests-title">
            <div class="card-header align-items-center">
                <h1 class="card-title" id="reservation-requests-title">{{ __('store_catalog.my_requests') }}</h1>
                <span>{{ __('dashboard.order_id') }} <bdi>#{{ $order->id }}</bdi></span>
            </div>
            <div class="card-body">
                @if ($requests === null)
                    <p class="alert alert-warning mb-0">{{ __('store_catalog.schema_pending') }}</p>
                @elseif ($requests->isEmpty())
                    <p class="mb-0">{{ __('store_catalog.no_reservation_requests') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('store_catalog.request_number') }}</th>
                                    <th scope="col">{{ __('store_catalog.request_date') }}</th>
                                    <th scope="col">{{ __('store_catalog.fulfillment_status') }}</th>
                                    <th scope="col">{{ __('store_catalog.payment_status') }}</th>
                                    <th scope="col">{{ __('store_catalog.request_total') }}</th>
                                    <th scope="col">{{ __('store_catalog.request_items') }}</th>
                                    @if ($canStartFulfillment)
                                        <th scope="col">{{ __('dashboard.actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($requests as $storeOrder)
                                    <tr>
                                        <th scope="row"><bdi>#{{ $storeOrder->id }}</bdi></th>
                                        <td><bdi>{{ $storeOrder->created_at ? \Illuminate\Support\Carbon::parse($storeOrder->created_at, 'UTC')->setTimezone('Asia/Dubai')->format('Y-m-d H:i') : '–' }}</bdi></td>
                                        <td>{{ __('store_catalog.'.($storeOrder->fulfillment_status ?? 'fulfillment_awaiting')) }}</td>
                                        <td>{{ (float) $storeOrder->total_amount === 0.0 ? __('store_catalog.no_payment_required') : __('store_catalog.paid') }}</td>
                                        <td><bdi>{{ number_format((float) $storeOrder->total_amount, 2) }} {{ $storeOrder->currency }}</bdi></td>
                                        <td>
                                            <ul class="mb-0 ps-4">
                                                @foreach ($storeOrder->lines as $line)
                                                    <li>
                                                        <bdi>{{ $line->item_name_snapshot }}</bdi>
                                                        @if ($line->item_type === 'product')
                                                            <bdi>× {{ $line->quantity }}</bdi>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </td>
                                        @if ($canStartFulfillment)
                                            <td>
                                                @if (($storeOrder->fulfillment_status ?? null) === 'new')
                                                    <form method="POST" action="{{ route('orders.my-requests.start', [$order, $storeOrder->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-primary text-nowrap">{{ __('store_catalog.start_fulfillment') }}</button>
                                                    </form>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $requests->links() }}
                @endif
            </div>
        </section>
    </div>
@endsection
