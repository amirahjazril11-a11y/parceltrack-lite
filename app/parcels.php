<?php
const PARCEL_STATUSES = ['Registered', 'Assigned', 'Out for Delivery', 'Delivered', 'Failed'];


function new_tracking_no(): string
{
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    do {

        $code = 'PT';
        for ($i = 0; $i < 10; $i++) {
            $code .= $alphabet[random_int(0, 31)];
        }

        $st = db()->prepare('SELECT 1 FROM parcels WHERE tracking_no = ?');
        $st->execute([$code]);
    } while ($st->fetchColumn() !== false);

    return $code;
}


function validate_parcel(string $name, string $phone, string $address, string $weightRaw): array
{
    $errors = [];

    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Enter a name of 1 to 120 characters.';
    }

    if (preg_match('/^[0-9+\- ]{9,20}$/', $phone) !== 1) {
        $errors[] = 'Enter a phone number of 9 to 20 digits, spaces, + or -.';
    }

    if (mb_strlen($address) < 5 || mb_strlen($address) > 255) {
        $errors[] = 'Enter an address of 5 to 255 characters.';
    }

    if (!is_numeric($weightRaw)) {
        $errors[] = 'Enter the weight as a number, for example 1.25.';
      } elseif ($weightRaw <= 0 || $weightRaw > 50) {
        $errors[] = 'The weight must be above 0 and at most 50 kg.';
    }

    return $errors;
}