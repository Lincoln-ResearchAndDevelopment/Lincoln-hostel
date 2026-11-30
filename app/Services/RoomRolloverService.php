<?php

namespace App\Services;

use App\Models\Bed;
use App\Models\Room;
use App\Models\RoomAssignmentHistory;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Semester rollover: take students out of rooms in bulk, and put them back in one by one.
 * Students, accounts and payment records are never touched.
 */
class RoomRolloverService
{
    public function __construct(protected BedAssignmentService $beds)
    {
    }

    public static function actorName(): ?string
    {
        foreach (['web', 'superadmin'] as $guard) {
            if ($user = Auth::guard($guard)->user()) {
                return $user->name ?? $user->email ?? null;
            }
        }
        return null;
    }

    /** Students currently living in the given rooms (campus scope applies automatically). */
    public function residents(array $roomIds)
    {
        return Student::whereIn('room_id', $roomIds)->get();
    }

    /**
     * Unassign every student in the given rooms.
     *
     * @return array{students:int, rooms:int, batch:string}
     */
    public function unassignRooms(array $roomIds, ?string $actor = null): array
    {
        $batch = (string) Str::uuid();
        $actor = $actor ?? self::actorName();

        return DB::transaction(function () use ($roomIds, $actor, $batch) {
            $rooms = Room::with('hostel')->whereIn('id', $roomIds)->get()->keyBy('id');
            $students = Student::whereIn('room_id', $rooms->keys())->get();
            $beds = Bed::whereIn('room_id', $rooms->keys())->get()->keyBy('id');

            foreach ($students as $student) {
                $room = $rooms[$student->room_id];
                $bed = $student->bed_id ? ($beds[$student->bed_id] ?? null) : null;

                RoomAssignmentHistory::create([
                    'campus_id' => $student->campus_id,
                    'student_id' => $student->id,
                    'room_id' => $room->id,
                    'bed_id' => $bed?->id,
                    'hostel_id' => $room->hostel_id,
                    'room_label' => $room->room_number,
                    'hostel_name' => $room->hostel?->name,
                    'bed_label' => $bed?->bed_number,
                    'semester' => $student->semester,
                    'action' => 'unassigned',
                    'performed_by' => $actor,
                    'batch' => $batch,
                ]);

                $student->update(['room_id' => null, 'bed_id' => null]);
            }

            // Free every bed in these rooms, then recount the rooms from the real data.
            Bed::whereIn('room_id', $rooms->keys())->update(['is_occupied' => false, 'student_id' => null]);

            foreach ($rooms as $room) {
                $occupied = Student::where('room_id', $room->id)->count();
                $update = ['occupied' => $occupied];
                if ($room->status === 'full' && $occupied < $room->capacity) {
                    $update['status'] = 'available';
                }
                $room->update($update);
            }

            return ['students' => $students->count(), 'rooms' => $rooms->count(), 'batch' => $batch];
        });
    }

    /**
     * Put one student into the first free bed of a room.
     *
     * @throws \Exception when the room has no free bed
     */
    public function assignToRoom(Student $student, Room $room, ?string $actor = null): Bed
    {
        $actor = $actor ?? self::actorName();

        return DB::transaction(function () use ($student, $room, $actor) {
            $bed = Bed::where('room_id', $room->id)->where('is_occupied', false)->orderBy('id')->lockForUpdate()->first();
            if (!$bed) {
                throw new \Exception("Room {$room->room_number} has no free bed.");
            }

            $result = $this->beds->assignBed($student, $bed->id);
            if (!$result['success']) {
                throw new \Exception($result['message']);
            }

            $room->loadMissing('hostel');
            RoomAssignmentHistory::create([
                'campus_id' => $student->campus_id,
                'student_id' => $student->id,
                'room_id' => $room->id,
                'bed_id' => $bed->id,
                'hostel_id' => $room->hostel_id,
                'room_label' => $room->room_number,
                'hostel_name' => $room->hostel?->name,
                'bed_label' => $bed->bed_number,
                'semester' => $student->semester,
                'action' => 'assigned',
                'performed_by' => $actor,
            ]);

            return $bed;
        });
    }
}
