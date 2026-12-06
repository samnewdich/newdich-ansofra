<?php
namespace NewdichMail;
use NewdichSchema\Settings;

class Resend
{
    private string $apiKey = Settings::RESEND_API_KEY;
    private string $endpoint = Settings::RESEND_MAILING_ENDPOINT;
    private string $resendmail = Settings::RESEND_CUSTOMIZED_DOMAIN_EMAIL;
    private string $appname = Settings::APP_NAME;

    public function send($recipient, $recipientName, $subject, $content)
    {
        $payload = [
            "from" => "{$this->appname} <{$this->resendmail}>",

            "to" => [
                "{$recipientName} <{$recipient}>"
            ],

            "subject" => $subject,
            "html" => $content
        ];

        $ch = curl_init($this->endpoint);

        curl_setopt_array($ch, [
            \CURLOPT_POST           => true,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$this->apiKey}",
                "Content-Type: application/json"
            ],
            \CURLOPT_POSTFIELDS     => json_encode($payload),
            \CURLOPT_TIMEOUT        => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, \CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);

            return json_encode([
                "status" => "error",
                "response" => $error
            ], JSON_PRETTY_PRINT);
        }

        curl_close($ch);

        return json_encode([
            "status" => $httpCode >= 200 && $httpCode < 300 ? "success" : "failed",
            "http_code" => $httpCode,
            "response" => json_decode($response, true)
        ], JSON_PRETTY_PRINT);
    }
}

?>
