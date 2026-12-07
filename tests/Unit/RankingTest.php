<?php

use App\Services\RankingService;

it('shares a rank between ties and skips the next one (1, 2, 2, 4)', function () {
    $ranks = (new RankingService)->rank([10 => 300.0, 11 => 280.5, 12 => 280.5, 13 => 100.0]);

    expect($ranks)->toBe([10 => 1, 11 => 2, 12 => 2, 13 => 4]);
});

it('ignores students with nothing to rank and treats float noise as a tie', function () {
    $ranks = (new RankingService)->rank([1 => null, 2 => 0.1 + 0.2, 3 => 0.3, 4 => 0.0]);

    expect($ranks)->toBe([1 => null, 2 => 1, 3 => 1, 4 => 3]);
});
