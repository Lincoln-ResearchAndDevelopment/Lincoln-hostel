@extends('layouts.admin')

@section('page-title', 'Semester Rollover')

@section('content')
<div class="container-fluid">
    @include('admin.rollover._alerts')

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-sync-alt me-2"></i>Unassign Rooms</h5></div>
        <div class="card-body">
            <form method="GET" action="{{ route('rollover.index') }}" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="hostel_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Hostels</option>
                        @foreach($hostels as $hostel)
                            <option value="{{ $hostel->id }}" {{ (string) $hostelId === (string) $hostel->id ? 'selected' : '' }}>{{ $hostel->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <form method="POST" action="{{ route('rollover.unassign') }}" id="unassignForm">
                @csrf
                <input type="hidden" name="hostel_id" value="{{ $hostelId }}">
                <div class="mb-3 d-flex flex-wrap gap-2">
                    <button type="submit" name="mode" value="selected" class="btn btn-warning">Unassign Selected Rooms</button>
                    @if($hostelId)
                        <button type="submit" name="mode" value="hostel" class="btn btn-danger">Unassign Whole Hostel</button>
                    @endif
                    <button type="submit" name="mode" value="all" class="btn btn-outline-danger" onclick="this.form.querySelector('[name=hostel_id]').value=''">Unassign All Rooms</button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th style="width:40px"><input type="checkbox" id="checkAll"></th>
                                <th>Hostel</th>
                                <th>Room</th>
                                <th>Students</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rooms as $room)
                                <tr>
                                    <td><input type="checkbox" name="room_ids[]" value="{{ $room->id }}" class="room-check"></td>
                                    <td>{{ $room->hostel->name ?? '-' }}</td>
                                    <td>Room {{ $room->room_number }}</td>
                                    <td>{{ $counts[$room->id] ?? 0 }}/{{ $room->capacity }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No occupied rooms</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('checkAll')?.addEventListener('change', function () {
    document.querySelectorAll('.room-check').forEach(function (c) { c.checked = this.checked; }, this);
});
</script>
@endsection
