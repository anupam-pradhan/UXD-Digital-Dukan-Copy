<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;


class AdminManagementController extends Controller
{
    //

    public function AllAdmins(Request $request)
    {
        $currentUser = auth('admin')->user();
        $admins = User::role('Super Admin')->get();
        $admins = $admins->map(function ($admin) use ($currentUser) {
            $admin->delete = $admin->id !== $currentUser->id;
            return $admin;
        });

        return response()->json(['admins' => $admins,'message' => 'Admin management functionality not implemented yet.']);
    }
}
