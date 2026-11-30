@extends('layouts.admin')

@section('page-title', 'Room History')

@section('content')
<div class="container-fluid">
    @include('admin.rollover._alerts')

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-history me-2"></i>Room History</h5></div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Student name or ID" value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="action" class="form-select">
                        <option value="">All</option>
                        <option value="assigned" {{ request('action') === 'assigned' ? 'selected' : '' }}>Assigned</option>
                        <option value="unassigned" {{ request('action') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="bg-light">
                        <tr><th>Date</th><th>Student</th><th>Action</th><th>Hostel</th><th>Room</th><th>Bed</th><th>Semester</th><th>By</th></tr>
                    </thead>
                    <tbody>
                        @forelse($histories as $h)
                            <tr>
                                <td>{{ $h->created_at->format('d M Y H:i') }}</td>
                                <td>{{ $h->student->full_name ?? '-' }}<div class="small text-muted">{{ $h->student->admission_number ?? '' }}</div></td>
                                <td><span class="badge {{ $h->action === 'assigned' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($h->action) }}</span></td>
                                <td>{{ $h->hostel_name }}</td>
                                <td>{{ $h->room_label }}</td>
                                <td>{{ $h->bed_label }}</td>
                                <td>{{ $h->semester }}</td>
                                <td>{{ $h->performed_by }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No history yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end">{{ $histories->appends(request()->query())->links() }}</div>
        </div>
    </div>
</div>
@endsection
