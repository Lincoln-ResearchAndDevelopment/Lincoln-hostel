@extends('layouts.admin')

@section('page-title', 'Students Without a Room')

@section('content')
<div class="container-fluid">
    @include('admin.rollover._alerts')

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-user-slash me-2"></i>Students Without a Room ({{ $students->total() }})</h5></div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Name, ID, programme, phone" value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="gender" class="form-select">
                        <option value="">All Genders</option>
                        <option value="male" {{ strtolower(request('gender')) === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ strtolower(request('gender')) === 'female' ? 'selected' : '' }}>Female</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th>Student</th>
                            <th>Gender</th>
                            <th>Semester</th>
                            <th>Previous Room</th>
                            <th style="min-width:340px">Assign Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            @php
                                $prev = $previous[$student->id] ?? null;
                                $g = strtolower((string) $student->gender);
                                $options = $rooms->filter(fn ($r) => in_array(strtolower((string) $r->gender_type), [$g, 'mixed', 'any', ''], true));
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $student->full_name }}</div>
                                    <small class="text-muted">{{ $student->admission_number }} • {{ $student->program }}</small>
                                </td>
                                <td>{{ ucfirst($student->gender) }}</td>
                                <td>{{ $student->semester }}</td>
                                <td>{{ $prev ? $prev->hostel_name . ' - ' . $prev->room_label : '-' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('rollover.assign', $student) }}" class="d-flex gap-2">
                                        @csrf
                                        <select name="room_id" class="form-select form-select-sm" required>
                                            <option value="">Select room</option>
                                            @foreach($options as $room)
                                                <option value="{{ $room->id }}">{{ $room->hostel->name }} - Room {{ $room->room_number }} ({{ $freeBeds[$room->id] ?? 0 }} free)</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">Assign</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No students without a room</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end">{{ $students->appends(request()->query())->links() }}</div>
        </div>
    </div>
</div>
@endsection
