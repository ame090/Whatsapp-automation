<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\MessageSchedule;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $messageScheduleId
    ) {}

    /**
     * Create a new job instance.
     */
    

    /**
     * Execute the job.
     */
    public function handle(WhatsAppService $whatsAppService): void
    {
        $schedule = MessageSchedule::with('customer')->find($this->messageScheduleId);
        if (!$schedule || $schedule->status !== 'pending') {
            return;
        }

        try {
            $customer = $schedule->customer;
            $type = $schedule->type;
            $payload = $schedule->payload ?? [];

            if ($type === 'review_1d') {
                $message = "Hi {$customer->name}, terima kasih kerana datang. Sudi beri review?";
                $whatsAppService->sendText($customer->phone, $message);
            } elseif ($type === 'promo_7d') {
                $message = $payload['message'] ?? 'Promosi istimewa untuk anda!';
                $imageUrl = $payload['image_url'] ?? null;
                if ($imageUrl) {
                    $whatsAppService->sendImage($customer->phone, $imageUrl, $message);
                } else {
                    $whatsAppService->sendText($customer->phone, $message);
                }
            }

            $schedule->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('WhatsApp send failed', [
                'schedule_id' => $this->messageScheduleId,
                'error' => $e->getMessage(),
            ]);
            $schedule?->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
