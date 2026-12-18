<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalBinding;
use RefactorCircus\Guardian\Domains\Approval\Support\CanonicalJson;

// Criterion 6 (D-004): the binding is an HMAC of RFC 8785 canonical JSON.

it('sorts keys by UTF-16 code units, as RFC 8785 section 3.2.3 shows', function (): void {
    $input = json_decode('{"\u20ac":"Euro Sign","\r":"Carriage Return","\ufb33":"Hebrew Letter Dalet With Dagesh","1":"One","\ud83d\ude00":"Emoji: Grinning Face","\u0080":"Control","\u00f6":"Latin Small Letter O With Diaeresis"}', true);

    expect(CanonicalJson::encode($input))->toBe(
        '{"\r":"Carriage Return","1":"One","'."\u{0080}".'":"Control","ö":"Latin Small Letter O With Diaeresis","€":"Euro Sign","😀":"Emoji: Grinning Face","'."\u{FB33}".'":"Hebrew Letter Dalet With Dagesh"}',
    );
});

it('serializes numbers, strings and literals as RFC 8785 section 3.2.2 does', function (): void {
    $encoded = CanonicalJson::encode([
        'numbers' => [333333333.3333333, 1E30, 4.50, 2e-3, 0.000000000000000000000000001, -0.0, 1e21, 1e20, 100, 1e-7],
        'string' => "\u{20ac}\$\u{000F}\n\"\\A'B\"\\\\\"/",
        'literals' => [null, true, false],
    ]);

    expect($encoded)->toBe('{"literals":[null,true,false],"numbers":[333333333.3333333,1e+30,4.5,0.002,1e-27,0,1e+21,100000000000000000000,100,1e-7],"string":"€$\u000f\n\"\\\\A\'B\"\\\\\\\\\"/"}');
});

it('binds the same content the same way whatever order its keys came in', function (): void {
    $one = ApprovalBinding::of('payouts.account.change', 7, 'Change', ['Account' => '••••5555'], ['account' => 'GB33', 'amount' => '250.00']);
    $two = ApprovalBinding::of('payouts.account.change', 7, 'Change', ['Account' => '••••5555'], ['amount' => '250.00', 'account' => 'GB33']);

    expect($one)->toBe($two)->toMatch('/^[0-9a-f]{64}$/')
        ->and(strlen(ApprovalBinding::bytes($one)))->toBe(32);
});

it('binds a different action, holder, text or parameter differently', function (array $change): void {
    $base = ['payouts.account.change', 7, 'Change', ['Account' => '••••5555'], ['account' => 'GB33', 'amount' => '250.00']];
    $changed = array_replace($base, $change);

    expect(ApprovalBinding::of(...$changed))->not->toBe(ApprovalBinding::of(...$base));
})->with([
    'action' => [[0 => 'payouts.account.close']],
    'holder' => [[1 => 8]],
    'title' => [[2 => 'Close']],
    'summary' => [[3 => ['Account' => '••••4444']]],
    'parameters' => [[4 => ['account' => 'GB33', 'amount' => '2500.00']]],
]);
