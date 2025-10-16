<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected $apiUrl;
    protected $apiToken;
    protected $phoneNumberId;

    public function __construct()
    {
        $this->apiUrl = config('services.whatsapp.api_url', 'https://graph.facebook.com/v18.0');
        $this->apiToken = config('services.whatsapp.access_token');
        $this->phoneNumberId = config('services.whatsapp.phone_number_id');
    }

    /**
     * Send WhatsApp message
     */
    public function sendMessage(string $to, string $message): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
            ])->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $this->formatPhoneNumber($to),
                'type' => 'text',
                'text' => [
                    'body' => $message
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('WhatsApp message sent successfully', [
                    'to' => $to,
                    'message_id' => $data['messages'][0]['id'] ?? null
                ]);

                return [
                    'success' => true,
                    'message_id' => $data['messages'][0]['id'] ?? null,
                    'data' => $data
                ];
            } else {
                Log::error('WhatsApp API error', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return [
                    'success' => false,
                    'error' => $response->body(),
                    'status' => $response->status()
                ];
            }

        } catch (\Exception $e) {
            Log::error('WhatsApp service error', [
                'error' => $e->getMessage(),
                'to' => $to
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }


    /**
     * Send template message (for structured messages)
     */
    public function sendTemplateMessage(string $to, string $templateName, array $parameters = []): array
    {
        try {
            $templateData = [
                'messaging_product' => 'whatsapp',
                'to' => $this->formatPhoneNumber($to),
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => [
                        'code' => 'en_US'
                    ]
                ]
            ];

            if (!empty($parameters)) {
                $templateData['template']['components'] = [
                    [
                        'type' => 'body',
                        'parameters' => array_map(function ($param) {
                            return ['type' => 'text', 'text' => $param];
                        }, $parameters)
                    ]
                ];
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
            ])->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", $templateData);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'message_id' => $data['messages'][0]['id'] ?? null,
                    'data' => $data
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $response->body(),
                    'status' => $response->status()
                ];
            }

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send media message (for sending PDF invoices)
     */
    public function sendMediaMessage(string $to, string $mediaUrl, string $mediaType = 'document'): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
            ])->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $this->formatPhoneNumber($to),
                'type' => $mediaType,
                $mediaType => [
                    'link' => $mediaUrl
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'message_id' => $data['messages'][0]['id'] ?? null,
                    'data' => $data
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $response->body(),
                    'status' => $response->status()
                ];
            }

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }


    /**
     * Format phone number for WhatsApp API
     */
    private function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove all non-numeric characters
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Add country code if not present (assuming US +1 if no country code)
        if (strlen($phoneNumber) === 10) {
            $phoneNumber = '1' . $phoneNumber;
        }
        
        return $phoneNumber;
    }

    /**
     * Verify webhook signature (for incoming messages)
     */
    public function verifyWebhook(string $signature, string $payload): bool
    {
        $expectedSignature = hash_hmac('sha256', $payload, config('services.whatsapp.webhook_secret', ''));
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process incoming webhook
     */
    public function processWebhook(array $data): array
    {
        try {
            $entry = $data['entry'][0] ?? null;
            if (!$entry) {
                return ['success' => false, 'error' => 'Invalid webhook data'];
            }

            $changes = $entry['changes'][0] ?? null;
            if (!$changes || $changes['field'] !== 'messages') {
                return ['success' => false, 'error' => 'Not a messages webhook'];
            }

            $value = $changes['value'] ?? [];
            $messages = $value['messages'] ?? [];

            $results = [];
            foreach ($messages as $message) {
                $results[] = $this->processIncomingMessage($message);
            }

            return ['success' => true, 'results' => $results];

        } catch (\Exception $e) {
            Log::error('WhatsApp webhook processing error', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Process individual incoming message
     */
    private function processIncomingMessage(array $message): array
    {
        $from = $message['from'] ?? null;
        $text = $message['text']['body'] ?? null;
        $messageId = $message['id'] ?? null;

        // Here you can implement logic to handle incoming messages
        // For example, payment confirmations, status updates, etc.

        return [
            'from' => $from,
            'message_id' => $messageId,
            'text' => $text,
            'processed' => true
        ];
    }
}
