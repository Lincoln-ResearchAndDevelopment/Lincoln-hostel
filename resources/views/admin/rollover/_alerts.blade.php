@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
<div class="mb-3">
    <a href="{{ route('rollover.index') }}" class="btn btn-sm {{ request()->routeIs('rollover.index') ? 'btn-primary' : 'btn-outline-primary' }}">Unassign Rooms</a>
    <a href="{{ route('rollover.students') }}" class="btn btn-sm {{ request()->routeIs('rollover.students') ? 'btn-primary' : 'btn-outline-primary' }}">Students Without a Room</a>
    <a href="{{ route('rollover.history') }}" class="btn btn-sm {{ request()->routeIs('rollover.history') ? 'btn-primary' : 'btn-outline-primary' }}">History</a>
</div>
