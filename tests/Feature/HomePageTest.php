<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_home_page_requires_its_permission(): void
    {
        $user = User::factory()->create();
        Permission::query()->create(['name' => config('menu_permissions.home'), 'guard_name' => 'web']);

        $this->actingAs($user)->get('/')->assertForbidden();

        $user->givePermissionTo(config('menu_permissions.home'));
        $this->actingAs($user)->get('/')->assertOk();
    }
}
