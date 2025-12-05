<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class SMSService
{
    //
    protected $client;
    protected $apiKey;
    protected $apiUrl;

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = "dH_3WhdGQIqZNbK_JfLDfT:APA91bEY7X5YsB0M21w9XiOv-vEtn7r-kbxxkMrKMaoCTcEQS56wpO0M_wN6Y-6-__PObdUyo7gPVo0XLqPll5FHnxohkhIBOjX1UDWqx4r77uhaghH-hWo";
        $this->apiUrl = "https://www.traccar.org/sms/";
    }


    public function sendSMS($phone, $otp, $message)
    {
        $requestBody = [
            'message' => sprintf('%s %d', $message, $otp),
            'to' => $phone,
        ];

        try {
            $response = $this->client->post($this->apiUrl, [
                'headers' => [
                    'Authorization' => $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $requestBody,
            ]);

            return $response->getBody()->getContents();
        } catch (RequestException $e) {
            throw new Exception('Failed to send SMS: ' . $e->getMessage());
        }
    }
}
