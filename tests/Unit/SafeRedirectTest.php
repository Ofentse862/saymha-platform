<?php

namespace Tests\Unit;

use App\Support\SafeRedirect;
use PHPUnit\Framework\TestCase;

class SafeRedirectTest extends TestCase
{
    public function test_allows_relative_paths(): void
    {
        $this->assertSame('/courses/course-2/enrol', SafeRedirect::path('/courses/course-2/enrol'));
        $this->assertSame('/membership/apply?step=2', SafeRedirect::path('/membership/apply?step=2'));
    }

    public function test_rejects_external_and_tricky_targets(): void
    {
        foreach (['https://evil.test', '//evil.test', '/\\evil.test', 'javascript:alert(1)', '/javascript:x', "/ok\r\nSet-Cookie:a=b", 'evil.test', '', null, '/logout', '/pay/1', '/webhooks/paystack', '/unknown-area/x'] as $bad) {
            $this->assertSame('/my-saymha', SafeRedirect::path($bad), var_export($bad, true));
        }
    }
}
