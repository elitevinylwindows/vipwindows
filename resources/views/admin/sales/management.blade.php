@extends('layouts.app')
@section('title', 'Sales Hub')

@push('styles')
<style>
    /* ── Sales Hub Layout ─────────────────────────────────────── */
    :root {
        --gold: #c8a951;
        --gold-light: #f5ecd5;
        --gold-dark: #a68a3e;
        --sm-sidebar-w: 215px;
        --sm-detail-w: 340px;
    }

    .page-wrapper { padding: 0 !important; }

    .sm-wrapper {
        display: flex;
        height: calc(100vh - 56px);
        overflow: hidden;
    }

    /* ── Left sidebar (pipeline nav) ─────────────────────────── */
    .sm-sidebar {
        width: var(--sm-sidebar-w);
        min-width: var(--sm-sidebar-w);
        background: #fff;
        border-right: 1px solid #e9ecef;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
    }

    .sm-sidebar-header {
        padding: 16px 14px 10px;
        border-bottom: 1px solid #e9ecef;
    }
    .sm-sidebar-header h6 {
        font-size: .8rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #999;
        margin: 0;
    }

    .sm-nav-section {
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .sm-nav-section-title {
        font-size: .65rem;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        color: #aaa;
        padding: 6px 14px 2px;
        font-weight: 600;
    }

    .sm-nav-item {
        display: flex;
        align-items: center;
        padding: 7px 14px;
        font-size: .85rem;
        color: #555;
        cursor: pointer;
        transition: all .12s;
        border-left: 3px solid transparent;
        text-decoration: none;
    }
    .sm-nav-item:hover {
        background: #f8f8f8;
        color: #333;
    }
    .sm-nav-item.active {
        background: var(--gold-light);
        color: var(--gold-dark);
        border-left-color: var(--gold);
        font-weight: 600;
    }
    .sm-nav-item .badge {
        margin-left: auto;
        font-size: .7rem;
        min-width: 20px;
        padding: 2px 6px;
        border-radius: 10px;
    }
    .sm-nav-item i {
        width: 18px;
        text-align: center;
        margin-right: 8px;
        font-size: .9rem;
    }

    .sm-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 8px;
    }
    .sm-dot-draft     { background: #adb5bd; }
    .sm-dot-sent      { background: #0dcaf0; }
    .sm-dot-accepted  { background: #198754; }
    .sm-dot-declined  { background: #dc3545; }
    .sm-dot-pending   { background: #ffc107; }
    .sm-dot-transmitted { background: #0d6efd; }
    .sm-dot-production { background: #fd7e14; }
    .sm-dot-completed { background: #198754; }
    .sm-dot-shipped   { background: #6f42c1; }
    .sm-dot-delivered { background: #20c997; }

    /* ── Center panel ────────────────────────────────────────── */
    .sm-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #f8f9fa;
    }

    /* KPI row */
    .sm-kpi-row {
        display: flex;
        gap: 12px;
        padding: 14px 16px;
        background: #fff;
        border-bottom: 1px solid #e9ecef;
        flex-wrap: wrap;
    }
    .sm-kpi {
        flex: 1;
        min-width: 120px;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 10px 14px;
        text-align: center;
    }
    .sm-kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #222;
        line-height: 1.2;
    }
    .sm-kpi-label {
        font-size: .7rem;
        text-transform: uppercase;
        letter-spacing: .8px;
        color: #999;
        margin-top: 2px;
    }
    .sm-kpi.highlight {
        background: var(--gold-light);
    }
    .sm-kpi.highlight .sm-kpi-value {
        color: var(--gold-dark);
    }

    /* Toolbar */
    .sm-toolbar {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 16px;
        background: #fff;
        border-bottom: 1px solid #e9ecef;
    }

    .sm-tabs {
        display: flex;
        gap: 2px;
    }
    .sm-tab {
        padding: 6px 16px;
        font-size: .82rem;
        font-weight: 500;
        color: #666;
        background: none;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all .12s;
    }
    .sm-tab:hover { background: #f0f0f0; color: #333; }
    .sm-tab.active {
        background: var(--gold);
        color: #fff;
    }

    .sm-search {
        margin-left: auto;
        position: relative;
    }
    .sm-search input {
        font-size: .82rem;
        padding: 5px 12px 5px 30px;
        border: 1px solid #ddd;
        border-radius: 6px;
        width: 200px;
        outline: none;
    }
    .sm-search input:focus { border-color: var(--gold); }
    .sm-search i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #aaa;
        font-size: .8rem;
    }

    /* Table area */
    .sm-table-wrap {
        flex: 1;
        overflow-y: auto;
        padding: 0;
    }

    .sm-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .82rem;
    }
    .sm-table thead th {
        position: sticky;
        top: 0;
        background: #f1f3f5;
        padding: 8px 12px;
        font-weight: 600;
        color: #666;
        text-transform: uppercase;
        font-size: .7rem;
        letter-spacing: .8px;
        border-bottom: 1px solid #dee2e6;
        white-space: nowrap;
        z-index: 2;
    }
    .sm-table tbody tr {
        cursor: pointer;
        border-bottom: 1px solid #f0f0f0;
        transition: background .1s;
    }
    .sm-table tbody tr:hover { background: #fdfbf5; }
    .sm-table tbody tr.selected { background: var(--gold-light); }
    .sm-table td {
        padding: 9px 12px;
        vertical-align: middle;
        white-space: nowrap;
    }

    .sm-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 10px;
        border-radius: 12px;
        font-size: .72rem;
        font-weight: 600;
        text-transform: capitalize;
    }
    .sm-badge-draft     { background: #e9ecef; color: #666; }
    .sm-badge-sent      { background: #cff4fc; color: #055160; }
    .sm-badge-accepted  { background: #d1e7dd; color: #0f5132; }
    .sm-badge-declined  { background: #f8d7da; color: #842029; }
    .sm-badge-pending   { background: #fff3cd; color: #664d03; }
    .sm-badge-transmitted { background: #cfe2ff; color: #084298; }
    .sm-badge-in_production { background: #ffe5d0; color: #984c0c; }
    .sm-badge-completed { background: #d1e7dd; color: #0f5132; }
    .sm-badge-ready     { background: #d1e7dd; color: #0f5132; }
    .sm-badge-shipped   { background: #e2d9f3; color: #432874; }
    .sm-badge-delivered { background: #d2f4ea; color: #0a3622; }
    .sm-badge-installed { background: #d3d3d4; color: #333; }
    .sm-badge-cancelled { background: #f8d7da; color: #842029; }

    /* ── Right detail panel ───────────────────────────────────── */
    .sm-detail {
        width: var(--sm-detail-w);
        min-width: var(--sm-detail-w);
        background: #fff;
        border-left: 1px solid #e9ecef;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
    }

    .sm-detail-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #ccc;
        text-align: center;
        padding: 40px;
    }
    .sm-detail-empty i { font-size: 3rem; margin-bottom: 12px; }
    .sm-detail-empty p { font-size: .85rem; color: #aaa; }

    .sm-detail-header {
        padding: 16px;
        border-bottom: 1px solid #e9ecef;
        background: #fafafa;
    }
    .sm-detail-header h5 {
        font-size: 1rem;
        font-weight: 700;
        margin: 0 0 4px;
    }
    .sm-detail-header .sub {
        font-size: .78rem;
        color: #888;
    }

    .sm-detail-body {
        padding: 16px;
        flex: 1;
    }

    .sm-detail-section {
        margin-bottom: 16px;
    }
    .sm-detail-section-title {
        font-size: .68rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #aaa;
        font-weight: 600;
        margin-bottom: 6px;
        padding-bottom: 4px;
        border-bottom: 1px solid #f0f0f0;
    }

    .sm-detail-row {
        display: flex;
        justify-content: space-between;
        padding: 3px 0;
        font-size: .82rem;
    }
    .sm-detail-row .label { color: #888; }
    .sm-detail-row .value { color: #333; font-weight: 500; text-align: right; }

    .sm-detail-items {
        font-size: .78rem;
    }
    .sm-detail-items table {
        width: 100%;
        border-collapse: collapse;
    }
    .sm-detail-items th {
        font-size: .68rem;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #aaa;
        font-weight: 600;
        padding: 4px 6px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }
    .sm-detail-items td {
        padding: 5px 6px;
        border-bottom: 1px solid #f5f5f5;
        vertical-align: top;
    }

    .sm-detail-actions {
        padding: 12px 16px;
        border-top: 1px solid #e9ecef;
        background: #fafafa;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .sm-detail-actions .btn {
        font-size: .78rem;
        padding: 5px 14px;
    }

    /* Timeline / status log */
    .sm-timeline {
        position: relative;
        padding-left: 20px;
    }
    .sm-timeline::before {
        content: '';
        position: absolute;
        left: 6px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e9ecef;
    }
    .sm-timeline-item {
        position: relative;
        margin-bottom: 12px;
        font-size: .78rem;
    }
    .sm-timeline-item::before {
        content: '';
        position: absolute;
        left: -17px;
        top: 4px;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--gold);
        border: 2px solid #fff;
    }
    .sm-timeline-date {
        font-size: .68rem;
        color: #aaa;
    }

    /* New Quote button */
    .btn-gold {
        background: var(--gold);
        color: #fff;
        border: none;
        font-weight: 600;
    }
    .btn-gold:hover {
        background: var(--gold-dark);
        color: #fff;
    }

    /* Connection indicator */
    .sm-connection {
        padding: 10px 14px;
        border-top: 1px solid #f0f0f0;
        margin-top: auto;
        font-size: .75rem;
    }
    .sm-connection-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 6px;
    }
    .sm-connection-dot.active { background: #198754; }
    .sm-connection-dot.inactive { background: #dc3545; }

    /* Responsive */
    @media (max-width: 1200px) {
        .sm-detail { width: 280px; min-width: 280px; }
    }
    @media (max-width: 991px) {
        .sm-sidebar { display: none; }
        .sm-detail { display: none; }
    }
</style>
@endpush

@section('content')
<div class="sm-wrapper">
    {{-- ── Left sidebar: Pipeline nav ────────────────────────── --}}
    <div class="sm-sidebar">
        <div class="sm-sidebar-header">
            <h6>Sales Pipeline</h6>
        </div>

        <div class="sm-nav-section">
            <div class="sm-nav-section-title">Quotes</div>
            <a class="sm-nav-item {{ !request('status') && request('tab','quotes')=='quotes' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'quotes']) }}">
                <i class="bi bi-calculator"></i> All Quotes
                <span class="badge bg-secondary">{{ $pipeline['all_quotes'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('status')=='draft' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'quotes','status'=>'draft']) }}">
                <span class="sm-dot sm-dot-draft"></span> Draft
                <span class="badge bg-secondary">{{ $pipeline['draft'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('status')=='sent' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'quotes','status'=>'sent']) }}">
                <span class="sm-dot sm-dot-sent"></span> Sent
                <span class="badge bg-info">{{ $pipeline['sent'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('status')=='accepted' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'quotes','status'=>'accepted']) }}">
                <span class="sm-dot sm-dot-accepted"></span> Accepted
                <span class="badge bg-success">{{ $pipeline['accepted'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('status')=='declined' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'quotes','status'=>'declined']) }}">
                <span class="sm-dot sm-dot-declined"></span> Declined
                <span class="badge bg-danger">{{ $pipeline['declined'] }}</span>
            </a>
        </div>

        <div class="sm-nav-section">
            <div class="sm-nav-section-title">Manufacturing</div>
            <a class="sm-nav-item {{ request('tab')=='orders' && !request('order_status') ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders']) }}">
                <i class="bi bi-box-arrow-right"></i> All Orders
                <span class="badge bg-secondary">{{ $pipeline['all_orders'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('order_status')=='pending' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders','order_status'=>'pending']) }}">
                <span class="sm-dot sm-dot-pending"></span> Pending
                <span class="badge bg-warning text-dark">{{ $pipeline['pending'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('order_status')=='transmitted' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders','order_status'=>'transmitted']) }}">
                <span class="sm-dot sm-dot-transmitted"></span> Transmitted
                <span class="badge bg-primary">{{ $pipeline['transmitted'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('order_status')=='in_production' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders','order_status'=>'in_production']) }}">
                <span class="sm-dot sm-dot-production"></span> In Production
                <span class="badge bg-warning text-dark">{{ $pipeline['in_production'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('order_status')=='completed' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders','order_status'=>'completed']) }}">
                <span class="sm-dot sm-dot-completed"></span> Completed
                <span class="badge bg-success">{{ $pipeline['completed'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('order_status')=='shipped' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders','order_status'=>'shipped']) }}">
                <span class="sm-dot sm-dot-shipped"></span> Shipped
                <span class="badge bg-info">{{ $pipeline['shipped'] }}</span>
            </a>
            <a class="sm-nav-item {{ request('order_status')=='delivered' ? 'active' : '' }}"
               href="{{ route('admin.sales.index', ['tab'=>'orders','order_status'=>'delivered']) }}">
                <span class="sm-dot sm-dot-delivered"></span> Delivered
                <span class="badge bg-success">{{ $pipeline['delivered'] }}</span>
            </a>
        </div>

        {{-- Elite connection status --}}
        <div class="sm-connection">
            @if($eliteConnection && $eliteConnection->is_active)
                <span class="sm-connection-dot active"></span>
                <strong>Elite</strong> Connected
            @else
                <span class="sm-connection-dot inactive"></span>
                <strong>Elite</strong> Disconnected
                <a href="{{ route('admin.manufacturers.index') }}" class="d-block mt-1" style="font-size:.72rem;">Configure</a>
            @endif
        </div>
    </div>

    {{-- ── Center panel: data table ──────────────────────────── --}}
    <div class="sm-main">
        {{-- KPI row --}}
        <div class="sm-kpi-row">
            <div class="sm-kpi highlight">
                <div class="sm-kpi-value">{{ $stats['active_quotes'] }}</div>
                <div class="sm-kpi-label">Active Quotes</div>
            </div>
            <div class="sm-kpi">
                <div class="sm-kpi-value">{{ $stats['month_quotes'] }}</div>
                <div class="sm-kpi-label">This Month</div>
            </div>
            <div class="sm-kpi">
                <div class="sm-kpi-value">{{ $stats['in_production'] }}</div>
                <div class="sm-kpi-label">In Production</div>
            </div>
            <div class="sm-kpi">
                <div class="sm-kpi-value">${{ number_format($stats['quote_value'] ?? 0) }}</div>
                <div class="sm-kpi-label">Pipeline Value</div>
            </div>
        </div>

        {{-- Toolbar --}}
        <div class="sm-toolbar">
            <div class="sm-tabs">
                <button class="sm-tab {{ $tab=='quotes' ? 'active' : '' }}" onclick="switchTab('quotes')">
                    <i class="bi bi-calculator me-1"></i>Quotes
                </button>
                <button class="sm-tab {{ $tab=='orders' ? 'active' : '' }}" onclick="switchTab('orders')">
                    <i class="bi bi-box-seam me-1"></i>Orders
                </button>
            </div>

            <a href="{{ route('admin.quotes.create') }}" class="btn btn-sm btn-gold ms-2">
                <i class="bi bi-plus-lg me-1"></i>New Quote
            </a>

            <div class="sm-search">
                <i class="bi bi-search"></i>
                <input type="text" id="smSearchInput" placeholder="Search..."
                       value="{{ request('search') ?? request('order_search') }}"
                       onkeydown="if(event.key==='Enter')doSearch()">
            </div>
        </div>

        {{-- Data table --}}
        <div class="sm-table-wrap">
            {{-- QUOTES TABLE --}}
            <table class="sm-table" id="quotesTable" style="{{ $tab=='orders' ? 'display:none' : '' }}">
                <thead>
                    <tr>
                        <th>Quote #</th>
                        <th>Customer</th>
                        <th>Reference</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>MO</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quotes as $q)
                    <tr data-type="quote" data-id="{{ $q->id }}" onclick="selectRow(this, 'quote', {{ $q->id }})">
                        <td><strong>{{ $q->quote_number }}</strong></td>
                        <td>{{ Str::limit($q->customer_name, 25) }}</td>
                        <td class="text-muted">{{ Str::limit($q->reference, 20) }}</td>
                        <td>{{ $q->items->count() }}</td>
                        <td>${{ number_format($q->grand_total ?? 0, 2) }}</td>
                        <td><span class="sm-status-badge sm-badge-{{ $q->status }}">{{ ucfirst($q->status) }}</span></td>
                        <td class="text-muted">{{ optional($q->entry_date)->format('m/d/y') ?? $q->created_at->format('m/d/y') }}</td>
                        <td>
                            @if($q->manufacturingOrder)
                                <span class="sm-status-badge sm-badge-{{ $q->manufacturingOrder->status }}" style="font-size:.65rem;">
                                    {{ $q->manufacturingOrder->mo_number }}
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No quotes found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- ORDERS TABLE --}}
            <table class="sm-table" id="ordersTable" style="{{ $tab!='orders' ? 'display:none' : '' }}">
                <thead>
                    <tr>
                        <th>MO #</th>
                        <th>Quote</th>
                        <th>Customer</th>
                        <th>Manufacturer</th>
                        <th>Status</th>
                        <th>Elite Status</th>
                        <th>Transmitted</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $o)
                    <tr data-type="order" data-id="{{ $o->id }}" onclick="selectRow(this, 'order', {{ $o->id }})">
                        <td><strong>{{ $o->mo_number }}</strong></td>
                        <td>{{ $o->quote ? $o->quote->quote_number : '-' }}</td>
                        <td>{{ $o->quote ? Str::limit($o->quote->customer_name, 25) : '-' }}</td>
                        <td>{{ $o->manufacturer ? $o->manufacturer->name : '-' }}</td>
                        <td><span class="sm-status-badge sm-badge-{{ $o->status }}">{{ ucfirst(str_replace('_',' ',$o->status)) }}</span></td>
                        <td class="text-muted">{{ $o->elite_status ?? '-' }}</td>
                        <td class="text-muted">{{ optional($o->transmitted_at)->format('m/d/y') ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No manufacturing orders found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination --}}
            <div class="p-3">
                @if($tab == 'quotes')
                    {{ $quotes->appends(request()->query())->links() }}
                @else
                    {{ $orders->appends(request()->query())->links() }}
                @endif
            </div>
        </div>
    </div>

    {{-- ── Right detail panel ────────────────────────────────── --}}
    <div class="sm-detail" id="detailPanel">
        <div class="sm-detail-empty" id="detailEmpty">
            <i class="bi bi-cursor"></i>
            <p>Select a quote or order<br>to view details</p>
        </div>
        <div id="detailContent" style="display:none; height:100%; overflow-y:auto;">
            {{-- Filled by JS --}}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const currentTab = '{{ $tab }}';

    function switchTab(tab) {
        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        // Clear filters when switching
        url.searchParams.delete('status');
        url.searchParams.delete('order_status');
        url.searchParams.delete('search');
        url.searchParams.delete('order_search');
        window.location = url;
    }

    function doSearch() {
        const val = document.getElementById('smSearchInput').value;
        const url = new URL(window.location);
        if (currentTab === 'orders') {
            url.searchParams.set('order_search', val);
            url.searchParams.delete('search');
        } else {
            url.searchParams.set('search', val);
            url.searchParams.delete('order_search');
        }
        window.location = url;
    }

    function selectRow(el, type, id) {
        // Highlight row
        document.querySelectorAll('.sm-table tbody tr').forEach(r => r.classList.remove('selected'));
        el.classList.add('selected');

        // Load detail
        loadDetail(type, id);
    }

    function loadDetail(type, id) {
        const panel = document.getElementById('detailContent');
        const empty = document.getElementById('detailEmpty');

        panel.innerHTML = '<div class="text-center py-5"><div class="spinner-border spinner-border-sm text-warning"></div></div>';
        panel.style.display = 'block';
        empty.style.display = 'none';

        let url = type === 'quote'
            ? '{{ url("admin/sales/quote") }}/' + id + '/detail'
            : '{{ url("admin/sales/order") }}/' + id + '/detail';

        fetch(url)
            .then(r => r.json())
            .then(data => {
                if (type === 'quote') {
                    renderQuoteDetail(data);
                } else {
                    renderOrderDetail(data);
                }
            })
            .catch(err => {
                panel.innerHTML = '<div class="text-center py-5 text-danger"><i class="bi bi-exclamation-circle"></i> Error loading</div>';
            });
    }

    function renderQuoteDetail(d) {
        let itemsHtml = '';
        if (d.items && d.items.length) {
            itemsHtml = `<div class="sm-detail-section">
                <div class="sm-detail-section-title">Line Items (${d.items.length})</div>
                <div class="sm-detail-items">
                    <table>
                        <thead><tr><th>Description</th><th>Size</th><th>Qty</th><th>Total</th></tr></thead>
                        <tbody>`;
            d.items.forEach(item => {
                itemsHtml += `<tr>
                    <td>${item.description || item.series_type || '-'}</td>
                    <td>${item.width || '-'} x ${item.height || '-'}</td>
                    <td>${item.qty}</td>
                    <td>$${item.total}</td>
                </tr>`;
            });
            itemsHtml += '</tbody></table></div></div>';
        }

        let moHtml = '';
        if (d.manufacturing_order) {
            moHtml = `<div class="sm-detail-section">
                <div class="sm-detail-section-title">Manufacturing Order</div>
                <div class="sm-detail-row"><span class="label">MO Number</span><span class="value">${d.manufacturing_order.mo_number}</span></div>
                <div class="sm-detail-row"><span class="label">Status</span><span class="value">${d.manufacturing_order.badge}</span></div>
            </div>`;
        }

        document.getElementById('detailContent').innerHTML = `
            <div class="sm-detail-header">
                <h5>${d.quote_number}</h5>
                <div class="sub">${d.customer_name || 'No customer'}</div>
                <div class="mt-1"><span class="sm-status-badge sm-badge-${d.status}">${d.status.charAt(0).toUpperCase() + d.status.slice(1)}</span></div>
            </div>
            <div class="sm-detail-body">
                <div class="sm-detail-section">
                    <div class="sm-detail-section-title">Details</div>
                    <div class="sm-detail-row"><span class="label">Reference</span><span class="value">${d.reference || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Entry Date</span><span class="value">${d.entry_date || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Valid Until</span><span class="value">${d.valid_until || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Entered By</span><span class="value">${d.entered_by || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Installer</span><span class="value">${d.installer || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Order Type</span><span class="value">${d.order_type || '-'}</span></div>
                </div>
                <div class="sm-detail-section">
                    <div class="sm-detail-section-title">Totals</div>
                    <div class="sm-detail-row"><span class="label">Subtotal</span><span class="value">$${d.subtotal}</span></div>
                    <div class="sm-detail-row"><span class="label">Discount</span><span class="value">-$${d.discount_total}</span></div>
                    <div class="sm-detail-row"><span class="label">Tax</span><span class="value">$${d.tax_total}</span></div>
                    <div class="sm-detail-row" style="font-weight:700;border-top:1px solid #eee;padding-top:6px;">
                        <span class="label">Grand Total</span><span class="value" style="color:var(--gold-dark);">$${d.grand_total}</span>
                    </div>
                </div>
                ${itemsHtml}
                ${moHtml}
                ${d.notes ? `<div class="sm-detail-section"><div class="sm-detail-section-title">Notes</div><p style="font-size:.8rem;color:#666;margin:0;">${d.notes}</p></div>` : ''}
            </div>
            <div class="sm-detail-actions">
                <a href="${d.edit_url}" class="btn btn-sm btn-gold"><i class="bi bi-pencil me-1"></i>Edit</a>
                <a href="${d.show_url}" class="btn btn-sm btn-outline-dark"><i class="bi bi-eye me-1"></i>View</a>
                ${!d.manufacturing_order ? `<a href="${d.transmit_url}" class="btn btn-sm btn-outline-success"><i class="bi bi-send me-1"></i>Transmit</a>` : ''}
            </div>
        `;
    }

    function renderOrderDetail(d) {
        let logsHtml = '';
        if (d.status_logs && d.status_logs.length) {
            logsHtml = '<div class="sm-detail-section"><div class="sm-detail-section-title">Status History</div><div class="sm-timeline">';
            d.status_logs.forEach(log => {
                logsHtml += `<div class="sm-timeline-item">
                    <div><strong>${log.from}</strong> &rarr; <strong>${log.to}</strong></div>
                    <div class="sm-timeline-date">${log.date} - ${log.source}${log.notes ? ' - ' + log.notes : ''}</div>
                </div>`;
            });
            logsHtml += '</div></div>';
        }

        let quoteHtml = '';
        if (d.quote) {
            quoteHtml = `<div class="sm-detail-section">
                <div class="sm-detail-section-title">Source Quote</div>
                <div class="sm-detail-row"><span class="label">Quote</span><span class="value">${d.quote.quote_number}</span></div>
                <div class="sm-detail-row"><span class="label">Customer</span><span class="value">${d.quote.customer_name}</span></div>
                <div class="sm-detail-row"><span class="label">Items</span><span class="value">${d.quote.items_count}</span></div>
                <div class="sm-detail-row"><span class="label">Total</span><span class="value">$${d.quote.grand_total}</span></div>
            </div>`;
        }

        document.getElementById('detailContent').innerHTML = `
            <div class="sm-detail-header">
                <h5>${d.mo_number}</h5>
                <div class="sub">${d.manufacturer}</div>
                <div class="mt-1">${d.badge}</div>
            </div>
            <div class="sm-detail-body">
                <div class="sm-detail-section">
                    <div class="sm-detail-section-title">Order Details</div>
                    <div class="sm-detail-row"><span class="label">Elite Order ID</span><span class="value">${d.elite_order_id || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Elite Status</span><span class="value">${d.elite_status || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Transmitted</span><span class="value">${d.transmitted_at || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Production Started</span><span class="value">${d.production_started_at || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Production Done</span><span class="value">${d.production_completed_at || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Shipped</span><span class="value">${d.shipped_at || '-'}</span></div>
                    <div class="sm-detail-row"><span class="label">Delivered</span><span class="value">${d.delivered_at || '-'}</span></div>
                </div>
                ${quoteHtml}
                ${logsHtml}
            </div>
            <div class="sm-detail-actions">
                <a href="${d.show_url}" class="btn btn-sm btn-outline-dark"><i class="bi bi-eye me-1"></i>Full View</a>
                <form method="POST" action="${d.sync_url}" style="display:inline;">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i>Sync</button>
                </form>
            </div>
        `;
    }
</script>
@endpush
