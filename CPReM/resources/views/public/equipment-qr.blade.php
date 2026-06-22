<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>{{ $equipment->brand }} {{ $equipment->model }} — CPReM</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: Arial, sans-serif;
      font-size: 11pt;
      background: #f4f4f4;
      color: #000;
      padding: 20px;
    }

    .sheet {
      max-width: 210mm;
      margin: 0 auto;
      background: #fff;
      padding: 14mm 16mm;
      box-shadow: 0 2px 12px rgba(0,0,0,0.15);
      border-radius: 6px;
    }

    /* Header */
    .hdr {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 2px solid #1F4E79;
    }
    .hdr img { height: 60px; width: auto; object-fit: contain; }
    .hdr-body { flex: 1; text-align: center; }
    .hdr-republic { font-size: 9pt; color: #555; }
    .hdr-agency { font-size: 12pt; font-weight: bold; color: #1F4E79; }
    .hdr-address { font-size: 9pt; color: #555; }
    .hdr-title { font-size: 13pt; font-weight: bold; margin-top: 4px; color: #1F4E79; }
    .hdr-spacer { width: 60px; }

    /* Status badge */
    .badge {
      display: inline-block;
      padding: 4px 14px;
      border-radius: 20px;
      font-size: 10pt;
      font-weight: bold;
      margin-bottom: 16px;
    }
    .badge-active   { background: #e6f4ea; color: #1e7e34; border: 1px solid #1e7e34; }
    .badge-warranty { background: #e3f2fd; color: #0d47a1; border: 1px solid #0d47a1; }
    .badge-nowarranty { background: #fce4ec; color: #880e4f; border: 1px solid #880e4f; }

    /* Info table */
    .tbl { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .tbl td { padding: 7px 10px; vertical-align: top; border: 1px solid #ddd; font-size: 10pt; }
    .tbl .lbl { background: #f0f4f8; font-weight: bold; width: 36%; color: #1F4E79; }

    /* Section heading */
    .sec-title {
      background: #1F4E79;
      color: #fff;
      font-weight: bold;
      font-size: 10pt;
      padding: 6px 10px;
      margin-bottom: 0;
    }

    /* Footer */
    .footer {
      margin-top: 20px;
      padding-top: 10px;
      border-top: 1px solid #ddd;
      text-align: center;
      font-size: 8pt;
      color: #999;
    }

    @media print {
      body { background: #fff; padding: 0; }
      .sheet { box-shadow: none; border-radius: 0; padding: 10mm 12mm; }
      .no-print { display: none !important; }
      @page { size: A4 portrait; margin: 12mm; }
    }
  </style>
</head>
<body>

<div class="sheet">

  {{-- Header --}}
  <div class="hdr">
    <img src="{{ asset('logo.png') }}" alt="DOLE" />
    <div class="hdr-body">
      <div class="hdr-republic">Republic of the Philippines</div>
      <div class="hdr-agency">DEPARTMENT OF LABOR AND EMPLOYMENT</div>
      <div class="hdr-address">Intramuros, Manila</div>
      <div class="hdr-title">EQUIPMENT INFORMATION</div>
    </div>
    <div class="hdr-spacer"></div>
  </div>

  {{-- Warranty badge --}}
  @if($equipment->under_warranty)
    <span class="badge badge-warranty">Under Warranty</span>
  @else
    <span class="badge badge-nowarranty">No Warranty</span>
  @endif

  {{-- Equipment Details --}}
  <div class="sec-title">Equipment Details</div>
  <table class="tbl">
    <tr>
      <td class="lbl">Equipment Type</td>
      <td>{{ $equipment->type->name ?? '—' }}</td>
    </tr>
    <tr>
      <td class="lbl">Brand</td>
      <td>{{ $equipment->brand }}</td>
    </tr>
    <tr>
      <td class="lbl">Model</td>
      <td>{{ $equipment->model }}</td>
    </tr>
    <tr>
      <td class="lbl">Serial Number</td>
      <td>{{ $equipment->serial_number }}</td>
    </tr>
    <tr>
      <td class="lbl">Property Number</td>
      <td>{{ $equipment->property_number ?? '—' }}</td>
    </tr>
    <tr>
      <td class="lbl">Date of Acquisition</td>
      <td>{{ $equipment->date_of_acquisition ?? '—' }}</td>
    </tr>
    @if($equipment->under_warranty && $equipment->warranty_expiry)
    <tr>
      <td class="lbl">Warranty Expiry</td>
      <td>{{ $equipment->warranty_expiry }}</td>
    </tr>
    @endif
  </table>

  {{-- Assignment --}}
  <div class="sec-title">Assignment</div>
  <table class="tbl">
    <tr>
      <td class="lbl">Office</td>
      <td>{{ $equipment->office->name ?? '—' }}</td>
    </tr>
    <tr>
      <td class="lbl">Division</td>
      <td>{{ $equipment->office->division ?? '—' }}</td>
    </tr>
    <tr>
      <td class="lbl">Accountable Officer</td>
      <td>{{ $equipment->accountableOfficer->name ?? '—' }}</td>
    </tr>
    <tr>
      <td class="lbl">Position Title</td>
      <td>{{ $equipment->accountableOfficer->position_title ?? '—' }}</td>
    </tr>
  </table>

  {{-- PM History --}}
  <div class="sec-title">PM History</div>
  @if($equipment->pmRecords->isEmpty())
    <table class="tbl">
      <tr>
        <td style="text-align:center;color:#999;padding:16px;">No PM records yet for this equipment.</td>
      </tr>
    </table>
  @else
    <table class="tbl" style="margin-bottom:16px;">
      <thead>
        <tr>
          <td class="lbl" style="text-align:center;width:20%">Date</td>
          <td class="lbl" style="text-align:center;width:25%">Performed By</td>
          <td class="lbl" style="text-align:center;width:25%">Status</td>
          <td class="lbl" style="text-align:center;width:15%">Acknowledged</td>
        </tr>
      </thead>
      <tbody>
        @foreach($equipment->pmRecords as $pm)
        <tr>
          <td style="text-align:center;">{{ $pm->date_conducted->toDateString() }}</td>
          <td style="text-align:center;">{{ $pm->performedBy->name ?? '—' }}</td>
          <td style="text-align:center;">
            @php
              $statusMap = [
                'serviceable'           => ['label' => 'Serviceable',          'color' => '#1e7e34', 'bg' => '#e6f4ea'],
                'for_repair'            => ['label' => 'For Repair',           'color' => '#856404', 'bg' => '#fff3cd'],
                'for_parts_replacement' => ['label' => 'For Parts Replacement','color' => '#721c24', 'bg' => '#fce4ec'],
                'unserviceable'         => ['label' => 'Unserviceable',        'color' => '#721c24', 'bg' => '#fce4ec'],
              ];
              $s = $statusMap[$pm->equipment_status->value] ?? ['label' => $pm->equipment_status->value, 'color' => '#555', 'bg' => '#eee'];
            @endphp
            <span style="background:{{ $s['bg'] }};color:{{ $s['color'] }};padding:2px 10px;border-radius:12px;font-size:9pt;font-weight:bold;">
              {{ $s['label'] }}
            </span>
          </td>
          <td style="text-align:center;">
            @if($pm->is_acknowledged)
              <span style="color:#1e7e34;font-weight:bold;">✓ Yes</span>
            @else
              <span style="color:#856404;">Pending</span>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  @endif

  {{-- Print button --}}
  <div class="no-print" style="text-align:center; margin-top: 16px;">
    <button onclick="window.print()" style="padding:10px 32px;background:#1F4E79;color:#fff;border:none;border-radius:6px;font-size:13px;cursor:pointer;font-weight:bold;">
      🖨 Print
    </button>
  </div>

  <div class="footer">
    CPReM — Computerized Preventive Maintenance System &nbsp;|&nbsp; DOLE Caraga Regional Office
  </div>

</div>

</body>
</html>