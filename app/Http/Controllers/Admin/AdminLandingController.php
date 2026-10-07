<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminLandingController extends Controller
{
    public function __invoke(Request $request)
    {
        $routes = ['dashboard' => 'admin.dashboard', 'scholarships' => 'admin.scholarships.index', 'scholarships-view' => 'admin.scholarships.index', 'students' => 'admin.students.index', 'support' => 'admin.tickets.index', 'project-support' => 'admin.projects.index', 'project-review' => 'admin.projects.index', 'financial-support' => 'admin.funds.index', 'ai-manage' => 'admin.ai.index', 'xp' => 'admin.xp.index'];
        foreach ($routes as $permission => $route) {
            if ($request->user()->isSuperAdmin() || in_array($permission, $request->user()->permissions ?? [], true)) {
                return redirect()->route($route);
            }
        }

        return redirect()->route('admin.profile.edit');
    }
}
