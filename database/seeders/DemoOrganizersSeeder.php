<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DemoOrganizersSeeder extends Seeder
{
    public function run(): void
    {
        $table = $this->detectOrganizersTable();
        if (!$table) {
            return;
        }

        $columns = Schema::getColumnListing($table);
        $pk = in_array('id', $columns, true) ? 'id' : $columns[0];

        $organizers = DB::table($table)->orderBy($pk)->limit(2)->get();

        $credentials = [
            0 => ['email' => 'demo1@worldskills.org', 'password' => 'demopass1'],
            1 => ['email' => 'demo2@worldskills.org', 'password' => 'demopass2'],
        ];

        foreach ($organizers as $index => $organizer) {
            if (!isset($credentials[$index])) {
                break;
            }

            $updateData = [];
            if (in_array('email', $columns, true)) {
                $updateData['email'] = $credentials[$index]['email'];
            }

            foreach (['password', 'password_hash', 'pass'] as $passCol) {
                if (in_array($passCol, $columns, true)) {
                    $updateData[$passCol] = $passCol === 'password'
                        ? Hash::make($credentials[$index]['password'])
                        : md5($credentials[$index]['password']);
                    break;
                }
            }

            if (!empty($updateData)) {
                DB::table($table)
                    ->where($pk, $organizer->{$pk})
                    ->update($updateData);
            }
        }
    }

    private function detectOrganizersTable(): ?string
    {
        foreach (['organizers', 'organizer'] as $candidate) {
            if (Schema::hasTable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}