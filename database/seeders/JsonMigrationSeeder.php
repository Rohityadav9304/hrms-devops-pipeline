<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JsonMigrationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // SQLite requires explicit foreign key enforcement; other drivers (pgsql, mysql) enforce by default
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            }

            $uuidToId = $this->seedEmployees();
            $this->seedHolidays();
            $this->seedUsers($uuidToId);
            $this->seedLeaves($uuidToId);
        });
    }

    private function readJson(string $filename): ?array
    {
        $path = storage_path("app/{$filename}");

        if (!file_exists($path) || filesize($path) === 0) {
            Log::notice("JsonMigrationSeeder: {$filename} is missing or empty, skipping.");
            return null;
        }

        $contents = file_get_contents($path);
        $data = json_decode($contents, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException(
                "JsonMigrationSeeder: Failed to parse {$filename}: " . json_last_error_msg()
            );
        }

        return $data;
    }

    private function seedEmployees(): array
    {
        $uuidToId = [];
        $data = $this->readJson('employees.json');

        if ($data === null) {
            return $uuidToId;
        }

        foreach ($data['employees'] ?? [] as $record) {
            $employee = Employee::create([
                'display_id'   => $record['display_id'],
                'name'         => $record['name'],
                'email'        => $record['email'],
                'department'   => $record['department'],
                'designation'  => $record['designation'],
                'salary'       => $record['salary'],
                'joining_date' => $record['joining_date'],
            ]);

            $uuidToId[$record['id']] = $employee->id;
        }

        return $uuidToId;
    }

    private function seedHolidays(): void
    {
        $data = $this->readJson('holidays.json');

        if ($data === null) {
            return;
        }

        foreach ($data['holidays'] ?? [] as $record) {
            Holiday::create([
                'date' => $record['date'],
                'name' => $record['name'],
            ]);
        }
    }

    private function seedUsers(array $uuidToId): void
    {
        $data = $this->readJson('users.json');

        if ($data === null) {
            return;
        }

        $now = now();

        foreach ($data['users'] ?? [] as $record) {
            $employeeId = null;
            if (!empty($record['employee_id'])) {
                $employeeId = $uuidToId[$record['employee_id']] ?? null;
            }

            DB::table('users')->insert([
                'name'        => $record['name'],
                'email'       => $record['email'],
                'password'    => $record['password'],
                'role'        => $record['role'],
                'employee_id' => $employeeId,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }

    private function seedLeaves(array $uuidToId): void
    {
        $data = $this->readJson('leaves.json');

        if ($data === null) {
            return;
        }

        foreach ($data['leaves'] ?? [] as $record) {
            $uuid = $record['employee_id'] ?? null;

            if ($uuid === null || !isset($uuidToId[$uuid])) {
                Log::warning("JsonMigrationSeeder: Skipping leave record — unknown employee UUID: {$uuid}");
                continue;
            }

            Leave::create([
                'employee_id' => $uuidToId[$uuid],
                'date'        => $record['date'],
                'leave_type'  => $record['leave_type'],
                'value'       => $record['value'],
                'status'      => $record['status'],
            ]);
        }
    }
}
