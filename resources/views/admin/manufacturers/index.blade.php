@extends('layouts.app')
@section('title', 'Manufacturer Connections')

@section('content')
<div class="p-4">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manufacturer Connections</h4>
            <p class="text-muted mb-0 small">Manage manufacturing partner integrations</p>
        </div>
    </div>

    {{-- Connection cards --}}
    <div class="row g-4">
        @forelse($connections as $conn)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100" id="conn-{{ $conn->id }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">{{ $conn->name }}</h5>
                            <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $conn->integration_type)) }}</span>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   id="toggle-{{ $conn->id }}"
                                   {{ $conn->is_active ? 'checked' : '' }}
                                   onchange="toggleConnection({{ $conn->id }})">
                            <label class="form-check-label small" for="toggle-{{ $conn->id }}">
                                <span class="status-label">{{ $conn->is_active ? 'Active' : 'Inactive' }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted mb-1">Contact Information</div>
                        <div class="small">
                            <i class="bi bi-person me-1"></i>
                            <span class="contact-name">{{ $conn->contact_name ?: 'Not set' }}</span>
                        </div>
                        <div class="small">
                            <i class="bi bi-envelope me-1"></i>
                            <span class="contact-email">{{ $conn->contact_email ?: 'Not set' }}</span>
                        </div>
                        <div class="small">
                            <i class="bi bi-telephone me-1"></i>
                            <span class="contact-phone">{{ $conn->contact_phone ?: 'Not set' }}</span>
                        </div>
                    </div>

                    @if($conn->notes)
                    <div class="small text-muted mb-2">
                        <i class="bi bi-info-circle me-1"></i> {{ $conn->notes }}
                    </div>
                    @endif

                    <button class="btn btn-sm btn-outline-dark" onclick="editConnection({{ $conn->id }}, {{ json_encode($conn) }})">
                        <i class="bi bi-pencil me-1"></i> Edit Details
                    </button>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-building fs-1 d-block mb-2"></i>
                    No manufacturer connections configured.
                </div>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Integration overview --}}
    <div class="card mt-4">
        <div class="card-body">
            <h6 class="fw-bold mb-3">How It Works</h6>
            <div class="row g-3">
                <div class="col-md-3 text-center">
                    <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;">1</div>
                    <div class="small mt-2 fw-bold">Create Quote</div>
                    <div class="small text-muted">Configure windows and pricing in VIP</div>
                </div>
                <div class="col-md-3 text-center">
                    <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;">2</div>
                    <div class="small mt-2 fw-bold">Transmit Order</div>
                    <div class="small text-muted">Send to manufacturer electronically</div>
                </div>
                <div class="col-md-3 text-center">
                    <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;">3</div>
                    <div class="small mt-2 fw-bold">Track Production</div>
                    <div class="small text-muted">Monitor status updates in real time</div>
                </div>
                <div class="col-md-3 text-center">
                    <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;">4</div>
                    <div class="small mt-2 fw-bold">Schedule Install</div>
                    <div class="small text-muted">Coordinate delivery and installation</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Manufacturer Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit-id">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Contact Name</label>
                    <input type="text" class="form-control" id="edit-contact-name">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Contact Email</label>
                    <input type="email" class="form-control" id="edit-contact-email">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Contact Phone</label>
                    <input type="text" class="form-control" id="edit-contact-phone">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Notes</label>
                    <textarea class="form-control" id="edit-notes" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-vip" onclick="saveConnection()">Save</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleConnection(id) {
    fetch(`/admin/manufacturers/${id}/toggle`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        const card = document.getElementById(`conn-${id}`);
        const label = card.querySelector('.status-label');
        label.textContent = data.is_active ? 'Active' : 'Inactive';
    });
}

function editConnection(id, conn) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-contact-name').value = conn.contact_name || '';
    document.getElementById('edit-contact-email').value = conn.contact_email || '';
    document.getElementById('edit-contact-phone').value = conn.contact_phone || '';
    document.getElementById('edit-notes').value = conn.notes || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function saveConnection() {
    const id = document.getElementById('edit-id').value;
    fetch(`/admin/manufacturers/${id}`, {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            contact_name: document.getElementById('edit-contact-name').value,
            contact_email: document.getElementById('edit-contact-email').value,
            contact_phone: document.getElementById('edit-contact-phone').value,
            notes: document.getElementById('edit-notes').value,
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
</script>
@endpush
