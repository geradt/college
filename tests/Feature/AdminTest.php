<?php

namespace Tests\Feature;

use App\Admin\Registry;
use App\Models\User;
use App\Support\Catalog;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_only_admins_get_in(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/colleges')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();
        $this->actingAs(User::factory()->create())->delete('/admin/regions/central')->assertForbidden();
        $this->assertDatabaseHas('regions', ['id' => 'central']);

        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard')
                ->where('tables', fn ($t) => collect($t)->firstWhere('slug', 'colleges')['count'] === 70)
                ->has('signups', 12)
                ->has('gaps'));
    }

    public function test_registering_cannot_make_an_admin(): void
    {
        $this->post('/register', [
            'first_name' => 'Sneaky', 'last_name' => 'Pete', 'email' => 'pete@example.com', 'password' => 'longenough1',
            'high_school_id' => DB::table('high_schools')->value('id'), 'agree' => true, 'is_admin' => true,
        ]);
        $this->assertFalse(User::where('email', 'pete@example.com')->sole()->is_admin);
    }

    public function test_every_table_lists_and_opens(): void
    {
        $this->actingAs($admin = $this->admin());
        foreach (Registry::RESOURCES as $class) {
            $r = new $class;
            $this->get('/admin/'.$class::$slug)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Index'));
            $this->get('/admin/'.$class::$slug.'/create')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Form'));
            if ($row = $r->query()->first()) {
                $this->get('/admin/'.$class::$slug.'/'.rawurlencode($r->keyOf($row)).'/edit')->assertOk();
            }
        }
        $this->get('/admin/nope')->assertNotFound();
        $this->get('/admin/colleges/nope/edit')->assertNotFound();
    }

    public function test_search_and_parent_filter(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/colleges?q=Gainesville')->assertInertia(fn (Assert $page) => $page
            ->where('rows', fn ($rows) => collect($rows)->pluck('key')->contains('uf')));
        $this->get('/admin/campuses?college_id=uf')->assertInertia(fn (Assert $page) => $page
            ->where('filters.0.shown', 'University of Florida')
            ->where('page.total', DB::table('college_campuses')->where('college_id', 'uf')->count()));
    }

    public function test_create_edit_and_delete_a_lookup(): void
    {
        $this->actingAs($this->admin());
        Catalog::get();

        $this->post('/admin/regions', ['id' => 'keys', 'name' => 'The Keys'])
            ->assertRedirect('/admin/regions/keys/edit');
        $this->assertDatabaseHas('regions', ['id' => 'keys', 'name' => 'The Keys']);

        $this->post('/admin/regions', ['id' => 'Bad Id', 'name' => 'The Keys'])
            ->assertSessionHasErrors(['id', 'name']);

        $this->put('/admin/regions/keys', ['name' => 'Florida Keys'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('regions', ['id' => 'keys', 'name' => 'Florida Keys']);

        $this->delete('/admin/regions/keys')->assertRedirect('/admin/regions');
        $this->assertDatabaseMissing('regions', ['id' => 'keys']);

        // counties point at central, so the database refuses
        $this->delete('/admin/regions/central')->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('regions', ['id' => 'central']);
    }

    public function test_editing_a_college_clears_the_catalog_cache(): void
    {
        $this->actingAs($this->admin());
        $this->assertNotSame('Gators U', collect(Catalog::get()['colleges'])->firstWhere('id', 'uf')['short']);

        $values = (array) DB::table('colleges')->where('id', 'uf')->first();
        $this->put('/admin/colleges/uf', ['short_name' => 'Gators U'] + $values)->assertSessionHasNoErrors();

        $this->assertSame('Gators U', collect(Catalog::get()['colleges'])->firstWhere('id', 'uf')['short']);
    }

    public function test_open_admission_colleges_take_no_admit_rate(): void
    {
        $this->actingAs($this->admin());
        $values = (array) DB::table('colleges')->where('id', 'valencia')->first();
        $this->put('/admin/colleges/valencia', ['admit_rate' => 55] + $values)->assertSessionHasErrors('admit_rate');
        $this->put('/admin/colleges/valencia', $values)->assertSessionHasNoErrors();
    }

    public function test_composite_keys(): void
    {
        $this->actingAs($this->admin());
        $link = DB::table('career_degree')->first();

        $this->post('/admin/career-degree', (array) $link)->assertSessionHasErrors('degree_id');
        $this->delete("/admin/career-degree/{$link->degree_id}~{$link->career_id}")->assertRedirect('/admin/career-degree');
        $this->assertDatabaseMissing('career_degree', (array) $link);
        $this->post('/admin/career-degree', (array) $link)->assertRedirect('/admin/career-degree');
        $this->assertDatabaseHas('career_degree', (array) $link);
    }

    public function test_users_passwords_and_self_protection(): void
    {
        $this->actingAs($admin = $this->admin());

        $this->post('/admin/users', ['first_name' => 'New', 'last_name' => 'Person', 'email' => 'new@example.com', 'password' => 'secret123', 'is_admin' => false])
            ->assertSessionHasNoErrors();
        $new = User::where('email', 'new@example.com')->sole();
        $this->assertTrue(Hash::check('secret123', $new->password));

        // a blank password keeps the old one
        $this->put("/admin/users/{$new->id}", ['first_name' => 'New', 'last_name' => 'Name', 'email' => 'new@example.com', 'password' => null, 'is_admin' => true])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('secret123', $new->fresh()->password));
        $this->assertTrue($new->fresh()->is_admin);

        $this->put("/admin/users/{$admin->id}", ['first_name' => 'A', 'last_name' => 'B', 'email' => $admin->email, 'is_admin' => false])
            ->assertSessionHasErrors('is_admin');
        $this->delete("/admin/users/{$admin->id}")->assertSessionHasErrors('delete');
        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_photo_upload_goes_to_the_media_disk(): void
    {
        Storage::fake('s3');
        $this->actingAs($this->admin());

        $this->post('/admin/media', [
            'college_id' => 'chipola', 'kind' => 'campus', 'position' => 0,
            'upload' => UploadedFile::fake()->image('front.jpg', 800, 600),
            'license' => 'CC0', 'credit' => 'A. Photographer',
        ])->assertSessionHasNoErrors();

        $row = DB::table('college_media')->where('college_id', 'chipola')->sole();
        $this->assertSame('s3', $row->disk);
        $this->assertSame([800, 600], [$row->width, $row->height]);
        Storage::disk('s3')->assertExists($row->path);

        $this->post('/admin/media', ['college_id' => 'chipola', 'kind' => 'campus', 'position' => 1, 'license' => 'Permission'])
            ->assertSessionHasErrors(['upload', 'permission_note']);
    }

    public function test_the_seeded_admin_and_the_admin_command(): void
    {
        $this->seed(DemoUserSeeder::class);
        $admin = User::where('email', 'geradtroje@gmail.com')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertFalse(User::where('email', 'maya.delgado@example.com')->sole()->is_admin);

        // a changed password survives a reseed
        $admin->update(['password' => 'mynewpassword']);
        $this->seed(DemoUserSeeder::class);
        $this->assertTrue(Hash::check('mynewpassword', $admin->fresh()->password));

        $this->artisan('app:admin', ['email' => 'maya.delgado@example.com'])->assertSuccessful();
        $this->assertTrue(User::where('email', 'maya.delgado@example.com')->sole()->is_admin);
        $this->artisan('app:admin', ['email' => 'maya.delgado@example.com', '--revoke' => true])->assertSuccessful();
        $this->assertFalse(User::where('email', 'maya.delgado@example.com')->sole()->is_admin);
        $this->artisan('app:admin', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_changing_your_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put('/settings/password', ['current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertSessionHasErrors(['current_password' => 'That is not your current password.']);
        $this->put('/settings/password', ['current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors('password');
        $this->put('/settings/password', ['current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
    }
}
