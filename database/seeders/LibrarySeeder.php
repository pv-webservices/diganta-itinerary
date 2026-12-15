<?php

namespace Database\Seeders;

use App\Models\ContentItem;
use App\Models\DayBlock;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\RoutePreset;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Content library seeded from Diganta's past itineraries (12 files, 2026)
 * and the approved 8-page template. Everything here is editable in the admin panel.
 */
class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $pb = Place::updateOrCreate(['name' => 'Port Blair'], ['short_name' => 'Sri Vijaya Puram', 'sort' => 1]);
        $hl = Place::updateOrCreate(['name' => 'Havelock'], ['short_name' => 'Swaraj Dweep', 'sort' => 2]);
        $neil = Place::updateOrCreate(['name' => 'Neil'], ['short_name' => 'Shaheed Dweep', 'sort' => 3]);

        $this->hotels($pb->id, $hl->id, $neil->id);
        $this->days($pb->id, $hl->id, $neil->id);
        $this->presets($pb->id, $hl->id, $neil->id);
        $this->content();
        $this->settings();
        $this->call(SightSeeder::class);
        $this->call(ContentLinksSeeder::class);
    }

    private function hotels(int $pb, int $hl, int $neil): void
    {
        $list = [
            // Categories as given by Diganta on 9 Dec 2026
            'standard' => [
                $pb => ['Katchal Inn', 'SRM Grand', 'Western Park', 'Hotel Costa Land'],
                $hl => ['Radhakrishna Hotel', 'Orchid Villa', 'Gourav Hotel'],
                $neil => ['Amulya Hotel', 'Highness Sea Rock'],
            ],
            'deluxe' => [
                $pb => ['Ocean Cliff', 'Hotel Bay Walk', 'Da Bay Inn', 'Ariees Grand', 'Bay Leaf Inn'],
                $hl => ['MJ Resort', 'Radhakrishna Resort', 'White Coral Beach Resort', 'Havelock Exotic Beach Resort', 'Holiday N Holiday Beach Resort'],
                $neil => ['Coral Garden Resort', 'Tango Beach Resort'],
            ],
            'superior' => [
                $pb => ['Sea Shell', 'Sea Shell Coral Cove'],
                $hl => ['Sea Shell', 'Sea Shell Samssara', 'Aquays Hotels & Resorts'],
                $neil => ['Sea Shell', 'Sea Shell Samssara', 'Aquays Hotels & Resorts'],
            ],
            // Used in past itineraries but not in the category list yet
            'uncategorised' => [
                $hl => ['De Havelock Queen', 'Lemon Grass Resort'],
                $neil => ['Hotel Exotica Square', 'Exotica Beach Resort', 'Seven Seas Dream Castle'],
            ],
        ];
        foreach ($list as $cat => $byPlace) {
            foreach ($byPlace as $placeId => $names) {
                foreach ($names as $i => $name) {
                    Hotel::updateOrCreate(
                        ['place_id' => $placeId, 'name' => $name],
                        ['category' => $cat, 'sort' => $i + 1, 'room_types' => ['AC Room', 'Deluxe Room']]
                    );
                }
            }
        }
    }

    private function days(int $pb, int $hl, int $neil): void
    {
        $ferry = fn ($a, $b) => [['from' => $a, 'to' => $b]];
        $blocks = [
            ['arrival_pb', 'Arrival + Port Blair city tour', 'Arrival · Port Blair', "Cellular Jail, Corbyn's Cove, Light & Sound Show", 'On arrival', false, [
                ['t' => 'Arrival', 'a' => 'Pickup at Port Blair airport and transfer to hotel'],
                ['t' => 'Afternoon', 'a' => "Cellular Jail and Corbyn's Cove Beach"],
                ['t' => 'Evening', 'a' => 'Light & Sound Show at Cellular Jail (tickets included)'],
            ], 'Share your flight number. Keep original photo ID handy for Cellular Jail entry.', $pb, null, [], 'd1.jpg'],

            ['pb_ross_northbay', 'Ross & North Bay excursion', 'Ross & North Bay Island', 'Boat trip to North Bay and historic Ross Island', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Shared boat to North Bay Island: coral views, snorkelling and scuba (own cost)'],
                ['t' => 'Afternoon', 'a' => 'Ross Island (Netaji Subhash Chandra Bose Dweep): British-era ruins, deer and scenic trails'],
                ['t' => '4:00 – 5:00 PM', 'a' => 'Return to Port Blair hotel'],
            ], 'Boats run as per weather and port rules. Water sports are paid at the counter.', $pb, null, ['Ross & North Bay Island boat tickets (shared boat)'], 'c_deer.jpg'],

            ['pb_baratang', 'Baratang limestone caves day trip', 'Baratang day trip', 'Jarawa forest drive, limestone caves by speedboat', '3:00 – 6:00 AM', true, [
                ['t' => '3:00 – 6:00 AM', 'a' => 'Early pickup for Baratang with packed breakfast. Exact time shared the evening before'],
                ['t' => 'Morning', 'a' => 'Convoy drive through the Jarawa Reserve Forest, then a high-speed boat to the Limestone Caves (boat ticket included)'],
                ['t' => 'Afternoon', 'a' => 'Return by the afternoon convoy, reach Port Blair hotel around 4:00 PM'],
            ], 'Original photo ID needed for the forest permit. Photos and stopping inside the Jarawa reserve are not allowed by law.', $pb, null, ['Baratang Limestone Cave boat ticket'], 'd2.jpg'],

            ['pb_leisure', 'Port Blair leisure day', 'Port Blair · leisure', 'Free day in Port Blair', 'Free day', false, [
                ['t' => 'Day', 'a' => 'Free for leisure or optional tours (Chidiya Tapu, Mount Harriet, shopping), at own cost'],
            ], 'Ask your tour manager about optional tours and car rates.', $pb, null, [], 'g2.jpg'],

            ['pb_hl_radhanagar', 'Port Blair to Havelock + Radhanagar', 'Port Blair → Havelock', 'Ferry to Havelock, Radhanagar Beach', '5:00 – 6:00 AM', true, [
                ['t' => '5:00 – 6:00 AM', 'a' => 'Hotel check-out with packed breakfast, transfer to jetty'],
                ['t' => 'Morning', 'a' => 'Private ferry to Havelock (Swaraj Dweep), transfer to hotel'],
                ['t' => 'Afternoon', 'a' => "Radhanagar Beach, one of Asia's best-known beaches. Stay for sunset"],
            ], 'Ferry tickets need original ID for every guest. Keep valuables in hand luggage.', $hl, $ferry('Port Blair', 'Havelock'), [], 'd3.jpg'],

            ['pb_hl_radhanagar_kalapathar', 'Port Blair to Havelock + Kalapathar + Radhanagar', 'Port Blair → Havelock', 'Ferry to Havelock, Kalapathar and Radhanagar beaches', '5:00 – 6:00 AM', true, [
                ['t' => '5:00 – 6:00 AM', 'a' => 'Hotel check-out with packed breakfast, transfer to jetty'],
                ['t' => 'Morning', 'a' => 'Private ferry to Havelock (Swaraj Dweep), transfer to hotel'],
                ['t' => 'Afternoon', 'a' => 'Kalapathar Beach, then Radhanagar Beach for sunset'],
            ], 'Ferry tickets need original ID for every guest. Keep valuables in hand luggage.', $hl, $ferry('Port Blair', 'Havelock'), [], 'd3.jpg'],

            ['hl_elephant_kalapathar', 'Havelock: Elephant Beach + Kalapathar', 'Havelock', 'Elephant Beach by speedboat, Kalapathar Beach', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Elephant Beach by shared high-speed boat (boat ticket included)'],
                ['t' => 'Afternoon', 'a' => 'Kalapathar Beach for a relaxed evening'],
            ], 'Water sports at Elephant Beach are paid at the counter. Carry swimwear, a towel and cash.', $hl, null, ['Elephant Beach boat ticket (shared boat)'], 'd4.jpg'],

            ['hl_elephant', 'Havelock: Elephant Beach + leisure', 'Havelock', 'Elephant Beach by speedboat', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Elephant Beach by shared high-speed boat (boat ticket included)'],
                ['t' => 'Afternoon', 'a' => 'Free for leisure'],
            ], 'Water sports at Elephant Beach are paid at the counter. Carry swimwear, a towel and cash.', $hl, null, ['Elephant Beach boat ticket (shared boat)'], 'd4.jpg'],

            ['hl_kalapathar', 'Havelock: Kalapathar + leisure', 'Havelock', 'Kalapathar Beach, free time', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Kalapathar Beach'],
                ['t' => 'Afternoon', 'a' => 'Free for leisure'],
            ], 'Sunrise at Kalapathar is worth an early start.', $hl, null, [], 'g1.jpg'],

            ['hl_leisure', 'Havelock leisure day', 'Havelock · leisure', 'Free day in Havelock', 'Free day', false, [
                ['t' => 'Day', 'a' => 'Free for leisure, water sports or scuba diving (own cost)'],
            ], 'Book scuba a day ahead; your tour manager can help.', $hl, null, [], 'g1.jpg'],

            ['hl_neil', 'Havelock to Neil + Bharatpur + Laxmanpur', 'Havelock → Neil', 'Ferry to Neil, Bharatpur Beach, Laxmanpur sunset', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Hotel check-out, private ferry to Neil (Shaheed Dweep), transfer to hotel'],
                ['t' => 'Afternoon', 'a' => 'Bharatpur Beach: calm water, glass-bottom boat and snorkelling (own cost)'],
                ['t' => 'Sunset', 'a' => 'Laxmanpur Beach sunset point'],
            ], 'Neil has few ATMs and weak card signal. Carry enough cash.', $neil, $ferry('Havelock', 'Neil'), [], 'd5.jpg'],

            ['neil_naturalbridge', 'Neil: Natural Bridge + leisure', 'Neil', 'Natural Bridge, free time', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Natural Bridge, a sea-carved rock arch (best seen at low tide)'],
                ['t' => 'Afternoon', 'a' => 'Free for leisure'],
            ], 'Wear shoes with grip at Natural Bridge; the rocks are slippery.', $neil, null, [], 'c_palm.jpg'],

            ['neil_leisure', 'Neil leisure day', 'Neil · leisure', 'Free day in Neil', 'Free day', false, [
                ['t' => 'Day', 'a' => 'Free for leisure on the quiet beaches of Neil'],
            ], 'Cycles and scooters can be hired locally (own cost).', $neil, null, [], 'c_palm.jpg'],

            ['neil_pb_naturalbridge', 'Neil: Natural Bridge, back to Port Blair + Sagarika', 'Neil → Port Blair', 'Natural Bridge, ferry back, Sagarika shopping', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Natural Bridge, a sea-carved rock arch (best seen at low tide)'],
                ['t' => 'Afternoon', 'a' => 'Hotel check-out, private ferry to Port Blair, transfer to hotel'],
                ['t' => 'Evening', 'a' => 'Souvenir shopping at Sagarika Emporium'],
            ], 'Wear shoes with grip at Natural Bridge; the rocks are slippery.', $pb, $ferry('Neil', 'Port Blair'), [], 'd6.jpg'],

            ['neil_pb', 'Neil back to Port Blair + Sagarika', 'Neil → Port Blair', 'Ferry back, Sagarika shopping', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Hotel check-out, private ferry to Port Blair, transfer to hotel'],
                ['t' => 'Evening', 'a' => 'Souvenir shopping at Sagarika Emporium'],
            ], 'Keep ferry tickets and ID in hand luggage.', $pb, $ferry('Neil', 'Port Blair'), [], 'd6.jpg'],

            ['hl_pb', 'Havelock back to Port Blair + Sagarika', 'Havelock → Port Blair', 'Ferry back, Sagarika shopping', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Hotel check-out, private ferry to Port Blair, transfer to hotel'],
                ['t' => 'Evening', 'a' => 'Souvenir shopping at Sagarika Emporium'],
            ], 'Keep ferry tickets and ID in hand luggage.', $pb, $ferry('Havelock', 'Port Blair'), [], 'd6.jpg'],

            ['hl_neil_daytrip_pb', 'Havelock to Port Blair via Neil day visit', 'Havelock → Neil → Port Blair', 'Neil day visit: Bharatpur, Laxmanpur, Natural Bridge', 'After breakfast', false, [
                ['t' => 'Morning', 'a' => 'Hotel check-out, ferry to Neil around 8:15 – 9:25 AM'],
                ['t' => 'Day', 'a' => 'Bharatpur Beach (water sports own cost), Laxmanpur Beach and Natural Bridge'],
                ['t' => '4:15 PM', 'a' => 'Ferry to Port Blair, transfer to hotel'],
                ['t' => 'Evening', 'a' => 'Souvenir shopping at Sagarika Emporium'],
            ], 'Luggage travels with you all day; keep a small day bag.', $pb, [['from' => 'Havelock', 'to' => 'Neil'], ['from' => 'Neil', 'to' => 'Port Blair']], [], 'd5.jpg'],

            ['departure', 'Departure', 'Departure', 'Airport drop', 'As per flight', false, [
                ['t' => 'Morning', 'a' => 'Breakfast, hotel check-out'],
                ['t' => 'As per flight', 'a' => 'Drop at Port Blair airport. Tour ends with memories of Andaman'],
            ], 'Hotel check-out is 7:30 – 8:30 AM. Pickup time is planned from your flight time.', null, null, [], 'd7.jpg'],
        ];

        foreach ($blocks as $i => [$code, $name, $route, $short, $start, $early, $timeline, $tip, $stay, $ferries, $inc, $photo]) {
            DayBlock::updateOrCreate(['code' => $code], [
                'name' => $name, 'route' => $route, 'short' => $short, 'start' => $start,
                'early_start' => $early, 'timeline' => $timeline, 'tip' => $tip,
                'stay_place_id' => $stay, 'ferries' => $ferries, 'inclusions' => $inc,
                'photo' => $photo, 'sort' => $i + 1,
            ]);
        }
    }

    private function presets(int $pb, int $hl, int $neil): void
    {
        $s = fn ($p, $h, $n) => array_values(array_filter([
            ['place_id' => $pb, 'nights' => $p],
            ['place_id' => $hl, 'nights' => $h],
            $n === null ? null : ['place_id' => $neil, 'nights' => $n],
        ]));
        $presets = [
            ['3N · Port Blair 2N + Havelock 1N + Neil day visit', $s(2, 1, 0), []],
            ['4N · Port Blair 2N + Havelock 1N + Neil 1N', $s(2, 1, 1), []],
            ['5N · Port Blair 3N + Havelock 1N + Neil 1N', $s(3, 1, 1), ['ross_northbay']],
            ['6N · Port Blair 3N + Havelock 2N + Neil 1N', $s(3, 2, 1), ['ross_northbay', 'elephant']],
            ['6N · Port Blair 4N + Havelock 1N + Neil 1N', $s(4, 1, 1), ['ross_northbay', 'baratang']],
            ['6N · Port Blair 2N + Havelock 2N + Neil 2N', $s(2, 2, 2), ['elephant']],
            ['7N · Port Blair 2N + Havelock 3N + Neil 2N', $s(2, 3, 2), ['elephant']],
        ];
        foreach ($presets as $i => [$name, $stays, $addons]) {
            RoutePreset::updateOrCreate(['name' => $name], [
                'title' => 'Heritage, Islands & Hidden Wonders',
                'stays' => $stays, 'addons' => $addons, 'sort' => $i + 1,
            ]);
        }
    }

    private function content(): void
    {
        $items = [
            // Included: sort < 100 comes before the day-specific lines, >= 100 after.
            ['included', 'AC rooms at the hotels listed (or similar), family-wise', null, 'always', 10],
            ['included', '{meals}', null, 'always', 20],
            ['included', 'Private AC car for all transfers and sightseeing as per itinerary', null, 'always', 30],
            ['included', 'Private ferries Port Blair – Havelock – Neil – Port Blair (Nautika / Green Ocean, subject to seats)', null, 'always', 40],
            ['included', 'Cellular Jail entry and Light & Sound Show tickets', null, 'always', 50],
            ['included', 'Airport pickup and drop at Port Blair', null, 'always', 100],

            ['excluded', 'Airfare to and from Port Blair', null, 'always', 10],
            ['excluded', 'Lunches and dinners', null, 'cp', 20],
            ['excluded', 'Lunches', null, 'map', 20],
            ['excluded', 'Dinners', null, 'bl', 20],
            ['excluded', 'All meals (hotels are on room-only basis)', null, 'ep', 20],
            ['excluded', 'Drinks (alcoholic, aerated, mineral water) and snacks unless listed', null, 'always', 30],
            ['excluded', 'Water sports and activities not listed as included', null, 'always', 40],
            ['excluded', 'Car use on leisure time, evenings or outside the itinerary', null, 'always', 50],
            ['excluded', 'Personal costs: tips, laundry, calls, camera fees, insurance', null, 'always', 60],
            ['excluded', 'Hotel supplements for 24 Dec, 31 Dec and 14 Feb', null, 'always', 70],
            ['excluded', 'Extra costs from flight delays, weather, illness or other events outside our control', null, 'always', 80],

            ['pay_locally', 'Water sports (Elephant Beach, Bharatpur Beach)', 'Paid at the counter', 'always', 10],
            ['pay_locally', 'Lunches and dinners', 'Driver stops at good local restaurants', 'cp', 20],
            ['pay_locally', 'Lunches', 'Driver stops at good local restaurants', 'map', 20],
            ['pay_locally', 'Dinners', 'Driver suggests good local restaurants', 'bl', 20],
            ['pay_locally', 'All meals', 'Driver stops at good local restaurants', 'ep', 20],
            ['pay_locally', 'Extra car use (shopping, dinner)', 'Ask the tour manager for the rate', 'always', 30],
            ['pay_locally', 'Camera/video fees at monuments', 'Paid at entry', 'always', 40],

            ['faq', 'Who meets us at the airport?', 'Our driver meets you at arrivals. Driver name and number are sent on WhatsApp before you land.', 'always', 10],
            ['faq', 'Can we change the plan on the day?', 'Yes, if time and tickets allow. Extra car use or tickets are charged.', 'always', 20],
            ['faq', 'What if a ferry is cancelled?', 'Ferries run as per weather and port rules. We move you to the next ferry or a government ferry.', 'always', 30],
            ['faq', 'Are lunch and dinner included?', 'No, only breakfast. Your driver will suggest good places to eat.', 'cp', 40],
            ['faq', 'Are lunch and dinner included?', 'Breakfast and dinner are included at the hotel. Your driver will suggest good places for lunch.', 'map', 40],
            ['faq', 'Is dinner included?', "Breakfast and lunch are included on the hotel's fixed menu. Your driver will suggest good places for dinner.", 'bl', 40],
            ['faq', 'Are meals included?', 'No, the hotels are booked on room-only basis. Your driver will suggest good places to eat.', 'ep', 40],
            ['faq', 'Are all meals included?', "Yes: breakfast, lunch and dinner on the hotel's fixed menu.", 'ap', 40],
            ['faq', 'Is there mobile network and ATM?', 'Port Blair: yes. Havelock and Neil: patchy signal and few ATMs. Carry cash.', 'always', 50],
            ['faq', 'Are water sports included?', 'No. Pay at the counter; the operator decides based on sea conditions.', 'always', 60],
        ];
        foreach ($items as [$type, $text, $detail, $cond, $sort]) {
            ContentItem::updateOrCreate(['type' => $type, 'text' => $text, 'condition' => $cond], ['detail' => $detail, 'sort' => $sort]);
        }
    }

    private function settings(): void
    {
        Setting::put('company', [
            'name' => 'Diganta Travels Pvt. Ltd.',
            'since' => '2009',
            'phone' => '+91 94349 21181', 'phone_tel' => '+919434921181',
            'email' => 'enquiry@digantatravels.com',
            'web' => 'www.digantatravels.com', 'web_url' => 'https://digantatravels.com/',
            'address' => 'Opp. SRM Hotel, Babu Lane, Aberdeen Bazar, Sri Vijaya Puram, Andaman & Nicobar 744101',
            'reviews_rating' => '5.0', 'reviews_count' => '1,147',
            'reviews_url' => 'https://www.google.com/search?kgmid=/g/11hzdf338q&hl=en-IN&q=Diganta+Travels+Pvt.+Ltd.&shem=epsd1,ltae,rimspwouoe&shndl=30&source=sh/x/loc/osrp/m1/3&kgs=f836e26d7441af2c&utm_source=epsd1,ltae,rimspwouoe,sh/x/loc/osrp/m1/3&sei=LDUZa-GhHqqShvcP3Pbu0Ak',
            'instagram' => '@digantatravelspvtltd', 'instagram_url' => 'https://instagram.com/digantatravelspvtltd',
            'facebook_url' => 'https://facebook.com/profile.php?id=61596878025828',
            'whatsapp_url' => 'https://wa.me/919434921181',
            'terms_url' => 'https://digantatravels.com/',
            'tagline' => 'Since 2009 · Deals in B2B & B2C',
            'certified_by' => 'Certified by Andaman Association of Tour Operators',
            'team' => [
                ['name' => 'Mr. Ajay Kumar', 'role' => 'Tour Manager · on-trip help', 'phone' => '+91 94349 21181'],
                ['name' => 'Mr. Binoy Baraik', 'role' => 'Sales Manager · bookings & payments', 'phone' => '+91 96469 69646'],
                ['name' => 'Mr. Jalaluddin', 'role' => 'Managing Director', 'phone' => ''],
            ],
        ]);
        Setting::put('branding', [
            'partners' => ['badge14.png', 'badge17.png', 'badge15.png', 'badge20.png', 'badge26.png', 'badge18.png'],
            'certifications' => ['badge13.png', 'badge14.png', 'badge15.png', 'badge17.png'],
            'ferry_partners' => ['badge18.png', 'badge20.png', 'badge22.png', 'badge24.png', 'badge26.png'],
            'collage' => ['hero.jpg', 'c_deer.jpg', 'd1b.jpg', 'd5.jpg', 'd3.jpg', 'g2.jpg', 'c_palm.jpg'],
            'reviews' => [
                ['text' => 'Splendid experience in Andaman with awesome hospitality.', 'name' => 'Mihir Majumder'],
                ['text' => 'The hotels we stayed in, the food, car service and cruise service was good.', 'name' => 'Anand Lad'],
            ],
        ]);
    }
}
