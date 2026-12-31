<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Auth\VerificationController;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VerificationControllerTest extends TestCase
{
    #[Test]
    public function controller_de_verificacao_exige_login_link_assinado_e_limite_de_tentativas()
    {
        $middleware = collect((new VerificationController)->getMiddleware())
            ->mapWithKeys(fn (array $item) => [$item['middleware'] => $item['options']])
            ->all();

        $this->assertSame([], $middleware['auth']);
        $this->assertSame(['only' => ['verify']], $middleware['signed']);
        $this->assertSame(['only' => ['verify', 'resend']], $middleware['throttle:6,1']);
    }
}
