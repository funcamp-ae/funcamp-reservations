@extends('dashboard.layouts.app')

@section('pageTitle', __('store_catalog.fulfillment'))

@section('content')
    <div class="container-xxl">
        <section class="card" aria-labelledby="store-fulfillment-title">
            <div class="card-header align-items-center">
                <h1 class="card-title" id="store-fulfillment-title">{{ __('store_catalog.fulfillment') }}</h1>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <p class="alert alert-success" role="status">{{ session('success') }}</p>
                @endif

                @role('admin')
                    @if ($settingsReady)
                        <form method="POST" action="{{ route('store-fulfillment.settings') }}" class="mb-5">
                            @csrf
                            <label class="form-label" for="escalation-minutes">{{ __('store_catalog.escalation_minutes') }}</label>
                            <div class="d-flex gap-2 align-items-start">
                                <input type="number" min="1" step="1" required class="form-control w-auto"
                                    id="escalation-minutes" name="escalation_minutes" value="{{ old('escalation_minutes', $escalationMinutes) }}">
                                <button type="submit" class="btn btn-primary">{{ __('store_catalog.save') }}</button>
                            </div>
                            @error('escalation_minutes')
                                <p class="text-danger mb-0" role="alert">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif
                @endrole

                @if ($tasks === null)
                    <p class="alert alert-warning mb-0">{{ __('store_catalog.schema_pending') }}</p>
                @elseif ($tasks->isEmpty())
                    <p class="mb-0">{{ __('store_catalog.no_fulfillments') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('store_catalog.request_number') }}</th>
                                    <th scope="col">{{ __('dashboard.Reservation_information') }}</th>
                                    <th scope="col">{{ __('store_catalog.request_items') }}</th>
                                    <th scope="col">{{ __('store_catalog.request_status') }}</th>
                                    <th scope="col">{{ __('dashboard.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tasks as $task)
                                    <tr>
                                        <th scope="row"><bdi>#{{ $task->order_id }}</bdi></th>
                                        <td><bdi>#{{ $task->icamp_order_id }}</bdi></td>
                                        <td>
                                            <ul class="mb-0 ps-4">
                                                @foreach ($lines->get($task->order_id, []) as $line)
                                                    <li><bdi>{{ $line->item_name_snapshot }}</bdi>
                                                        @if ($line->item_type === 'product')
                                                            <bdi>× {{ $line->quantity }}</bdi>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </td>
                                        <td>{{ __('store_catalog.'.$task->status) }}</td>
                                        <td>
                                            @if ($task->status === 'new')
                                                <form method="POST" action="{{ route('store-fulfillment.start', $task->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-primary">{{ __('store_catalog.start_fulfillment') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $tasks->links() }}
                @endif
            </div>
        </section>
    </div>
@endsection
