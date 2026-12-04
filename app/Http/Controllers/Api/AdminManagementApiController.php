<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Inquiry;
use App\Services\HostingerMailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminManagementApiController extends Controller
{
    // --- MANAJEMEN PENGGUNA ---
    public function users(Request $request)
    {
        if ($request->user()->role !== 'superadmin') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Superadmin.'], 403);
        }

        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->get(['id', 'name', 'email', 'role', 'phone', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => $users,
            'counts' => [
                'total' => User::count(),
                'superadmin' => User::where('role', 'superadmin')->count(),
                'keuangan' => User::where('role', 'keuangan')->count(),
                'supir' => User::where('role', 'supir')->count(),
            ],
        ]);
    }

    public function storeUser(Request $request)
    {
        if ($request->user()->role !== 'superadmin') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Superadmin.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:superadmin,keuangan,supir',
            'phone' => 'nullable|string|max:30',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => "Pengguna {$user->name} ({$user->role}) berhasil ditambahkan.",
            'data' => $user->only(['id', 'name', 'email', 'role', 'phone', 'created_at']),
        ], 201);
    }

    public function updateUser(Request $request, $id)
    {
        if ($request->user()->role !== 'superadmin') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Superadmin.'], 403);
        }

        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:superadmin,keuangan,supir',
            'phone' => 'nullable|string|max:30',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Data pengguna {$user->name} berhasil diperbarui.",
            'data' => $user->only(['id', 'name', 'email', 'role', 'phone', 'created_at']),
        ]);
    }

    public function deleteUser(Request $request, $id)
    {
        if ($request->user()->role !== 'superadmin') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Superadmin.'], 403);
        }

        $user = User::findOrFail($id);

        if ($user->id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri yang sedang aktif.'], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pengguna berhasil dihapus.',
        ]);
    }

    // --- EMAIL MASUK (HOSTINGER WEBMAIL + WEBSITE INQUIRIES) ---
    public function inbox(Request $request, HostingerMailService $mailService)
    {
        if (!in_array($request->user()->role, ['superadmin', 'keuangan'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $search = $request->get('search');
        $page = (int) $request->get('page', 1);

        $hostingerAvailable = $mailService->isAvailable();
        $hostingerMessages = [];
        $hostingerUnread = 0;

        if ($hostingerAvailable) {
            $hostingerUnread = $mailService->getUnreadCount();
            $inboxResult = $mailService->getInboxMessages($page, 20, $search);
            $hostingerMessages = $inboxResult->items();
        }

        $inquiriesQuery = Inquiry::query();
        if ($search) {
            $inquiriesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }
        $inquiries = $inquiriesQuery->latest()->take(25)->get();
        $inquiriesUnread = Inquiry::where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'hostinger' => [
                'available' => $hostingerAvailable,
                'unread_count' => $hostingerUnread,
                'messages' => $hostingerMessages,
            ],
            'inquiries' => [
                'unread_count' => $inquiriesUnread,
                'items' => $inquiries,
            ],
        ]);
    }

    public function showHostingerEmail(Request $request, $msgno, HostingerMailService $mailService)
    {
        if (!in_array($request->user()->role, ['superadmin', 'keuangan'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $email = $mailService->getMessageDetail((int) $msgno);
        if (!$email) {
            return response()->json(['success' => false, 'message' => 'Email tidak ditemukan atau koneksi IMAP berakhir.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $email,
        ]);
    }

    public function showInquiry(Request $request, $id)
    {
        if (!in_array($request->user()->role, ['superadmin', 'keuangan'])) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $inquiry = Inquiry::findOrFail($id);
        if (!$inquiry->is_read) {
            $inquiry->update(['is_read' => true]);
        }

        return response()->json([
            'success' => true,
            'data' => $inquiry,
        ]);
    }
}
