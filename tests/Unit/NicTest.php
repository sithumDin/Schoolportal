<?php

use App\Support\Nic;

it('accepts old and new NIC formats and normalises them', function () {
    expect(Nic::normalise(' 851234567 v '))->toBe('851234567V')
        ->and(Nic::isValid('851234567x'))->toBeTrue()
        ->and(Nic::isValid('1985 1234 5678'))->toBeTrue()
        ->and(Nic::isValid('85123456V'))->toBeFalse()
        ->and(Nic::isValid('1985123456789'))->toBeFalse()
        ->and(Nic::isValid('851234567A'))->toBeFalse();
});
