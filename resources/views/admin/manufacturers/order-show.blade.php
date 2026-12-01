@extends('layouts.app')
@section('title', 'Manufacturing Order - ' . $order->mo_number)

@section('content')
<div class="p-4">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('admin.manufacturers.orders') }}" class="text-muted text-decoration-none small">
                <i class="bi bi-arrow-left me-1"></i> Back to Orders
            </a>
            <h4 class="fw-bold mb-1 mt-1">{{ $order->mo_number }}</h4>
            <div class="d-flex align-items-center gap-2">
                {!! $order->status_badge !!}
                <span class="text-muted small">|</span>
                <span class="small text-muted">{{ $order->manufacturer->name }}</span>
                @if($order->elite_order_number)
                    <span class="text-muted small">|</span>
                    <span class="small text-muted">Elite: {{ $order->elite_order_number }}</span>
                @endif
            </div>
        </div>
        @if($order->elite_order_id && !in_array($order->status, ['delivered', 'installed', 'cancelled']))
        <button class="btn btn-outline-dark" onclick="syncStatus({{ $order->id }})">
            <i class="bi bi-arrow-repeat me-1"></i> Sync Status
        </button>
        @endif
    </div>

    <div class="row g-4">
        {{-- Left column - Order details --}}
        <div class="col-lg-8">
            {{-- Quote items --}}
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Order Items ({{ $order->item_count }})</h6>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->quote->items ?? [] as $i => $item)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-bold">{{ $item->description ?: $item->series_type }}</div>
                                    <div class="small text-muted">
                                        {{ $item->color_config }}
                                        @if($item->frame_type) | {{ $item->frame_type }} @endif
                                        @if($item->glass_type) | {{ $item->glass_type }} @endif
                                    </div>
                                </td>
                                <td>{{ $item->width }}" x {{ $item->height }}"</td>
                                <td>{{ $item->qty }}</td>
                                <td>${{ number_format($item->price, 2) }}</td>
                                <td>${{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="5" class="text-end fw-bold">Total</td>
                                <td class="fw-bold">${{ number_format($order->total, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Status timeline --}}
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Status History</h6>
                </div>
                <div class="card-body">
                    @forelse($order->statusLogs->sortByDesc('created_at') as $log)
                    <div class="d-flex gap-3 mb-3">
                        <div class="text-center" style="width:40px;">
                            <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:.7rem;">
                                <i class="bi bi-check2"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold small">
                                {{ \App\Models\ManufacturingOrder::STATUSES[$log->to_status] ?? ucfirst($log->to_status) }}
                            </div>
                            <div class="small text-muted">
                                {{ $log->created_at->format('M j, Y g:ia') }}
                                @if($log->source !== 'manual')
                                    <span class="badge bg-secondary ms-1" style="font-size:.6rem;">{{ $log->source }}</span>
                                @endif
                            </div>
                            @if($log->notes)
                                <div class="small text-muted mt-1">{{ $log->notes }}</div>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="text-muted small">No status changes recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right column - Summary --}}
        <div class="col-lg-4">
            {{-- Order info --}}
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Order Details</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2 small">
                        <div class="col-5 text-muted">MO Number</div>
                        <div class="col-7 fw-bold">{{ $order->mo_number }}</div>

                        <div class="col-5 text-muted">Quote</div>
                        <div class="col-7">
                            <a href="{{ route('admin.quotes.show', $order->quote_id) }}">{{ $order->quote->quote_number ?? '-' }}</a>
                        </div>

                        <div class="col-5 text-muted">Manufacturer</div>
                        <div class="col-7">{{ $order->manufacturer->name }}</div>

                        <div class="col-5 text-muted">Elite Order</div>
                        <div class="col-7">{{ $order->elite_order_number ?: 'Not yet created' }}</div>

                        <div class="col-5 text-muted">Elite Status</div>
                        <div class="col-7">{{ $order->elite_status ? ucfirst(str_replace('_', ' ', $order->elite_status)) : '-' }}</div>

                        <div class="col-5 text-muted">Transmitted</div>
                        <div class="col-7">{{ $order->transmitted_at ? $order->transmitted_at->format('M j, Y g:ia') : '-' }}</div>

                        <div class="col-5 text-muted">Transmitted By</div>
                        <div class="col-7">{{ $order->transmittedBy->name ?? '-' }}</div>
                    </div>
                </div>
            </div>

            {{-- Customer info from quote --}}
            @if($order->quote)
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Customer</h6>
                </div>
                <div class="card-body small">
                    <div class="fw-bold">{{ $order->quote->customer_name }}</div>
                    @if($order->quote->billing_email)
                        <div><i class="bi bi-envelope me-1"></i> {{ $order->quote->billing_email }}</div>
                    @endif
                    @if($order->quote->billing_phone)
                        <div><i class="bi bi-telephone me-1"></i> {{ $order->quote->billing_phone }}</div>
                    @endif
                    @if($order->quote->shipping_address)
                        <div class="mt-2">
                            <div class="text-muted">Delivery Address</div>
                            {{ $order->quote->shipping_address }}<br>
                            {{ $order->quote->shipping_city }}, {{ $order->quote->shipping_state }} {{ $order->quote->shipping_zip }}
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Notes --}}
            @if($order->transmission_notes)
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Transmission Notes</h6>
                </div>
                <div class="card-body small">{{ $order->transmission_notes }}</div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function syncStatus(id) {
    const btn = event.target.closest('button');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Syncing...';

    fetch(`/admin/manufacturing-orders/${id}/sync`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        alert(data.message);
        if (data.changed) location.reload();
        else {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Sync Status';
        }
    });
}
</script>
@endpush
