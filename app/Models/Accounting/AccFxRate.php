<?php

namespace App\Models\Accounting;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AccFxRate extends Model
{
    protected $table = 'acc_fx_rates';

    protected $fillable = [
        'currency',
        'period_month',
        'units_per_gbp',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'units_per_gbp' => 'decimal:6',
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedCurrencies(): array
    {
        return array_keys(config('accounting.fx_rate_currencies', []));
    }

    public static function periodFromYearMonth(int $year, int $month): Carbon
    {
        return Carbon::createFromDate($year, $month, 1)->startOfDay();
    }

    public function currencyLabel(): string
    {
        $currencies = config('accounting.fx_rate_currencies', []);

        return $currencies[$this->currency] ?? $this->currency;
    }
}