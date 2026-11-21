<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NewItemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_guests_are_redirected_to_sign_in(): void
    {
        $this->get('/inventory/new')->assertRedirect('/login');
        $this->post('/inventory', ['variant_id' => 3])->assertRedirect('/login');
    }

    public function test_catalogue_search_lists_each_edition(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->get('/inventory/new?query=asiimov')
            ->assertOk()
            ->assertSee('AK-47 | Asiimov')
            ->assertSee('StatTrak™')
            ->assertDontSee('AK-47 | Redline');
    }

    public function test_adding_an_item_generates_its_float_and_pattern(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->post('/inventory', ['variant_id' => 3])
            ->assertRedirect('/inventory')
            ->assertSessionHas('success');

        $instance = $ada->instances()->latest('id')->firstOrFail();
        $this->assertSame(3, $instance->variant_id);
        $this->assertNotNull($instance->float_value);
        $this->assertNotNull($instance->pattern_seed);
        $this->assertSame('AK-47 | Asiimov', $instance->currentSnapshot->observed_name);
    }

    public function test_unknown_variants_are_rejected(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->post('/inventory', ['variant_id' => 999999])
            ->assertSessionHasErrors('variant_id');
    }
}
