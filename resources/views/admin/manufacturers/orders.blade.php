@extends('layouts.app')
@section('title', 'Manufacturing Orders')

@section('content')
<div class="p-4">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manufacturing Orders</h4>
            <p class="text-muted mb-0 small">Track orders sent to manufacturing partners</p>
        </div>
        <button class="btn btn-outline-dark" onclick="syncAll()">
            <i class="bi bi-arrow-repeat me-1"></i> Sync All Statuses
        </button>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-auto">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\ManufacturingOrder::STATUSES as $key => $label)
                            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search MO# or Order#..." value="{{ request('search') }}">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    @if(request('status') || request('search'))
                        <a href="{{ route('admin.manufacturers.orders') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Orders table --}}
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>MO #</th>
                        <th>Quote #</th>
                        <th>Manufacturer</th>
                        <th>Elite Order #</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Transmitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td class="fw-bold">
                            <a href="{{ route('admin.manufacturers.orders.show', $order->id) }}" class="text-decoration-none text-dark">
                                {{ $order->mo_number }}
                            </a>
                        </td>
                        <td>{{ $order->quote->quote_number ?? '-' }}</td>
                        <td>{{ $order->manufacturer->name ?? '-' }}</td>
                        <td>{{ $order->elite_order_number ?: '-' }}</td>
                        <td>{{ $order->item_count }}</td>
                        <td>${{ number_format($order->total, 2) }}</td>
                        <td>{!! $order->status_badge !!}</td>
                        <td class="small text-muted">{{ $order->transmitted_at ? $order->transmitted_at->format('M j, Y g:ia') : '-' }}</td>
                        <td>
                            <a href="{{ route('admin.manufacturers.orders.show', $order->id) }}" class="btn btn-sm btn-outline-dark">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            No manufacturing orders yet. Transmit a confirmed quote to get started.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $orders->links() }}
</div>
@endsection

@push('scripts')
<script>
function syncAll() {
    const btn = event.target.closest('button');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Syncing...';

    fetch('{{ route("admin.manufacturers.orders.syncAll") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        alert(data.message);
        if (data.synced > 0) location.reload();
        else {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Sync All Statuses';
        }
    });
}
</script>
@endpush
