<?php

namespace App\Support;

/**
 * The box a student ticks before paying: access starts straight away and
 * the 14-day right to cancel ends once it does (UK Consumer Contracts
 * Regulations, digital content). Checked on every purchase route; the time
 * is saved on the subscription as immediate_access_accepted_at.
 */
class ImmediateAccessConsent
{
    public const FIELD = 'immediate_access';

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [self::FIELD => ['accepted']];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [self::FIELD.'.accepted' => 'Please confirm that access starts straight away and that you then lose the 14-day right to cancel.'];
    }
}
