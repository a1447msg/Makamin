<?php

namespace Tests;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Access::flush();
        config(['makamin.require_mfa_for_staff' => false]);
    }

    /** نص خصائص Inertia (بالعربية غير مهرّبة) لفحص المحتوى. */
    protected function props(\Illuminate\Testing\TestResponse $r): string
    {
        return json_encode($r->viewData('page')['props'] ?? [], JSON_UNESCAPED_UNICODE);
    }

    protected function demo(string $key): User
    {
        return User::where('email', "{$key}@demo.makamin.test")->firstOrFail();
    }
}
