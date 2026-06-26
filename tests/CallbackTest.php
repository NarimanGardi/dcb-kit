<?php

use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\Tests\FakeCarrier;

it('normalizes carrier statuses to a common type', function (string $status, CallbackType $expected) {
    $event = (new FakeCarrier)->parseCallback(['status' => $status, 'msisdn' => '964750000001', 'sub_id' => 's1']);

    expect($event->type)->toBe($expected)
        ->and($event->msisdn)->toBe('964750000001')
        ->and($event->subscriptionId)->toBe('s1');
})->with([
    ['ACTIVATION', CallbackType::Subscribed],
    ['RENEWAL', CallbackType::Renewed],
    ['CHARGE_OK', CallbackType::Charged],
    ['NO_FUNDS', CallbackType::InsufficientBalance],
    ['CANCEL', CallbackType::Unsubscribed],
    ['something-new', CallbackType::Unknown],
]);

it('flags successful events', function () {
    expect((new FakeCarrier)->parseCallback(['status' => 'CHARGE_OK', 'msisdn' => 'x'])->isSuccessful())->toBeTrue()
        ->and((new FakeCarrier)->parseCallback(['status' => 'NO_FUNDS', 'msisdn' => 'x'])->isSuccessful())->toBeFalse();
});
