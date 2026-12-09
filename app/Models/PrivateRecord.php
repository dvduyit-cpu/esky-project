<?php

namespace App\Models;

use App\Support\PersonalData;
use Illuminate\Database\Eloquent\Model;

class PrivateRecord extends Model
{
    // Only controller-validated data is passed to this internal model.
    // An empty guard avoids Eloquent caching one table's columns for all private tables.
    protected $guarded = [];

    public function setTable($table)
    {
        parent::setTable($table);
        $this->casts = array_fill_keys(PersonalData::FIELDS[$table] ?? [], 'encrypted');

        return $this;
    }

    protected static function booted(): void
    {
        static::saving(function (self $record) {
            if (in_array($record->getTable(), ['registrations', 'exam_applications'])) {
                $record->phone_hash = PersonalData::index('phone', $record->phone);
            }
            if ($record->getTable() === 'exam_applications') {
                $record->code_hash = PersonalData::index('code', strtoupper($record->code));
            }
        });
    }

    public static function forTable(string $table): self
    {
        if (! isset(PersonalData::FIELDS[$table]) || $table === 'users') {
            throw new \InvalidArgumentException('Unsupported private table');
        }

        return (new self)->setTable($table);
    }
}
