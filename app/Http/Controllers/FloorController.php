<?php

namespace App\Http\Controllers;

use App\Models\Floor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FloorController extends Controller
{
    public function show(Floor $floor)
    {
        $floor->load('rooms');
        return response()->json($floor);
    }

    public function update(Request $request, Floor $floor)
    {
        $data = $request->only('floor_name', 'building_id');
        Validator::make($data, [
            'floor_name' => 'required|string|max:255',
            'building_id' => 'required|exists:buildings,id'
        ])->validate();
        $floor->update($data);
        return response()->json($floor);
    }

    public function destroy(Floor $floor)
    {
        $floor->rooms()->each(function ($room) { $room->delete(); });
        $floor->delete();
        return response()->json(['message' => 'Floor deleted']);
    }
}
