<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PM Record #{{ $record->id }} — Print Preview</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: "Times New Roman", Times, serif;
      font-size: 10pt;
      background: #e8eaed;
      color: #000;
    }

    /* ── Preview Toolbar ──────────────────────────────────────── */
    .preview-bar {
      position: sticky;
      top: 0;
      z-index: 10;
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: #1F4E79;
      padding: 10px 20px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }
    .preview-bar__left { display: flex; align-items: center; gap: 16px; }
    .preview-bar__title { color: #fff; font-family: Arial, sans-serif; font-size: 14px; font-weight: 600; }
    .pv-btn {
      display: inline-flex; align-items: center; gap: 6px;
      border: none; border-radius: 6px; padding: 8px 18px;
      font-family: Arial, sans-serif; font-size: 13px; font-weight: 600;
      cursor: pointer; transition: opacity 0.15s; text-decoration: none;
    }
    .pv-btn:hover { opacity: 0.85; }
    .pv-btn--primary { background: #fff; color: #1F4E79; }
    .pv-btn--ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,0.5); }

    /* ── Sheet ────────────────────────────────────────────────── */
    .sheet {
      width: 210mm;
      min-height: 297mm;
      margin: 24px auto;
      padding: 12mm 14mm;
      background: #fff;
      box-shadow: 0 2px 12px rgba(0,0,0,0.25);
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }

    /* ── Header ───────────────────────────────────────────────── */
    .hdr { display: flex; align-items: center; margin-bottom: 12px; }
    .hdr-logo { width: 90px; height: 90px; object-fit: contain; flex-shrink: 0; }
    .hdr-body { flex: 1; text-align: center; line-height: 1.4; }
    .hdr-line   { font-size: 10pt; }
    .hdr-agency { font-size: 12pt; font-weight: bold; }
    .hdr-title  { font-size: 12pt; font-weight: bold; margin-top: 6px; }

    /* ── Tables ───────────────────────────────────────────────── */
    .tbl {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 6px;
      table-layout: fixed;
    }
    .tbl td, .tbl th {
      border: 1px solid #000;
      padding: 3px 6px;
      vertical-align: top;
      word-wrap: break-word;
    }
    .lbl { font-weight: bold; background: #F2F6FB; }
    .hint { font-weight: normal; font-style: italic; font-size: 8pt; }

    /* Checklist header */
    .chk th { text-align: center; font-weight: bold; background: #1F4E79; color: #fff; }
    .chk thead { display: table-header-group; }

    /* Section row */
    .sec td { font-weight: bold; background: #DCE6F1; color: #1F4E79; }

    /* Options (checkboxes) */
    .opts span { display: inline-block; margin-right: 8px; white-space: nowrap; }
    .opts.perf span, .opts.cond span { display: inline-block; width: 48%; margin: 1px 0; font-size: 9pt; }
    .opts.status span { display: block; margin: 2px 0; }

    /* Page breaks */
    .tbl tr { page-break-inside: avoid; break-inside: avoid; }

    /* Bands */
    .band { font-weight: bold; text-align: center; background: #1F4E79; color: #fff; }

    .fill { height: 42px; }
    .sig  { height: 34px; }
    .ack  { font-size: 8.5pt; line-height: 1.3; padding: 5px 6px; }

    /* ── Print ────────────────────────────────────────────────── */
    @media print {
      .no-print { display: none !important; }
      body { background: #fff; }
      .sheet { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 0; }
      .tbl tr { page-break-inside: avoid; }
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
      @page { size: A4 portrait; margin: 12mm; }
    }
  </style>
</head>
<body>

<!-- Preview Toolbar -->
<div class="preview-bar no-print">
  <div class="preview-bar__left">
    <button class="pv-btn pv-btn--ghost" onclick="window.close(); if(!window.closed) window.history.back();">
      ← Back
    </button>
    <span class="preview-bar__title">Print Preview — PM Record #{{ $record->id }}</span>
  </div>
  <button class="pv-btn pv-btn--primary" onclick="window.print()">
    🖨 Print
  </button>
</div>

<!-- Sheet -->
<div class="sheet">

  {{-- ── Header ──────────────────────────────────────────────── --}}
  <div class="hdr">
    <img src="{{ asset('logo.png') }}" class="hdr-logo" alt="Logo" />
    <div class="hdr-body">
      <div class="hdr-line">Republic of the Philippines</div>
      <div class="hdr-agency">DEPARTMENT OF LABOR AND EMPLOYMENT</div>
      <div class="hdr-line">Intramuros, Manila</div>
      <div class="hdr-title">PREVENTIVE MAINTENANCE CHECKLIST</div>
      <div class="hdr-line">({{ $record->equipment->type->name ?? '' }})</div>
    </div>
    <img src="{{ asset('bp.png') }}" class="hdr-logo" alt="BP" />
  </div>

  {{-- ── Equipment Info ───────────────────────────────────────── --}}
  <table class="tbl">
    <colgroup>
      <col style="width:24%"><col style="width:30%">
      <col style="width:20%"><col style="width:26%">
    </colgroup>
    <tbody>
      <tr>
        <td class="lbl">Office</td>
        <td>{{ $record->equipment->office->name ?? '' }}</td>
        <td class="lbl">Division</td>
        <td>{{ $record->equipment->office->division ?? '' }}</td>
      </tr>
      <tr>
        <td class="lbl">Name of Accountable Officer</td>
        <td>{{ $record->equipment->accountableOfficer->name ?? '' }}</td>
        <td class="lbl">Position Title</td>
        <td>{{ $record->equipment->accountableOfficer->position_title ?? '' }}</td>
      </tr>
      <tr>
        <td class="lbl">Brand</td>
        <td>{{ $record->equipment->brand }}</td>
        <td class="lbl">Model</td>
        <td>{{ $record->equipment->model }}</td>
      </tr>
      <tr>
        <td class="lbl">Serial No.</td>
        <td>{{ $record->equipment->serial_number }}</td>
        <td class="lbl">Property No.</td>
        <td>{{ $record->equipment->property_number ?? '' }}</td>
      </tr>
      <tr>
        <td class="lbl">Date of Acquisition <span class="hint">(yyyy/mm/dd)</span></td>
        <td colspan="3">{{ $record->equipment->date_of_acquisition ?? '' }}</td>
      </tr>
    </tbody>
  </table>

  {{-- ── Checklist ────────────────────────────────────────────── --}}
  <table class="tbl chk">
    <colgroup>
      <col style="width:20%"><col style="width:34%">
      <col style="width:23%"><col style="width:23%">
    </colgroup>
    <thead>
      <tr>
        <th>Component</th>
        <th>Activity Performed</th>
        <th>Performed?</th>
        <th>Condition</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($sections as $section => $items)
        <tr class="sec"><td colspan="4">{{ $section }}</td></tr>
        @foreach ($items as $item)
          <tr>
            <td>{{ $item->template->component ?? '' }}</td>
            <td>{{ $item->template->activity_performed ?? '' }}</td>
            <td class="opts perf">
              <span>{{ $item->performed?->value === 'yes' ? '☑' : '☐' }} Yes</span>
              <span>{{ $item->performed?->value === 'no'  ? '☑' : '☐' }} No</span>
              <span>{{ $item->performed?->value === 'na'  ? '☑' : '☐' }} N/A</span>
            </td>
            <td class="opts cond">
              <span>{{ $item->condition?->value === 'good'       ? '☑' : '☐' }} Good</span>
              <span>{{ $item->condition?->value === 'with_issue' ? '☑' : '☐' }} w/ Issue</span>
              <span>{{ $item->condition?->value === 'defective'  ? '☑' : '☐' }} Defective</span>
              <span>{{ $item->condition?->value === 'na'         ? '☑' : '☐' }} N/A</span>
            </td>
          </tr>
        @endforeach
      @endforeach
    </tbody>
  </table>

  {{-- ── Warranty ─────────────────────────────────────────────── --}}
  <table class="tbl">
    <colgroup>
      <col style="width:30%"><col style="width:20%">
      <col style="width:24%"><col style="width:26%">
    </colgroup>
    <tbody>
      <tr><td colspan="4" class="band">Warranty</td></tr>
      <tr>
        <td class="lbl">Is the equipment under warranty?</td>
        <td class="opts">
          <span>{{ $record->equipment->under_warranty ? '☑' : '☐' }} Yes</span>
          <span>{{ !$record->equipment->under_warranty ? '☑' : '☐' }} No</span>
        </td>
        <td class="lbl">If yes, expiry date:</td>
        <td>{{ $record->equipment->warranty_expiry ?? '' }}</td>
      </tr>
    </tbody>
  </table>

  {{-- ── Diagnosis / Action / Status ────────────────────────────── --}}
  <table class="tbl">
    <tbody>
      <tr><td class="band">Diagnosis/Findings</td></tr>
      <tr><td class="fill">{{ $record->diagnosis }}</td></tr>
      <tr><td class="band">Action Taken/Recommendation</td></tr>
      <tr><td class="fill">{{ $record->action_taken }}</td></tr>
      <tr><td class="band">Equipment Status</td></tr>
      <tr>
        <td class="opts status">
          <span>{{ $record->equipment_status?->value === 'serviceable'           ? '☑' : '☐' }} Serviceable (Good Working Condition)</span>
          <span>{{ $record->equipment_status?->value === 'for_repair'            ? '☑' : '☐' }} For Repair</span>
          <span>{{ $record->equipment_status?->value === 'for_parts_replacement' ? '☑' : '☐' }} For Parts Replacement</span>
          <span>{{ $record->equipment_status?->value === 'unserviceable'         ? '☑' : '☐' }} Unserviceable (Beyond Repair/For Disposal)</span>
        </td>
      </tr>
    </tbody>
  </table>

  {{-- ── Personnel ────────────────────────────────────────────── --}}
  <table class="tbl">
    <colgroup><col style="width:42%"><col style="width:58%"></colgroup>
    <tbody>
      <tr>
        <td class="lbl">Date Conducted <span class="hint">(yyyy/mm/dd)</span></td>
        <td>{{ $record->date_conducted }}</td>
      </tr>
      <tr>
        <td class="lbl">Name of personnel who performed the maintenance</td>
        <td>{{ $record->performedBy->name ?? '' }}</td>
      </tr>
      <tr>
        <td class="lbl">Position</td>
        <td>{{ $record->performedBy->position_title ?? '' }}</td>
      </tr>
      <tr>
        <td class="lbl">Signature</td>
        <td class="sig"></td>
      </tr>
      <tr>
        <td class="lbl">Name of PS-MISD Technical Partner</td>
        <td>{{ $record->technicalPartner->name ?? '' }}</td>
      </tr>
    </tbody>
  </table>

  {{-- ── User Acknowledgement ─────────────────────────────────── --}}
  <table class="tbl">
    <colgroup>
      <col style="width:18%"><col style="width:42%">
      <col style="width:14%"><col style="width:26%">
    </colgroup>
    <tbody>
      <tr>
        <td colspan="4" class="ack">
          <strong>User Acknowledgement</strong>&nbsp;
          I hereby acknowledge that the preventive maintenance activity has been performed on my assigned equipment.
          I confirm that the device has been inspected, and any diagnosed issues and corresponding actions or
          recommendations have been properly discussed with me.
        </td>
      </tr>
      <tr>
        <td class="lbl">Name</td>
        <td>{{ $record->acknowledgedBy->name ?? $record->equipment->accountableOfficer->name ?? '' }}</td>
        <td class="lbl">Position</td>
        <td>{{ $record->acknowledgedBy->position_title ?? $record->equipment->accountableOfficer->position_title ?? '' }}</td>
      </tr>
      <tr>
        <td class="lbl">Signature</td>
        <td colspan="3" class="sig"></td>
      </tr>
    </tbody>
  </table>

</div><!-- /.sheet -->
</body>
</html>