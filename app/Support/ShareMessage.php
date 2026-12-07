<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ShareMessage
{
    public static function replaceCardDetails(string $message, ?string $title, ?string $cardId = null): string
    {
        $firstLinkUrl = null;

        if ($cardId && preg_match('/\{\s*web_url\s*\}/', $message)) {
            $firstLink = DB::table('business_fields')
                ->where('card_id', $cardId)
                ->where('type', 'url')
                ->orderBy('id')
                ->get(['content'])
                ->first(static fn ($field) => trim((string) $field->content) !== '');

            $firstLinkUrl = $firstLink ? trim((string) $firstLink->content) : null;
        }

        return preg_replace_callback(
            '/\{\s*(business_title|web_url)\s*\}/',
            static function (array $matches) use ($title, $firstLinkUrl): string {
                return $matches[1] === 'business_title' ? ($title ?? '') : ($firstLinkUrl ?? '');
            },
            $message
        );
    }

    public static function replaceAccountContactDetails(string $message, string $userId): string
    {
        if (! str_contains($message, '{ business_name }')
            && ! str_contains($message, '{ business_email }')
            && ! str_contains($message, '{ business_phone }')) {
            return $message;
        }

        $account = DB::table('users')
            ->where('user_id', $userId)
            ->first(['name', 'email', 'country_code', 'mobile_number']);

        $message = str_replace('{ business_name }', $account->name ?? '', $message);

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
