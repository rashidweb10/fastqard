<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ShareMessage
{
    public static function replaceCardDetails(string $message, ?string $title, ?string $webUrl): string
    {
        return str_replace(
            ['{ business_title }', '{ web_url }'],
            [$title ?? '', $webUrl ?? ''],
            $message
        );
    }

    public static function replaceAccountContactDetails(string $message, string $userId): string
    {
        if (! str_contains($message, '{ business_email }') && ! str_contains($message, '{ business_phone }')) {
            return $message;
        }

        $account = DB::table('users')
            ->where('user_id', $userId)
            ->first(['email', 'country_code', 'mobile_number']);

        return self::replaceContactDetails(
            $message,
            $account->email ?? null,
            $account->country_code ?? null,
            $account->mobile_number ?? null
        );
    }

    public static function replaceContactDetails(
        string $message,
        ?string $email,
        ?string $countryCode,
        ?string $mobileNumber
    ): string {
        $phone = implode(' ', array_filter([
            trim($countryCode ?? ''),
            trim($mobileNumber ?? ''),
        ], static fn ($value) => $value !== ''));

        return str_replace(
            ['{ business_email }', '{ business_phone }'],
            [$email ?? '', $phone],
            $message
        );
    }
}
