<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{
    public function show(Room $room)
    {
        return response()->json($room);
    }

    public function update(Request $request, Room $room)
    {
        $data = $request->only('room_name', 'floor_id', 'file');
        Validator::make($data, [
            'room_name' => 'required|string|max:255',
            'floor_id' => 'required|exists:floors,id',
            'file' => 'nullable|string'
        ])->validate();
        $room->update($data);
        return response()->json($room);
    }

    public function destroy(Room $room)
    {
        $room->delete();
        return response()->json(['message' => 'Room deleted']);
    }
}
