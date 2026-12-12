<?php

namespace Tests\Feature;

use App\Enums\SpecialVariant;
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
        $this->get('/me/inventory/new')->assertRedirect('/login');
        $this->post('/me/inventory', ['variant_id' => 3])->assertRedirect('/login');
    }

    public function test_catalogue_search_lists_each_edition(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $response = $this->actingAs($ada)->get('/me/inventory/new?query=asiimov')
            ->assertOk()
            ->assertSee('AK-47 | Asiimov');

        $variants = $response->viewData('variants')->getCollection();
        $asiimovEditions = $variants->where('item.name', 'AK-47 | Asiimov')->pluck('edition');

        $this->assertContains(SpecialVariant::Normal, $asiimovEditions);
        $this->assertContains(SpecialVariant::StatTrak, $asiimovEditions);
        $this->assertNotContains('AK-47 | Redline', $variants->pluck('item.name'));
    }

    public function test_adding_an_item_generates_its_float_and_pattern(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->post('/me/inventory', ['variant_id' => 3])
            ->assertRedirect('/me/inventory')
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

        $this->actingAs($ada)->post('/me/inventory', ['variant_id' => 999999])
            ->assertSessionHasErrors('variant_id');
    }
}
