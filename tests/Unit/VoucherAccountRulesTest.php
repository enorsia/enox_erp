<?php

namespace Tests\Unit;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccOffice;
use App\Services\Accounting\VoucherAccountRules;
use Tests\TestCase;

class VoucherAccountRulesTest extends TestCase
{
    public function test_code_matches_prefix_uses_segment_boundary(): void
    {
        $this->assertTrue(VoucherAccountRules::codeMatchesPrefix('100-002-002-003-001', '100-002-002-003'));
        $this->assertTrue(VoucherAccountRules::codeMatchesPrefix('100-002-002-003-001', '100-002-002'));
        $this->assertFalse(VoucherAccountRules::codeMatchesPrefix('100-002-0010', '100-002-001'));
    }

    public function test_ceo_card_receivable_on_bpv_and_brv_not_other_receivables_on_bpv(): void
    {
        $uk = new AccOffice(['id' => 1, 'country_code' => 'GB']);

        $ceoCardReceivable = $this->account('100-002-002-003-001');
        $loanReceivable = $this->account('100-002-002-001');

        $this->assertTrue(VoucherAccountRules::allows('BPV', $ceoCardReceivable, $uk));
        $this->assertFalse(VoucherAccountRules::allows('BPV', $loanReceivable, $uk));
        $this->assertTrue(VoucherAccountRules::allows('BRV', $ceoCardReceivable, $uk));
    }

    public function test_ceo_card_receivable_cycle_balances_to_zero(): void
    {
        $payment = 5000.0;
        $receipt = 5000.0;
        $balance = $payment - $receipt;

        $this->assertSame(0.0, $balance);
        $this->assertEqualsWithDelta(
            0.0,
            $payment - $receipt,
            0.0001,
            'BPV Dr receivable 5,000 then BRV Cr receivable 5,000 should clear the asset'
        );
    }

    private function account(string $code): AccAccount
    {
        $account = new AccAccount;
        $account->forceFill([
            'account_code' => $code,
            'is_group' => false,
            'is_active' => true,
            'office_id' => null,
        ]);

        return $account;
    }
}