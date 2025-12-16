<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        // Get users with roles mahasiswa or admin
        $users = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['mahasiswa', 'admin']);
        })->with('roles')->get();

        $data = [
            'users' => $users,
            'title' => 'Data User',
            'menu' => 'Master Data',
            'submenu' => 'user',
            'breadcrumbs' => [
                ['url' => route('admin.user.index'), 'title' => 'Data User'],
            ],
        ];

        return view('admin.user.index', $data);
    }

    public function show($id)
    {
        $user = User::with(['biodata', 'roles'])->findOrFail($id);

        $data = [
            'user' => $user,
            'title' => 'Detail User',
            'menu' => 'Master Data',
            'submenu' => 'user',
            'breadcrumbs' => [
                ['url' => route('admin.user.index'), 'title' => 'Data User'],
                ['url' => route('admin.user.show', $id), 'title' => 'Detail User'],
            ],
        ];

        return view('admin.user.detail', $data);
    }

    public function resetPassword(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|min:8|confirmed',
        ]);

        try {
            $user = User::findOrFail($id);
            $user->password = Hash::make($request->password);
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil direset'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal reset password: ' . $e->getMessage()
            ], 500);
        }
    }
}
