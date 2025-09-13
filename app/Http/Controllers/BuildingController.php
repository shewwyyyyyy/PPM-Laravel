<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Floor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BuildingController extends Controller
{
    public function index(Request $request)
    {
        $search = strtolower($request->query('search', ''));
        $query = Building::with(['floors.rooms'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhereHas('floors', function ($f) use ($search) {
                      $f->where('floor_name', 'like', "%$search%");
                  })
                  ->orWhereHas('floors.rooms', function ($r) use ($search) {
                      $r->where('room_name', 'like', "%$search%");
                  });
            })
            ->orderByDesc('created_at');

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->only('name');
        Validator::make($data, [ 'name' => 'required|string|max:255' ])->validate();
        $building = Building::create($data);
        return response()->json($building, 201);
    }

    public function show(Building $building)
    {
        $building->load('floors.rooms');
        return response()->json($building);
    }

    public function update(Request $request, Building $building)
    {
        $data = $request->only('name');
        Validator::make($data, [ 'name' => 'required|string|max:255' ])->validate();
        $building->update($data);
        return response()->json($building);
    }

    public function destroy(Building $building)
    {
        DB::transaction(function () use ($building) {
            $building->floors()->with('rooms')->get()->each(function ($floor) {
                $floor->rooms->each(function ($room) { $room->delete(); });
                $floor->delete();
            });
            $building->delete();
        });
        return response()->json(['message' => 'Building deleted']);
    }

    public function addFloor(Request $request, Building $building)
    {
        $data = $request->only('floor_name');
        Validator::make($data, [ 'floor_name' => 'required|string|max:255' ])->validate();
        $floor = $building->floors()->create($data);
        return response()->json($floor, 201);
    }

    public function addRoom(Request $request, Floor $floor)
    {
        $data = $request->only('room_name', 'file');
        Validator::make($data, [ 'room_name' => 'required|string|max:255', 'file' => 'nullable|string' ])->validate();
        $room = $floor->rooms()->create($data);
        return response()->json($room, 201);
    }
}
