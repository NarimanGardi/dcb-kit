<?php

namespace Gardi\DcbKit\Callbacks;

/**
 * The normalized set of carrier-billing notifications. Every carrier sends its
 * own wire codes; an adapter maps them onto these so your app handles one shape.
 */
enum CallbackType: string
{
    case Subscribed = 'subscribed';
    case Renewed = 'renewed';
    case Charged = 'charged';
    case InsufficientBalance = 'insufficient_balance';
    case Unsubscribed = 'unsubscribed';
    case Failed = 'failed';
    case Unknown = 'unknown';
}
