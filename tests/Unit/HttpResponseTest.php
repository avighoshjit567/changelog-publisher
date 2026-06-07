<?php

declare(strict_types=1);

namespace XCloud\ChangelogPublisher\Tests\Unit;

use PHPUnit\Framework\TestCase;
use XCloud\ChangelogPublisher\Http\HttpResponse;

final class HttpResponseTest extends TestCase
{
    public function test_2xx_is_ok(): void
    {
        $this->assertTrue((new HttpResponse(200, '{}'))->isOk());
        $this->assertTrue((new HttpResponse(299, '{}'))->isOk());
    }

    public function test_non_2xx_is_not_ok(): void
    {
        $this->assertFalse((new HttpResponse(404, ''))->isOk());
        $this->assertFalse((new HttpResponse(500, ''))->isOk());
    }

    public function test_json_decodes_body_to_array(): void
    {
        $response = new HttpResponse(200, '{"tag_name":"v1.0.0"}');

        $this->assertSame(['tag_name' => 'v1.0.0'], $response->json());
    }

    public function test_json_returns_empty_array_for_invalid_json(): void
    {
        $this->assertSame([], (new HttpResponse(200, 'not json'))->json());
    }
}
