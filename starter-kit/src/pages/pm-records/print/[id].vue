<script setup lang="ts">
import { onMounted, computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import axios from 'axios'

definePage({
  meta: {
    layout: 'blank',
    public: false,
  },
})

const route = useRoute()
const BASE  = import.meta.env.VITE_API_BASE_URL
const id    = Number(route.params.id)
const logoSrc = `${window.location.origin}/logo.png`

const record    = ref<any>(null)
const isLoading  = ref(true)

const checklistSections = computed(() => {
  if (!record.value?.checklist_items) return {}
  return record.value.checklist_items.reduce((acc: any, item: any) => {
    const section = item.template?.section ?? 'Other'
    if (!acc[section]) acc[section] = []
    acc[section].push(item)
    return acc
  }, {})
})

function ck(condition: boolean) {
  return condition ? '☑' : '☐'
}

function fmtDate(d: string | null) {
  if (!d) return ''
  return d
}

onMounted(async () => {
  try {
    const { data } = await axios.get(`${BASE}/pm-records/${id}`)
    record.value = data.data
  } finally {
    isLoading.value = false
  }
})

function doPrint() {
  window.print()
}
function goBack() {
  window.close()
  // fallback if window wasn't opened by script
  if (!window.closed) window.history.back()
}
</script>

<template>
  <div v-if="isLoading" style="padding:4rem;text-align:center;font-family:Arial">Loading…</div>

  <div v-else-if="record" class="preview-wrap">

    <!-- Sticky preview toolbar (hidden when printing) -->
    <div class="preview-bar no-print">
      <div class="preview-bar__left">
        <button class="pv-btn pv-btn--ghost" @click="goBack">
          <span style="font-size:16px">←</span> Back
        </button>
        <span class="preview-bar__title">Print Preview — PM Record #{{ id }}</span>
      </div>
      <button class="pv-btn pv-btn--primary" @click="doPrint">
        🖨 Print
      </button>
    </div>

    <!-- The page sheet -->
    <div class="sheet">

    <!-- ── Header ──────────────────────────────────────────────── -->
    <div class="hdr">
      <img :src="logoSrc" class="hdr-logo" alt="DOLE" />
      <div class="hdr-body">
        <div class="hdr-line">Republic of the Philippines</div>
        <div class="hdr-agency">DEPARTMENT OF LABOR AND EMPLOYMENT</div>
        <div class="hdr-line">Intramuros, Manila</div>
        <div class="hdr-title">PREVENTIVE MAINTENANCE CHECKLIST</div>
        <div class="hdr-line">({{ record.equipment?.type?.name }})</div>
      </div>
      <div class="hdr-spacer"></div>
    </div>

    <!-- ── Equipment Info ─────────────────────────────────────── -->
    <table class="tbl">
      <colgroup>
        <col style="width:24%"><col style="width:30%">
        <col style="width:20%"><col style="width:26%">
      </colgroup>
      <tbody>
        <tr>
          <td class="lbl">Office</td>
          <td>{{ record.equipment?.office?.name }}</td>
          <td class="lbl">Division</td>
          <td>{{ record.equipment?.office?.division }}</td>
        </tr>
        <tr>
          <td class="lbl">Name of Accountable Officer</td>
          <td>{{ record.equipment?.accountable_officer?.name }}</td>
          <td class="lbl">Position Title</td>
          <td>{{ record.equipment?.accountable_officer?.position_title }}</td>
        </tr>
        <tr>
          <td class="lbl">Brand</td>
          <td>{{ record.equipment?.brand }}</td>
          <td class="lbl">Model</td>
          <td>{{ record.equipment?.model }}</td>
        </tr>
        <tr>
          <td class="lbl">Serial No.</td>
          <td>{{ record.equipment?.serial_number }}</td>
          <td class="lbl">Property No.</td>
          <td>{{ record.equipment?.property_number }}</td>
        </tr>
        <tr>
          <td class="lbl">Date of Acquisition <span class="hint">(yyyy/mm/dd)</span></td>
          <td colspan="3">{{ fmtDate(record.equipment?.date_of_acquisition) }}</td>
        </tr>
      </tbody>
    </table>

    <!-- ── Checklist ──────────────────────────────────────────── -->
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
        <template v-for="(items, section) in checklistSections" :key="section">
          <tr class="sec"><td colspan="4">{{ section }}</td></tr>
          <tr v-for="item in (items as any[])" :key="item.id">
            <td>{{ item.template?.component }}</td>
            <td>{{ item.template?.activity_performed }}</td>
            <td class="opts perf">
              <span>{{ ck(item.performed?.value === 'yes') }} Yes</span>
              <span>{{ ck(item.performed?.value === 'no') }} No</span>
              <span>{{ ck(item.performed?.value === 'na') }} N/A</span>
            </td>
            <td class="opts cond">
              <span>{{ ck(item.condition?.value === 'good') }} Good</span>
              <span>{{ ck(item.condition?.value === 'with_issue') }} w/ Issue</span>
              <span>{{ ck(item.condition?.value === 'defective') }} Defective</span>
              <span>{{ ck(item.condition?.value === 'na') }} N/A</span>
            </td>
          </tr>
        </template>
      </tbody>
    </table>

    <!-- ── Warranty ───────────────────────────────────────────── -->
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
            <span>{{ ck(record.equipment?.under_warranty) }} Yes</span>
            <span>{{ ck(!record.equipment?.under_warranty) }} No</span>
          </td>
          <td class="lbl">If yes, expiry date:</td>
          <td>{{ fmtDate(record.equipment?.warranty_expiry) }}</td>
        </tr>
      </tbody>
    </table>

    <!-- ── Diagnosis / Action / Status ────────────────────────── -->
    <table class="tbl">
      <tbody>
        <tr><td class="band">Diagnosis/Findings</td></tr>
        <tr><td class="fill">{{ record.diagnosis }}</td></tr>
        <tr><td class="band">Action Taken/Recommendation</td></tr>
        <tr><td class="fill">{{ record.action_taken }}</td></tr>
        <tr><td class="band">Equipment Status</td></tr>
        <tr>
          <td class="opts status">
            <span>{{ ck(record.equipment_status?.value === 'serviceable') }} Serviceable (Good Working Condition)</span>
            <span>{{ ck(record.equipment_status?.value === 'for_repair') }} For Repair</span>
            <span>{{ ck(record.equipment_status?.value === 'for_parts_replacement') }} For Parts Replacement</span>
            <span>{{ ck(record.equipment_status?.value === 'unserviceable') }} Unserviceable (Beyond Repair/For Disposal)</span>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- ── Personnel ──────────────────────────────────────────── -->
    <table class="tbl">
      <colgroup><col style="width:42%"><col style="width:58%"></colgroup>
      <tbody>
        <tr>
          <td class="lbl">Date Conducted <span class="hint">(yyyy/mm/dd)</span></td>
          <td>{{ fmtDate(record.date_conducted) }}</td>
        </tr>
        <tr>
          <td class="lbl">Name of personnel who performed the maintenance</td>
          <td>{{ record.performed_by?.name }}</td>
        </tr>
        <tr>
          <td class="lbl">Position</td>
          <td>{{ record.performed_by?.position_title }}</td>
        </tr>
        <tr>
          <td class="lbl">Signature</td>
          <td class="sig"></td>
        </tr>
        <tr>
          <td class="lbl">Name of PS-MISD Technical Partner</td>
          <td>{{ record.technical_partner?.name }}</td>
        </tr>
      </tbody>
    </table>

    <!-- ── User Acknowledgement ───────────────────────────────── -->
    <table class="tbl">
      <colgroup>
        <col style="width:18%"><col style="width:42%">
        <col style="width:14%"><col style="width:26%">
      </colgroup>
      <tbody>
        <tr>
          <td colspan="4" class="ack">
            <strong>User Acknowledgement</strong>&nbsp; I hereby acknowledge that the preventive maintenance activity has been performed on my assigned equipment. I confirm that the device has been inspected, and any diagnosed issues and corresponding actions or recommendations have been properly discussed with me.
          </td>
        </tr>
        <tr>
          <td class="lbl">Name</td>
          <td>{{ record.acknowledged_by?.name ?? record.equipment?.accountable_officer?.name }}</td>
          <td class="lbl">Position</td>
          <td>{{ record.acknowledged_by?.position_title ?? record.equipment?.accountable_officer?.position_title }}</td>
        </tr>
        <tr>
          <td class="lbl">Signature</td>
          <td colspan="3" class="sig"></td>
        </tr>
      </tbody>
    </table>

    </div><!-- /.sheet -->
  </div><!-- /.preview-wrap -->
</template>

<style scoped>
* { box-sizing: border-box; }

.sheet {
  width: 210mm;
  min-height: 297mm;
  margin: 0 auto;
  padding: 12mm 14mm;
  background: #fff;
  color: #000;
  font-family: "Times New Roman", Times, serif;
  font-size: 10pt;
  line-height: 1.25;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}

/* Header */
.hdr {
  display: flex;
  align-items: center;
  margin-bottom: 12px;
}
.hdr-logo { width: 70px; height: 70px; object-fit: contain; }
.hdr-spacer { width: 70px; }
.hdr-body { flex: 1; text-align: center; }
.hdr-line   { font-size: 10pt; }
.hdr-agency { font-size: 12pt; font-weight: bold; }
.hdr-title  { font-size: 12pt; font-weight: bold; margin-top: 6px; }

/* Tables */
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

/* Checklist */
.chk th {
  text-align: center;
  font-weight: bold;
  background: #1F4E79;
  color: #fff;
}
.sec td {
  font-weight: bold;
  background: #DCE6F1;
  color: #1F4E79;
}
.opts { white-space: nowrap; }
.opts span { display: inline-block; margin-right: 8px; }
.opts.status span { display: block; margin: 2px 0; white-space: normal; }

/* Performed & Condition: 2-column grid so options never clip */
.opts.perf, .opts.cond {
  white-space: normal;
}
.opts.perf span, .opts.cond span {
  display: inline-block;
  width: 48%;
  margin: 1px 0;
  font-size: 9pt;
  white-space: nowrap;
}

/* Prevent rows from splitting across pages */
.tbl tr { page-break-inside: avoid; break-inside: avoid; }
.chk thead { display: table-header-group; }

/* Section bands */
.band {
  font-weight: bold;
  text-align: center;
  background: #1F4E79;
  color: #fff;
}
.fill { height: 42px; }
.sig  { height: 34px; }

/* Acknowledgement */
.ack { font-size: 8.5pt; line-height: 1.3; }

/* Preview wrapper - fullscreen overlay to cover any layout chrome */
.preview-wrap {
  position: fixed;
  inset: 0;
  z-index: 999999;
  background: #e8eaed;
  overflow-y: auto;
  padding: 0 0 40px;
}

/* Sticky toolbar */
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
.preview-bar__title {
  color: #fff;
  font-family: Arial, sans-serif;
  font-size: 14px;
  font-weight: 600;
}
.pv-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  border-radius: 6px;
  padding: 8px 18px;
  font-family: Arial, sans-serif;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.15s;
}
.pv-btn:hover { opacity: 0.85; }
.pv-btn--primary { background: #fff; color: #1F4E79; }
.pv-btn--ghost {
  background: transparent;
  color: #fff;
  border: 1px solid rgba(255,255,255,0.5);
}

/* The sheet floats on the gray bg like paper */
.preview-wrap .sheet {
  margin: 24px auto;
  box-shadow: 0 2px 12px rgba(0,0,0,0.25);
}

@media print {
  .no-print { display: none !important; }
  .preview-wrap {
    position: static !important;
    inset: auto !important;
    overflow: visible !important;
    background: #fff;
    padding: 0;
    min-height: auto;
  }
  .preview-wrap .sheet { margin: 0; box-shadow: none; }
  .sheet { width: 100%; min-height: auto; padding: 0; margin: 0; }
  .tbl { page-break-inside: auto; }
  .tbl tr { page-break-inside: avoid; }
  * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  @page { size: A4 portrait; margin: 12mm; }
}
</style>