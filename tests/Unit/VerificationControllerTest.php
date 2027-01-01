<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Auth\VerificationController;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VerificationControllerTest extends TestCase
{
    #[Test]
    public function the_verification_controller_requires_login_signed_link_and_attempt_limit()
    {
        $middleware = collect((new VerificationController)->getMiddleware())
            ->mapWithKeys(fn (array $item) => [$item['middleware'] => $item['options']])
            ->all();

        $this->assertSame([], $middleware['auth']);
        $this->assertSame(['only' => ['verify']], $middleware['signed']);
        $this->assertSame(['only' => ['verify', 'resend']], $middleware['throttle:6,1']);
    }
}
