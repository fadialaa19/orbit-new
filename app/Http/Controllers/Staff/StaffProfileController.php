<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffProfileController extends Controller
{
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'custom_status' => 'nullable|string|max:100',
        ]);

        Auth::guard('staff')->user()->update(['custom_status' => $validated['custom_status'] ?? null]);

        return response()->json(['success' => true]);
    }
}
