<?php

namespace App\Domains\Privacy\Support;

use App\Domains\Documents\Models\Document;
use App\Domains\Family\Models\FamilyContact;
use App\Domains\Family\Models\FamilyMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Columns stored encrypted with the application key. After rotating APP_KEY (with the old key
 * kept in APP_PREVIOUS_KEYS), re-encrypt them so the old key can be retired.
 */
class EncryptedColumns
{
    /**
     * @var array<class-string<Model>, list<string>>
     */
    public const array COLUMNS = [
        FamilyMember::class => ['notes'],
        FamilyContact::class => ['notes'],
        Document::class => ['notes'],
    ];

    /**
     * Decrypt each value with whichever key it was written with and write it back with the
     * current key.
     *
     * @return int the number of values rewritten
     */
    public function reencrypt(): int
    {
        $count = 0;

        foreach (self::COLUMNS as $model => $columns) {
            $table = (new $model)->getTable();

            foreach ($columns as $column) {
                DB::table($table)->whereNotNull($column)->orderBy('id')->select('id', $column)
                    ->each(function (object $row) use ($table, $column, &$count): void {
                        DB::table($table)->where('id', $row->id)->update([$column => Crypt::encryptString(Crypt::decryptString($row->{$column}))]);
                        $count++;
                    });
            }
        }

        return $count;
    }
}
