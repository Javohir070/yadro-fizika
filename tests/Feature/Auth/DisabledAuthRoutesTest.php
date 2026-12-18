<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Foydalanuvchilarni faqat administrator qo'shadi: ro'yxatdan o'tish, parolni tiklash va
 * emailni tasdiqlash yo'llari ataylab o'chirilgan. Ular bilmasdan qayta ochilib qolmasin.
 */
class DisabledAuthRoutesTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('guestRoutes')]
    public function test_guest_routes_are_closed(string $method, string $url): void
    {
        $this->call($method, $url)->assertNotFound();
        $this->assertGuest();
    }

    public static function guestRoutes(): array
    {
        return [
            ['GET', '/register'],
            ['POST', '/register'],
            ['GET', '/forgot-password'],
            ['POST', '/forgot-password'],
            ['GET', '/reset-password/token'],
            ['POST', '/reset-password'],
        ];
    }

    #[DataProvider('userRoutes')]
    public function test_user_routes_are_closed(string $method, string $url): void
    {
        $this->actingAs(User::factory()->create())->call($method, $url)->assertNotFound();
    }

    public static function userRoutes(): array
    {
        return [
            ['GET', '/verify-email'],
            ['GET', '/verify-email/1/hash'],
            ['POST', '/email/verification-notification'],
            ['GET', '/confirm-password'],
            ['POST', '/confirm-password'],
        ];
    }
}
