<?php

namespace Tests\Unit\Seeder;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\User;
use App\Models\Holiday;
use Database\Seeders\JsonMigrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JsonMigrationSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> Original file contents keyed by path */
    private array $originalFiles = [];

    /** @var array<string, string> Temp fixture paths keyed by logical name */
    private array $fixturePaths = [];

    private const EMPLOYEES_FIXTURE = [
        'employees' => [
            [
                'id'           => 'aaa-111',
                'display_id'   => 10,
                'name'         => 'Alice',
                'email'        => 'alice@test.com',
                'department'   => 'IT',
                'designation'  => 'Dev',
                'salary'       => '50000',
                'joining_date' => '2023-01-01',
            ],
            [
                'id'           => 'bbb-222',
                'display_id'   => 20,
                'name'         => 'Bob',
                'email'        => 'bob@test.com',
                'department'   => 'HR',
                'designation'  => 'Manager',
                'salary'       => '60000',
                'joining_date' => '2022-06-15',
            ],
        ],
    ];

    private const LEAVES_FIXTURE = [
        'leaves' => [
            [
                'id'          => 'lll-111',
                'employee_id' => 'aaa-111',
                'date'        => '2023-03-01',
                'leave_type'  => 'full_day',
                'value'       => 1,
                'status'      => 'Approved',
            ],
        ],
    ];

    private const USERS_FIXTURE = [
        'users' => [
            [
                'id'          => 'u1',
                'name'        => 'Alice User',
                'email'       => 'alice@test.com',
                'password'    => '$2y$10$hashedpassword',
                'role'        => 'employee',
                'employee_id' => 'aaa-111',
            ],
        ],
    ];

    private const HOLIDAYS_FIXTURE = [
        'holidays' => [
            [
                'id'   => 'h1',
                'date' => '2023-01-26',
                'name' => 'Republic Day',
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $files = [
            'employees.json' => self::EMPLOYEES_FIXTURE,
            'leaves.json'    => self::LEAVES_FIXTURE,
            'users.json'     => self::USERS_FIXTURE,
            'holidays.json'  => self::HOLIDAYS_FIXTURE,
        ];

        foreach ($files as $filename => $fixture) {
            $path = storage_path("app/{$filename}");

            // Back up original if it exists
            if (file_exists($path)) {
                $this->originalFiles[$path] = file_get_contents($path);
            }

            // Write fixture data
            file_put_contents($path, json_encode($fixture, JSON_PRETTY_PRINT));
        }
    }

    protected function tearDown(): void
    {
        // Restore originals or remove files we created
        $filenames = ['employees.json', 'leaves.json', 'users.json', 'holidays.json'];

        foreach ($filenames as $filename) {
            $path = storage_path("app/{$filename}");

            if (isset($this->originalFiles[$path])) {
                file_put_contents($path, $this->originalFiles[$path]);
            } elseif (file_exists($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    private function runSeeder(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }

        $this->seed(JsonMigrationSeeder::class);
    }

    // -------------------------------------------------------------------------

    public function test_employees_are_seeded_with_correct_data(): void
    {
        $this->runSeeder();

        $this->assertSame(2, Employee::count());

        $alice = Employee::where('email', 'alice@test.com')->first();
        $bob   = Employee::where('email', 'bob@test.com')->first();

        $this->assertNotNull($alice);
        $this->assertNotNull($bob);
        $this->assertSame(10, (int) $alice->display_id);
        $this->assertSame(20, (int) $bob->display_id);
    }

    public function test_uuid_to_integer_mapping_for_leaves(): void
    {
        $this->runSeeder();

        $alice = Employee::where('email', 'alice@test.com')->firstOrFail();
        $leave = Leave::first();

        $this->assertNotNull($leave);
        $this->assertSame($alice->id, $leave->employee_id);
        $this->assertNotEquals('aaa-111', $leave->employee_id);
    }

    public function test_uuid_to_integer_mapping_for_users(): void
    {
        $this->runSeeder();

        $alice = Employee::where('email', 'alice@test.com')->firstOrFail();
        $user  = User::where('email', 'alice@test.com')->first();

        $this->assertNotNull($user);
        $this->assertSame($alice->id, $user->employee_id);
        $this->assertNotEquals('aaa-111', $user->employee_id);
    }

    public function test_display_id_values_are_preserved(): void
    {
        $this->runSeeder();

        $alice = Employee::where('email', 'alice@test.com')->firstOrFail();
        $bob   = Employee::where('email', 'bob@test.com')->firstOrFail();

        $this->assertSame(10, (int) $alice->display_id);
        $this->assertSame(20, (int) $bob->display_id);
    }

    public function test_json_files_are_unchanged_after_seeding(): void
    {
        $filenames = ['employees.json', 'leaves.json', 'users.json', 'holidays.json'];
        $fixtures  = [
            self::EMPLOYEES_FIXTURE,
            self::LEAVES_FIXTURE,
            self::USERS_FIXTURE,
            self::HOLIDAYS_FIXTURE,
        ];

        // Capture content before seeding
        $before = [];
        foreach ($filenames as $filename) {
            $before[$filename] = file_get_contents(storage_path("app/{$filename}"));
        }

        $this->runSeeder();

        // Assert content is identical after seeding
        foreach ($filenames as $i => $filename) {
            $after = file_get_contents(storage_path("app/{$filename}"));
            $this->assertSame(
                $before[$filename],
                $after,
                "{$filename} was modified by the seeder"
            );
        }
    }

    public function test_orphaned_leave_is_skipped_without_exception(): void
    {
        // Add a leave with an unknown UUID alongside the valid one
        $leavesWithOrphan = [
            'leaves' => [
                self::LEAVES_FIXTURE['leaves'][0],
                [
                    'id'          => 'orphan-999',
                    'employee_id' => 'zzz-999',
                    'date'        => '2023-04-01',
                    'leave_type'  => 'full_day',
                    'value'       => 1,
                    'status'      => 'Pending',
                ],
            ],
        ];

        file_put_contents(
            storage_path('app/leaves.json'),
            json_encode($leavesWithOrphan, JSON_PRETTY_PRINT)
        );

        // Should not throw
        $this->runSeeder();

        // Only the valid leave should be inserted
        $this->assertSame(1, Leave::count());
    }
}
