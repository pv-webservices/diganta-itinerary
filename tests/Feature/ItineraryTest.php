<?php

namespace Tests\Feature;

use App\Filament\Resources\Quotes\Pages\CreateQuote;
use App\Models\Quote;
use App\Models\RoutePreset;
use App\Models\User;
use App\Services\BookingData;
use App\Services\ItineraryBuilder;
use Database\Seeders\LibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ItineraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LibrarySeeder::class);
    }

    /** The automatic plan reproduces the day order of Diganta's past itineraries. */
    public function test_presets_build_the_expected_day_plans(): void
    {
        $expected = [
            '3N' => 'arrival_pb,pb_hl_radhanagar_kalapathar,hl_neil_daytrip_pb,departure',
            '4N' => 'arrival_pb,pb_hl_radhanagar_kalapathar,hl_neil,neil_pb_naturalbridge,departure',
            '5N' => 'arrival_pb,pb_ross_northbay,pb_hl_radhanagar_kalapathar,hl_neil,neil_pb_naturalbridge,departure',
            '6N · Port Blair 3N' => 'arrival_pb,pb_ross_northbay,pb_hl_radhanagar,hl_elephant_kalapathar,hl_neil,neil_pb_naturalbridge,departure',
            '6N · Port Blair 4N' => 'arrival_pb,pb_ross_northbay,pb_hl_radhanagar_kalapathar,hl_neil,neil_pb_naturalbridge,pb_baratang,departure',
            '6N · Port Blair 2N' => 'arrival_pb,pb_hl_radhanagar,hl_elephant_kalapathar,hl_neil,neil_naturalbridge,neil_pb,departure',
            '7N' => 'arrival_pb,pb_hl_radhanagar,hl_elephant,hl_kalapathar,hl_neil,neil_naturalbridge,neil_pb,departure',
        ];
        $b = app(ItineraryBuilder::class);
        foreach ($expected as $prefix => $codes) {
            $p = RoutePreset::where('name', 'like', $prefix.'%')->firstOrFail();
            $r = $b->days($p->stays, $p->addons ?? []);
            $this->assertSame($codes, implode(',', array_column($r['days'], 'code')), $p->name);
            $this->assertCount($p->totalNights() + 1, $r['days']);
            $this->assertSame([], $r['warnings']);
        }
    }

    public function test_quote_renders_print_view_with_prices_and_meals(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $p = RoutePreset::where('name', 'like', '6N · Port Blair 3N%')->firstOrFail();
        $b = app(ItineraryBuilder::class);
        $q = Quote::create([
            'client_name' => 'Test Family', 'adults' => 4, 'children' => 2, 'arrival_date' => '2027-01-03',
            'stays' => $p->stays, 'addons' => $p->addons, 'category' => 'deluxe', 'meal_plan' => 'map',
            'hotels' => $b->hotels($p->stays, 'deluxe'), 'days' => $b->days($p->stays, $p->addons)['days'],
            'price_basis' => 'per_person', 'amount' => 22000, 'child_amount' => 9000, 'gst_pct' => 5,
        ]);

        $data = app(BookingData::class)->for($q);
        $this->assertSame(106000, $data['price']['base']);       // 4 x 22,000 + 2 x 9,000
        $this->assertSame(111300, $data['price']['total']);
        $this->assertSame('Port Blair 3N · Havelock 2N · Neil 1N', $data['trip']['route_summary']);
        $this->assertSame('D', $data['days'][0]['meals']);        // arrival: dinner, no breakfast
        $this->assertSame('BD', $data['days'][1]['meals']);
        $this->assertSame('B', $data['days'][6]['meals']);        // departure: breakfast only
        $this->assertTrue($data['trip']['peak_season']);
        $this->assertContains('Elephant Beach boat ticket (shared boat)', $data['included']);
        $this->assertContains('Lunches', $data['excluded']);

        $this->actingAs($user)->get(route('quotes.print', $q))
            ->assertOk()->assertSee('DTPL-')->assertSee('₹1,11,300')->assertSee('Download PDF');
    }

    public function test_print_view_needs_login(): void
    {
        $q = Quote::create(['client_name' => 'X', 'arrival_date' => '2027-02-01', 'stays' => [], 'days' => []]);
        $this->get(route('quotes.print', $q))->assertRedirect();
    }

    public function test_admin_pages_load(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $this->get('/admin/company-settings')->assertOk()->assertSee('Diganta Travels');
        foreach (['quotes', 'hotels', 'day-blocks', 'route-presets', 'content-items', 'places', 'users'] as $r) {
            $this->get("/admin/{$r}")->assertOk();
            $this->get("/admin/{$r}/create")->assertOk();
        }
    }

    public function test_staff_cannot_open_content_library(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->get('/admin/quotes/create')->assertOk();
        $this->get('/admin/hotels')->assertForbidden();
    }

    public function test_choosing_a_route_fills_days_and_hotels_in_the_form(): void
    {
        $this->actingAs(User::factory()->create());
        $p = RoutePreset::where('name', 'like', '6N · Port Blair 4N%')->firstOrFail();

        $lw = Livewire::test(CreateQuote::class)
            ->set('data.client_name', 'Form Test')
            ->set('data.arrival_date', '2027-03-10')
            ->set('data.route_preset_id', $p->id)
            ->set('data.amount', 26000);

        $days = array_values($lw->get('data.days'));
        $this->assertSame('pb_baratang', $days[5]['code']);
        $this->assertCount(7, $days);

        $lw->call('create')->assertHasNoFormErrors();
        $q = Quote::where('client_name', 'Form Test')->firstOrFail();
        $this->assertCount(7, $q->days);
        $this->assertNotEmpty($q->hotels[0]['hotel_ids']);
        $this->assertSame('AC Room', $q->hotels[0]['room']);
    }
}
