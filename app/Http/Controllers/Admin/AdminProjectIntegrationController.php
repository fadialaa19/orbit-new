<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectIntegration;
use App\Services\ProjectConfigurationAudit;
use App\Services\ProjectWebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminProjectIntegrationController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'url' => 'required|url:https|max:2000', 'password' => 'required|current_password', 'sharing_confirmed' => 'accepted']);
        ProjectWebhookEndpoint::resolve($data['url']);
        $secret = Str::random(64);
        DB::transaction(function () use ($request, $data, $secret) {
            $integration = ProjectIntegration::create(['name' => $data['name'], 'url' => $data['url'], 'secret' => $secret, 'is_active' => $request->boolean('is_active'), 'created_by' => $request->user()->id]);
            ProjectConfigurationAudit::record('integration_created', 'integration', $integration->id, null, $integration->toArray());
        });

        return back()->with('success', __('Project integration saved'))->with('webhook_secret', $secret);
    }

    public function toggle(Request $request, ProjectIntegration $integration)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $request->validate(['password' => 'required|current_password']);
        DB::transaction(function () use ($request, $integration) {
            $before = $integration->toArray();
            $integration->update(['is_active' => $request->boolean('is_active')]);
            ProjectConfigurationAudit::record('integration_toggled', 'integration', $integration->id, $before, $integration->toArray());
        });

        return back()->with('success', __('Project integration saved'));
    }
}
