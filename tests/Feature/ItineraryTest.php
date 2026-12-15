<?php

namespace Tests\Feature;

use App\Filament\Resources\Quotes\Pages\CreateQuote;
use App\Filament\Resources\Quotes\Pages\EditQuote;
use App\Models\DayBlock;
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
        $user = User::factory()->create(['is_admin' => false, 'name' => 'Yogesh Kumar', 'phone' => '+91 90000 11111']);
        $this->actingAs($user);
        $p = RoutePreset::where('name', 'like', '6N · Port Blair 3N%')->firstOrFail();
        $b = app(ItineraryBuilder::class);
        $q = Quote::create([
            'client_name' => 'Test Family', 'adults' => 4, 'children' => 2, 'arrival_date' => '2027-01-03',
            'stays' => $p->stays, 'addons' => $p->addons, 'category' => 'deluxe',
            'hotels' => array_map(fn ($h) => ['meal_plan' => 'map'] + $h, $b->hotels($p->stays, 'deluxe')),
            'days' => $b->days($p->stays, $p->addons)['days'],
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
        $this->assertContains('Ferry tickets included', array_column($data['badges'], 'label'));

        $this->actingAs($user)->get(route('quotes.print', $q))
            ->assertOk()->assertSee('DTPL-YK'.now()->format('y').'-50001')->assertSee('₹1,11,300')->assertSee('Download PDF')
            ->assertSee('Ferry tickets included')
            ->assertSee('Call Yogesh Kumar', false)->assertSee('+91 90000 11111')->assertDontSee('Binoy')
            ->assertDontSee('Ajay Kumar')->assertDontSee('Start:')->assertDontSee('<th>Main sights</th>', false)->assertDontSee('>Notes<', false);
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
        $this->get('/admin/image-settings')->assertOk()->assertSee('1200 × 430 px');
        $this->get('/admin/day-blocks/'.DayBlock::first()->id.'/edit')->assertOk();
        $this->get('/admin/sights/'.\App\Models\Sight::first()->id.'/edit')->assertOk()->assertSee('Select automatically');
        $this->get('/admin/users/'.$admin->id.'/edit')->assertOk();
        foreach (['quotes', 'hotels', 'day-blocks', 'route-presets', 'content-items', 'places', 'users', 'sights', 'activities', 'complimentary-activities'] as $r) {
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
            ->set('data.departure_date', '2027-03-16')
            ->set('data.total_nights', 6)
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

    public function test_quote_numbers_use_staff_initials_and_run_from_50001(): void
    {
        $this->assertSame('YK', User::initialsFor('Mr. Yogesh Kumar'));
        $this->assertSame('AJ', User::initialsFor('Ajay'));
        $this->assertSame('BB', User::initialsFor('Binoy  Baraik'));
        $yy = now()->format('y');
        $yk = User::factory()->create(['name' => 'Yogesh Kumar']);
        $aj = User::factory()->create(['name' => 'Ajay', 'code' => 'ak']);
        $this->actingAs($yk);
        $a = Quote::create(['client_name' => 'A', 'arrival_date' => '2027-02-01', 'stays' => [], 'days' => []]);
        $this->actingAs($aj);
        $b = Quote::create(['client_name' => 'B', 'arrival_date' => '2027-02-01', 'stays' => [], 'days' => []]);
        $this->assertSame("DTPL-YK{$yy}-50001", $a->quote_no);
        $this->assertSame("DTPL-AK{$yy}-50002", $b->quote_no);
    }

    public function test_dates_nights_and_child_ages_are_checked(): void
    {
        $this->actingAs(User::factory()->create());
        $six = RoutePreset::where('name', 'like', '6N · Port Blair 3N%')->firstOrFail();
        $base = fn () => Livewire::test(CreateQuote::class)
            ->set('data.client_name', 'Check')->set('data.amount', 20000)
            ->set('data.arrival_date', '2026-12-11')->set('data.departure_date', '2026-12-15');

        // 4 nights by the dates: 6-night routes are not offered, and 2+1+1 default nights pass.
        $lw = $base();
        $this->assertArrayNotHasKey($six->id, $lw->instance()->form->getComponent('route_preset_id')->getOptions());
        $lw->call('create')->assertHasNoFormErrors();

        // Custom nights that do not match the dates are refused.
        $base()->set('data.stays', [['place_id' => 1, 'nights' => 3], ['place_id' => 2, 'nights' => 3]])
            ->call('create')->assertHasFormErrors(['stays']);

        // Departure before arrival is refused.
        $base()->set('data.departure_date', '2026-12-10')->call('create')->assertHasFormErrors(['departure_date']);

        // Child ages: below 18 and one per child.
        $base()->set('data.children', 2)->set('data.children_ages', '8, 12')->call('create')->assertHasFormErrors(['children_ages']);
        $base()->set('data.children', 2)->set('data.children_ages', '8')->call('create')->assertHasFormErrors(['children_ages']);
        $base()->set('data.children', 2)->set('data.children_ages', '8, 5')->call('create')->assertHasNoFormErrors();
    }

    public function test_route_locks_nights_and_buttons_save(): void
    {
        $this->actingAs(User::factory()->create());
        $p = RoutePreset::where('name', 'like', '6N · Port Blair 3N%')->firstOrFail();
        $lw = Livewire::test(CreateQuote::class)
            ->set('data.client_name', 'Locked')->set('data.amount', 20000)
            ->set('data.arrival_date', '2027-03-10')->set('data.departure_date', '2027-03-16')->set('data.total_nights', 6)
            ->set('data.route_preset_id', $p->id);
        $this->assertTrue($lw->instance()->form->getComponent('stays')->isDisabled());
        $lw->callAction('createTop')->assertHasNoFormErrors();
        $q = Quote::where('client_name', 'Locked')->firstOrFail();
        $this->assertSame(6, $q->nights());
        $this->assertSame(6, $q->total_nights);
        $this->assertSame('2027-03-16', $q->departure_date->toDateString());

        Livewire::test(EditQuote::class, ['record' => $q->getRouteKey()])
            ->set('data.client_name', 'Locked 2')->set('data.children', null)->set('data.paid', null)
            ->callAction('saveTop')->assertHasNoFormErrors();
        $this->assertSame('Locked 2', $q->fresh()->client_name);
        $this->assertSame(0, (int) $q->fresh()->children);
    }

    private function quoteFor(User $u, array $extra = []): Quote
    {
        $this->actingAs($u);
        $p = RoutePreset::where('name', 'like', '6N · Port Blair 3N%')->firstOrFail();
        $b = app(ItineraryBuilder::class);

        return Quote::create(array_merge([
            'client_name' => 'Guest of '.$u->name, 'adults' => 2, 'stays' => $p->stays, 'total_nights' => 6,
            'category' => 'deluxe', 'hotels' => $b->hotels($p->stays, 'deluxe'), 'days' => $b->days($p->stays, $p->addons)['days'],
            'price_basis' => 'per_person', 'amount' => 20000, 'gst_pct' => 5,
        ], $extra));
    }

    public function test_only_the_maker_edits_others_view_and_own_come_first(): void
    {
        $yk = User::factory()->create(['name' => 'Yogesh Kumar', 'phone' => '+91 90000 11111']);
        $aj = User::factory()->create(['name' => 'Ajay Das', 'phone' => '+91 90000 22222']);
        $mine = $this->quoteFor($yk);
        $theirs = $this->quoteFor($aj);

        $this->actingAs($yk);
        $this->get("/admin/quotes/{$mine->id}/edit")->assertOk();
        $this->get("/admin/quotes/{$theirs->id}/edit")->assertForbidden();
        $this->get("/admin/quotes/{$theirs->id}")->assertOk()->assertSee('Made by Ajay Das');
        $this->get(route('quotes.print', $theirs))->assertOk()->assertSee('Call Ajay Das', false);
        Livewire::test(\App\Filament\Resources\Quotes\Pages\ListQuotes::class)
            ->assertCanSeeTableRecords([$mine, $theirs], inOrder: true);
        $this->actingAs($aj);
        Livewire::test(\App\Filament\Resources\Quotes\Pages\ListQuotes::class)
            ->assertCanSeeTableRecords([$theirs, $mine], inOrder: true);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get("/admin/quotes/{$theirs->id}/edit")->assertOk();
    }

    public function test_itinerary_without_dates_meals_per_place_sights_and_notes(): void
    {
        $u = User::factory()->create(['name' => 'Yogesh Kumar', 'phone' => '9000011111']);
        $q = $this->quoteFor($u, ['notes' => "Honeymoon decoration on Day 2\nCake on arrival", 'min_pax' => 4, 'option_b_amount' => 30000]);
        $hotels = $q->hotels;
        $hotels[0]['meal_plan'] = 'ep';   // Port Blair: room only
        $hotels[1]['meal_plan'] = 'map';  // Havelock: breakfast + dinner
        $q->update(['hotels' => $hotels]);

        $data = app(BookingData::class)->for($q->fresh());
        $this->assertFalse($data['trip']['dated']);
        $this->assertSame('', $data['days'][0]['date']);
        $this->assertSame('', $data['days'][0]['meals']);            // arrival night in Port Blair, room only
        $this->assertSame('', $data['days'][1]['meals']);            // morning after a room-only night
        $havelockDay = collect($data['days'])->firstWhere('stay', 'Havelock');
        $this->assertSame('D', $havelockDay['meals']);              // first Havelock night: dinner
        $this->assertSame('No meals (room only)', $data['hotels'][0]['meal']);

        // Breakfast + Lunch plan: lunch on the days at that hotel, no dinner.
        $bl = array_map(fn ($h) => [...$h, 'meal_plan' => 'bl'], $hotels);
        $q2 = $this->quoteFor($u, ['hotels' => $bl]);
        $d2 = app(BookingData::class)->for($q2);
        $this->assertSame('L', $d2['days'][0]['meals']);
        $this->assertSame('BL', $d2['days'][1]['meals']);
        $this->assertSame('Breakfast & Lunch', $d2['hotels'][0]['meal']);
        $this->assertContains('Dinners', $d2['excluded']);
        $this->assertNotSame('', $data['days'][0]['hotel']);
        $this->assertSame('https://wa.me/919000011111', $data['company']['whatsapp_url']);

        // Afternoon / Evening lines give way to the chosen sights.
        $arrival = $data['days'][0]['timeline'];
        $this->assertSame(['Arrival', 'Main sights'], array_column($arrival, 't'));
        $this->assertSame("Cellular Jail, Corbyn's Cove Beach", $arrival[1]['a']);

        // Each day has its own main sights, activities and note.
        $days = $q->days;
        $days[1]['activities'] = [(string) \App\Models\Sight::where('name', 'Sea Walk')->value('id')];
        $days[1]['note'] = 'Candle-light dinner tonight';
        $q->update(['days' => $days]);
        $day2 = app(BookingData::class)->for($q->fresh())['days'][1];
        $this->assertSame(['Sea Walk'], $day2['activities']);
        $this->assertContains(['t' => 'Activities', 'a' => 'Sea Walk'], $day2['timeline']);
        $this->assertSame(['t' => 'Note', 'a' => 'Candle-light dinner tonight'], end($day2['timeline']));

        $this->actingAs($u)->get(route('quotes.print', $q))->assertOk()
            ->assertSee('6 Nights / 7 Days')->assertSee('Honeymoon decoration on Day 2')->assertSee('>Notes<', false)
            ->assertSee('Day 7 · Port Blair airport')->assertDontSee('<th>Day</th><th>Date</th>', false)
            ->assertDontSee('Option B')->assertDontSee('minimum 4 guests');   // both fields were removed
    }

    public function test_total_nights_required_without_dates_and_frozen_with_dates(): void
    {
        $this->actingAs(User::factory()->create());
        $lw = Livewire::test(CreateQuote::class)->set('data.client_name', 'No dates')->set('data.amount', 20000)
            ->set('data.total_nights', null);
        $lw->call('create')->assertHasFormErrors(['total_nights']);

        $lw = Livewire::test(CreateQuote::class)->set('data.client_name', 'Dated')->set('data.amount', 20000)
            ->set('data.arrival_date', '2026-12-11')->set('data.departure_date', '2026-12-15');
        $this->assertSame(4, (int) $lw->get('data.total_nights'));
        $this->assertTrue($lw->instance()->form->getComponent('total_nights')->isDisabled());

        // Main sights, activities and a note on a day can be changed and are saved separately.
        $days = $lw->get('data.days');
        $first = array_key_first($days);
        $this->assertNotEmpty($days[$first]['sights']);
        $this->assertSame([], $days[$first]['activities']);
        $walk = (string) \App\Models\Sight::where('name', 'Sea Walk')->value('id');
        $lw->set("data.days.{$first}.sights", [])->set("data.days.{$first}.activities", [$walk])
            ->set("data.days.{$first}.note", 'Bring swimwear')->call('create')->assertHasNoFormErrors();
        $saved = array_values(Quote::where('client_name', 'Dated')->first()->days)[0];
        $this->assertSame([], $saved['sights']);
        $this->assertEquals([$walk], $saved['activities']);
        $this->assertSame('Bring swimwear', $saved['note']);
    }

    public function test_complimentary_activities_page(): void
    {
        $u = User::factory()->create(['name' => 'Yogesh Kumar', 'phone' => '9000011111']);
        $q = $this->quoteFor($u);

        // None marked: no extra page.
        $this->actingAs($u)->get(route('quotes.print', $q))->assertOk()
            ->assertSee('8 pages')->assertDontSee('Complimentary activities');

        // A complimentary activity needs a photo.
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Livewire::test(\App\Filament\Resources\Activities\Pages\CreateActivity::class)
            ->set('data.name', 'Free kayak')->set('data.is_complimentary', true)
            ->call('create')->assertHasFormErrors(['photo']);
        Livewire::test(\App\Filament\Resources\ComplimentaryActivities\Pages\CreateComplimentaryActivity::class)
            ->set('data.name', 'Free kayak')->call('create')->assertHasFormErrors(['photo']);

        // Each section lists only its own kind.
        Livewire::test(\App\Filament\Resources\Sights\Pages\ListSights::class)
            ->assertCountTableRecords(\App\Models\Sight::where('type', 'sight')->count())
            ->assertCanNotSeeTableRecords(\App\Models\Sight::where('type', 'activity')->get());
        Livewire::test(\App\Filament\Resources\ComplimentaryActivities\Pages\ListComplimentaryActivities::class)
            ->assertCountTableRecords(0);

        \App\Models\Sight::where('name', 'Jet Skiing')->update([
            'is_complimentary' => true, 'photo' => 'uploads/activities/jet.jpg', 'description' => '10-minute ride at Havelock',
        ]);
        \App\Models\Sight::where('name', 'Sea Walk')->update(['is_complimentary' => true, 'photo' => 'uploads/activities/walk.jpg']);
        $this->get('/admin/complimentary-activities')->assertOk()->assertSee('Jet Skiing');

        // Marked in the library but not given on this itinerary: no page.
        $this->actingAs($u)->get(route('quotes.print', $q))->assertOk()->assertSee('8 pages')->assertDontSee('Complimentary activities');

        // Switching it on in the quote ticks all of them; staff keep only Jet Skiing.
        $jet = (string) \App\Models\Sight::where('name', 'Jet Skiing')->value('id');
        $lw = Livewire::test(EditQuote::class, ['record' => $q->getRouteKey()])->set('data.complimentary', true);
        $this->assertEqualsCanonicalizing([$jet, (string) \App\Models\Sight::where('name', 'Sea Walk')->value('id')], $lw->get('data.complimentary_ids'));
        $lw->set('data.complimentary_ids', [])->call('save')->assertHasFormErrors(['complimentary_ids']);
        $lw->set('data.complimentary_ids', [$jet])->call('save')->assertHasNoFormErrors();

        $this->get(route('quotes.print', $q))->assertOk()
            ->assertDontSee('Sea Walk')
            ->assertSee('9 pages')->assertSee('Complimentary activities')->assertSee('Jet Skiing')
            ->assertSee('10-minute ride at Havelock')->assertSee('uploads/activities/jet.jpg')
            ->assertSee('Quote '.$q->quote_no.' · 9 / 9', false)
            // Right after the day-by-day plan (pages 3-4), before hotels.
            ->assertSeeInOrder(['Day-by-day plan', 'Complimentary activities', 'Quote '.$q->quote_no.' · 5 / 9', 'Hotels & ferries'], false);
    }

    public function test_contact_is_always_the_maker_and_night_counts_match(): void
    {
        // A maker without a mobile: still their name, never another team member.
        $u = User::factory()->create(['name' => 'Priya Sen', 'phone' => null]);
        $q = $this->quoteFor($u);
        $html = $this->actingAs($u)->get(route('quotes.print', $q))->assertOk()
            ->assertSee('Priya Sen')->assertDontSee('Ajay Kumar')->assertDontSee('Binoy')->getContent();

        // Every count in the PDF agrees: 6 nights / 7 days, PB 3 + HL 2 + Neil 1.
        $data = app(BookingData::class)->for($q->fresh());
        $this->assertSame(6, $data['trip']['nights']);
        $this->assertSame(7, $data['trip']['days']);
        $this->assertSame(6, array_sum(array_column($data['trip']['route'], 'nights')));
        $this->assertSame(6, array_sum(array_column($data['hotels'], 'count')));
        $this->assertContains('AC rooms, 6 nights', array_column($data['badges'], 'label'));
        $this->assertStringContainsString('6 Nights / 7 Days', $html);

        // A day plan that does not match the nights cannot be saved.
        $lw = Livewire::test(EditQuote::class, ['record' => $q->getRouteKey()]);
        $days = $lw->get('data.days');
        array_pop($days);
        $lw->set('data.days', $days)->call('save')->assertHasFormErrors(['days']);

        $lw = Livewire::test(EditQuote::class, ['record' => $q->getRouteKey()]);
        $days = array_values($lw->get('data.days'));
        $days[1]['code'] = 'hl_elephant';   // a Port Blair night moved to Havelock
        $lw->set('data.days', $days)->call('save')->assertHasFormErrors(['days']);

        // The untouched plan saves.
        Livewire::test(EditQuote::class, ['record' => $q->getRouteKey()])->call('save')->assertHasNoFormErrors();
    }

    public function test_included_and_not_included_follow_the_itinerary(): void
    {
        $u = User::factory()->create(['name' => 'Yogesh Kumar', 'phone' => '9000011111']);
        $q = $this->quoteFor($u);
        $data = app(BookingData::class)->for($q);
        $this->assertContains('Private ferries Port Blair – Havelock – Neil – Port Blair (Nautika / Green Ocean, subject to seats)', $data['included']);
        $this->assertContains('Cellular Jail entry and Light & Sound Show tickets', $data['included']);
        $this->assertSame([], $data['child_charges']);
        $this->assertEmpty(array_filter($data['included'], fn ($l) => str_starts_with($l, 'Complimentary')));

        // Port Blair + Havelock only: the ferry line names only that route.
        $p = RoutePreset::where('name', 'like', '3N%')->firstOrFail();
        $b = app(ItineraryBuilder::class);
        $short = $this->quoteFor($u, ['stays' => array_values(array_filter($p->stays, fn ($s) => $s['nights'] > 0)), 'total_nights' => 3,
            'days' => $b->days(array_values(array_filter($p->stays, fn ($s) => $s['nights'] > 0)), [])['days']]);
        $ferryLines = array_values(array_filter(app(BookingData::class)->for($short)['included'], fn ($l) => str_contains($l, 'ferries')));
        $this->assertSame(['Private ferries Port Blair – Havelock – Port Blair (Nautika / Green Ocean, subject to seats)'], $ferryLines);

        // No Cellular Jail on any day: no Cellular Jail tickets.
        $days = $q->days;
        foreach ($days as &$d) {
            $d['sights'] = array_values(array_diff($d['sights'], [(string) \App\Models\Sight::where('name', 'Cellular Jail')->value('id')]));
        }
        unset($d);
        $q->update(['days' => $days]);
        $this->assertNotContains('Cellular Jail entry and Light & Sound Show tickets', app(BookingData::class)->for($q->fresh())['included']);

        // Complimentary activities given on the itinerary are listed as included.
        \App\Models\Sight::whereIn('name', ['Jet Skiing', 'Sea Walk'])->update(['is_complimentary' => true, 'photo' => 'uploads/activities/x.jpg']);
        $ids = \App\Models\Sight::whereIn('name', ['Jet Skiing', 'Sea Walk'])->orderBy('sort')->pluck('id')->map(fn ($i) => (string) $i)->all();
        $q->update(['complimentary' => true, 'complimentary_ids' => $ids]);
        $this->assertContains('Complimentary: Jet Skiing, Sea Walk', app(BookingData::class)->for($q->fresh())['included']);

        // Children: the child charges print.
        $q->update(['children' => 2, 'children_ages' => '8, 4']);
        $this->assertCount(3, app(BookingData::class)->for($q->fresh())['child_charges']);
        $this->actingAs($u)->get(route('quotes.print', $q))->assertOk()
            ->assertSee('Child charges')->assertSee('Below 2 years: no charges for ferry, hotel or car.')
            ->assertSee('2 to 5 years: ferry tickets are charged. No hotel or car charges.')->assertSee('Above 5 years: all charges apply.');
    }
}
