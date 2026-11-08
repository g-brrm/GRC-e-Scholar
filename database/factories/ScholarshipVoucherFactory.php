<?php

namespace Database\Factories;

use App\Models\RenewalRequest;
use App\Models\ScholarshipVoucher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipVoucher>
 */
class ScholarshipVoucherFactory extends Factory
{
    protected $model = ScholarshipVoucher::class;

    public function definition(): array
    {
        $code = 'GRC-'.strtoupper($this->faker->unique()->bothify('####-????-####'));

        return [
            'renewal_request_id' => RenewalRequest::query()->value('id'),
            'code_hash' => hash('sha256', $code),
            'code_ciphertext' => $code,
            'status' => 'issued',
            'issued_at' => now(),
            'expires_at' => null,
            'redeemed_at' => null,
            'redeemed_by' => null,
            'void_reason' => null,
        ];
    }
}
