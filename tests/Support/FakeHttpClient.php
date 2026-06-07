<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Support;

use XCloud\ChangelogPublisher\Http\HttpClient;
use XCloud\ChangelogPublisher\Http\HttpResponse;

final class FakeHttpClient implements HttpClient
{
    public ?string $lastUrl = null;

    /** @var array<string, string> */
    public array $lastHeaders = [];

    public ?string $lastBody = null;

    public function __construct(private HttpResponse $response)
    {
    }

    public function get(string $url, array $headers = []): HttpResponse
    {
        $this->lastUrl = $url;
        $this->lastHeaders = $headers;

        return $this->response;
    }

    public function post(string $url, array $headers, string $body): HttpResponse
    {
        $this->lastUrl = $url;
        $this->lastHeaders = $headers;
        $this->lastBody = $body;

        return $this->response;
    }
}
