<?php

namespace App\Jobs;

use App\Models\WhatsAppWebhookEvent;
use App\Services\Recruitment\WhatsAppWebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWhatsAppWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public int $webhookEventId
    ) {}

    public function handle(WhatsAppWebhookService $service): void
    {
        $event = WhatsAppWebhookEvent::query()->find($this->webhookEventId);
        if (!$event || $event->status === 'processed') {
            return;
        }

        try {
            $service->processEvent($event);
        } catch (\Throwable $e) {
            Log::error('ProcessWhatsAppWebhookJob failed', [
                'webhook_event_id' => $this->webhookEventId,
                'error' => $e->getMessage(),
            ]);

            $event->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
