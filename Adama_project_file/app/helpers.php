<?php
function chip_class($severity) {
    $classes = [
        'critical' => 'chip-critical',
        'high' => 'chip-high',
        'medium' => 'chip-medium',
        'low' => 'chip-low',
        'info' => 'chip-info'
    ];
    return $classes[strtolower($severity)] ?? 'chip-default';
}

function all_timezone_identifiers() {
    return timezone_identifiers_list();
}

function normalize_timezone_identifier($timezone) {
    $timezone = trim((string) $timezone);
    if ($timezone === '') {
        return 'Africa/Lagos';
    }

    return in_array($timezone, all_timezone_identifiers(), true) ? $timezone : 'Africa/Lagos';
}

function parse_meridiem_time($input) {
    $input = trim((string) $input);
    if ($input === '') {
        return null;
    }

    $formats = ['g:i A', 'g:i a', 'h:i A', 'h:i a', 'H:i', 'H:i:s'];
    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $input);
        if ($date instanceof DateTime) {
            return $date->format('H:i:s');
        }
    }

    $timestamp = strtotime($input);
    if ($timestamp === false) {
        return null;
    }

    return date('H:i:s', $timestamp);
}

function format_time_ampm($timeValue) {
    $timeValue = trim((string) $timeValue);
    if ($timeValue === '') {
        return '';
    }

    $normalized = parse_meridiem_time($timeValue);
    if ($normalized === null) {
        return $timeValue;
    }

    $date = DateTime::createFromFormat('H:i:s', $normalized);
    if (!$date instanceof DateTime) {
        return $timeValue;
    }

    return $date->format('g:i A');
}

function format_display_date($dateValue, $format = 'F j, Y') {
    $dateValue = trim((string) $dateValue);
    if ($dateValue === '') {
        return '';
    }

    $timestamp = strtotime($dateValue);
    if ($timestamp === false) {
        return $dateValue;
    }

    return date($format, $timestamp);
}

function resolve_order_collection_date(array $order) {
    $proposed = trim((string) ($order['proposed_pickup_date'] ?? ''));
    if ($proposed !== '') {
        return $proposed;
    }

    return trim((string) ($order['pickup_date'] ?? ''));
}

function resolve_order_collection_time(array $order) {
    $proposed = trim((string) ($order['proposed_pickup_time'] ?? ''));
    if ($proposed !== '') {
        return $proposed;
    }

    return trim((string) ($order['pickup_time'] ?? ''));
}

function build_order_receipt_reference($orderId, $issuedAt = null) {
    $orderId = (int) $orderId;
    $timestamp = $issuedAt ? strtotime((string) $issuedAt) : time();
    if ($timestamp === false) {
        $timestamp = time();
    }

    return 'VIP-' . date('Ymd', $timestamp) . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
}

function build_order_receipt_lines(array $order, $receiptReference) {
    $collectionDate = resolve_order_collection_date($order);
    $collectionTime = resolve_order_collection_time($order);
    $amountPaid = number_format((float) ($order['amount_paid'] ?? 0), 2);
    $quantity = (int) ($order['quantity'] ?? 0);

    return [
        'VIP FARM',
        'Receipt ID: ' . trim((string) $receiptReference),
        'Quantity: ' . $quantity . ' birds',
        'Order Date: ' . format_display_date((string) ($order['created_at'] ?? '')),
        'Collection Date: ' . trim(format_display_date($collectionDate) . ($collectionTime !== '' ? ' at ' . format_time_ampm($collectionTime) : '')),
        'Amount Paid: ' . $amountPaid,
        'Pickup Verification ID: ' . trim((string) $receiptReference),
    ];
}

function build_order_receipt_text(array $order, $receiptReference) {
    $lines = build_order_receipt_lines($order, $receiptReference);
    $lines[] = '';
    $lines[] = 'Please show this receipt ID on pickup day for verification.';
    return implode("\n", $lines);
}

function display_usd_to_xaf_rate() {
    return 568.0;
}

function xaf_to_usd($xafAmount) {
    $rate = display_usd_to_xaf_rate();
    if ($rate <= 0) {
        return 0.0;
    }

    return ((float) $xafAmount) / $rate;
}

function format_xaf($amount) {
    return 'XAF ' . number_format((float) $amount, 0);
}

function format_usd_from_xaf($amount) {
    return '$' . number_format(xaf_to_usd($amount), 2);
}
