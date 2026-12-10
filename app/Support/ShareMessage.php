<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ShareMessage
{
    public static function replaceCardDetails(string $message, ?string $title, ?string $cardId = null): string
    {
        $values = [
            'business_title' => $title ?? '',
            'web_url' => '',
            'business_email' => '',
            'business_phone' => '',
        ];

        if ($cardId && preg_match('/\{\s*business_title\s*\}/', $message)) {
            $values['business_title'] = DB::table('business_cards')
                ->where('card_id', $cardId)
                ->value('company_name') ?? '';
        }

        $fieldTypes = [];
        foreach ([
            'web_url' => 'url',
            'business_email' => 'email',
            'business_phone' => 'tel',
        ] as $token => $type) {
            if (preg_match('/\{\s*' . preg_quote($token, '/') . '\s*\}/', $message)) {
                $fieldTypes[$type] = $token;
            }
        }

        if ($cardId && $fieldTypes) {
            $fields = DB::table('business_fields')
                ->where('card_id', $cardId)
                ->whereIn('type', array_keys($fieldTypes))
                ->orderBy('id')
                ->get(['type', 'content']);

            foreach ($fields as $field) {
                $token = $fieldTypes[$field->type] ?? null;
                $content = trim((string) $field->content);

                if ($token && $content !== '' && $values[$token] === '') {
                    $values[$token] = $content;
                }
            }
        }

        return preg_replace_callback(
            '/\{\s*(business_title|web_url|business_email|business_phone)\s*\}/',
            static function (array $matches) use ($values): string {
                return $values[$matches[1]];
            },
            $message
        );
    }

    public static function replaceAccountContactDetails(string $message, string $userId): string
    {
        if (! preg_match('/\{\s*business_name\s*\}/', $message)) {
            return $message;
        }

        $account = DB::table('users')
            ->where('user_id', $userId)
            ->first(['name']);

        return preg_replace('/\{\s*business_name\s*\}/', $account->name ?? '', $message);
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
