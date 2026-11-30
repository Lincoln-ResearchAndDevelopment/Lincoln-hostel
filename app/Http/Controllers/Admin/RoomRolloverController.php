<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\Room;
use App\Models\RoomAssignmentHistory;
use App\Models\Student;
use App\Services\RoomRolloverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RoomRolloverController extends Controller
{
    public function __construct(protected RoomRolloverService $rollover)
    {
    }

    /** Pick rooms to unassign: by hostel, by selection, or all. */
    public function index(Request $request)
    {
        $hostels = Hostel::orderBy('name')->get();
        $hostelId = $request->get('hostel_id');

        $rooms = Room::with('hostel')
            ->where('occupied', '>', 0)
            ->when($hostelId, fn ($q) => $q->where('hostel_id', $hostelId))
            ->orderBy('hostel_id')->orderBy('room_number')
            ->get();

        // Count real residents instead of trusting the stored number.
        $counts = Student::whereIn('room_id', $rooms->pluck('id'))
            ->selectRaw('room_id, count(*) as total')->groupBy('room_id')->pluck('total', 'room_id');

        return view('admin.rollover.index', compact('hostels', 'rooms', 'counts', 'hostelId'));
    }

    /** Step 1 shows the counts, step 2 (confirmed) does the unassigning. */
    public function unassign(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:selected,hostel,all',
            'hostel_id' => 'nullable|integer',
            'room_ids' => 'nullable|array',
            'room_ids.*' => 'integer',
        ]);

        $query = Room::query();
        if ($data['mode'] === 'selected') {
            $ids = $data['room_ids'] ?? [];
            if (!$ids) {
                return back()->with('error', 'Select at least one room.');
            }
            $query->whereIn('id', $ids);
        } elseif ($data['mode'] === 'hostel') {
            if (empty($data['hostel_id'])) {
                return back()->with('error', 'Choose a hostel.');
            }
            $query->where('hostel_id', $data['hostel_id']);
        }

        $roomIds = $query->pluck('id')->all();
        $withStudents = Student::whereIn('room_id', $roomIds)->distinct()->pluck('room_id')->all();
        $studentCount = Student::whereIn('room_id', $roomIds)->count();

        if (!$studentCount) {
            return redirect()->route('rollover.index')->with('error', 'There are no students in those rooms.');
        }

        if (!$request->boolean('confirm')) {
            return view('admin.rollover.confirm', [
                'mode' => $data['mode'],
                'hostelId' => $data['hostel_id'] ?? null,
                'roomIds' => $roomIds,
                'roomCount' => count($withStudents),
                'studentCount' => $studentCount,
                'hostelName' => !empty($data['hostel_id']) ? Hostel::find($data['hostel_id'])?->name : null,
            ]);
        }

        $result = $this->rollover->unassignRooms($roomIds);
        Log::info("Semester rollover: {$result['students']} students unassigned from {$result['rooms']} rooms (batch {$result['batch']}).");

        return redirect()->route('rollover.students')
            ->with('success', "{$result['students']} student(s) unassigned from " . count($withStudents) . ' room(s).');
    }

    /** Students who currently have no room. */
    public function students(Request $request)
    {
        $search = $request->get('search');
        $gender = $request->get('gender');

        $students = Student::whereNull('room_id')
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('full_name', 'like', "%$search%")
                ->orWhere('admission_number', 'like', "%$search%")
                ->orWhere('program', 'like', "%$search%")
                ->orWhere('contact_number', 'like', "%$search%")))
            ->when($gender, fn ($q) => $q->where('gender', $gender))
            ->orderBy('full_name')
            ->paginate(25);

        $previous = RoomAssignmentHistory::where('action', 'unassigned')
            ->whereIn('student_id', $students->pluck('id'))
            ->orderBy('id')->get()->keyBy('student_id'); // last one wins

        $rooms = Room::with('hostel')
            ->where('status', 'available')->whereRaw('occupied < capacity')
            ->orderBy('hostel_id')->orderBy('room_number')->get();

        $freeBeds = \App\Models\Bed::whereIn('room_id', $rooms->pluck('id'))->where('is_occupied', false)
            ->selectRaw('room_id, count(*) as total')->groupBy('room_id')->pluck('total', 'room_id');
        $rooms = $rooms->filter(fn ($r) => ($freeBeds[$r->id] ?? 0) > 0)->values();

        return view('admin.rollover.students', compact('students', 'previous', 'rooms', 'freeBeds'));
    }

    public function assign(Request $request, Student $student)
    {
        $data = $request->validate(['room_id' => 'required|integer']);
        $room = Room::with('hostel')->find($data['room_id']);

        if (!$room) {
            return back()->with('error', 'Room not found.');
        }
        if ($student->room_id) {
            return back()->with('error', "{$student->full_name} already has a room.");
        }

        try {
            $this->rollover->assignToRoom($student, $room);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        try {
            if ($student->email) {
                \Illuminate\Support\Facades\Mail::to($student->email)->send(new \App\Mail\RoomAssignedMail($student, $room));
            }
        } catch (\Throwable $e) {
            Log::error('Rollover room assignment email failed: ' . $e->getMessage());
        }

        return back()->with('success', "{$student->full_name} assigned to {$room->hostel->name} room {$room->room_number}.");
    }

    public function history(Request $request)
    {
        $search = $request->get('search');
        $histories = RoomAssignmentHistory::with('student')
            ->when($search, fn ($q) => $q->whereHas('student', fn ($s) => $s
                ->where('full_name', 'like', "%$search%")->orWhere('admission_number', 'like', "%$search%")))
            ->when($request->get('action'), fn ($q, $a) => $q->where('action', $a))
            ->latest('id')->paginate(30);

        return view('admin.rollover.history', compact('histories'));
    }
}
