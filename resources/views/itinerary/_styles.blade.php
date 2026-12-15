<style>
@font-face{font-family:Poppins;font-weight:400;src:url({{ asset('itinerary/fonts/poppins-latin-400-normal.woff2') }}) format('woff2')}
@font-face{font-family:Poppins;font-weight:500;src:url({{ asset('itinerary/fonts/poppins-latin-500-normal.woff2') }}) format('woff2')}
@font-face{font-family:Poppins;font-weight:600;src:url({{ asset('itinerary/fonts/poppins-latin-600-normal.woff2') }}) format('woff2')}
@font-face{font-family:Poppins;font-weight:700;src:url({{ asset('itinerary/fonts/poppins-latin-700-normal.woff2') }}) format('woff2')}
@font-face{font-family:Poppins;font-weight:800;src:url({{ asset('itinerary/fonts/poppins-latin-800-normal.woff2') }}) format('woff2')}
@page{size:A4;margin:0}
:root{--navy:#0B245C;--navy2:#16357F;--yellow:#F9C80E;--teal:#0E8C9A;--coral:#E4572E;--ink:#1F2937;--grey:#6B7280;--line:#E3E7EF;--sand:#FFF8E6;--tint:#EEF2FA;--tealt:#E6F4F5;--coralt:#FDECE7}
*{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:Inter,"Liberation Sans",sans-serif;color:var(--ink);font-size:9.6pt;line-height:1.45;-webkit-print-color-adjust:exact;print-color-adjust:exact}
h1,h2,h3,h4,.pop{font-family:Poppins,Inter,sans-serif}
a{color:inherit;text-decoration:none}
.page{width:210mm;height:297mm;position:relative;overflow:hidden;page-break-after:always;background:#fff}
.page:last-child{page-break-after:auto}
.wm{position:absolute;left:50%;top:54%;width:150mm;transform:translate(-50%,-50%) rotate(-18deg);opacity:.06;z-index:50;pointer-events:none}
.ic{width:1em;height:1em;stroke-width:2;vertical-align:-.14em;flex:none}

/* header + footer */
.hd{height:15mm;background:var(--navy);display:flex;align-items:center;justify-content:space-between;padding:0 12mm;position:relative}
.hd::after{content:"";position:absolute;left:0;right:0;bottom:-1.2mm;height:1.2mm;background:var(--yellow)}
.hd img{height:8.5mm}
.hd .ttl{color:#fff;text-align:right}
.hd .ttl b{font-family:Poppins;font-size:12.5pt;font-weight:600;display:block;line-height:1.1}
.hd .ttl span{font-size:7.5pt;color:#C9D3EA}
.body{padding:7mm 12mm 0 12mm}
.ft{position:absolute;left:0;right:0;bottom:0;height:10mm;border-top:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 12mm;font-size:7.6pt;color:var(--grey);background:#fff;z-index:2}
.ft .c{display:flex;gap:5mm}
.ft .c a{display:flex;align-items:center;gap:1.4mm}
.ft .c .ic{color:var(--navy)}
.ft .pg{font-family:Poppins;font-weight:600;color:var(--navy)}

/* shared bits */
.sec{font-family:Poppins;font-size:11.5pt;font-weight:600;color:var(--navy);display:flex;align-items:center;gap:2mm;margin:0 0 2.5mm}
.sec .ic{color:var(--teal);width:1.15em;height:1.15em}
.lead{font-size:8.6pt;color:var(--grey);margin:-1.5mm 0 3mm}
.chip{display:inline-flex;align-items:center;gap:1.2mm;padding:.7mm 2.6mm;border-radius:10mm;background:var(--tint);color:var(--navy);font-weight:600;font-size:8.2pt;white-space:nowrap}
.chip.y{background:var(--yellow);color:var(--navy)}
.chip.t{background:var(--tealt);color:var(--teal)}
.box{border:1px solid var(--line);border-radius:3mm;padding:3.5mm 4mm;background:#fff}
.note{background:var(--sand);border-left:1.2mm solid var(--yellow);border-radius:2mm;padding:3mm 3.8mm;font-size:8.9pt}
.alert{background:var(--coralt);border-left:1.2mm solid var(--coral);border-radius:2mm;padding:3mm 3.8mm;font-size:8.9pt}
.alert b.h,.note b.h{display:block;font-family:Poppins;font-size:8.8pt;color:var(--navy);margin-bottom:.6mm}
.alert b.h{color:var(--coral)}
table.t{width:100%;border-collapse:separate;border-spacing:0;font-size:9pt;border:1px solid var(--line);border-radius:2.5mm;overflow:hidden}
table.t th{background:var(--navy);color:#fff;text-align:left;font-weight:600;padding:2.1mm 2.6mm;font-size:8.2pt;letter-spacing:.02em}
table.t td{padding:2.2mm 2.6mm;border-top:1px solid var(--line);vertical-align:top}
table.t tr:nth-child(even) td{background:#F8FAFD}
.meal{display:inline-grid;place-items:center;width:4.6mm;height:4.6mm;border-radius:50%;background:var(--yellow);color:var(--navy);font-weight:700;font-size:7pt}
.meal.off{background:var(--line);color:#A0A8B8}
.muted{color:var(--grey)}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:5mm}

/* page 1 */
.cv-top{display:flex;justify-content:space-between;align-items:center;padding:9mm 12mm 5mm}
.cv-top img{height:17mm}
.cv-top .q{text-align:right;font-size:8pt;color:var(--grey)}
.cv-top .q b{font-family:Poppins;color:var(--navy);font-size:10pt}
.hero{margin:0 12mm;height:98mm;border-radius:4mm;overflow:hidden;position:relative;background:var(--navy) center/cover}
.hero::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(11,36,92,0) 35%,rgba(11,36,92,.88) 100%)}
.hero .tx{position:absolute;left:7mm;bottom:6mm;right:7mm;color:#fff;z-index:1}
.hero .k{font-size:7.8pt;letter-spacing:.18em;color:var(--yellow);font-weight:700}
.hero h1{font-size:22pt;line-height:1.12;font-weight:700;margin:1mm 0 1.5mm}
.hero .s{font-size:10pt;font-weight:500}
.facts{display:grid;grid-template-columns:1fr 1.15fr .95fr 1.35fr;margin:6mm 12mm 0;border:1px solid var(--line);border-radius:3mm;overflow:hidden}
.facts>div{padding:3mm 3.5mm;border-left:1px solid var(--line)}
.facts>div:first-child{border-left:0}
.facts .l{font-size:7pt;letter-spacing:.08em;text-transform:uppercase;color:var(--grey);font-weight:600;display:flex;align-items:center;gap:1.2mm}
.facts .l .ic{color:var(--teal)}
.facts .v{font-family:Poppins;font-weight:600;color:var(--navy);font-size:9.6pt;line-height:1.25;margin-top:.8mm}
.facts .v small{display:block;font-family:Inter;font-weight:400;color:var(--grey);font-size:7.6pt}
.pr-row{display:grid;grid-template-columns:72mm 1fr;gap:5mm;margin:6mm 12mm 0}
.price{background:var(--navy);color:#fff;border-radius:3.5mm;padding:4mm 5mm;position:relative;overflow:hidden}
.price .l{font-size:7.2pt;letter-spacing:.12em;color:var(--yellow);font-weight:700}
.price .amt{font-family:Poppins;font-size:22pt;font-weight:700;line-height:1.1;margin:1mm 0 .5mm}
.price .sub{font-size:7.8pt;color:#C9D3EA}
.price .rows{margin-top:2.5mm;border-top:1px solid rgba(255,255,255,.18);padding-top:2mm;font-size:8pt}
.price .rows div{display:flex;justify-content:space-between}
.price .rows div.tot{font-weight:700;color:var(--yellow);font-size:9pt;margin-top:.6mm}
.incl{border:1px solid var(--line);border-radius:3.5mm;padding:3.5mm 4mm}
.incl .badges{display:grid;grid-template-columns:repeat(5,1fr);gap:2mm;margin-top:1mm}
.incl .bd{text-align:center;font-size:7.6pt;font-weight:600;color:var(--navy);line-height:1.2}
.incl .bd i{display:grid;place-items:center;width:10mm;height:10mm;border-radius:50%;background:var(--tint);margin:0 auto 1.3mm;color:var(--navy)}
.incl .bd i .ic{width:5mm;height:5mm}
.incl .more{font-size:7.6pt;color:var(--grey);margin-top:2.3mm;border-top:1px dashed var(--line);padding-top:1.8mm}
.toc{display:grid;grid-template-columns:repeat(6,1fr);gap:2mm;margin:6mm 12mm 0}
.toc div{background:var(--tint);border-radius:2.5mm;padding:2.2mm 2.5mm;font-size:7.6pt;color:var(--navy);line-height:1.25}
.toc b{display:block;font-family:Poppins;font-size:12pt;color:var(--teal);line-height:1}
.help{margin:6mm 12mm 0;background:var(--yellow);border-radius:3.5mm;padding:3.2mm 5mm;display:flex;align-items:center;gap:4mm;color:var(--navy)}
.help .ic{width:8mm;height:8mm}
.help .h{font-family:Poppins;font-weight:700;font-size:10.5pt;line-height:1.2}
.help .s{font-size:8.2pt}


/* page 1 v2 */
.p1bg{position:absolute;left:0;right:0;top:0;height:150mm;background:linear-gradient(180deg,#fff 0,#fff 14%,#FFF8E6 14%,#FFF8E6 100%);z-index:0}
.p1bg::before{content:"";position:absolute;left:-5%;right:-5%;top:calc(14% - 6mm);height:12mm;background:#fff;border-radius:0 0 50% 50%/0 0 100% 100%}
.p1>*{position:relative;z-index:1}
.p1>.wm{position:absolute;z-index:50}
.p1>.p1bg{position:absolute;z-index:0}
.p1>.ft{position:absolute}
.p1top{display:flex;justify-content:space-between;align-items:center;padding:7mm 12mm 3mm}
.p1top .lg{height:19mm}
.p1top .q{text-align:right;font-size:7.8pt;color:var(--grey);display:flex;flex-direction:column;gap:.4mm}
.p1top .q>b{font-family:Poppins;color:var(--navy);font-size:11pt;font-style:italic}
.p1top .pf{color:var(--ink)} .p1top .pf b{color:var(--navy)}
.cl-wrap{margin:3mm 12mm 0;height:92mm;position:relative}
.cl-wrap::before{content:"";position:absolute;inset:-3mm -6mm;background:#D6EEF0;border-radius:45% 45% 40% 40%/22% 22% 18% 18%;z-index:-1}
.collage{position:absolute;inset:0;display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr;grid-template-rows:repeat(3,1fr);background:#fff;overflow:hidden;
-webkit-mask:url(data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCA2IiBwcmVzZXJ2ZUFzcGVjdFJhdGlvPSJub25lIj48cGF0aCBkPSJNMCA2VjNRNSAwIDEwIDNUMjAgM1Y2WiIvPjwvc3ZnPg==) top left/6mm 1.8mm repeat-x,linear-gradient(#000,#000) center/100% calc(100% - 2.4mm) no-repeat,url(data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCA2IiBwcmVzZXJ2ZUFzcGVjdFJhdGlvPSJub25lIj48cGF0aCBkPSJNMCAwVjNRNSA2IDEwIDNUMjAgM1YwWiIvPjwvc3ZnPg==) bottom left/6mm 1.8mm repeat-x}
.tile{background:center/cover}
.t1{grid-column:1;grid-row:1/4}.t2{grid-column:2;grid-row:1/3}.t3{grid-column:3;grid-row:1}.t4{grid-column:4;grid-row:1/3}.t5{grid-column:3;grid-row:2/4}.t6{grid-column:2;grid-row:3}.t7{grid-column:4;grid-row:3}
.seams{position:absolute;inset:0;width:100%;height:100%}
.seams path{fill:none;stroke:#fff;stroke-width:1.6;stroke-linecap:round}
.rb{position:absolute;background:var(--yellow);color:var(--navy);font-family:Poppins;font-weight:700;font-size:10pt;padding:1.4mm 7mm;box-shadow:0 .8mm 1.6mm rgba(0,0,0,.25);clip-path:polygon(0 0,100% 0,96% 50%,100% 100%,0 100%,4% 50%);letter-spacing:.02em;z-index:3}
.rb.tl{left:-9mm;top:4mm;transform:rotate(-30deg)}
.rb.tr{right:-7mm;top:4mm;transform:rotate(30deg)}
.rb.bl{left:-9mm;bottom:4mm;transform:rotate(30deg)}
.rb.br{right:-9mm;bottom:4mm;transform:rotate(-30deg)}
.since{position:absolute;left:50%;bottom:-8mm;transform:translateX(-50%);width:17mm;height:17mm;border-radius:50%;background:var(--navy);border:1mm solid var(--yellow);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:4;line-height:1}
.since b{font-family:Poppins;font-size:11pt;color:var(--yellow);order:2}
.since span{font-size:5.8pt;letter-spacing:.15em;order:1;margin-bottom:.6mm}
.brand{text-align:center;margin-top:10mm}
.brand .tg{font-size:8pt;color:var(--grey);font-style:italic}
.brand h1{font-size:23pt;color:var(--navy);font-weight:700;line-height:1.15;margin:.5mm 0 .6mm}
.brand .cb{font-size:8.6pt;font-weight:600;color:var(--navy);display:inline-flex;align-items:center;gap:1.4mm}
.brand .cb .ic{color:var(--teal)}
.tripband{margin:5mm 12mm 0;display:grid;grid-template-columns:1fr 58mm;background:var(--navy);border-radius:4mm;overflow:hidden;color:#fff}
.tb-l{padding:4mm 5mm}
.tripband .k{font-size:7pt;letter-spacing:.14em;color:var(--yellow);font-weight:700}
.tripband h2{font-size:15pt;font-weight:700;line-height:1.15;margin:.8mm 0 2mm}
.tchips{display:flex;flex-wrap:wrap;gap:1.6mm}
.tchips span{display:inline-flex;align-items:center;gap:1.2mm;background:rgba(255,255,255,.12);border-radius:10mm;padding:.7mm 2.6mm;font-size:8pt;font-weight:600}
.tchips .ic{color:var(--yellow)}
.tripband .rt{margin-top:2mm;font-size:8.6pt;font-weight:600;display:flex;align-items:center;gap:1.4mm}
.tripband .rt .ic{color:var(--yellow)}
.tripband .rt i{font-style:normal;color:var(--yellow)}
.tb-r{background:var(--navy2);padding:4mm 5mm;display:flex;flex-direction:column;justify-content:center;border-left:1mm solid var(--yellow)}
.tb-r .amt{font-family:Poppins;font-size:21pt;font-weight:700;line-height:1.1;margin:.6mm 0}
.tb-r .sm{font-size:7.4pt;color:#C9D3EA}
.tb-r .pn{margin-top:2mm;background:var(--yellow);color:var(--navy);border-radius:2mm;padding:1mm 2.4mm;font-size:8pt;font-weight:600;display:flex;justify-content:space-between}
.incrow{margin:4.5mm 12mm 0;display:grid;grid-template-columns:repeat(6,1fr);gap:2mm}
.incrow .bd{display:flex;align-items:center;gap:1.8mm;background:#fff;border:1px solid var(--line);border-radius:2.5mm;padding:1.8mm 2mm;font-size:7.6pt;font-weight:600;color:var(--navy);line-height:1.2}
.incrow .bd i{display:grid;place-items:center;width:7mm;height:7mm;border-radius:50%;background:var(--tint);flex:none}
.incrow .bd i .ic{width:4mm;height:4mm}
.trust{margin:4.5mm 12mm 0;display:grid;grid-template-columns:1fr 1fr;gap:3mm}
.tbx{border:1px solid var(--line);border-radius:3mm;padding:2mm 3mm;background:#fff}
.tl2{font-size:7pt;letter-spacing:.1em;text-transform:uppercase;color:var(--grey);font-weight:700;text-align:center;margin-bottom:1.4mm}
.lgs{display:flex;justify-content:space-around;align-items:center;height:10.5mm}
.lgs{gap:2.5mm}
.lgs img{flex:1 1 0;width:0;height:10.5mm;object-fit:contain;object-fit:contain}
.gbar{margin:4.5mm 12mm 0;display:flex;align-items:center;gap:2.6mm;border:1px solid var(--line);border-radius:10mm;padding:2mm 2.4mm 2mm 4mm;background:#fff}
.gbar .gl{width:7mm;height:7mm}
.gbar .sc{font-family:Poppins;font-size:15pt;color:var(--navy);line-height:1}
.gbar .st{color:#FBBC04;font-size:12pt;letter-spacing:.4mm}
.gbar .ct{font-size:8.4pt;color:var(--grey);flex:1}
.gbar .ct b{color:var(--navy)}
.gbar .btn{background:var(--coral);color:#fff;font-weight:700;font-size:9pt;border-radius:10mm;padding:2mm 5mm;font-family:Poppins}
.p1 .help{margin:4.5mm 12mm 0}

/* page 2 */
.gl-top{display:grid;grid-template-columns:96mm 1fr;gap:6mm;align-items:start}
.map{border-radius:3.5mm;overflow:hidden;border:1px solid var(--line);position:relative}
.map img{display:block;width:100%}
.map .cap{position:absolute;left:2mm;bottom:1.5mm;font-size:6.4pt;color:var(--grey);background:rgba(255,255,255,.8);padding:.3mm 1.5mm;border-radius:1mm}
.steps{position:relative;padding-left:1mm}
.step{display:flex;gap:3mm;align-items:flex-start;position:relative;padding-bottom:4.6mm}
.step::before{content:"";position:absolute;left:4.4mm;top:9mm;bottom:0;border-left:.5mm dashed #B9C3D8}
.step:last-child::before{display:none}
.step .n{width:9mm;height:9mm;border-radius:50%;background:var(--navy);color:#fff;display:grid;place-items:center;font-family:Poppins;font-weight:700;font-size:8.5pt;flex:none;line-height:1}
.step .n.end{background:var(--yellow);color:var(--navy)}
.step .p{font-family:Poppins;font-weight:600;color:var(--navy);font-size:10pt;line-height:1.2;margin-top:.4mm}
.step .d{font-size:7.8pt;color:var(--grey)}
.step .x{font-size:8pt;margin-top:.4mm}
table.days td:first-child{font-family:Poppins;font-weight:700;color:var(--navy);white-space:nowrap}
table.days td.dt{white-space:nowrap}
table.days td.st{white-space:nowrap;font-weight:600;color:var(--teal)}
table.days td.rt{font-weight:600;color:var(--navy);white-space:nowrap}

/* day cards */
.comp{display:grid;gap:4.5mm}
.comp.c2{grid-template-columns:1fr 1fr}
.comp.c3{grid-template-columns:1fr 1fr 1fr;gap:3.5mm}
.comp .ca{border:1px solid var(--line);border-radius:3.5mm;padding:2.6mm;background:#fff;break-inside:avoid}
.comp .ph{aspect-ratio:4/3;border-radius:2.5mm;background:var(--tint) center/cover;position:relative;margin-bottom:2.2mm}
.comp .free{position:absolute;left:2mm;top:2mm;display:inline-flex;align-items:center;gap:1mm;background:var(--yellow);color:var(--navy);font-weight:700;font-size:7.4pt;border-radius:10mm;padding:.6mm 2.2mm}
.comp .ca>b{display:block;font-family:Poppins;font-weight:600;color:var(--navy);font-size:10pt;line-height:1.25}
.comp.c3 .ca>b{font-size:9pt}
.comp .ca>span{display:block;color:var(--grey);font-size:8.2pt;margin-top:.8mm;line-height:1.35}
.card{display:grid;grid-template-columns:52mm 1fr;gap:5mm;border:1px solid var(--line);border-radius:3.5mm;padding:3.2mm;margin-bottom:4.2mm;background:#fff;break-inside:avoid}
.card .ph{border-radius:2.5mm;background:var(--tint) center/cover;position:relative;min-height:47mm}
.card .ph .dn{position:absolute;left:2mm;top:2mm;background:var(--yellow);color:var(--navy);font-family:Poppins;font-weight:700;border-radius:2mm;padding:.8mm 2.2mm;font-size:8pt;line-height:1.15;text-align:center}
.card .ph .dn b{display:block;font-size:13pt}
.card h3{font-size:12pt;font-weight:600;color:var(--navy);line-height:1.2;display:flex;justify-content:space-between;align-items:baseline;gap:3mm}
.card h3 small{font-family:Inter;font-weight:600;font-size:7.8pt;color:var(--grey);white-space:nowrap}
.tl{margin:1.8mm 0 1.8mm;display:grid;grid-template-columns:auto 1fr;column-gap:3mm;row-gap:1.3mm;font-size:9.1pt}
.tl .t{font-weight:700;color:var(--teal);white-space:nowrap;font-size:8.3pt;padding-top:.2mm}
.card .meta{display:flex;flex-wrap:wrap;gap:1.8mm;align-items:center;font-size:8.2pt}
.card .tip{margin-top:2mm;font-size:8.5pt;background:var(--sand);border-radius:1.8mm;padding:1.4mm 2.4mm;display:flex;gap:1.8mm;align-items:flex-start}
.card .tip .ic{color:#B58900;margin-top:.3mm}

.strip{display:grid;grid-template-columns:1fr 1fr 1fr;gap:3mm;margin:1mm 0 4mm}
.strip div{height:38mm;border-radius:3mm;background:center/cover}
.revs{display:grid;grid-template-columns:1fr 1fr;gap:3mm}
.revs div{background:var(--tint);border-radius:3mm;padding:2.6mm 3.5mm;font-size:8.6pt;font-style:italic}
.revs b{display:block;font-style:normal;font-size:7.8pt;color:var(--navy);margin-top:.8mm}
/* stays */
.hotel{display:grid;grid-template-columns:auto 1fr auto;gap:4mm;align-items:center;border:1px solid var(--line);border-radius:3mm;padding:3.6mm 4.5mm;margin-bottom:3mm}
.hotel .nb{width:13mm;height:13mm;border-radius:2.5mm;background:var(--navy);color:#fff;display:grid;place-items:center;text-align:center;font-family:Poppins;line-height:1}
.hotel .nb b{font-size:14pt;display:block}
.hotel .nb span{font-size:6.4pt;letter-spacing:.06em;color:var(--yellow)}
.hotel .pl{font-size:7.2pt;letter-spacing:.1em;text-transform:uppercase;color:var(--teal);font-weight:700}
.hotel .nm{font-family:Poppins;font-weight:600;color:var(--navy);font-size:11.5pt;line-height:1.25}
.hotel .tags{display:flex;gap:1.5mm;margin-top:1mm}
.hotel .wh{font-size:8pt;color:var(--grey);text-align:right;white-space:nowrap}
.hotel .wh b{display:block;color:var(--ink);font-size:8.6pt}

/* inclusions */
.inex{display:grid;grid-template-columns:1fr 1fr;gap:4mm}
.inex .col{border-radius:3mm;padding:3.5mm 4mm}
.inex .yes{background:var(--tealt)}
.inex .no{background:var(--coralt)}
.inex h4{font-size:9.5pt;display:flex;align-items:center;gap:1.8mm;margin-bottom:1.8mm}
.inex .yes h4{color:var(--teal)}
.inex .no h4{color:var(--coral)}
.inex li{list-style:none;display:flex;gap:1.8mm;font-size:9pt;margin-bottom:1.4mm;line-height:1.35}
.inex .yes li .ic{color:var(--teal);margin-top:.3mm}
.inex .no li .ic{color:var(--coral);margin-top:.3mm}
.pbx{display:grid;grid-template-columns:1fr 1fr;gap:4mm}
table.money td:last-child,table.money th:last-child{text-align:right;white-space:nowrap}
table.money tr.tot td{background:var(--navy)!important;color:#fff;font-weight:700;font-size:9pt}
table.money tr.tot td:last-child{color:var(--yellow)}

/* policies */
.pol{display:grid;grid-template-columns:1fr 1fr;gap:3.2mm}
.pol .box h4{font-size:9.6pt;color:var(--navy);display:flex;align-items:center;gap:1.6mm;margin-bottom:1.2mm}
.pol .box h4 .ic{color:var(--teal)}
.pol .box ul{padding-left:3.6mm;font-size:8.4pt}
.pol .box{padding:2.8mm 3.6mm}
.p7 table.t td{padding:1.7mm 2.4mm}
.p7 .alert{padding:2.4mm 3.6mm}
.pol .box li{margin-bottom:.7mm}
.pol .box p{font-size:8.1pt}
table.cx td:last-child{font-weight:600}
table.cx tr.full td{color:var(--coral)}

/* page 8 */
.chk{columns:2;column-gap:5mm;font-size:8.9pt}
.chk li{list-style:none;display:flex;gap:1.6mm;margin-bottom:1.1mm;break-inside:avoid}
.chk li .bx{width:3.2mm;height:3.2mm;border:.35mm solid var(--navy);border-radius:.7mm;flex:none;margin-top:.5mm}
.faq{display:grid;grid-template-columns:1fr 1fr;gap:3mm 5mm}
.faq div{border-left:.8mm solid var(--teal);padding:.4mm 0 .4mm 2.6mm}
.faq b{display:block;color:var(--navy);font-size:9.1pt;font-family:Poppins;font-weight:600;line-height:1.3}
.faq span{font-size:8.6pt;color:#374151}
.team{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm}
.team .m{display:flex;gap:2.5mm;align-items:center;border:1px solid var(--line);border-radius:3mm;padding:2.5mm 3mm}
.team .av{width:9.5mm;height:9.5mm;border-radius:50%;background:var(--navy);color:var(--yellow);display:grid;place-items:center;font-family:Poppins;font-weight:700;font-size:11pt;flex:none}
.team b{display:block;font-size:8.6pt;color:var(--navy)}
.team span{display:block;font-size:7.2pt;color:var(--grey);line-height:1.25}
.team a{font-size:8.2pt;font-weight:700;color:var(--teal)}
.qrs{display:grid;grid-template-columns:repeat(4,1fr);gap:3mm}
.qrs a{display:block;text-align:center;border:1px solid var(--line);border-radius:3mm;padding:2.5mm 2mm 2mm}
.qr{width:23mm;height:23mm;display:block;margin:0 auto 1.2mm}
.qr path{fill:var(--navy)}
.qrs b{font-size:8pt;color:var(--navy);display:block;line-height:1.2}
.qrs span{font-size:6.8pt;color:var(--grey)}
.partners{display:flex;align-items:center;justify-content:space-between;gap:3mm;border-top:1px solid var(--line);padding-top:2.5mm}
.partners img{height:8.5mm;object-fit:contain}
.partners .l{font-size:6.8pt;letter-spacing:.1em;color:var(--grey);text-transform:uppercase;font-weight:700;width:22mm;line-height:1.25}
.stars{color:var(--yellow);letter-spacing:.3mm}
</style>
