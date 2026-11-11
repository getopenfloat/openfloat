<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_a_seeded_user_can_sign_in(): void
    {
        $response = $this->post("/login", [
            "email" => "ada@example.com",
            "password" => "openfloat",
        ]);

        $response->assertRedirect("/");
        $this->assertAuthenticatedAs(
            User::where("email", "ada@example.com")->first(),
        );
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->post("/login", [
            "email" => "ada@example.com",
            "password" => "wrong-password",
        ])->assertSessionHasErrors("email");

        $this->assertGuest();
    }

    public function test_a_visitor_can_register(): void
    {
        $email = Str::lower(Str::random(8)) . "@example.com";

        $this->post("/register", [
            "display_name" => "New Collector",
            "email" => $email,
            "password" => "secret-password",
            "password_confirmation" => "secret-password",
        ])->assertRedirect("/");

        $this->assertDatabaseHas("user_account", [
            "email" => $email,
            "display_name" => "New Collector",
        ]);

        $this->assertAuthenticatedAs(User::where("email", $email)->first());
    }

    public function test_registration_normalises_the_email_address(): void
    {
        $email = Str::lower(Str::random(8)) . "@example.com";
        $mixedCase = Str::upper($email);

        $this->post("/register", [
            "display_name" => "Case Collector",
            "email" => $mixedCase,
            "password" => "secret-password",
            "password_confirmation" => "secret-password",
        ])->assertRedirect("/");

        $this->assertDatabaseHas("user_account", [
            "email" => $email,
            "display_name" => "Case Collector",
        ]);

        $this->assertAuthenticatedAs(User::where("email", $email)->first());
    }

    public function test_a_registration_cannot_reuse_an_email_in_another_case(): void
    {
        $this->from("/register")
            ->post("/register", [
                "display_name" => "Impostor",
                "email" => "Ada@Example.COM",
                "password" => "secret-password",
                "password_confirmation" => "secret-password",
            ])
            ->assertRedirect("/register")
            ->assertSessionHasErrors("email")
            ->assertSessionHasInput("email", "ada@example.com");

        $this->assertGuest();
        $this->assertDatabaseMissing("user_account", [
            "display_name" => "Impostor",
        ]);
    }

    public function test_an_administrator_uses_the_separate_guard(): void
    {
        $this->assertTrue(
            Auth::guard("admin")->attempt([
                "email" => "moderator@example.com",
                "password" => "openfloat",
            ]),
        );

        $this->assertSame(
            "moderator@example.com",
            Auth::guard("admin")->user()->email,
        );
    }
}
