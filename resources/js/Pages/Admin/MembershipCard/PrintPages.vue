<template>
  <AppLayout>
    <div class="p-3 sm:p-4 md:p-6 space-y-4" data-testid="print-pages">
      <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold">Print pages · {{ card.batch_name || `Batch #${card.id}` }}</h1>
          <p class="text-xs text-muted-foreground mt-1">
            Pick the sheets, view them as ONE PDF, print from there, then press “Done printing” so the batch remembers what was printed.
            {{ card.memberships.length }} cards · {{ perSheet }} per sheet · {{ sheets.length }} sheet(s)
          </p>
        </div>
        <Link :href="route('admin.membership-card-patches.show', card.id)" class="inline-flex h-10 items-center rounded-md border border-border px-3 text-sm hover:bg-muted" data-testid="pp-back">← Back to the batch</Link>
      </div>

      <!-- The file: which side(s) -->
      <div class="flex flex-wrap items-center gap-2" data-testid="pp-modes">
        <div class="inline-flex flex-wrap overflow-hidden rounded-md border border-border">
          <button v-for="m in MODES" :key="m.k" type="button" class="h-10 px-4 text-sm cursor-pointer" :class="mode === m.k ? 'bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'" :data-testid="'pp-mode-' + m.k" @click="setMode(m.k)">{{ m.l }}</button>
        </div>
        <span class="chip chip-neutral tabular-nums">{{ printedCount }} / {{ sheets.length }} printed · {{ sheets.length - printedCount }} left</span>
      </div>

      <!-- Sheets -->
      <div class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="pp-sheets">
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="chip chip-info tabular-nums" data-testid="pp-selected-count">{{ chosen.length }} sheet(s) selected</span>
          <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="pp-all" @click="chooseAll">All</button>
          <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="pp-none" @click="picked = new Set()">None</button>
          <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="pp-unprinted" @click="chooseUnprinted">Not printed yet</button>
          <span class="inline-flex items-center gap-1">
            <input v-model.number="firstN" type="number" min="1" :max="sheets.length" class="w-16 rounded-md border border-border bg-background px-2 py-1" data-testid="pp-first-n" />
            <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="pp-first" @click="chooseFirst">first sheets not printed yet</button>
          </span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2">
          <label v-for="s in sheets" :key="s.no" class="flex items-start gap-2 rounded-lg border p-2 cursor-pointer" :class="picked.has(s.no) ? 'border-primary bg-primary/5' : 'border-border'" :data-testid="'pp-sheet-' + s.no">
            <input type="checkbox" class="mt-1 h-5 w-5" :checked="picked.has(s.no)" @change="togglePick(s.no)" />
            <span class="min-w-0 flex-1 space-y-1">
              <span class="block text-sm font-medium">Sheet {{ s.no }} <span class="text-xs text-muted-foreground">· {{ s.cards }} card(s)</span></span>
              <span class="block font-mono text-xs text-muted-foreground tabular-nums" dir="ltr">{{ s.from }} → {{ s.to }}</span>
              <span v-if="activeMark(s.no)" class="chip chip-positive" :title="activeMark(s.no).printed_by + ' · ' + activeMark(s.no).printed_at">Printed · {{ activeMark(s.no).printed_at }}</span>
              <span v-else class="chip chip-warning">Not printed yet</span>
            </span>
          </label>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" :disabled="!chosen.length || !!building" class="h-11 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer" data-testid="pp-view" @click="buildView">
            {{ building ? `Preparing… ${progress}%` : `View ${chosen.length} sheet(s) as one PDF` }}
          </button>
        </div>
      </div>

      <!-- The PDF -->
      <div v-if="view" class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="pp-viewer">
        <div class="flex flex-wrap items-center gap-2">
          <div class="text-sm font-semibold">{{ view.title }}</div>
          <span class="chip chip-neutral tabular-nums">sheets {{ view.sheets.map((s) => s.no).join(', ') }}</span>
          <span v-if="viewStale" class="chip chip-warning">The batch printing record changed — build the PDF again if you need it</span>
        </div>
        <iframe ref="frame" :src="view.url" title="Print pages" class="w-full h-[75vh] rounded-md border border-border bg-white"></iframe>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" class="h-11 rounded-md border border-border px-4 text-sm hover:bg-muted cursor-pointer" data-testid="pp-print" @click="printFrame">Print this file</button>
          <a :href="view.url" :download="view.filename" class="inline-flex h-11 items-center rounded-md border border-border px-4 text-sm hover:bg-muted" data-testid="pp-download">Download</a>
          <button type="button" :disabled="!canMark || marking" :title="canMark ? '' : 'You can view the pages but not record printing'" class="h-11 rounded-md bg-emerald-600 px-4 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer" data-testid="pp-done" @click="markPrinted">
            {{ marking ? 'Saving…' : `Done printing — mark these ${view.sheets.length} sheet(s) as printed` }}
          </button>
          <button type="button" class="h-11 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="closeView">Close the file</button>
        </div>
      </div>

      <!-- History of printed files: take back one sheet or the whole file -->
      <div class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="pp-history">
        <h2 class="text-sm font-semibold">Printed files</h2>
        <p v-if="!runs.length" class="text-sm text-muted-foreground">Nothing was marked as printed yet.</p>
        <div v-for="r in runs" :key="r.run_id" class="rounded-lg border border-border p-2 space-y-2" :data-testid="'pp-run-' + r.run_id">
          <div class="flex flex-wrap items-center gap-2 text-sm">
            <span class="chip chip-info">{{ modeLabel(r.mode) }}</span>
            <span class="text-xs text-muted-foreground">{{ r.printed_by || '—' }} · {{ r.printed_at }}</span>
            <span v-if="!r.active" class="chip chip-neutral">Taken back</span>
            <button v-if="r.active && canMark" type="button" class="ms-auto h-9 rounded-md bg-red-600 px-3 text-xs font-medium text-white hover:bg-red-700 cursor-pointer" data-testid="pp-undo-run" @click="undoRun(r)">Take back the whole file ({{ r.rows.filter((x) => !x.undone).length }} sheet(s))</button>
          </div>
          <div class="flex flex-wrap gap-2">
            <span v-for="x in r.rows" :key="x.id" class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-xs tabular-nums" :class="x.undone ? 'border-border text-muted-foreground line-through' : 'border-emerald-600'">
              Sheet {{ x.sheet_no }} <span class="font-mono" dir="ltr">{{ x.from_number }}→{{ x.to_number }}</span>
              <button v-if="!x.undone && canMark" type="button" class="ms-1 value-negative font-bold hover:opacity-80 cursor-pointer" title="Take back this sheet only" :data-testid="'pp-undo-' + x.id" @click="undoSheet(x)">✕</button>
            </span>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { AppLayout } from '@/Pages/Admin/Layout/Layout.js';
import { cardPrintedNumber } from './_components/cardRenderer.js';
import { buildBackPdf, sheetLayout } from './_components/PdfBuilder.js';
import { useNotification } from '@/composables/useNotification';

const props = defineProps({
  card: { type: Object, required: true },
  partner: { type: Object, default: null },
  cardTemplate: { type: Object, default: null },
  cardPrint: { type: Object, required: true },
  marks: { type: Array, default: () => [] },
  mode: { type: String, default: 'both' },
  canMark: { type: Boolean, default: false },
});

const MODES = [
  { k: 'both', l: 'Front & flipped back' },
  { k: 'fronts', l: 'Fronts' },
  { k: 'flipped', l: 'Flipped backs' },
  { k: 'mirror', l: 'Mirror' },
];
const modeLabel = (k) => MODES.find((m) => m.k === k)?.l || k;
const mode = ref(props.mode);
function setMode(k) { mode.value = k; picked.value = new Set(); closeView(); }

// ---- the sheets of the batch (an A4 sheet holds `perSheet` cards, in batch order) ----------------------------------
const perSheet = computed(() => sheetLayout(props.cardPrint).perPage);
const printedOf = (m) => cardPrintedNumber(m.membership_number, { displayPrefix: props.card.display_prefix, groups: props.card.display_groups });
const sheets = computed(() => {
  const all = props.card.memberships;
  const out = [];
  for (let i = 0; i < all.length; i += perSheet.value) {
    const part = all.slice(i, i + perSheet.value);
    out.push({ no: out.length + 1, from: printedOf(part[0]), to: printedOf(part[part.length - 1]), cards: part.length, members: part });
  }
  return out;
});

// ---- what was printed -----------------------------------------------------------------------------------------------
const activeMark = (no) => props.marks.find((m) => m.mode === mode.value && m.sheet_no === no && !m.undone) || null;
const printedCount = computed(() => sheets.value.filter((s) => activeMark(s.no)).length);
const runs = computed(() => {
  const map = new Map();
  for (const m of props.marks) {
    if (!map.has(m.run_id)) map.set(m.run_id, { run_id: m.run_id, mode: m.mode, printed_by: m.printed_by, printed_at: m.printed_at, rows: [] });
    map.get(m.run_id).rows.push(m);
  }
  return [...map.values()].map((r) => ({ ...r, rows: r.rows.sort((a, b) => a.sheet_no - b.sheet_no), active: r.rows.some((x) => !x.undone) }));
});

// ---- choosing sheets --------------------------------------------------------------------------------------------------
const picked = ref(new Set());
const chosen = computed(() => sheets.value.filter((s) => picked.value.has(s.no)));
function togglePick(no) { const n = new Set(picked.value); n.has(no) ? n.delete(no) : n.add(no); picked.value = n; }
function chooseAll() { picked.value = new Set(sheets.value.map((s) => s.no)); }
function chooseUnprinted() { picked.value = new Set(sheets.value.filter((s) => !activeMark(s.no)).map((s) => s.no)); }
const firstN = ref(1);
function chooseFirst() {
  const n = Math.max(1, Math.floor(Number(firstN.value) || 1));
  picked.value = new Set(sheets.value.filter((s) => !activeMark(s.no)).slice(0, n).map((s) => s.no));
}

// ---- the one PDF ---------------------------------------------------------------------------------------------------------
const view = ref(null); // { url, title, filename, sheets: [{no, from, to}], mode }
const building = ref(false);
const progress = ref(0);
const frame = ref(null);
const partnerNow = computed(() => (props.card.partner_logo_url ? { ...(props.partner || {}), image: props.card.partner_logo_url } : props.partner));
function closeView() { if (view.value?.url) URL.revokeObjectURL(view.value.url); view.value = null; }
onBeforeUnmount(closeView);

async function buildView() {
  if (building.value || !chosen.value.length) return;
  building.value = true;
  progress.value = 0;
  try {
    const picks = chosen.value.map((s) => ({ ...s }));
    // Sheets are always full except the last one, so the cards of the picked sheets, in order, fall back into the same sheets.
    const members = picks.flatMap((s) => s.members).map((m) => ({ ...m, membership_number: printedOf(m), stored_number: m.membership_number }));
    const blob = await buildBackPdf(members, partnerNow.value, props.cardTemplate, props.cardPrint, mode.value, (p) => { progress.value = Math.round(p * 100); }, () => props.card.layout_overrides ?? null, props.card.layout_overrides?.contact_text ?? null);
    closeView();
    const base = (props.card.batch_name || `batch-${props.card.id}`).replace(/[^A-Za-z0-9_-]+/g, '_').replace(/^_+|_+$/g, '') || `batch-${props.card.id}`;
    view.value = {
      url: URL.createObjectURL(blob),
      mode: mode.value,
      title: `${modeLabel(mode.value)} · ${picks.length} sheet(s) · ${members.length} cards`,
      filename: `${base}-${mode.value}-sheets-${picks.map((s) => s.no).join('_')}.pdf`,
      sheets: picks.map((s) => ({ no: s.no, from: s.from, to: s.to })),
    };
  } catch (e) {
    useNotification().error(e?.message || 'Could not build the PDF.');
  } finally {
    building.value = false;
  }
}

function printFrame() {
  try { frame.value?.contentWindow?.focus(); frame.value?.contentWindow?.print(); } catch { useNotification().error('Use the print button inside the PDF viewer.'); }
}

// ---- recording ------------------------------------------------------------------------------------------------------------
const marking = ref(false);
const viewStale = computed(() => !!view.value && view.value.sheets.every((s) => !!props.marks.find((m) => m.mode === view.value.mode && m.sheet_no === s.no && !m.undone)));
function markPrinted() {
  if (!view.value || marking.value) return;
  marking.value = true;
  router.post(route('admin.membership-card-patches.print-pages.mark', props.card.id), { mode: view.value.mode, sheets: view.value.sheets.map((s) => ({ no: s.no, from: s.from, to: s.to })) }, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { useNotification().success('Printing recorded'); picked.value = new Set(); },
    onError: (e) => useNotification().error(Object.values(e)[0] || 'Could not record the printing'),
    onFinish: () => { marking.value = false; },
  });
}
function undo(body, text) {
  if (!confirm(text)) return;
  router.post(route('admin.membership-card-patches.print-pages.undo', props.card.id), body, {
    preserveScroll: true, preserveState: true,
    onSuccess: () => useNotification().success('Taken back'),
    onError: (e) => useNotification().error(Object.values(e)[0] || 'Could not take it back'),
  });
}
const undoSheet = (x) => undo({ mark_id: x.id }, `Take back sheet ${x.sheet_no}? It will count as not printed again.`);
const undoRun = (r) => undo({ run_id: r.run_id }, `Take back the whole file (${r.rows.filter((x) => !x.undone).length} sheets)? All its sheets will count as not printed again.`);
</script>
