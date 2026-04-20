<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::when($request->search, fn($q) => $q
            ->where('name', 'like', "%{$request->search}%")
            ->orWhere('email', 'like', "%{$request->search}%")
            ->orWhere('phone', 'like', "%{$request->search}%"))
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        return response()->json($query->latest()->paginate(10));
    }

    public function show(User $user)
    {
        return response()->json($user->load(['shipments', 'invoices']));
    }

    public function update(Request $request, User $user)
    {
        $user->update($request->only(['name', 'phone', 'company_name', 'role', 'status']));
        return response()->json($user);
    }

    public function destroy(User $user)
    {
        $user->update(['status' => 'inactive']);
        return response()->json(['message' => 'تم تعطيل المستخدم']);
    }
}
