@extends('layouts.admin')

@section('page-title', 'Confirm Unassign')

@section('content')
<div class="container-fluid">
    <div class="card border-danger">
        <div class="card-body">
            <h5 class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Confirm unassign</h5>
            <p class="fs-5 mb-1"><strong>{{ $studentCount }}</strong> student(s) in <strong>{{ $roomCount }}</strong> room(s) will lose their room{{ $hostelName ? ' in ' . $hostelName : '' }}.</p>
            <form method="POST" action="{{ route('rollover.unassign') }}" class="mt-4 d-flex gap-2">
                @csrf
                <input type="hidden" name="confirm" value="1">
                <input type="hidden" name="mode" value="selected">
                @foreach($roomIds as $id)
                    <input type="hidden" name="room_ids[]" value="{{ $id }}">
                @endforeach
                <button type="submit" class="btn btn-danger">Unassign {{ $studentCount }} Student(s)</button>
                <a href="{{ route('rollover.index', array_filter(['hostel_id' => $hostelId])) }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
