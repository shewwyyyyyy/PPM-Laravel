<?php

namespace App\Http\Controllers;

use App\Models\RescueRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RescueRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = RescueRequest::query()->with(['building', 'floor', 'room', 'requester', 'rescuer'])->orderByDesc('created_at');
        if ($status) {
            $query->where('status', $status);
        }
        return response()->json($query->get());
    }

    public function show(RescueRequest $rescueRequest)
    {
        $rescueRequest->load(['building','floor','room','requester','rescuer']);
        return response()->json($rescueRequest);
    }

    public function store(Request $request)
    {
        $data = $request->only([
            'assigned_rescuer','user_id','status','building_id','floor_id','room_id','description','mobility_status','injuries','urgency_level','additional_info','firstName','lastName'
        ]);

        Validator::make($data, [
            'user_id' => 'required|exists:users,id',
            'assigned_rescuer' => 'nullable|exists:users,id',
            'status' => 'nullable|string|in:pending,assigned,completed',
            'building_id' => 'nullable|exists:buildings,id',
            'floor_id' => 'nullable|exists:floors,id',
            'room_id' => 'nullable|exists:rooms,id'
        ])->validate();

        $rescue_code = $this->generateUniqueRescueCode();
        $data['rescue_code'] = $rescue_code;
        $data['status'] = $data['status'] ?? 'pending';

        $req = RescueRequest::create($data);
        return response()->json($req, 201);
    }

    public function showByCode(string $code)
    {
        $req = RescueRequest::where('rescue_code', $code)->with(['building','floor','room','requester','rescuer'])->first();
        if (!$req) {
            return response()->json(['message' => 'Not found'], 404);
        }
        return response()->json($req);
    }

    public function updateStatus(Request $request, string $code)
    {
        $data = $request->only('status','assigned_rescuer');
        Validator::make($data, [
            'status' => 'required|string|in:pending,assigned,completed',
            'assigned_rescuer' => 'nullable|exists:users,id'
        ])->validate();

        $req = RescueRequest::where('rescue_code', $code)->first();
        if (!$req) {
            return response()->json(['message' => 'Not found'], 404);
        }
        if ($data['status'] === 'assigned' && isset($data['assigned_rescuer'])) {
            $req->assigned_rescuer = $data['assigned_rescuer'];
        }
        $req->status = $data['status'];
        $req->save();
        return response()->json($req);
    }

    public function rescuerFeed(int $rescuerId)
    {
        $all = RescueRequest::orderByDesc('created_at')->get();
        $filtered = $all->filter(function ($req) use ($rescuerId) {
            return $req->status !== 'assigned' || $req->assigned_rescuer == $rescuerId || $req->assigned_rescuer === null;
        })->values();

        $counts = [
            'total' => $filtered->count(),
            'pending' => $filtered->where('status','pending')->count(),
            'inProgress' => $filtered->where('status','assigned')->count(),
            'completed' => $filtered->where('status','completed')->count()
        ];

        return response()->json([
            'data' => $filtered,
            'counts' => $counts
        ]);
    }

    public function markSafe(RescueRequest $rescueRequest)
    {
        if ($rescueRequest->status !== 'completed') {
            $rescueRequest->status = 'completed';
            $rescueRequest->additional_info = trim(($rescueRequest->additional_info ? $rescueRequest->additional_info.' | ' : '').'User marked themselves as safe');
            $rescueRequest->save();
        }
        return response()->json($rescueRequest);
    }

    public function userHistory(int $user)
    {
        $completed = RescueRequest::where('user_id', $user)
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->with(['building','floor','room','rescuer'])
            ->get();

        return response()->json($completed);
    }

    private function generateUniqueRescueCode(): string
    {
        do {
            $code = (string) random_int(100000, 999999);
        } while (RescueRequest::where('rescue_code', $code)->exists());
        return $code;
    }
}
