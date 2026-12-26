<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Book;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\UserType;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase13TenantAndApiIsolationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $schoolA;
    protected School $schoolB;
    protected MyClass $classA;
    protected MyClass $classB;
    protected Section $sectionA;
    protected Section $sectionB;
    protected User $ownerA;
    protected User $adminA;
    protected User $amA;
    protected User $principalA;
    protected User $teacherA;
    protected User $librarianA;
    protected User $studentA;
    protected User $parentA;
    protected User $teacherB;
    protected User $studentB;
    protected StudentRecord $srB;

    protected function setUp(): void
    {
        parent::setUp();

        $ct = ClassType::firstOrCreate(['code' => 'T13'], ['name' => 'Tenant 13']);

        $this->schoolA = School::create([
            'name' => 'Alpha Tenant School',
            'slug' => 'alpha-ten-13',
            'code' => 'AT13',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
        ]);

        $this->schoolB = School::create([
            'name' => 'Beta Tenant School',
            'slug' => 'beta-ten-13',
            'code' => 'BT13',
            'status' => 'active',
            'subscription_plan' => 'enterprise',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths(6),
        ]);

        $this->classA = MyClass::withoutGlobalScopes()->create(['name' => 'Alpha 1', 'class_type_id' => $ct->id, 'school_id' => $this->schoolA->id]);
        $this->sectionA = Section::withoutGlobalScopes()->create(['name' => 'A', 'my_class_id' => $this->classA->id, 'school_id' => $this->schoolA->id, 'active' => 1]);
        $this->classB = MyClass::withoutGlobalScopes()->create(['name' => 'Beta 1', 'class_type_id' => $ct->id, 'school_id' => $this->schoolB->id]);
        $this->sectionB = Section::withoutGlobalScopes()->create(['name' => 'B', 'my_class_id' => $this->classB->id, 'school_id' => $this->schoolB->id, 'active' => 1]);

        $this->ownerA = $this->makeUser('ownA', 'school_owner', $this->schoolA->id);
        $this->adminA = $this->makeUser('admA', 'admin', $this->schoolA->id);
        $this->amA = $this->makeUser('amA', 'account_manager', $this->schoolA->id);
        $this->principalA = $this->makeUser('priA', 'principal', $this->schoolA->id);
        $this->teacherA = $this->makeUser('tchA', 'teacher', $this->schoolA->id);
        $this->librarianA = $this->makeUser('libA', 'librarian', $this->schoolA->id);
        $this->studentA = $this->makeUser('stuA', 'student', $this->schoolA->id);
        $this->parentA = $this->makeUser('parA', 'parent', $this->schoolA->id, ['phone' => '9811100099']);

        $this->teacherB = $this->makeUser('tchB', 'teacher', $this->schoolB->id);
        $this->studentB = $this->makeUser('stuB', 'student', $this->schoolB->id);
        StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentA->id,
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA->id,
            'section_id' => $this->sectionA->id,
            'adm_no' => 'ALPHA-1301',
            'session' => '2026-2027',
        ]);
        $this->srB = StudentRecord::withoutGlobalScopes()->create([
            'user_id' => $this->studentB->id,
            'school_id' => $this->schoolB->id,
            'my_class_id' => $this->classB->id,
            'section_id' => $this->sectionB->id,
            'adm_no' => 'BETA-1301',
            'session' => '2026-2027',
            'father_phone' => '9811100099', // matching phone in DIFFERENT school!
        ]);
    }

    private function makeUser(string $prefix, string $role, ?int $schoolId, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($prefix),
            'email' => $prefix . '_' . Str::lower(Str::random(4)) . '@lumora.test',
            'username' => $prefix . '_' . Str::lower(Str::random(4)),
            'user_type' => $role,
            'school_id' => $schoolId,
            'password' => Hash::make('Str0ngPass!#99'),
            'must_change_password' => false,
            'two_factor_enforced' => false,
            'status' => 'active',
            'code' => strtoupper(Str::random(8)),
            'api_token' => Str::random(60),
        ], $overrides));
    }

    public function test_account_manager_api_students_search_dashboard_and_class_isolation(): void
    {
        // OR injection / unparenthesized orWhereHas in students search must NOT leak School B students
        $res = $this->withHeader('Authorization', 'Bearer ' . $this->amA->api_token)
            ->getJson('/api/v1/account-manager/students?q=stu');
        $res->assertStatus(200);
        $adms = collect($res->json('data'))->pluck('adm_no')->all();
        $this->assertNotContains('BETA-1301', $adms);

        // Dashboard census must strictly count School A only (not global cluster)
        $dashRes = $this->withHeader('Authorization', 'Bearer ' . $this->amA->api_token)
            ->getJson('/api/v1/account-manager/dashboard');
        $dashRes->assertStatus(200);
        $this->assertSame(1, (int) ($dashRes->json('data.census.teachers') ?? -1));

        // Account Manager of School A cannot admit a student into School B's class
        $storeRes = $this->withHeader('Authorization', 'Bearer ' . $this->amA->api_token)
            ->postJson('/api/v1/account-manager/students', [
                'name' => 'Cross Tenant Child',
                'dob' => '2015-04-10',
                'gender' => 'Male',
                'my_class_id' => $this->classB->id,
                'section_id' => $this->sectionB->id,
                'parent_name' => 'Cross Parent',
                'parent_phone' => '9876543210',
            ]);
        $storeRes->assertStatus(422);
    }

    public function test_principal_api_tenant_isolation_faculty_relation_and_emergency_broadcast(): void
    {
        // Principal A dashboard must count only School A teachers (1, not 2)
        $dash = $this->withHeader('Authorization', 'Bearer ' . $this->principalA->api_token)
            ->getJson('/api/v1/principal/dashboard');
        $dash->assertStatus(200);
        $this->assertSame(1, (int) $dash->json('data.total_faculty'));

        // Principal A faculty must not crash on missing staff_records relation and must only include School A
        $fac = $this->withHeader('Authorization', 'Bearer ' . $this->principalA->api_token)
            ->getJson('/api/v1/principal/faculty');
        $fac->assertStatus(200);
        $facultyIds = collect($fac->json('data'))->pluck('id')->all();
        $this->assertContains($this->teacherA->id, $facultyIds);
        $this->assertNotContains($this->teacherB->id, $facultyIds);

        // Emergency broadcast populates author_id and author_name cleanly
        $bc = $this->withHeader('Authorization', 'Bearer ' . $this->principalA->api_token)
            ->postJson('/api/v1/principal/emergency-broadcast', [
                'title' => 'Water Shutoff',
                'message' => 'Building B shutoff today.',
                'target' => 'all',
            ]);
        $bc->assertStatus(200);
        $this->assertSame($this->principalA->id, (int) $bc->json('data.author_id'));
    }

    public function test_admin_is_not_school_owner_and_user_show_and_destroy_enforced(): void
    {
        // Plain admin cannot delete School Owner or peer users (403 before touching storage)
        $this->actingAs($this->adminA);
        $this->delete('/users/' . Qs::hash($this->ownerA->id))->assertStatus(403);
        $this->assertNotNull(User::find($this->ownerA->id));

        // Plain admin cannot create an admin user
        $adminType = UserType::firstOrCreate(['title' => 'admin'], ['name' => 'Admin', 'level' => 2]);
        $this->post('/users', [
            'user_type' => Qs::hash($adminType->id),
            'name' => 'Escalated Admin User',
            'email' => 'esc_admin@lumora.test',
            'username' => 'esc_admin_13',
            'gender' => 'Male',
            'address' => '123 Campus Street',
            'state_id' => 1,
            'lga_id' => 1,
            'nal_id' => 1,
        ])->assertStatus(403);

        // Parent A viewing own child via fixed Qs::userIsMyChild argument order succeeds; unrelated student rejected
        StudentRecord::withoutGlobalScopes()->where('user_id', $this->studentA->id)->update(['my_parent_id' => $this->parentA->id]);
        $this->actingAs($this->parentA);
        $this->get('/users/' . Qs::hash($this->studentA->id))->assertStatus(200);
        $this->get('/users/' . Qs::hash($this->studentB->id))->assertStatus(403);
    }

    public function test_mobile_sync_gates_librarian_books_and_parent_instalment_isolation(): void
    {
        // Unauthenticated or password-change-required user blocked on mobile/sync & sync
        $this->getJson('/api/v1/sync')->assertStatus(401);

        $this->studentA->update(['must_change_password' => true]);
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->studentA->api_token)
            ->getJson('/api/v1/mobile/sync')
            ->assertStatus(403);
        $this->studentA->update(['must_change_password' => false]);
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // User with expired subscription blocked on mobile/sync
        $this->schoolA->update(['subscription_expires_at' => now()->subDays(5)]);
        $this->withHeader('Authorization', 'Bearer ' . $this->studentA->api_token)
            ->getJson('/api/v1/mobile/sync')
            ->assertStatus(402);
        $this->schoolA->update(['subscription_expires_at' => now()->addMonths(6)]);

        // Parent A with matching phone cannot access School B child instalments unless explicitly my_parent_id
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->parentA->api_token)
            ->getJson("/api/v1/parent/children/{$this->studentB->id}/fee-instalments")
            ->assertStatus(403);

        // Librarian books listing works (Book::my_class defined) & librarian can delete owned book cleanly
        $book = Book::create([
            'school_id' => $this->schoolA->id,
            'my_class_id' => $this->classA->id,
            'name' => 'Physics Vol 1',
            'author' => 'H.C. Verma',
            'total_copies' => 5,
            'issued_copies' => 0,
        ]);

        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $this->librarianA->api_token)
            ->getJson('/api/v1/librarian/books')
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $this->librarianA->api_token)
            ->deleteJson("/api/v1/librarian/books/{$book->id}")
            ->assertStatus(200);
    }
}
