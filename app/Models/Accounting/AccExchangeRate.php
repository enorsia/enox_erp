<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class AccExchangeRate extends BaseModel
{
    public const CURRENCY_BDT = 'BDT';

    protected $table = 'acc_exchange_rates';

    protected $fillable = [
        'currency_code',
        'fiscal_period_id',
        'rate_to_gbp',
        'note',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'fiscal_period_id' => 'integer',
            'rate_to_gbp' => 'string',
            'created_by' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function fiscalPeriod()
    {
        return $this->belongsTo(AccFiscalPeriod::class, 'fiscal_period_id');
    }

    public function isApproved(): bool
    {
        return $this->approved_by !== null && $this->approved_at !== null;
    }

    /** Approved BDT rate for a period (voucher prefill). */
    public static function approvedBdtForPeriod(int $fiscalPeriodId): ?self
    {
        return self::query()
            ->where('currency_code', self::CURRENCY_BDT)
            ->where('fiscal_period_id', $fiscalPeriodId)
            ->whereNotNull('approved_by')
            ->whereNotNull('approved_at')
            ->first();
    }

    public static function rateToGbpFromBdtPerGbp(float $bdtPerGbp): string
    {
        if ($bdtPerGbp <= 0) {
            throw new InvalidArgumentException('BDT per £1 must be greater than zero.');
        }

        return number_format(1 / $bdtPerGbp, 10, '.', '');
    }

    public function bdtPerGbpDisplay(): string
    {
        $rate = (float) $this->rate_to_gbp;
        if ($rate <= 0) {
            return '0';
        }

        return rtrim(rtrim(number_format(1 / $rate, 4, '.', ''), '0'), '.');
    }

    public static function createBdtRate(
        int $fiscalPeriodId,
        float $bdtPerGbp,
        ?string $note,
        int $userId,
        bool $approveNow
    ): self {
        $row = self::query()->create([
            'currency_code' => self::CURRENCY_BDT,
            'fiscal_period_id' => $fiscalPeriodId,
            'rate_to_gbp' => self::rateToGbpFromBdtPerGbp($bdtPerGbp),
            'note' => $note,
            'created_by' => $userId,
        ]);

        if ($approveNow) {
            $row->approve($userId);
        }

        return $row->fresh(['fiscalPeriod.financialYear']);
    }

    public function updateBdtRate(float $bdtPerGbp, ?string $note, int $userId, bool $approveNow): void
    {
        if ($this->currency_code !== self::CURRENCY_BDT) {
            throw new InvalidArgumentException('Only BDT rates can be edited here.');
        }

        $this->rate_to_gbp = self::rateToGbpFromBdtPerGbp($bdtPerGbp);
        $this->note = $note;

        if ($approveNow) {
            $this->approve($userId);
        } else {
            $this->approved_by = null;
            $this->approved_at = null;
        }

        $this->save();
    }

    public function approve(int $userId): void
    {
        $this->update([
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);
    }

    public function hasVoucherUsage(): bool
    {
        if (! Schema::hasTable('acc_vouchers')) {
            return false;
        }

        return DB::table('acc_vouchers')
            ->where('fiscal_period_id', $this->fiscal_period_id)
            ->where('currency_code', self::CURRENCY_BDT)
            ->exists();
    }
}