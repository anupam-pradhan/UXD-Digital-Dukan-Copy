<?php

namespace App\Http\Controllers\Web\Admin\Management;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ManagementController extends Controller
{
    //

    public function fetchAdmins(Request $request)
    {
        // $currentUser = auth('admin')->user();
        $query = User::role(['Super Admin', 'Support'])->select('id', 'username', 'email');
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
            });
        }
        $admins = $query->with('roles')->paginate(1)
                    ->withQueryString();
        // $admins = $admins->map(function ($admin) use ($currentUser) {
        //     $admin->delete = $admin->id !== $currentUser->id;
        //     return $admin;
        // });

        return view('admin.management.admins', [
            'admins' => $admins,
            'pageTitle' => 'Admin Management',
        ]);

    }
}
