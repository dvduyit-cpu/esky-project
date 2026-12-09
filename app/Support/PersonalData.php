<?php

namespace App\Support;

class PersonalData
{
    public const FIELDS = [
        'users' => ['name', 'email'],
        'registrations' => ['name', 'phone', 'email', 'message', 'note'],
        'exam_applications' => ['code', 'name', 'phone', 'email', 'birth_date', 'birth_place', 'identity', 'address', 'note', 'verification'],
        'application_documents' => ['name'],
        'application_histories' => ['note'],
    ];

    public static function index(string $purpose, string $value): string
    {
        $key = hash_hmac('sha256', 'esky-blind-index-v1', config('app.key'), true);

        return hash_hmac('sha256', $purpose.'|'.trim($value), $key);
    }
}
