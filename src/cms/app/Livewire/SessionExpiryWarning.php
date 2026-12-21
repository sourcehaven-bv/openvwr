<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Config\Config;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Livewire\Component;

use function min;
use function url;
use function view;

class SessionExpiryWarning extends Component
{
    public const string EXPIRED_QUERY_PARAMETER = 'expired';
    private const int WARN_MINUTES_BEFORE_EXPIRY = 2;

    public function render(): View
    {
        return view('livewire.session-expiry-warning', [
            'lifetimeInSeconds' => Config::integer('session.lifetime') * 60,
            'warnSecondsBeforeExpiry' => min(self::WARN_MINUTES_BEFORE_EXPIRY * 60, Config::integer('session.lifetime') * 30),
            'expiredLoginUrl' => Filament::getLoginUrl([self::EXPIRED_QUERY_PARAMETER => 1]) ?? url('/'),
        ]);
    }
}
