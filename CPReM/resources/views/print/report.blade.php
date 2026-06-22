<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PM Report {{ $year }} — CPReM</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: Arial, sans-serif; font-size: 10pt; background: #e8eaed; color: #000; }

    /* Preview toolbar */
    .preview-bar { position: sticky; top: 0; z-index: 10; display: flex; align-items: center; justify-content: space-between; background: #1F4E79; padding: 10px 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
    .preview-bar__left { display: flex; align-items: center; gap: 16px; }
    .preview-bar__title { color: #fff; font-family: Arial, sans-serif; font-size: 14px; font-weight: 600; }
    .pv-btn { display: inline-flex; align-items: center; gap: 6px; border: none; border-radius: 6px; padding: 8px 18px; font-family: Arial, sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; }
    .pv-btn--primary { background: #fff; color: #1F4E79; }
    .pv-btn--ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,0.5); }

    /* Sheet */
    .sheet { width: 277mm; min-height: 210mm; margin: 24px auto; padding: 12mm 14mm; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,0.25); }

    /* Header */
    .hdr { display: flex; align-items: center; gap: 16px; margin-bottom: 10px; }
    .hdr img { height: 60px; width: auto; object-fit: contain; }
    .hdr-body { flex: 1; text-align: center; line-height: 1.5; }
    .hdr-republic { font-size: 9pt; }
    .hdr-agency { font-size: 11pt; font-weight: bold; }
    .hdr-title { font-size: 12pt; font-weight: bold; margin-top: 4px; }
    .hdr-sub { font-size: 9pt; color: #555; }
    .hdr-spacer { width: 60px; }

    /* Divider */
    .divider { border: none; border-top: 2px solid #1F4E79; margin: 8px 0 12px; }

    /* Summary boxes */
    .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 14px; }
    .sum-box { border: 1px solid #ddd; border-radius: 6px; padding: 8px 10px; text-align: center; }
    .sum-box .label { font-size: 8pt; color: #555; margin-bottom: 2px; }
    .sum-box .value { font-size: 18pt; font-weight: bold; line-height: 1; }
    .sum-box.primary  { border-color: #1F4E79; } .sum-box.primary .value  { color: #1F4E79; }
    .sum-box.success  { border-color: #1e7e34; } .sum-box.success .value  { color: #1e7e34; }
    .sum-box.warning  { border-color: #856404; } .sum-box.warning .value  { color: #856404; }
    .sum-box.danger   { border-color: #721c24; } .sum-box.danger .value   { color: #721c24; }

    /* Tables */
    .tbl { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 14px; }
    .tbl th { background: #1F4E79; color: #fff; padding: 5px 8px; text-align: center; font-weight: bold; }
    .tbl td { border: 1px solid #ddd; padding: 4px 8px; text-align: center; }
    .tbl td.lft { text-align: left; font-weight: 500; }
    .tbl tr:nth-child(even) td { background: #f8f8f8; }
    .tbl .sec-hdr td { background: #DCE6F1; font-weight: bold; color: #1F4E79; text-align: left; }

    /* Status badges */
    .badge { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 8pt; font-weight: bold; }
    .b-ok  { background: #e6f4ea; color: #1e7e34; }
    .b-wr  { background: #fff3cd; color: #856404; }
    .b-err { background: #fce4ec; color: #721c24; }

    /* Section title */
    .sec-title { font-size: 10pt; font-weight: bold; color: #1F4E79; border-bottom: 1px solid #1F4E79; padding-bottom: 3px; margin-bottom: 8px; margin-top: 12px; }

    /* Footer */
    .footer { margin-top: 14px; border-top: 1px solid #ddd; padding-top: 6px; font-size: 7.5pt; color: #999; text-align: center; }

    @media print {
      .no-print { display: none !important; }
      body { background: #fff; }
      .sheet { margin: 0; box-shadow: none; width: 100%; padding: 8mm 10mm; }
      @page { size: A4 landscape; margin: 10mm; }
    }
  </style>
</head>
<body>

<!-- Preview Toolbar -->
<div class="preview-bar no-print">
  <div class="preview-bar__left">
    <button class="pv-btn pv-btn--ghost" onclick="window.close(); if(!window.closed) window.history.back();">← Back</button>
    <span class="preview-bar__title">
      Print Preview — {{ $periodLabel }} PM Report {{ $year }}
      @if($office) — {{ $office->name }} @endif
    </span>
  </div>
  <button class="pv-btn pv-btn--primary" onclick="window.print()">🖨 Print</button>
</div>

<div class="sheet">

  {{-- Header --}}
  <div class="hdr">
    <img src="{{ asset('logo.png') }}" alt="DOLE" />
    <div class="hdr-body">
      <div class="hdr-republic">Republic of the Philippines</div>
      <div class="hdr-agency">DEPARTMENT OF LABOR AND EMPLOYMENT</div>
      <div class="hdr-republic">Intramuros, Manila</div>
      <div class="hdr-title">PREVENTIVE MAINTENANCE REPORT</div>
      <div class="hdr-sub">
        {{ $periodLabel }} Report — {{ $year }}
        @if($office) | {{ $office->name }} @if($office->division) — {{ $office->division }} @endif @else | All Offices @endif
      </div>
    </div>
    <div class="hdr-spacer"></div>
  </div>
  <hr class="divider" />

  {{-- Summary --}}
  <div class="summary-grid">
    <div class="sum-box primary">
      <div class="label">Total PM Sessions</div>
      <div class="value">{{ $summary['total'] }}</div>
    </div>
    <div class="sum-box success">
      <div class="label">Acknowledged</div>
      <div class="value">{{ $summary['acknowledged'] }}</div>
    </div>
    <div class="sum-box warning">
      <div class="label">Pending</div>
      <div class="value">{{ $summary['pending'] }}</div>
    </div>
    <div class="sum-box danger">
      <div class="label">For Repair / Parts</div>
      <div class="value">{{ $summary['forRepair'] + $summary['forParts'] }}</div>
    </div>
  </div>

  {{-- Status Summary --}}
  <div class="summary-grid">
    <div class="sum-box success">
      <div class="label">Serviceable</div>
      <div class="value">{{ $summary['serviceable'] }}</div>
    </div>
    <div class="sum-box warning">
      <div class="label">For Repair</div>
      <div class="value">{{ $summary['forRepair'] }}</div>
    </div>
    <div class="sum-box danger">
      <div class="label">For Parts Replacement</div>
      <div class="value">{{ $summary['forParts'] }}</div>
    </div>
    <div class="sum-box danger">
      <div class="label">Unserviceable</div>
      <div class="value">{{ $summary['unserviceable'] }}</div>
    </div>
  </div>

  {{-- Period Breakdown --}}
  <div class="sec-title">{{ $periodLabel }} Breakdown</div>
  <table class="tbl">
    <thead>
      <tr>
        <th style="text-align:left; width:15%">Period</th>
        <th>Total</th>
        <th>Serviceable</th>
        <th>For Repair</th>
        <th>For Parts</th>
        <th>Unserviceable</th>
        <th>Acknowledged</th>
        <th>Pending</th>
      </tr>
    </thead>
    <tbody>
      @foreach($breakdown as $row)
      <tr>
        <td class="lft">{{ $row['label'] }}</td>
        <td><strong>{{ $row['total'] }}</strong></td>
        <td><span class="badge b-ok">{{ $row['serviceable'] }}</span></td>
        <td><span class="badge b-wr">{{ $row['for_repair'] }}</span></td>
        <td><span class="badge b-err">{{ $row['for_parts'] }}</span></td>
        <td><span class="badge b-err">{{ $row['unserviceable'] }}</span></td>
        <td><span class="badge b-ok">{{ $row['acknowledged'] }}</span></td>
        <td><span class="badge b-wr">{{ $row['total'] - $row['acknowledged'] }}</span></td>
      </tr>
      @endforeach
    </tbody>
  </table>

  {{-- By Office --}}
  @if(count($byOffice) > 1 || (count($byOffice) === 1 && !$office))
  <div class="sec-title">Breakdown by Office</div>
  <table class="tbl">
    <thead>
      <tr>
        <th style="text-align:left; width:22%">Office</th>
        <th style="text-align:left; width:15%">Division</th>
        <th>Total</th>
        <th>Serviceable</th>
        <th>For Repair</th>
        <th>For Parts</th>
        <th>Unserviceable</th>
        <th>Acknowledged</th>
      </tr>
    </thead>
    <tbody>
      @foreach($byOffice as $row)
      <tr>
        <td class="lft">{{ $row->office_name }}</td>
        <td class="lft" style="font-size:8pt;color:#555;">{{ $row->division ?? '—' }}</td>
        <td><strong>{{ $row->total }}</strong></td>
        <td><span class="badge b-ok">{{ $row->serviceable }}</span></td>
        <td><span class="badge b-wr">{{ $row->for_repair }}</span></td>
        <td><span class="badge b-err">{{ $row->for_parts }}</span></td>
        <td><span class="badge b-err">{{ $row->unserviceable }}</span></td>
        <td><span class="badge b-ok">{{ $row->acknowledged }}</span></td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif

  <div class="footer">
    Generated: {{ $generatedAt }} &nbsp;|&nbsp; CPReM — Computerized Preventive Maintenance System &nbsp;|&nbsp; DOLE Caraga Regional Office
  </div>

</div>
</body>
</html>