<?php

namespace Tests\Unit;

use App\Services\Accounting\VoucherAccountRules;
use PHPUnit\Framework\TestCase;

class VoucherAccountRulesTest extends TestCase
{
    public function test_code_matches_prefix_uses_segment_boundary(): void
    {
        $this->assertTrue(VoucherAccountRules::codeMatchesPrefix('100-002-001-002', '100-002-001'));
        $this->assertFalse(VoucherAccountRules::codeMatchesPrefix('100-002-0010', '100-002-001'));
    }
}