<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccOffice extends BaseModel
{
    protected $table = 'acc_offices';

    protected $fillable = [
        'code',
        'name',
        'country_code',
        'default_currency_code',
        'address',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'code' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function getActiveOffices()
    {
        return self::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get(['id', 'code', 'name','country_code']);
    }

    public static function nextCode(): int
    {
        $max = static::query()->max('code');

        return $max ? (int) $max + 1 : 10001;
    }

    public function vouchers()
    {
        return $this->hasMany(AccVoucher::class, 'office_id');
    }

    public function voucherSequences()
    {
        return $this->hasMany(AccVoucherSequence::class, 'office_id');
    }

    public function journals()
    {
        return $this->hasMany(AccJournal::class, 'office_id');
    }

    public function hasTransactions(): bool
    {
        if (! Schema::hasTable('acc_vouchers')) {
            return false;
        }

        return DB::table('acc_vouchers')->where('office_id', $this->id)->exists();
    }
}
