@php
    /** @var array $b  booking data from App\Services\BookingData */
    $icon = \App\Support\Itinerary::icon(...);
    $img = \App\Support\Itinerary::img(...);
    $inr = \App\Support\Money::inr(...);
    $qr = fn (?string $url) => '<span class="qrph" data-qr="'.e($url).'"></span>';
    $c = $b['company']; $trip = $b['trip']; $price = $b['price']; $guest = $b['guest']; $quote = $b['quote'];
    $contact = $b['contact'];
    $when = $trip['range'] ?: $trip['length'];
    $tel = fn (?string $p) => preg_replace('/[^0-9+]/', '', (string) $p);
    $perPage = 4;
    $dayChunks = array_chunk($b['days'], $perPage);
    $comp = $b['complimentary'] ?? [];
    $hasComp = count($comp) > 0;
    $total = 6 + count($dayChunks) + ($hasComp ? 1 : 0);
    $pComp = 3 + count($dayChunks);
    $pHotels = $pComp + ($hasComp ? 1 : 0);
    $fileName = 'Diganta-Itinerary-'.$quote['no'].'-'.\Illuminate\Support\Str::slug($guest['name']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $fileName }}</title>
@include('itinerary._styles')
<style>
.toolbar{position:fixed;top:0;left:0;right:0;z-index:100;background:#0B245C;color:#fff;display:flex;align-items:center;gap:12px;padding:10px 18px;font:14px/1.3 "Liberation Sans",sans-serif;box-shadow:0 2px 8px rgba(0,0,0,.25)}
.toolbar b{font-weight:600}
.toolbar .sp{flex:1}
.toolbar button,.toolbar a.btn{background:#F9C80E;color:#0B245C;border:0;border-radius:6px;padding:8px 16px;font-weight:700;cursor:pointer;font-size:14px}
.toolbar a.ghost{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.5)}
.toolbar .hint{font-size:12px;color:#C9D3EA}
@media screen{body{background:#5b6478;padding:64px 0 24px}.page{margin:0 auto 18px;box-shadow:0 4px 18px rgba(0,0,0,.35)}}
@media print{.toolbar{display:none}body{background:#fff;padding:0}}
.qrph{display:block}
</style>
</head>
<body>

<div class="toolbar">
  <b>{{ $quote['no'] }}</b> <span>{{ $guest['name'] }} · {{ $when }} · {{ $total }} pages</span>
  <span class="sp"></span>
  <span class="hint">In the print window set Destination to <b style="color:#F9C80E">“Save as PDF”</b>. “Microsoft Print to PDF” removes all clickable links.</span>
  @isset($editUrl)<a class="btn ghost" href="{{ $editUrl }}">Edit</a>@endisset
  <button type="button" onclick="window.print()">Download PDF</button>
</div>

@php
    $header = fn (string $title, string $sub) => '<div class="hd"><img src="'.$img($b['logo_white']).'" alt="Diganta Travels"><div class="ttl"><b>'.e($title).'</b><span>'.e($sub).'</span></div></div>';
    $footer = fn (int $n) => '<div class="ft"><div class="c">'
        .'<a href="tel:'.e($c['phone_tel'] ?? $tel($c['phone'] ?? '')).'">'.$icon('phone').' '.e($c['phone'] ?? '').'</a>'
        .'<a href="mailto:'.e($c['email'] ?? '').'">'.$icon('mail').' '.e($c['email'] ?? '').'</a>'
        .'<a href="'.e($c['web_url'] ?? '').'">'.$icon('globe').' '.e($c['web'] ?? '').'</a>'
        .'</div><div class="pg">Quote '.e($quote['no']).' · '.$n.' / '.$total.'</div></div>'
        .'<img class="wm" src="'.$img($b['logo']).'" alt="">';
    $meals = fn (string $m) => collect(['B', 'L', 'D'])->map(fn ($k) => '<span class="meal'.(str_contains($m, $k) ? '' : ' off').'">'.$k.'</span>')->implode(' ');
@endphp

{{-- ========== PAGE 1 · COVER + SNAPSHOT ========== --}}
<section class="page p1">
  <div class="p1bg"></div>
  <div class="p1top">
    <img class="lg" src="{{ $img($b['logo']) }}" alt="Diganta Travels">
    <div class="q"><b>Quote No. {{ $quote['no'] }}</b><span>Issued {{ $quote['date'] }} · Valid till {{ $quote['valid_till'] }}</span><span class="pf">Specially planned for <b>{{ $guest['name'] }}</b></span></div>
  </div>
  <div class="cl-wrap">
    <div class="collage">
      @foreach ($b['collage'] as $i => $col)<div class="tile t{{ $i + 1 }}" style="background-image:url({{ $img($col) }})"></div>@endforeach
      @include('itinerary._seams')
    </div>
    <div class="rb tl">Welcome</div><div class="rb tr">To</div><div class="rb bl">Nicobar</div><div class="rb br">Andaman</div>
    <div class="since"><b>{{ $c['since'] ?? '' }}</b><span>SINCE</span></div>
  </div>
  <div class="brand">
    <div class="tg">{{ $c['name'] ?? '' }} · {{ $c['tagline'] ?? '' }}</div>
    <h1>Your Trusted Travel Partner</h1>
    <div class="cb">{!! $icon('shield-check') !!} {{ $c['certified_by'] ?? '' }}</div>
  </div>
  <div class="tripband">
    <div class="tb-l">
      <div class="k">YOUR ANDAMAN ITINERARY · {{ strtoupper($trip['package_type']) }}</div>
      <h2>{{ $trip['title'] }}</h2>
      <div class="tchips">
        <span>{!! $icon('sun') !!} {{ $trip['nights'] }} Nights / {{ $trip['days'] }} Days</span>
        @if ($trip['dated'])<span>{!! $icon('calendar') !!} {{ $trip['range'] }}</span>@endif
        <span>{!! $icon('users') !!} {{ $guest['label'] }}</span>
      </div>
      <div class="rt">{!! $icon('route') !!} @foreach ($trip['route'] as $r){{ $r['place'] }} {{ $r['nights'] }}N{!! $loop->last ? '' : ' <i>→</i>' !!} @endforeach</div>
    </div>
    <div class="tb-r">
      <div class="k">PACKAGE PRICE</div>
      <div class="amt">{{ $inr($price['total']) }}</div>
      <div class="sm">{{ $inr($price['base']) }} + GST {{ $price['gst_pct'] }}%<br>Total for {{ $guest['count'] }} guest{{ $guest['count'] == 1 ? '' : 's' }}</div>
      <div class="pn">Pay now (25%) <b>{{ $inr($price['schedule'][0]['amt']) }}</b></div>
    </div>
  </div>
  <div class="incrow">
    @foreach ($b['badges'] as $bd)<div class="bd"><i>{!! $icon($bd['icon']) !!}</i><span>{{ $bd['label'] }}</span></div>@endforeach
    <div class="bd more"><i>{!! $icon('plane-landing') !!}</i><span>Airport pickup & drop</span></div>
  </div>
  <div class="trust">
    <div class="tbx"><div class="tl2">Certified & recognised by</div><div class="lgs">@foreach ($b['certifications'] as $p)<img src="{{ $img($p) }}" alt="">@endforeach</div></div>
    <div class="tbx"><div class="tl2">Our trusted ferry & travel partners</div><div class="lgs">@foreach ($b['ferry_partners'] as $p)<img src="{{ $img($p) }}" alt="">@endforeach</div></div>
  </div>
  <a class="gbar" href="{{ $c['reviews_url'] ?? '#' }}">
    @include('itinerary._google')
    <b class="sc">{{ $c['reviews_rating'] ?? '' }}</b><span class="st">★★★★★</span>
    <span class="ct"><b>{{ $c['reviews_count'] ?? '' }} Google reviews</b> from real travellers</span>
    <span class="btn">Read all reviews ›</span>
  </a>
  @if (filled($contact['phone'] ?? null))
  <div class="help">
    {!! $icon('phone') !!}
    <div><div class="h">Questions or help, before and during the trip? Call {{ $contact['name'] }} · <a href="tel:{{ $contact['tel'] }}">{{ $contact['phone'] }}</a></div></div>
  </div>
  @endif
  {!! $footer(1) !!}
</section>

{{-- ========== PAGE 2 · AT A GLANCE ========== --}}
<section class="page">
  {!! $header('Trip at a glance', $trip['range'] ? $trip['range'].' · '.$trip['length'] : $trip['length']) !!}
  <div class="body">
    <div class="gl-top">
      <div class="map"><img src="{{ $img('map.jpg') }}" alt="Route map"><div class="cap">Not to scale · map data © OpenStreetMap contributors</div></div>
      <div>
        <div class="sec">{!! $icon('route') !!} Your route</div>
        <div class="steps">
          @php $night = 1; @endphp
          @foreach ($trip['route'] as $r)
          <div class="step"><div class="n">{{ $r['nights'] }}N</div><div>
            <div class="p">{{ $r['place'] }}</div>
            <div class="d">Night{{ $r['nights'] > 1 ? 's' : '' }} {{ $night }}@if ($r['nights'] > 1)–{{ $night + $r['nights'] - 1 }}@endif</div>
            <div class="x">{{ collect($b['hotels'])->firstWhere('place', $r['place'])['hotel'] ?? '' }}</div>
          </div></div>
          @php $night += $r['nights']; @endphp
          @endforeach
          <div class="step"><div class="n end">{!! $icon('plane-takeoff') !!}</div><div><div class="p">Departure</div><div class="d">{{ $trip['end'] ?: 'Day '.$trip['days'] }} · Port Blair airport</div></div></div>
        </div>
      </div>
    </div>
    <div class="sec" style="margin-top:6mm">{!! $icon('calendar') !!} Day by day in one table</div>
    <table class="t days">
      <tr><th>Day</th>@if ($trip['dated'])<th>Date</th>@endif<th>Route</th><th>Hotel</th><th>Stay</th><th>Meals</th></tr>
      @foreach ($b['days'] as $d)
      <tr><td>{{ $d['n'] }}</td>@if ($trip['dated'])<td class="dt">{{ $d['date'] }}</td>@endif<td class="rt">{{ $d['route'] }}</td><td>{{ $d['hotel'] ?: '—' }}</td><td>{{ $d['stay'] ?: '—' }}</td><td style="white-space:nowrap">{!! $meals($d['meals']) !!}</td></tr>
      @endforeach
    </table>
    <div class="muted" style="font-size:7.4pt;margin-top:1.6mm">B = Breakfast · L = Lunch · D = Dinner. Highlighted letters are included.</div>
    @if ($trip['notes'] !== '')
    <div class="note" style="margin-top:3mm"><b class="h">Notes</b>{!! nl2br(e($trip['notes'])) !!}</div>
    @endif
  </div>
  {!! $footer(2) !!}
</section>

{{-- ========== DAY CARDS (4 per page) ========== --}}
@foreach ($dayChunks as $ci => $chunk)
<section class="page">
  {!! $header('Day-by-day plan', 'Days '.$chunk[0]['n'].'–'.end($chunk)['n'].' · times are approximate and confirmed a day before') !!}
  <div class="body">
    @foreach ($chunk as $d)
    <div class="card">
      <div class="ph" style="background-image:url({{ $img($d['photo']) }})"><div class="dn">DAY<b>{{ $d['n'] }}</b></div></div>
      <div>
        <h3>{{ $d['route'] }}@if ($d['date']) <small>{{ $d['date'] }}</small>@endif</h3>
        <div class="tl">@foreach ($d['timeline'] as $s)<div class="t">{{ $s['t'] }}</div><div>{{ $s['a'] }}</div>@endforeach</div>
        <div class="meta">
          @if ($d['stay'])<span class="chip">{!! $icon('bed-double') !!} Stay: {{ $d['stay'] }}</span>@else<span class="chip">{!! $icon('plane-takeoff') !!} No stay · departure</span>@endif
          <span class="chip t">{!! $icon('coffee') !!} {{ $d['meals'] === '' ? 'No meals included' : collect(['B' => 'Breakfast', 'L' => 'Lunch', 'D' => 'Dinner'])->filter(fn ($v, $k) => str_contains($d['meals'], $k))->implode(' & ').' included' }}</span>
        </div>
        @if ($d['tip'])<div class="tip">{!! $icon('info') !!}<span>{{ $d['tip'] }}</span></div>@endif
      </div>
    </div>
    @endforeach
    @if ($loop->last && count($chunk) < $perPage)
    <div class="strip">@foreach (['g1.jpg', 'cj.jpg', 'g2.jpg'] as $g)<div style="background-image:url({{ $img($g) }})"></div>@endforeach</div>
    <div class="note" style="margin-top:1mm"><b class="h">Good to know during the tour</b>
      All tours depend on weather and port rules; the order of sights may change to keep you on time. Rooms are given family-wise. Any rise in ferry, boat or entry ticket prices after booking is paid by the guest. If private ferry seats are cancelled, we move you to a government ferry.</div>
    @endif
  </div>
  {!! $footer(3 + $ci) !!}
</section>
@endforeach

{{-- ========== COMPLIMENTARY ACTIVITIES (only when the admin has marked some) ========== --}}
@if ($hasComp)
<section class="page">
  {!! $header('Complimentary activities', 'Included free with your trip') !!}
  <div class="body">
    <div class="sec">{!! $icon('gift') !!} On the house from Diganta</div>
    <div class="comp {{ count($comp) <= 4 ? 'c2' : 'c3' }}">
      @foreach (array_slice($comp, 0, 12) as $a)
      <div class="ca">
        <div class="ph" style="background-image:url({{ $img($a['photo']) }})"><span class="free">{!! $icon('gift') !!} Complimentary</span></div>
        <b>{{ $a['name'] }}</b>
        @if ($a['text'] !== '')<span>{{ $a['text'] }}</span>@endif
      </div>
      @endforeach
    </div>
    <div class="note" style="margin-top:4mm"><b class="h">Good to know</b>Complimentary activities run as per weather, sea conditions and the operator's safety rules. {{ filled($contact['name'] ?? null) ? $contact['name'] : 'Your Diganta contact' }} confirms the day and time during the trip.</div>
  </div>
  {!! $footer($pComp) !!}
</section>
@endif

{{-- ========== HOTELS & FERRIES ========== --}}
<section class="page">
  {!! $header('Hotels & ferries', 'Where you stay and how you travel') !!}
  <div class="body">
    <div class="sec">{!! $icon('hotel') !!} Your hotels</div>
    <div class="lead">You stay in one of the listed hotels (or a similar one). The final hotel name is on your voucher.</div>
    @foreach ($b['hotels'] as $h)
    <div class="hotel">
      <div class="nb"><div><b>{{ $h['count'] }}</b><span>NIGHT{{ $h['count'] > 1 ? 'S' : '' }}</span></div></div>
      <div><div class="pl">{{ $h['place'] }}</div><div class="nm">{{ $h['hotel'] }}</div>
        <div class="tags"><span class="chip">{!! $icon('bed-double') !!} {{ $h['room'] }}</span><span class="chip t">{!! $icon('coffee') !!} {{ $h['meal'] }}</span></div></div>
      <div class="wh"><b>{{ $h['nights'] }}</b>{{ collect($b['days'])->where('stay', $h['place'])->pluck('date')->implode(', ') }}</div>
    </div>
    @endforeach
    <div class="note" style="margin:3.5mm 0 6mm"><b class="h">Check-in & check-out</b>Check-out is 7:30 – 8:30 AM at all hotels; check-in follows each hotel's policy. Early check-in or late check-out depends on room availability, is chargeable, and must be confirmed by the hotel in advance.</div>

    @if (count($b['ferries']))
    <div class="sec">{!! $icon('ship') !!} Your ferries</div>
    <table class="t">
      <tr><th>Date</th><th>From → To</th><th>Operator (private)</th><th>Departure</th></tr>
      @foreach ($b['ferries'] as $f)<tr><td style="white-space:nowrap">{{ $f['date'] }}</td><td><b style="color:var(--navy)">{{ $f['from'] }} → {{ $f['to'] }}</b></td><td>{{ $f['operator'] }}</td><td>{{ $f['time'] }}</td></tr>@endforeach
    </table>
    <div class="grid2" style="margin-top:3.5mm">
      <div class="note"><b class="h">At the jetty</b>Carry original photo ID for every guest, including children. Be at the jetty by the reporting time on your ticket. Late arrival counts as a no-show.</div>
      <div class="alert"><b class="h">If a ferry changes</b>Private ferries run subject to seats, weather and port rules. If cancelled, we shift you to the next ferry or a government ferry. Any fare difference follows the operator's rules.</div>
    </div>
    @endif
    <div class="sec" style="margin-top:6mm">{!! $icon('car') !!} Your vehicle</div>
    <div class="box" style="font-size:8.4pt">{{ $trip['vehicle'] }}. The car is not available on leisure time or for evening trips outside the plan (extra charge).</div>
  </div>
  {!! $footer($pHotels) !!}
</section>

{{-- ========== PRICE & INCLUSIONS ========== --}}
<section class="page">
  {!! $header('Price & inclusions', 'What you pay and what it covers') !!}
  <div class="body">
    <div class="pbx">
      <div>
        <div class="sec">{!! $icon('wallet') !!} Price breakdown</div>
        <table class="t money">
          <tr><th>Item</th><th>Amount</th></tr>
          <tr><td>{{ $price['base_label'] }}@if ($price['basis_note'])<br><span class="muted" style="font-size:7.4pt">{{ $price['basis_note'] }}</span>@endif</td><td>{{ $inr($price['base']) }}</td></tr>
          <tr><td>GST @ {{ $price['gst_pct'] }}%</td><td>{{ $inr($price['gst']) }}</td></tr>
          <tr><td>Paid so far</td><td>{{ $inr($price['paid']) }}</td></tr>
          <tr class="tot"><td>Balance to pay</td><td>{{ $inr($price['balance']) }}</td></tr>
        </table>
      </div>
      <div>
        <div class="sec">{!! $icon('calendar') !!} When to pay</div>
        <table class="t money">
          <tr><th>Stage</th><th>Share</th><th>Amount</th></tr>
          @foreach ($price['schedule'] as $s)<tr><td>{{ $s['when'] }}</td><td>{{ $s['pct'] }}%</td><td>{{ $inr($s['amt']) }}</td></tr>@endforeach
        </table>
        <div class="muted" style="font-size:7.4pt;margin-top:1.4mm">Pay only to Diganta Travels' official bank account, UPI or payment link.</div>
      </div>
    </div>

    <div class="inex" style="margin-top:6mm">
      <div class="col yes"><h4>{!! $icon('check') !!} Included</h4><ul>@foreach ($b['included'] as $i)<li>{!! $icon('check') !!}<span>{{ $i }}</span></li>@endforeach</ul></div>
      <div class="col no"><h4>{!! $icon('x') !!} Not included</h4><ul>@foreach ($b['excluded'] as $i)<li>{!! $icon('x') !!}<span>{{ $i }}</span></li>@endforeach</ul></div>
    </div>
    @if ($b['child_charges'])
    <div class="note" style="margin-top:3mm"><b class="h">{!! $icon('baby') !!} Child charges @if ($guest['children_ages'])<span style="font-weight:400"> · ages {{ $guest['children_ages'] }}</span>@endif</b>
      @foreach ($b['child_charges'] as $c)<div>· {{ $c }}</div>@endforeach</div>
    @endif

    <div class="sec" style="margin-top:6mm">{!! $icon('banknote') !!} Costs you pay on the spot</div>
    <table class="t">
      <tr><th>What</th><th>How</th></tr>
      @foreach ($b['pay_locally'] as $p)<tr><td>{{ $p['item'] }}</td><td>{{ $p['note'] }}</td></tr>@endforeach
    </table>
    <div class="note" style="margin-top:3.5mm"><b class="h">Peak-date surcharges</b>Hotels add a supplement for 24 Dec, 31 Dec and 14 Feb. December and January carry peak-season rates.@if (filled($contact['phone'] ?? null)) Questions about the price? Call {{ $contact['name'] }}, <a href="tel:{{ $contact['tel'] }}">{{ $contact['phone'] }}</a>.@endif</div>
  </div>
  {!! $footer($pHotels + 1) !!}
</section>

{{-- ========== POLICIES ========== --}}
@include('itinerary._policies', ['n' => $pHotels + 2])

{{-- ========== BEFORE YOU GO ========== --}}
<section class="page">
  {!! $header('Before you go', 'Checklist, quick answers and whom to call') !!}
  <div class="body">
    <div class="grid2">
      <div>
        <div class="sec">{!! $icon('file-text') !!} Send us before travel</div>
        <ul class="chk" style="columns:1">
          <li><span class="bx"></span>Arrival & departure flight numbers and times</li>
          <li><span class="bx"></span>Full name, age and gender of every guest, as on the ID</li>
          <li><span class="bx"></span>A copy of each guest's photo ID</li>
          <li><span class="bx"></span>Any medical needs or special requests</li>
        </ul>
      </div>
      <div>
        <div class="sec">{!! $icon('backpack') !!} Pack these</div>
        <ul class="chk">
          <li><span class="bx"></span>Original ID for all</li>
          <li><span class="bx"></span>Cash for the islands</li>
          <li><span class="bx"></span>Swimwear & towel</li>
          <li><span class="bx"></span>Sunscreen & hat</li>
          <li><span class="bx"></span>Sandals + grip shoes</li>
          <li><span class="bx"></span>Ferry sickness tablets</li>
          <li><span class="bx"></span>Power bank</li>
          <li><span class="bx"></span>Dry bag for phones</li>
        </ul>
      </div>
    </div>

    <div class="sec" style="margin-top:5mm">{!! $icon('message-circle') !!} Quick answers</div>
    <div class="faq">@foreach ($b['faqs'] as $f)<div><b>{{ $f['q'] }}</b><span>{{ $f['a'] }}</span></div>@endforeach</div>

    <div class="sec" style="margin-top:5.5mm">{!! $icon('users') !!} Your Diganta contact</div>
    <div class="team" style="grid-template-columns:1fr"><div class="m"><div class="av">{{ mb_substr(trim(preg_replace('/^(Mr|Mrs|Ms|Dr)\.?\s*/i', '', $contact['name'])), 0, 1) }}</div><div><b>{{ $contact['name'] }}</b><span>{{ $contact['role'] ?? '' }}</span>@if (filled($contact['phone'] ?? null))<a href="tel:{{ $contact['tel'] }}">{{ $contact['phone'] }}</a>@endif</div></div></div>
    <div class="grid2" style="margin-top:3mm;grid-template-columns:1.6fr 1fr">
      <div class="box" style="font-size:8pt;display:flex;gap:2mm">{!! $icon('map-pin') !!}<span><b style="color:var(--navy)">Office:</b> {{ $c['address'] ?? '' }}</span></div>
      <div class="alert" style="font-size:8pt;display:flex;gap:2mm;align-items:center">{!! $icon('siren') !!}<span><b>Emergency:</b> 112 (all) · 108 (ambulance)</span></div>
    </div>

    <div class="sec" style="margin-top:5.5mm">{!! $icon('qr-code') !!} Scan or tap</div>
    <div class="qrs">
      <a href="{{ $c['whatsapp_url'] ?? '' }}">{!! $qr($c['whatsapp_url'] ?? '') !!}<b>WhatsApp us</b><span>{{ $c['phone'] ?? '' }}</span></a>
      <a href="{{ $c['reviews_url'] ?? '' }}">{!! $qr($c['reviews_url'] ?? '') !!}<b><span class="stars">★★★★★</span> {{ $c['reviews_rating'] ?? '' }}</b><span>{{ $c['reviews_count'] ?? '' }} Google reviews</span></a>
      <a href="{{ $c['instagram_url'] ?? '' }}">{!! $qr($c['instagram_url'] ?? '') !!}<b>Instagram</b><span>{{ $c['instagram'] ?? '' }}</span></a>
      <a href="{{ $c['web_url'] ?? '' }}">{!! $qr($c['web_url'] ?? '') !!}<b>Website</b><span>{{ $c['web'] ?? '' }}</span></a>
    </div>
    <div class="revs" style="margin-top:4mm">@foreach ($b['reviews'] as $r)<div>“{{ $r['text'] }}”<b><span class="stars">★★★★★</span> {{ $r['name'] }} · Google review</b></div>@endforeach</div>
    <div class="partners" style="margin-top:4mm">
      <div class="l">Recognised by & ferry partners</div>
      @foreach ($b['partners'] as $p)<img src="{{ $img($p) }}" alt="">@endforeach
    </div>
  </div>
  {!! $footer($total) !!}
</section>

<script src="{{ asset('itinerary/js/qrcode.js') }}"></script>
<script>
document.querySelectorAll('.qrph').forEach(function (el) {
  var q = qrcode(0, 'M'); q.addData(el.dataset.qr || ''); q.make();
  var tmp = document.createElement('div');
  tmp.innerHTML = q.createSvgTag({ cellSize: 4, margin: 1, scalable: true });
  var svg = tmp.firstChild; svg.setAttribute('class', 'qr');
  el.replaceWith(svg);
});
</script>
</body>
</html>
