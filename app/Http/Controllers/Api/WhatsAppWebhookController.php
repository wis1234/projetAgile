<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Recruitment\WhatsAppWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController extends Controller
{
    public function __construct(
        protected WhatsAppWebhookService $webhookService
    ) {}

    /**
     * GET /api/whatsapp/webhook
     * Meta WhatsApp Cloud API verification challenge.
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $verifiedChallenge = $this->webhookService->verifyChallenge($mode, $token, $challenge);

        if ($verifiedChallenge === null) {
            return response('Forbidden', 403)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response($verifiedChallenge, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * POST /api/whatsapp/webhook
     * Receives Meta WhatsApp Cloud API events, validates X-Hub-Signature-256,
     * deduplicates, records, dispatches async queue processing, and responds 200 quickly.
     */
    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signatureHeader = $request->header('X-Hub-Signature-256');

        $signatureValid = $this->webhookService->verifySignature($rawBody, $signatureHeader);
        if (!$signatureValid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid webhook signature.',
            ], 403);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        $result = $this->webhookService->recordAndDispatch($payload, $rawBody, $signatureValid);

        return response()->json([
            'status' => $result['status'],
            'event_id' => $result['event']->id,
        ], 200);
    }
}
