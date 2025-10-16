<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function sendText(string $toPhone, string $message): void
    {
        $provider = config('services.whatsapp.provider', 'meta');
        if ($provider === 'meta') {
            $this->sendMetaText($toPhone, $message);
        } else {
            $this->sendTwilioText($toPhone, $message);
        }
    }

    public function sendImage(string $toPhone, string $imageUrl, string $caption = ''): void
    {
        $provider = config('services.whatsapp.provider', 'meta');
        if ($provider === 'meta') {
            $this->sendMetaImage($toPhone, $imageUrl, $caption);
        } else {
            $this->sendTwilioImage($toPhone, $imageUrl, $caption);
        }
    }

    private function normalizeTo(string $phone): string
    {
        // Expect E.164
        return $phone;
    }

    private function sendMetaText(string $to, string $message): void
    {
        $to = $this->normalizeTo($to);
        $phoneNumberId = config('services.whatsapp.meta.phone_number_id');
        $token = config('services.whatsapp.meta.access_token');
        $graphVersion = config('services.whatsapp.meta.graph_version', 'v20.0');

        Http::withToken($token)
            ->post("https://graph.facebook.com/{$graphVersion}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [ 'preview_url' => false, 'body' => $message ],
            ])
            ->throw();
    }

    private function sendMetaImage(string $to, string $imageUrl, string $caption): void
    {
        $to = $this->normalizeTo($to);
        $phoneNumberId = config('services.whatsapp.meta.phone_number_id');
        $token = config('services.whatsapp.meta.access_token');
        $graphVersion = config('services.whatsapp.meta.graph_version', 'v20.0');

        Http::withToken($token)
            ->post("https://graph.facebook.com/{$graphVersion}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'image',
                'image' => [ 'link' => $imageUrl, 'caption' => $caption ],
            ])
            ->throw();
    }

    private function sendTwilioText(string $to, string $message): void
    {
        $sid = config('services.whatsapp.twilio.sid');
        $token = config('services.whatsapp.twilio.token');
        $from = config('services.whatsapp.twilio.from');

        Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => 'whatsapp:' . $to,
                'From' => $from,
                'Body' => $message,
            ])
            ->throw();
    }

    private function sendTwilioImage(string $to, string $imageUrl, string $caption): void
    {
        $sid = config('services.whatsapp.twilio.sid');
        $token = config('services.whatsapp.twilio.token');
        $from = config('services.whatsapp.twilio.from');

        Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => 'whatsapp:' . $to,
                'From' => $from,
                'Body' => $caption,
                'MediaUrl' => $imageUrl,
            ])
            ->throw();
    }
}

 