<?php
/**
 * Lumora Multi-School SaaS — Multi-School Test Fixture Seeder
 * Creates 5 independent schools with all 9 portal identities and valid API Bearer tokens.
 */

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\School;
use App\Models\ApiDeviceToken;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

echo "Seeding 5 independent schools and multi-role fixtures into lumora_staging...\n";

$schools = [
    ['id' => 101, 'name' => 'Lumora Alpha Academy', 'slug' => 'school-alpha', 'code' => 'ALPHA'],
    ['id' => 102, 'name' => 'Lumora Beta Collegiate', 'slug' => 'school-beta', 'code' => 'BETA'],
    ['id' => 103, 'name' => 'Lumora Gamma Preparatory', 'slug' => 'school-gamma', 'code' => 'GAMMA'],
    ['id' => 104, 'name' => 'Lumora Delta Institute', 'slug' => 'school-delta', 'code' => 'DELTA'],
    ['id' => 105, 'name' => 'Lumora Epsilon High', 'slug' => 'school-epsilon', 'code' => 'EPSILON'],
];

$fixtures = [
    'schools' => [],
    'tokens' => [],
];

$defaultPassword = Hash::make('LumoraSecureStagingPass2026!');

foreach ($schools as $s) {
    // Upsert school
    DB::table('schools')->updateOrInsert(
        ['id' => $s['id']],
        [
            'name' => $s['name'],
            'slug' => $s['slug'],
            'code' => $s['code'],
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );

    $schoolId = $s['id'];
    $slug = $s['slug'];
    $fixtures['schools'][$schoolId] = $s;

    // Create 7 roles for each school
    $roles = [
        'student' => "student_{$schoolId}@lumora.test",
        'teacher' => "teacher_{$schoolId}@lumora.test",
        'principal' => "principal_{$schoolId}@lumora.test",
        'accountant' => "accountant_{$schoolId}@lumora.test",
        'parent' => "parent_{$schoolId}@lumora.test",
        'librarian' => "librarian_{$schoolId}@lumora.test",
        'school_owner' => "owner_{$schoolId}@lumora.test",
    ];

    foreach ($roles as $role => $email) {
        $username = explode('@', $email)[0];
        $token = "lumora_token_{$role}_{$schoolId}_" . bin2hex(random_bytes(16));

        $userId = DB::table('users')->where('email', $email)->value('id');
        if ($userId) {
            DB::table('users')->where('id', $userId)->update([
                'api_token' => $token,
                'school_id' => $schoolId,
                'user_type' => $role,
                'updated_at' => now(),
            ]);
        } else {
            $code = strtoupper(substr($role, 0, 3)) . '-' . $schoolId . '-' . substr(bin2hex(random_bytes(4)), 0, 6);
            $userId = DB::table('users')->insertGetId([
                'name' => ucwords(str_replace('_', ' ', $role)) . " ($slug)",
                'email' => $email,
                'username' => $username,
                'code' => $code,
                'password' => $defaultPassword,
                'user_type' => $role,
                'school_id' => $schoolId,
                'api_token' => $token,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Register in api_device_tokens
        DB::table('api_device_tokens')->updateOrInsert(
            ['user_id' => $userId, 'device_name' => 'LoadTest Benchmark Agent'],
            [
                'token_hash' => hash('sha256', $token),
                'last_used_at' => now(),
                'expires_at' => now()->addDays(30),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $fixtures['tokens'][$schoolId][$role] = [
            'user_id' => $userId,
            'email' => $email,
            'role' => $role,
            'token' => $token,
            'school_id' => $schoolId,
        ];
    }

    // Seed dummy class and book for testing
    DB::table('my_classes')->updateOrInsert(
        ['id' => 1000 + $schoolId],
        [
            'name' => "Grade 10 ({$s['code']})",
            'school_id' => $schoolId,
            'class_type_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );

    DB::table('books')->updateOrInsert(
        ['id' => 2000 + $schoolId],
        [
            'name' => "Advanced Physics ({$s['code']})",
            'author' => 'Dr. R. Sharma',
            'school_id' => $schoolId,
            'total_copies' => 25,
            'issued_copies' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );
}

// Seed Platform-level roles (Software Owner & Account Manager)
$platformRoles = [
    'software_owner' => 'software_owner_platform@lumora.test',
    'account_manager' => 'account_manager_platform@lumora.test',
];

foreach ($platformRoles as $role => $email) {
    $username = explode('@', $email)[0];
    $token = "lumora_token_{$role}_platform_" . bin2hex(random_bytes(16));

    $userId = DB::table('users')->where('email', $email)->value('id');
    if ($userId) {
        DB::table('users')->where('id', $userId)->update([
            'api_token' => $token,
            'school_id' => null,
            'user_type' => $role,
            'updated_at' => now(),
        ]);
    } else {
        $userId = DB::table('users')->insertGetId([
            'name' => ucwords(str_replace('_', ' ', $role)),
            'email' => $email,
            'username' => $username,
            'code' => strtoupper(substr($role, 0, 3)) . '-PLAT-' . substr(bin2hex(random_bytes(4)), 0, 6),
            'password' => $defaultPassword,
            'user_type' => $role,
            'school_id' => null,
            'api_token' => $token,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    DB::table('api_device_tokens')->updateOrInsert(
        ['user_id' => $userId, 'device_name' => 'LoadTest Platform Agent'],
        [
            'token_hash' => hash('sha256', $token),
            'last_used_at' => now(),
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );

    $fixtures['platform'][$role] = [
        'user_id' => $userId,
        'email' => $email,
        'role' => $role,
        'token' => $token,
    ];
}

$fixtureFile = __DIR__ . '/fixtures.json';
file_put_contents($fixtureFile, json_encode($fixtures, JSON_PRETTY_PRINT));
echo "Successfully seeded fixtures! Exported tokens to: $fixtureFile\n";
