@extends('layouts.app')
@section('title', 'Transmit Quote to Manufacturer')

@section('content')
<div class="p-4">

    {{-- Header --}}
    <div class="mb-4">
        <a href="{{ route('admin.quotes.show', $quote->id) }}" class="text-muted text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i> Back to Quote
        </a>
        <h4 class="fw-bold mb-1 mt-1">Transmit to Manufacturer</h4>
        <p class="text-muted mb-0 small">Send quote {{ $quote->quote_number }} to a manufacturing partner for production</p>
    </div>

    <div class="row g-4">
        {{-- Left - Quote summary --}}
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Quote {{ $quote->quote_number }} - {{ $quote->items->count() }} Items</h6>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th>Qty</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($quote->items as $i => $item)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td>
                                    {{ $item->description ?: $item->series_type }}
                                    <div class="text-muted" style="font-size:.75rem;">
                                        {{ $item->color_config }}
                                        @if($item->frame_type) | {{ $item->frame_type }} @endif
                                    </div>
                                </td>
                                <td>{{ $item->width }}" x {{ $item->height }}"</td>
                                <td>{{ $item->qty }}</td>
                                <td>${{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end">Subtotal</td>
                                <td>${{ number_format($quote->subtotal, 2) }}</td>
                            </tr>
                            @if($quote->discount_total > 0)
                            <tr>
                                <td colspan="4" class="text-end">Discount</td>
                                <td>-${{ number_format($quote->discount_total, 2) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td colspan="4" class="text-end">Tax</td>
                                <td>${{ number_format($quote->tax_total, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end fw-bold">Grand Total</td>
                                <td class="fw-bold">${{ number_format($quote->grand_total, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right - Transmission form --}}
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="fw-bold mb-0">Select Manufacturer</h6>
                </div>
                <div class="card-body">
                    @if($manufacturers->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-exclamation-triangle fs-2 text-warning"></i>
                            <p class="mt-2 mb-1 fw-bold">No Active Manufacturers</p>
                            <p class="small text-muted">Enable a manufacturer connection in
                                <a href="{{ route('admin.manufacturers.index') }}">Manufacturer Settings</a> first.
                            </p>
                        </div>
                    @else
                        <form id="transmitForm">
                            @csrf
                            <div class="mb-3">
                                @foreach($manufacturers as $mfr)
                                <div class="form-check border rounded p-3 mb-2">
                                    <input class="form-check-input" type="radio" name="manufacturer_id"
                                           id="mfr-{{ $mfr->id }}" value="{{ $mfr->id }}"
                                           {{ $loop->first ? 'checked' : '' }}>
                                    <label class="form-check-label" for="mfr-{{ $mfr->id }}">
                                        <div class="fw-bold">{{ $mfr->name }}</div>
                                        <div class="small text-muted">
                                            {{ ucfirst(str_replace('_', ' ', $mfr->integration_type)) }} integration
                                        </div>
                                    </label>
                                </div>
                                @endforeach
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Transmission Notes (optional)</label>
                                <textarea class="form-control" name="notes" rows="3" placeholder="Special instructions, rush flags, etc."></textarea>
                            </div>

                            <div class="alert alert-warning small py-2">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                This will create a production order at the selected manufacturer. This action cannot be undone.
                            </div>

                            <button type="button" class="btn btn-vip w-100" onclick="transmitOrder()">
                                <i class="bi bi-send me-1"></i> Transmit Order
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function transmitOrder() {
    if (!confirm('Are you sure you want to transmit this order? This will create a production order at the manufacturer.')) {
        return;
    }

    const btn = event.target.closest('button');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Transmitting...';

    const form = document.getElementById('transmitForm');
    const data = new FormData(form);

    fetch('{{ route("admin.quotes.transmit.store", $quote->id) }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            manufacturer_id: data.get('manufacturer_id'),
            notes: data.get('notes'),
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.href = data.redirect;
        } else {
            alert('Error: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-send me-1"></i> Transmit Order';
        }
    })
    .catch(err => {
        alert('An error occurred. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send me-1"></i> Transmit Order';
    });
}
</script>
@endpush
