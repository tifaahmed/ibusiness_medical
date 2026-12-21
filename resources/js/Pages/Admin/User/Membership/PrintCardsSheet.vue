<template>
  <MemberLayout>
    <div class="w-full max-w-full p-2 sm:p-3 md:p-4 lg:p-6 space-y-3" data-testid="print-cards-sheet">
      <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold">Print members' cards · 2. Put them on a sheet</h1>
          <p class="text-xs text-muted-foreground mt-1">Pick the sheet (8 or 10 per page) and the card design, look at the PDF, then print it from there.</p>
        </div>
        <Link :href="route('admin.user.membership.print-cards')" class="inline-flex h-10 items-center rounded-md border border-border px-3 text-sm hover:bg-muted" data-testid="pcs-back">← Back to the members</Link>
      </div>

      <div v-if="!ids.length" class="rounded-xl border border-border bg-card p-6 text-center text-sm text-muted-foreground" data-testid="pcs-empty">
        No members were chosen. <Link :href="route('admin.user.membership.print-cards')" class="underline">Choose members</Link>.
      </div>

      <template v-else>
        <div v-if="loadError" class="panel-danger p-3 text-sm">{{ loadError }}</div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
          <!-- Sheet -->
          <div class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="pcs-sheet">
            <h2 class="text-sm font-semibold">Sheet</h2>
            <div class="inline-flex overflow-hidden rounded-md border border-border">
              <button v-for="n in [8, 10]" :key="n" type="button" class="h-10 px-5 text-sm cursor-pointer" :class="perPage === n ? 'bg-primary text-primary-foreground' : 'bg-background'" :data-testid="'pcs-per-' + n" @click="setPerPage(n)">{{ n }} per page</button>
            </div>
            <label class="block text-xs space-y-1"><span class="block text-muted-foreground">Sheet design</span>
              <select v-model="sheetKey" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base" data-testid="pcs-sheet-select">
                <option v-for="s in sheetOptions" :key="s.key" :value="s.key">{{ s.name }}</option>
              </select></label>
            <p class="text-xs text-muted-foreground">Make or change sheet designs from <Link :href="route('admin.card-sheets.index')" class="underline">Sheets</Link>. {{ pagesCount }} page(s) for {{ members.length }} card(s).</p>
          </div>

          <!-- Design for everyone -->
          <div class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="pcs-design">
            <h2 class="text-sm font-semibold">Card design</h2>
            <label class="block text-xs space-y-1"><span class="block text-muted-foreground">Design for all the members</span>
              <select v-model="general" class="h-11 w-full rounded-md border border-border bg-background px-2 text-base" data-testid="pcs-general">
                <option value="auto">Automatic — partner card for members with a partner, plain card for the rest</option>
                <option v-for="t in templates" :key="t.id" :value="String(t.id)">{{ tplName(t) }}</option>
              </select></label>
            <label class="flex items-center gap-2 text-sm"><input v-model="useOwn" type="checkbox" class="h-5 w-5" data-testid="pcs-use-own" /> Use a member's own design when they have one ({{ ownCount }} here)</label>
            <label class="block text-xs space-y-1"><span class="block text-muted-foreground">Number grouping printed on the card (optional, e.g. 3-3 or 3 3 — the separator is printed as typed)</span>
              <input v-model="groups" type="text" maxlength="32" class="h-11 w-40 rounded-md border border-border bg-background px-2 text-base font-mono" data-testid="pcs-groups" /></label>
            <label class="flex items-center gap-2 text-sm"><input v-model="groupOwn" type="checkbox" class="h-5 w-5" data-testid="pcs-group-own" /> Apply the number grouping to a member's own (custom) design too</label>
          </div>
        </div>

        <!-- Each member -->
        <div class="rounded-xl border border-border bg-card overflow-x-auto" data-testid="pcs-members">
          <table class="w-full text-sm">
            <thead class="bg-muted/40"><tr>
              <th class="px-3 py-2 text-left font-medium">#</th>
              <th class="px-3 py-2 text-left font-medium">Number</th>
              <th class="px-3 py-2 text-center font-medium">Card</th>
              <th class="px-3 py-2 text-left font-medium">Name</th>
              <th class="px-3 py-2 text-left font-medium">Design for this card</th>
              <th class="px-3 py-2 text-center font-medium">Page</th>
            </tr></thead>
            <tbody>
              <tr v-if="loading"><td colspan="6" class="px-3 py-6 text-center text-muted-foreground">Loading…</td></tr>
              <tr v-for="(m, i) in members" :key="m.id" class="border-t border-border" :data-testid="'pcs-member-' + m.id">
                <td class="px-3 py-1.5 text-muted-foreground tabular-nums">{{ i + 1 }}</td>
                <td class="px-3 py-1.5 font-mono">{{ m.membership_number }}</td>
                <td class="px-3 py-1.5"><LazyCardPreview :card="cardFor(m)" :data-testid="'pcs-card-' + m.id" /></td>
                <td class="px-3 py-1.5">{{ m.name || '—' }}</td>
                <td class="px-3 py-1.5">
                  <select :value="choice[m.id] || 'default'" class="h-9 rounded-md border border-border bg-background px-2 text-sm" @change="choice[m.id] = $event.target.value">
                    <option value="default">{{ m.own_design && useOwn ? 'Their own design' : 'Design for all' }} (default)</option>
                    <option v-if="m.own_design" value="own">Their own design</option>
                    <option value="general">Design for all</option>
                    <option v-for="t in templates" :key="t.id" :value="'t' + t.id">{{ tplName(t) }}</option>
                  </select>
                  <span v-if="m.own_design" class="chip chip-accent ms-2">has own design</span>
                </td>
                <td class="px-3 py-1.5 text-center tabular-nums">{{ Math.floor(i / perSheet) + 1 }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Build and print -->
        <div class="rounded-xl border border-border bg-card p-3 space-y-3" data-testid="pcs-build">
          <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex flex-wrap overflow-hidden rounded-md border border-border">
              <button v-for="m in MODES" :key="m.k" type="button" class="h-10 px-4 text-sm cursor-pointer" :class="mode === m.k ? 'bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'" :data-testid="'pcs-mode-' + m.k" @click="mode = m.k">{{ m.l }}</button>
            </div>
            <button type="button" :disabled="!members.length || !!building" class="h-11 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer" data-testid="pcs-view" @click="buildView">
              {{ building ? `Preparing… ${progress}%` : `View ${members.length} card(s) as one PDF` }}
            </button>
          </div>
          <div v-if="view" class="space-y-2" data-testid="pcs-viewer">
            <iframe ref="frame" :src="view.url" title="Cards to print" class="w-full h-[75vh] rounded-md border border-border bg-white"></iframe>
            <div class="flex flex-wrap items-center gap-2">
              <button type="button" class="h-11 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground cursor-pointer" data-testid="pcs-print" @click="printFrame">Print this file</button>
              <a :href="view.url" :download="view.filename" class="inline-flex h-11 items-center rounded-md border border-border px-4 text-sm hover:bg-muted" data-testid="pcs-download">Download</a>
              <button type="button" class="h-11 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="closeView">Close the file</button>
            </div>
          </div>
        </div>
      </template>
    </div>
  </MemberLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import MemberLayout from '../Member/MemberLayout.vue';
import LazyCardPreview from './LazyCardPreview.vue';
import { cardPrintedNumber } from '../../MembershipCard/_components/cardRenderer.js';
import { buildCardsPdf, sheetLayout } from '../../MembershipCard/_components/PdfBuilder.js';
import { useNotification } from '@/composables/useNotification';

const KEY = 'print_cards_selection';
// A design's name is a translation map ({ en, ar }) — show the admin's language, else the other one.
const tplName = (t) => {
  const n = t?.name;
  if (n && typeof n === 'object') {
    const lang = document.documentElement.lang?.slice(0, 2) || 'en';
    return n[lang] || n.en || n.ar || Object.values(n)[0] || `#${t.id}`;
  }
  return n || `#${t?.id}`;
};

const props = defineProps({
  sheets: { type: Array, default: () => [] },
  standard: { type: Object, required: true },
  templates: { type: Array, default: () => [] },
  maxCards: { type: Number, default: 500 },
});

const MODES = [
  { k: 'mirror', l: 'Mirror' },
  { k: 'both', l: 'Front & flipped back' },
  { k: 'fronts', l: 'Fronts' },
  { k: 'flipped', l: 'Flipped backs' },
];
const mode = ref('mirror');

// ---- the members chosen on the previous page, with what their cards are drawn from -------------------------------------
const ids = (() => { try { const v = JSON.parse(sessionStorage.getItem(KEY) || '[]'); return Array.isArray(v) ? v.map((c) => c.id) : []; } catch { return []; } })();
const raw = ref([]);
const loading = ref(false);
const loadError = ref('');
onMounted(async () => {
  if (!ids.length) return;
  loading.value = true;
  try {
    const { data } = await window.axios.post(route('admin.user.membership.print-cards.data'), { ids });
    raw.value = data.members;
    if (data.members.length < ids.length) loadError.value = `${ids.length - data.members.length} chosen member(s) could not be loaded (not in your scope or removed) and were left out.`;
  } catch (e) {
    loadError.value = e?.response?.data?.message || 'Could not load the chosen members.';
  } finally {
    loading.value = false;
  }
});

// ---- sheet -----------------------------------------------------------------------------------------------------------------
// The standard layout (what batches use), offered for 8 and for 10, so printing works before any sheet design exists.
const standardSheets = computed(() => [8, 10].map((n) => ({ key: 'standard' + n, name: `Standard layout — ${n} per page`, per_page: n, print: { ...props.standard, sheet: { ...(props.standard.sheet || {}), per_page: n } } })));
const allSheets = computed(() => [...props.sheets.map((s) => ({ key: 's' + s.id, name: s.name, per_page: s.per_page, print: s.print })), ...standardSheets.value]);
const perPage = ref(8);
const sheetOptions = computed(() => allSheets.value.filter((s) => s.per_page === perPage.value));
const sheetKey = ref('');
function setPerPage(n) { perPage.value = n; sheetKey.value = sheetOptions.value[0]?.key || ''; }
const sheet = computed(() => allSheets.value.find((s) => s.key === sheetKey.value) || null);
const printNow = computed(() => (sheet.value || standardSheets.value.find((x) => x.per_page === perPage.value)).print);
const perSheet = computed(() => sheetLayout(printNow.value).perPage);
setPerPage(8);

// ---- design ----------------------------------------------------------------------------------------------------------------
const general = ref('auto');
const useOwn = ref(true);
const groups = ref('');
const groupOwn = ref(true); // off = a member's own design prints its number as it is stored (no grouping)
const choice = reactive({}); // member id -> 'default' | 'own' | 'general' | 't<template id>'
const tplById = computed(() => Object.fromEntries(props.templates.map((t) => [String(t.id), t])));
const generalFor = (m) => (general.value === 'auto'
  ? (props.templates.find((t) => t.status === (m.partner ? 'with_partner' : 'no_partner')) || props.templates[0] || null)
  : (tplById.value[general.value] || props.templates[0] || null));

// Changing the design for all applies it to EVERY card in the list (individual picks and own designs are cleared); change any one card afterwards.
watch(general, () => {
  for (const k of Object.keys(choice)) delete choice[k];
  useOwn.value = false;
});

const members = computed(() => raw.value.map((m) => ({ ...m, membership_number: cardPrintedNumber(m.membership_number, { groups: groups.value }) })));
const ownCount = computed(() => raw.value.filter((m) => m.own_design).length);
const pagesCount = computed(() => Math.ceil(members.value.length / (perSheet.value || 1)));

function cardFor(m) {
  const c = choice[m.id] || 'default';
  const wantsOwn = c === 'own' || (c === 'default' && useOwn.value && m.own_design);
  const membership = { membership_number: m.membership_number, stored_number: m.membership_number, slug: m.slug };
  const rawNumber = raw.value.find((x) => x.id === m.id)?.membership_number;
  membership.stored_number = rawNumber;
  if (wantsOwn && m.own_design) {
    if (!groupOwn.value) membership.membership_number = rawNumber;
    const base = tplById.value[String(m.own_design.card_template_id)] || generalFor(m);
    return { membership, partner: m.partner, template: base ? { ...base, layout: m.own_design.layout || base.layout } : null, overrides: null, values: m.own_design.field_values || null };
  }
  const t = c.startsWith('t') ? tplById.value[c.slice(1)] : generalFor(m);
  return { membership, partner: m.partner, template: t, overrides: null, values: null };
}

// ---- the PDF -------------------------------------------------------------------------------------------------------------
const view = ref(null);
const building = ref(false);
const progress = ref(0);
const frame = ref(null);
function closeView() { if (view.value?.url) URL.revokeObjectURL(view.value.url); view.value = null; }
onBeforeUnmount(closeView);
async function buildView() {
  if (building.value || !members.value.length) return;
  building.value = true;
  progress.value = 0;
  try {
    const blob = await buildCardsPdf(members.value.map(cardFor), printNow.value, mode.value, (p) => { progress.value = Math.round(p * 100); });
    closeView();
    view.value = { url: URL.createObjectURL(blob), filename: `members-cards-${mode.value}-${perSheet.value}-per-page.pdf` };
  } catch (e) {
    useNotification().error(e?.message || 'Could not build the PDF.');
  } finally {
    building.value = false;
  }
}
function printFrame() {
  try { frame.value?.contentWindow?.focus(); frame.value?.contentWindow?.print(); } catch { useNotification().error('Use the print button inside the PDF viewer.'); }
}
</script>
