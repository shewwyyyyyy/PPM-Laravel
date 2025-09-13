<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Users extends Controller
{
    public function index(Request $request)
    {
        $page = max(1, (int)$request->query('page', 1));
        $perPage = (int)$request->query('per_page', 10);

        $query = User::query()->orderByDesc('created_at');

        if ($search = $request->query('search')) {
            $query->where(function($q) use ($search) {
                $q->where('first_name','like',"%$search%")
                  ->orWhere('last_name','like',"%$search%")
                  ->orWhere('email','like',"%$search%")
                  ->orWhere('student_id','like',"%$search%")
                  ->orWhere('phone','like',"%$search%");
            });
        }

        $total = $query->count();
        $users = $query->skip(($page-1)*$perPage)->take($perPage)->get();

        return response()->json([
            'records' => $users,
            'pagination' => [
                'total_records' => $total,
                'total_pages' => (int)ceil($total / $perPage),
                'current_page' => $page,
                'per_page' => $perPage,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => ['required', Rule::in(['faculty','staff','student','user','admin'])],
            'status' => ['nullable', Rule::in(['active','inactive'])],
            'phone' => 'nullable|string|max:30',
            'student_id' => 'nullable|string|max:100',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
        ]);

        $data['password'] = Hash::make('sdca2025');
        $data['must_change_password'] = true;
        $user = User::create($data);
        $this->recordAudit('create', $request->user()->email ?? 'system', $request->user()->role ?? null, $user->email, 'User created');
        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'email' => ['sometimes','email', Rule::unique('users','email')->ignore($user->id)],
            'role' => ['sometimes', Rule::in(['faculty','staff','student','user','admin'])],
            'status' => ['sometimes', Rule::in(['active','inactive'])],
            'phone' => 'sometimes|nullable|string|max:30',
            'student_id' => 'sometimes|nullable|string|max:100',
            'tags' => 'sometimes|array',
            'tags.*' => 'string',
            'must_change_password' => 'sometimes|boolean',
        ]);

        $user->fill($data)->save();
        $this->recordAudit('update', $request->user()->email ?? 'system', $request->user()->role ?? null, $user->email, 'User updated');
        return response()->json($user);
    }

    public function destroy(Request $request, User $user)
    {
        $email = $user->email;
        $user->delete();
        $this->recordAudit('delete', $request->user()->email ?? 'system', $request->user()->role ?? null, $email, 'User deleted');
        return response()->json(['status' => 'deleted']);
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        $users = User::whereIn('id', $ids)->get();
        foreach ($users as $u) {
            $this->recordAudit('delete', $request->user()->email ?? 'system', $request->user()->role ?? null, $u->email, 'User deleted via bulk');
        }
        User::whereIn('id', $ids)->delete();
        return response()->json(['status' => 'deleted', 'count' => count($ids)]);
    }

    public function stats()
    {
        $total = User::count();
        $byRole = [
            'faculty' => User::where('role','faculty')->count(),
            'staff' => User::where('role','staff')->count(),
            'student' => User::where('role','student')->count(),
        ];
        $active = User::where('status','active')->count();
        return response()->json([
            'total' => $total,
            'byRole' => $byRole,
            'byStatus' => [
                'active' => $active,
                'inactive' => $total - $active,
            ]
        ]);
    }

    public function auditIndex(Request $request)
    {
        $page = max(1, (int)$request->query('page', 1));
        $perPage = (int)$request->query('per_page', 10);
        $query = AuditTrail::query()->orderByDesc('created_at');
        if ($account = $request->query('account')) {
            $query->where('account_updated', $account);
        }
        $total = $query->count();
        $entries = $query->skip(($page-1)*$perPage)->take($perPage)->get();
        return response()->json([
            'records' => $entries,
            'pagination' => [
                'total_records' => $total,
                'total_pages' => (int)ceil($total / $perPage),
                'current_page' => $page,
                'per_page' => $perPage,
            ]
        ]);
    }

    public function loginByIdentifier(Request $request)
    {
        // Primary path: email + password authentication
        if ($request->filled('email') && $request->filled('password')) {
            $email = trim($request->input('email'));
            $password = (string)$request->input('password');

            $user = User::where('email', $email)->first();
            if (!$user) {
                return response()->json(['status' => 'error', 'message' => 'Invalid credentials'], 401);
            }
            if ($user->status !== 'active') {
                return response()->json(['status' => 'error', 'message' => 'Your account is inactive. Please contact support.'], 403);
            }
            if (!Hash::check($password, $user->password)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid credentials'], 401);
            }
            if ($user->require_otp) {
                return response()->json(['status' => 'otp_required', 'id' => $user->id]);
            }
            if ($user->must_change_password) {
                return response()->json(['status' => 'must_change_password', 'data' => $user]);
            }
            return response()->json(['status' => 'success', 'data' => $user]);
        }

        // Fallback path: legacy identifier (numeric user id or rescuer_id)
        $id = $request->input('id');
        if (!$id) {
            return response()->json(['status' => 'error', 'message' => 'Email/password or ID required'], 422);
        }
        $user = User::where('id', $id)->orWhere('rescuer_id', $id)->first();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'User not found'], 404);
        }
        if ($user->status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Your account is inactive. Please contact support.'], 403);
        }
        if ($user->require_otp) {
            return response()->json(['status' => 'otp_required', 'id' => $id]);
        }
        if ($user->must_change_password) {
            return response()->json(['status' => 'must_change_password', 'data' => $user]);
        }
        return response()->json(['status' => 'success', 'data' => $user]);
    }

    public function updateProfilePicture(Request $request, User $user)
    {
        $request->validate([
            'picture' => 'required|image|max:2048'
        ]);
        $path = $request->file('picture')->store('profile_pictures','public');
        if ($user->profile_picture) {
            Storage::disk('public')->delete($user->profile_picture);
        }
        $user->profile_picture = $path;
        $user->save();
        $this->recordAudit('update', $request->user()->email ?? 'system', $request->user()->role ?? null, $user->email, 'Profile picture updated');
        return response()->json(['profile_picture' => $path]);
    }

    public function removeProfilePicture(Request $request, User $user)
    {
        if ($user->profile_picture) {
            Storage::disk('public')->delete($user->profile_picture);
            $user->profile_picture = null;
            $user->save();
            $this->recordAudit('update', $request->user()->email ?? 'system', $request->user()->role ?? null, $user->email, 'Profile picture removed');
        }
        return response()->json(['profile_picture' => null]);
    }

    private function recordAudit(string $action, string $initiator, ?string $initiatorRole, string $accountUpdated, string $details = ''): void
    {
        AuditTrail::create([
            'action' => $action,
            'initiator' => $initiator,
            'initiator_role' => $initiatorRole,
            'account_updated' => $accountUpdated,
            'details' => $details,
        ]);
    }
}
