<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>@yield('title')</title>
<style>
  @page { margin: 22mm 16mm 20mm; }
  * { box-sizing: border-box; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #111B17; line-height: 1.45; }
  .mono { font-family: "DejaVu Sans Mono", monospace; }
  h1 { font-size: 15pt; margin: 0; letter-spacing: -.2pt; }
  h2 { font-size: 10pt; margin: 16pt 0 6pt; text-transform: uppercase; letter-spacing: .8pt; color: #0A7B5C; }
  p { margin: 0 0 6pt; }
  .muted { color: #55625C; } .small { font-size: 8pt; }
  table { width: 100%; border-collapse: collapse; }
  .letterhead td { vertical-align: top; padding: 0; }
  .lender { font-size: 13pt; font-weight: bold; color: #0D2620; }
  .doc-title { text-align: right; }
  .doc-title .ref { font-family: "DejaVu Sans Mono", monospace; font-size: 10pt; color: #0A7B5C; }
  .rule { height: 3pt; background: #0D2620; margin: 10pt 0 2pt; }
  .rule-accent { height: 1.5pt; width: 60pt; background: #F2643A; margin-bottom: 12pt; }
  .kv td { padding: 3pt 0; vertical-align: top; }
  .kv td.k { color: #55625C; width: 50%; padding-right: 8pt; }
  .kv td.v { font-weight: bold; }
  .cols > tbody > tr > td { width: 50%; vertical-align: top; padding: 0; }
  .cols > tbody > tr > td + td { padding-left: 18pt; }
  .figures td { width: 25%; border: 1pt solid #E1E7E4; padding: 7pt 9pt; vertical-align: top; }
  .figures .lbl { font-size: 7pt; text-transform: uppercase; letter-spacing: .7pt; color: #55625C; }
  .figures .val { font-family: "DejaVu Sans Mono", monospace; font-size: 11.5pt; font-weight: bold; margin-top: 2pt; }
  .figures td.hl { background: #0D2620; color: #fff; border-color: #0D2620; }
  .figures td.hl .lbl { color: #9DB8AE; }
  .sched th { font-size: 7pt; text-transform: uppercase; letter-spacing: .5pt; color: #55625C; text-align: left; padding: 5pt 5pt; border-bottom: 1.2pt solid #0D2620; background: #F2F5F3; }
  .sched td { padding: 4pt 5pt; border-bottom: .6pt solid #E1E7E4; font-size: 8.5pt; }
  .sched .num { text-align: right; font-family: "DejaVu Sans Mono", monospace; white-space: nowrap; }
  .sched tr.paid td { color: #55625C; }
  .sched tfoot td { font-weight: bold; border-top: 1.2pt solid #0D2620; border-bottom: 0; background: #F2F5F3; }
  .sched thead { display: table-header-group; }
  .sched tr { page-break-inside: avoid; }
  .sched td:nth-child(2) { white-space: nowrap; }
  .sched.compact td { padding: 2.6pt 5pt; font-size: 8pt; }
  ol.terms { margin: 0; padding-left: 15pt; }
  ol.terms li { margin-bottom: 5pt; text-align: justify; }
  .sig td { width: 50%; padding: 30pt 14pt 0 0; vertical-align: top; }
  .sig .line { border-top: .8pt solid #111B17; padding-top: 3pt; font-weight: bold; }
  .sig .role { font-size: 8pt; color: #55625C; }
  .box { border: 1pt solid #E1E7E4; background: #F7F9F8; padding: 8pt 10pt; }
  .footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5pt; color: #66736D; border-top: .6pt solid #E1E7E4; padding-top: 4pt; }
  .page-break { page-break-before: always; }
</style>
</head>
<body>
<div class="footer"><table><tr><td>{{ $lender['name'] }} · {{ $loan->reference }} · @yield('title')</td><td></td></tr></table></div>

<table class="letterhead"><tr>
  <td>
    <div class="lender">{{ $lender['name'] }}</div>
    @if($lender['address'])<div class="muted small">{{ $lender['address'] }}</div>@endif
    @if($lender['contact'])<div class="muted small">{{ $lender['contact'] }}</div>@endif
  </td>
  <td class="doc-title">
    <h1>@yield('title')</h1>
    <div class="ref">{{ $loan->reference }}</div>
    <div class="muted small">Generated {{ now()->format('F j, Y g:i A') }}</div>
  </td>
</tr></table>
<div class="rule"></div><div class="rule-accent"></div>

@yield('body')
</body>
</html>
