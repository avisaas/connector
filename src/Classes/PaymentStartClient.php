<?php

namespace AviSaaS\Connector\Classes;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class PaymentStartClient
{
    public function __construct(private readonly ?\Closure $post = null) {}

    public function start(string $startUrl, ?string $licenceKey, string $domain, string $secret, string $purchase): PaymentStartResult
    {
        $fields = ($licenceKey === null || $licenceKey === '' ? [] : ['key' => $licenceKey])
            + ['domain' => $domain, 'secret' => $secret, 'purchase' => $purchase];

        try {
            $response = ($this->post ?? $this->httpPost(...))($startUrl, $fields);

            return PaymentStartResult::fromResponse($response->status(), $response->json());
        } catch (\Throwable) {
            return PaymentStartResult::unreachable();
        }
    }

    private function httpPost(string $url, array $fields): Response
    {
        return Http::asForm()->acceptJson()->connectTimeout(5)->timeout(15)->post($url, $fields);
    }
}
