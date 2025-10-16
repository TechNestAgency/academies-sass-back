<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    protected $whatsappService;

    public function __construct(WhatsAppService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Handle WhatsApp webhook verification
     */
    public function verify(Request $request): string
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $verifyToken = config('services.whatsapp.verify_token');

        if ($mode === 'subscribe' && $token === $verifyToken) {
            Log::info('WhatsApp webhook verified successfully');
            return $challenge;
        }

        Log::warning('WhatsApp webhook verification failed', [
            'mode' => $mode,
            'token' => $token,
            'expected_token' => $verifyToken
        ]);

        abort(403, 'Forbidden');
    }

    /**
     * Handle incoming WhatsApp messages
     */
    public function webhook(Request $request): JsonResponse
    {
        try {
            $signature = $request->header('X-Hub-Signature-256');
            $payload = $request->getContent();

            // Verify webhook signature
            if (!$this->whatsappService->verifyWebhook($signature, $payload)) {
                Log::warning('WhatsApp webhook signature verification failed');
                return response()->json(['error' => 'Invalid signature'], 403);
            }

            $data = json_decode($payload, true);
            
            if (!$data) {
                Log::warning('Invalid JSON payload in WhatsApp webhook');
                return response()->json(['error' => 'Invalid JSON'], 400);
            }

            // Process the webhook
            $result = $this->whatsappService->processWebhook($data);

            if ($result['success']) {
                Log::info('WhatsApp webhook processed successfully', [
                    'results_count' => count($result['results'] ?? [])
                ]);
                return response()->json(['status' => 'success']);
            } else {
                Log::error('WhatsApp webhook processing failed', [
                    'error' => $result['error']
                ]);
                return response()->json(['error' => $result['error']], 500);
            }

        } catch (\Exception $e) {
            Log::error('WhatsApp webhook error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

}