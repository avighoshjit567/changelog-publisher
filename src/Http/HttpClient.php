<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Http;

interface HttpClient
{
    /**
     * @param array<string, string> $headers
     */
    public function get(string $url, array $headers = []): HttpResponse;

    /**
     * @param array<string, string> $headers
     */
    public function post(string $url, array $headers, string $body): HttpResponse;
}
