<?php

namespace AviSaaS\Connector\Classes;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class PaymentCollectClient
{
    public function __construct(private readonly ?\Closure $post = null) {}

    public function collect(string $collectUrl, string $sessionId, string $secret, string $domain): PaymentCollectResult
    {
        $fields = ['payment' => $sessionId, 'secret' => $secret, 'domain' => $domain];

        try {
            $response = ($this->post ?? $this->httpPost(...))($collectUrl, $fields);

            return PaymentCollectResult::fromResponse($response->status(), $response->json());
        } catch (\Throwable) {
            return PaymentCollectResult::unreachable();
        }
    }

    private function httpPost(string $url, array $fields): Response
    {
        return Http::asForm()->acceptJson()->connectTimeout(5)->timeout(15)->post($url, $fields);
    }
}
