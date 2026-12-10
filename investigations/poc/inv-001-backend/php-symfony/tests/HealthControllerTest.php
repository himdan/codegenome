<?php

declare(strict_types=1);

namespace App\Tests;

use App\Controller\HealthController;
use PHPUnit\Framework\TestCase;

final class HealthControllerTest extends TestCase
{
    public function testHealth(): void
    {
        $controller = new HealthController();
        $response = $controller->health();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('{"status":"ok"}', $response->getContent());
    }
}
