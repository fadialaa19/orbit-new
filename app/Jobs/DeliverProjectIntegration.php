<?php

namespace App\Jobs;

use App\Models\ProjectApplication;
use App\Models\ProjectApplicationEvent;
use App\Models\ProjectIntegration;
use App\Services\ProjectWebhookEndpoint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class DeliverProjectIntegration implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public function __construct(public int $eventId, public int $integrationId)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        $integration = ProjectIntegration::find($this->integrationId);
        $event = ProjectApplicationEvent::find($this->eventId);
        $application = $event ? ProjectApplication::find($event->application_id) : null;
        if (! $integration?->is_active || ! $application || ! in_array($event->event, ['submitted', 'workflow_updated', 'review_completed'], true) || in_array($application->status, ['draft', 'merged'], true)) {
            return;
        }
        $lock = Cache::lock('project-integration:'.$integration->id.':'.$event->id, 30);
        if (! $lock->get()) {
            $this->release(5);

            return;
        }
        try {
            DB::table('project_integration_deliveries')->insertOrIgnore(['integration_id' => $integration->id, 'event_id' => $event->id, 'status' => 'pending', 'attempts' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $delivery = DB::table('project_integration_deliveries')->where('integration_id', $integration->id)->where('event_id', $event->id)->firstOrFail();
            if ($delivery->delivered_at) {
                return;
            }
            DB::table('project_integration_deliveries')->where('id', $delivery->id)->increment('attempts');
            try {
                [$host, $address] = ProjectWebhookEndpoint::resolve($integration->url);
                $payload = json_encode(['schema_version' => 1, 'event_id' => $event->id, 'event' => $event->event, 'occurred_at' => $event->created_at->toIso8601String(), 'application' => $application->only(['reference', 'project_name', 'sector', 'stage', 'status', 'requested_support'])], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $response = Http::connectTimeout(5)->timeout(10)->withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => [$host.':443:'.$address]]])->withHeaders(['X-Orbit-Signature' => 'sha256='.hash_hmac('sha256', $payload, $integration->secret), 'Idempotency-Key' => 'orbit-project-'.$integration->id.'-'.$event->id])->withBody($payload, 'application/json')->post($integration->url);
                if (! $response->successful()) {
                    throw new \RuntimeException('HTTP '.$response->status());
                }
                DB::table('project_integration_deliveries')->where('id', $delivery->id)->update(['status' => 'delivered', 'delivered_at' => now(), 'last_error' => null, 'updated_at' => now()]);
            } catch (\Throwable $exception) {
                DB::table('project_integration_deliveries')->where('id', $delivery->id)->update(['status' => 'failed', 'last_error' => $exception instanceof ValidationException ? 'Endpoint rejected' : ($exception instanceof ConnectionException ? 'Connection failed' : 'Delivery failed'), 'updated_at' => now()]);
                throw $exception;
            }
        } finally {
            $lock->release();
        }
    }
}
