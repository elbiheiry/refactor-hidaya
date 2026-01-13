<?php

namespace App\Lib;

use Illuminate\Support\Facades\Http;

class Infobip
{
    protected string $baseUrl = "https://k3xxre.api.infobip.com";

    public function whatsappOtp(string $otp, string $number): void
    {
        Http::withHeaders([
            'Authorization' => "App 19a3c735868dc2a4cba6d1ab3b005113-c3bc5e61-340c-4606-ac81-f67a889df44d",
        ])->post("{$this->baseUrl}/whatsapp/1/message/template", [
            "messages" => [
                [
                    "from" => "201127341472",
                    "to" => str_replace('+', '', $number),
                    "content" => [
                        "templateName" => "hidaya",
                        "templateData" => [
                            "body" => ["placeholders" => [$otp]],
                            "buttons" => [
                                [
                                    "type" => "URL",
                                    "parameter" => $otp,
                                ],
                            ],
                        ],
                        "language" => "en_US",
                    ]
                ],
            ],
        ]);
    }
}
