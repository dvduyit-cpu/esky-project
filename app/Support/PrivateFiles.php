<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrivateFiles
{
    public static function store(string $contents): string
    {
        $path = 'applications/'.Str::uuid().'.enc';
        if (! Storage::disk('local')->put($path, Crypt::encryptString($contents))) {
            throw new \RuntimeException('Unable to store encrypted document');
        }

        return $path;
    }

    public static function read(string $path): string
    {
        abort_unless(preg_match('#^applications/[a-zA-Z0-9-]+\.enc$#D', $path), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Crypt::decryptString(Storage::disk('local')->get($path));
    }
}
