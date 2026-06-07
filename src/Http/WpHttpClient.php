<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Http;

final class WpHttpClient implements HttpClient
{
    public function get(string $url, array $headers = []): HttpResponse
    {
        return $this->toResponse(
            wp_remote_get($url, ['headers' => $headers, 'timeout' => 30])
        );
    }

    public function post(string $url, array $headers, string $body): HttpResponse
    {
        return $this->toResponse(
            wp_remote_post($url, ['headers' => $headers, 'body' => $body, 'timeout' => 60])
        );
    }

    /**
     * @param array<mixed>|\WP_Error $result
     */
    private function toResponse($result): HttpResponse
    {
        if (is_wp_error($result)) {
            return new HttpResponse(0, (string) $result->get_error_message());
        }

        return new HttpResponse(
            (int) wp_remote_retrieve_response_code($result),
            (string) wp_remote_retrieve_body($result),
        );
    }
}
