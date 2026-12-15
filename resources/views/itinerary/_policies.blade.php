<section class="page">
  <div class="p7">{!! $header('Payment & cancellation', 'The key terms on one page · full terms at '.($c['web'] ?? '')) !!}
  <div class="body">
    @if ($trip['peak_season'])
    <div class="alert" style="margin-bottom:4mm"><b class="h">Your dates fall in peak season (15 Dec – 15 Jan)</b>Peak-season bookings may be non-refundable and cannot be moved to other dates. We confirm the exact terms for your hotels before you pay.</div>
    @endif
    <div class="grid2">
      <div>
        <div class="sec">{!! $icon('calendar') !!} Cancellation charges</div>
        <table class="t cx">
          <tr><th>When you cancel</th><th>Charge</th></tr>
          <tr><td>35 days or more before arrival</td><td>5% of package + handling fee*</td></tr>
          <tr><td>21 – 34 days before arrival</td><td>50% of package + handling fee*</td></tr>
          <tr><td>11 – 20 days before arrival</td><td>75% of package</td></tr>
          <tr class="full"><td>10 days or less, or no-show</td><td>100% of package</td></tr>
        </table>
        <div class="muted" style="font-size:7.4pt;margin-top:1.4mm">*Handling fee ₹2,500 per adult and ₹1,500 per child/infant, charged once. Days are counted without the travel date. Total charges never exceed the amount booked.</div>
      </div>
      <div>
        <div class="sec">{!! $icon('wallet') !!} Payment terms</div>
        <table class="t">
          <tr><th>Package type</th><th>Payment</th></tr>
          <tr><td>Without flights</td><td>25% at booking · 25% when vouchers are issued · 50% before arrival</td></tr>
          <tr><td>With flights</td><td>50% at booking · 50% right after tickets are issued</td></tr>
          <tr><td>Booked within 10 days of arrival</td><td>100% at booking</td></tr>
        </table>
        <div class="muted" style="font-size:7.4pt;margin-top:1.4mm">Late payment can lead to cancellation, with the charges above. Airfares can change until tickets are issued.</div>
      </div>
    </div>
    <div class="pol" style="margin-top:4mm">
      <div class="box"><h4>{!! $icon('circle-alert') !!} No-show (no refund)</h4><ul>
        <li>Not arriving, including flight cancellations</li>
        <li>Not at the pickup point within 15 minutes of the given time</li>
        <li>Missing the ferry reporting time</li>
        <li>Not checking in at the hotel or missing a planned activity</li></ul></div>
      <div class="box"><h4>{!! $icon('id-card') !!} ID & documents</h4><ul>
        <li>Original photo ID for every guest: needed for ferries, hotels, forest permits and the airport</li>
        <li>Foreign nationals: passport and valid visa</li>
        <li>Names and ages must match the ID exactly</li></ul></div>
      <div class="box"><h4>{!! $icon('sun') !!} Weather & changes</h4><ul>
        <li>All tours depend on weather and government rules</li>
        <li>The plan may change for reasons outside our control (weather, strikes, closures)</li>
        <li>Extra costs from such events are paid by the guest</li></ul></div>
      <div class="box"><h4>{!! $icon('hotel') !!} Hotels</h4><ul>
        <li>Premium resorts (e.g. Taj, SeaShell, Barefoot) may be 100% non-refundable once confirmed</li>
        <li>If a hotel is unavailable, we give a similar one</li>
        <li>Room concerns: tell us at once so we can fix them on the spot</li></ul></div>
      <div class="box"><h4>{!! $icon('baby') !!} Children</h4><ul>
        <li>Ferry tickets are charged for children above 2 years</li>
        <li>Hotels and activities apply their own age rules</li>
        <li>Parents are responsible for children throughout the tour</li></ul></div>
      <div class="box"><h4>{!! $icon('waves') !!} Water activities</h4><ul>
        <li>Run by licensed third-party operators, at your own cost</li>
        <li>Depend on sea conditions and safety clearance; operators may refuse for safety</li>
        <li>Tell the operator about any medical condition first</li></ul></div>
    </div>
    <div class="note" style="margin-top:4mm;display:flex;gap:4mm;align-items:center">
      <div style="flex:1"><b class="h">Full terms & conditions</b>This page is a summary. By confirming your booking, you agree to Diganta Travels' full terms, which you can read online at {{ $c['web'] ?? '' }}.</div>
      <div style="width:20mm">{!! $qr($c['terms_url'] ?? '') !!}</div>
    </div>
  </div>
  </div>{!! $footer($n) !!}
</section>
