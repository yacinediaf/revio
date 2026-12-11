<?php

namespace App\Enums;

use Illuminate\Http\Request;

/**
 * The kind of device a visitor opens the join page on, which decides the wallet they get.
 */
enum JoinDevice: string
{
    case Android = 'android';
    case OtherMobile = 'other_mobile';
    case Desktop = 'desktop';

    /**
     * The device the request comes from, judged by its user agent.
     */
    public static function fromRequest(Request $request): self
    {
        $userAgent = (string) $request->userAgent();

        return match (true) {
            str_contains($userAgent, 'Android') => self::Android,
            (bool) preg_match('/iPhone|iPad|iPod|Mobile|Mobi/i', $userAgent) => self::OtherMobile,
            default => self::Desktop,
        };
    }

    /**
     * The wallet a customer joining from this device is marked for.
     */
    public function wallet(): Wallet
    {
        return $this === self::Android ? Wallet::Google : Wallet::None;
    }
}
