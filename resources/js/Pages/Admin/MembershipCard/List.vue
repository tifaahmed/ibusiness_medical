<template>
  <AppLayout>
    <div class="p-3 sm:p-4 md:p-6 space-y-4">
      <div class="flex items-center justify-between gap-3">
        <h1 class="text-lg sm:text-xl font-semibold flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
          {{ t.title || 'Membership Card Patches Batches' }}
        </h1>
        <Link
          v-if="canWrite && canAny('create membership card patches', 'create own membership card patches', 'create partner membership card patches')"
          :href="route('admin.membership-card-patches.create')"
          class="inline-flex items-center gap-2 rounded-md h-9 px-3 text-sm font-medium bg-primary text-primary-foreground hover:bg-primary/90 btn-golden"
        >
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
          {{ t.new_batch || 'New batch' }}
        </Link>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-xl border border-border bg-card p-3">
          <div class="text-xs text-muted-foreground">{{ t.stats?.batches || 'Batches' }}</div>
          <div class="text-2xl font-semibold">{{ stats.batches }}</div>
        </div>
        <div class="rounded-xl border border-border bg-card p-3">
          <div class="text-xs text-muted-foreground">{{ t.stats?.memberships_created || 'Memberships created' }}</div>
          <div class="text-2xl font-semibold">{{ stats.total_memberships }}</div>
        </div>
        <div class="rounded-xl border border-border bg-card p-3">
          <div class="text-xs text-muted-foreground">{{ t.stats?.completed || 'Completed' }}</div>
          <div class="flex items-baseline gap-2">
            <div class="text-2xl font-semibold text-emerald-600">{{ stats.completed_memberships }}</div>
            <div class="text-xs text-muted-foreground">{{ completedPct }}</div>
          </div>
        </div>
      </div>

      <!-- Filter -->
      <FilterAccordion>
        <div class="flex flex-col sm:flex-row sm:items-end gap-2">
        <div class="flex-1 min-w-0">
          <label class="block text-xs font-medium mb-1" for="filter-membership-number">
            {{ t.filter?.label || 'Filter by membership number' }}
          </label>
          <input
            id="filter-membership-number"
            v-card-number v-model="membershipNumber"
            type="text"
            :placeholder="t.filter?.placeholder || 'e.g. MEM-1010 (matches any batch containing this number)'"
            class="w-full rounded-md border border-border bg-background px-3 py-2 text-sm font-mono placeholder:text-white"
            @input="onMembershipNumberInput"
          />
        </div>
        <button
          v-if="membershipNumber"
          type="button"
          class="inline-flex items-center gap-1 rounded-md bg-red-600 text-white border border-red-700 hover:bg-red-700 px-2.5 py-1.5 text-xs font-medium shadow-sm transition-colors cursor-pointer"
          @click="clearFilter"
        >
          {{ t.filter?.clear || 'Clear' }}
        </button>
      </div>
      </FilterAccordion>

      <!-- Table -->
      <div v-if="canBulkDelete && selected.size" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border bg-card p-3" data-testid="batch-bulk-bar">
        <span class="text-sm"><span class="font-semibold tabular-nums" data-testid="batch-selected-count">{{ selected.size }}</span> selected</span>
        <div class="flex flex-wrap gap-2">
          <button type="button" class="h-9 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="clearSelection">Clear</button>
          <button type="button" class="chip chip-negative h-9 px-3 cursor-pointer" data-testid="batch-bulk-delete" :disabled="bulkBusy" @click="confirmBulkDelete">Delete selected</button>
        </div>
      </div>

      <div class="rounded-xl border border-border bg-card text-card-foreground overflow-hidden">
        <div v-if="cards.data.length === 0" class="p-10 text-center text-sm text-muted-foreground">
          {{ t.empty || 'No batches yet. Create your first one to generate cards.' }}
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-muted/50 border-b border-border">
              <tr>
                <th v-if="canBulkDelete" class="px-3 py-2 w-8">
                  <input type="checkbox" class="h-4 w-4 cursor-pointer" data-testid="batch-select-page" :disabled="!selectablePage.length" :checked="allPageSelected" :title="'Select every batch on this page that can be deleted'" @change="togglePage" />
                </th>
                <th class="px-3 py-2 text-left font-medium">{{ t.table?.col_id || '#' }}</th>
                <th class="px-3 py-2 text-left font-medium">{{ t.table?.col_batch_name || 'Batch name' }}</th>
                <th class="px-3 py-2 text-left font-medium">{{ t.table?.col_prefix || 'Prefix' }}</th>
                <th class="px-3 py-2 text-left font-medium">{{ t.table?.col_display_prefix || 'Display prefix' }}</th>
                <th class="px-3 py-2 text-center font-medium">{{ t.table?.col_quantity || 'Quantity' }}</th>
                <th class="px-3 py-2 text-center font-medium">{{ t.table?.col_completed || 'Completed' }}</th>
                <th class="px-3 py-2 text-center font-medium">{{ t.table?.col_range || 'Range' }}</th>
                <th class="px-3 py-2 text-left font-medium">{{ t.table?.col_created_by || 'Created by' }}</th>
                <th class="px-3 py-2 text-left font-medium">{{ t.table?.col_created_at || 'Created at' }}</th>
                <th class="px-3 py-2 text-center font-medium">{{ t.table?.col_pdf || 'PDF' }}</th>
                <th class="px-3 py-2 text-center font-medium">{{ t.table?.col_actions || 'Actions' }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="card in cards.data" :key="card.id" class="border-b border-border hover:bg-muted/30">
                <td v-if="canBulkDelete" class="px-3 py-2">
                  <input
                    type="checkbox"
                    class="h-4 w-4 cursor-pointer disabled:cursor-not-allowed disabled:opacity-40"
                    :data-testid="'batch-pick-' + card.id"
                    :disabled="!canDeleteBatch(card)"
                    :checked="selected.has(card.id)"
                    :title="canDeleteBatch(card) ? 'Select to delete' : 'Has completed cards: it cannot be deleted'"
                    @change="toggleOne(card)"
                  />
                </td>
                <td class="px-3 py-2 text-muted-foreground">{{ card.id }}</td>
                <td class="px-3 py-2 font-medium">
                  <Link :href="route('admin.membership-card-patches.show', card.id)" class="hover:text-golden-yellow hover:underline">
                    {{ batchTitle(card) }}
                  </Link>
                </td>
                <td class="px-3 py-2 font-mono text-xs">
                  <span v-if="card.prefix">{{ card.prefix }}</span>
                  <span v-else class="text-muted-foreground">—</span>
                </td>
                <td class="px-3 py-2 font-mono text-xs">
                  <span v-if="card.display_prefix">{{ card.display_prefix }}</span>
                  <span v-else class="text-muted-foreground">—</span>
                </td>
                <td class="px-3 py-2 text-center">{{ card.quantity }}</td>
                <td class="px-3 py-2 text-center">
                  <span v-if="card.completed_count > 0" class="text-emerald-600 font-medium">{{ card.completed_count }}</span>
                  <span v-else class="text-muted-foreground">0</span>
                  <span v-if="card.completed_percentage > 0" class="text-xs text-muted-foreground"> ({{ card.completed_percentage }}%)</span>
                </td>
                <td class="px-3 py-2 text-center font-mono text-xs">{{ card.start_number }} – {{ card.end_number }}</td>
                <td class="px-3 py-2">{{ card.creator?.name || '—' }}</td>
                <td class="px-3 py-2 text-muted-foreground">{{ card.created_at }}</td>
                <td class="px-3 py-2 text-center">
                  <Link
                    v-if="card.has_pdf"
                    :href="route('admin.membership-card-patches.show', { card: card.id, preview: 'stored' })"
                    class="inline-flex items-center gap-1 rounded-md bg-blue-600 text-white border border-blue-700 hover:bg-blue-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                    {{ t.table?.action_download || 'Preview PDF' }}
                  </Link>
                  <span v-else class="text-xs text-muted-foreground">—</span>
                  <!-- Built in the browser from the batch's own page, which starts the download by itself. -->
                  <div class="mt-1 flex flex-wrap items-center justify-center gap-1">
                    <Link
                      :href="route('admin.membership-card-patches.show', { card: card.id, download: 'both' })"
                      class="inline-flex items-center gap-1 rounded-md bg-indigo-600 text-white border border-indigo-700 hover:bg-indigo-700 px-2 py-1 text-[11px] font-medium shadow-sm transition-colors"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M12 4v16"/></svg>
                      Front &amp; back
                    </Link>
                    <Link
                      :href="route('admin.membership-card-patches.show', { card: card.id, download: 'flipped' })"
                      class="inline-flex items-center gap-1 rounded-md bg-violet-600 text-white border border-violet-700 hover:bg-violet-700 px-2 py-1 text-[11px] font-medium shadow-sm transition-colors"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h18"/><path d="m7 8-4 4 4 4"/><path d="m17 8 4 4-4 4"/></svg>
                      Flipped backs
                    </Link>
                    <Link
                      :href="route('admin.membership-card-patches.show', { card: card.id, download: 'mirror' })"
                      class="inline-flex items-center gap-1 rounded-md bg-fuchsia-600 text-white border border-fuchsia-700 hover:bg-fuchsia-700 px-2 py-1 text-[11px] font-medium shadow-sm transition-colors"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18"/><path d="M8 7 3 17h5z"/><path d="m16 7 5 10h-5z"/></svg>
                      Mirror
                    </Link>
                  </div>
                </td>
                <td class="px-3 py-2 text-center">
                  <div class="inline-flex items-center gap-2">
                    <Link
                      :href="route('admin.membership-card-patches.show', card.id)"
                      class="inline-flex items-center gap-1 rounded-md bg-emerald-600 text-white border border-emerald-700 hover:bg-emerald-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                      {{ t.table?.action_view || 'View' }}
                    </Link>
                    <button
                      type="button"
                      :disabled="card.completed_count > 0"
                      :title="card.completed_count > 0 ? 'Has completed cards: it cannot be deleted' : ''"
                      class="inline-flex items-center gap-1 rounded-md bg-red-600 text-white border border-red-700 hover:bg-red-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                      @click="confirmDelete(card)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                      {{ t.table?.action_delete || 'Delete' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="cards.meta && cards.meta.last_page > 1" class="flex items-center justify-between p-3 border-t border-border">
          <div class="text-xs text-muted-foreground">
            {{ paginationShowing }}
          </div>
          <div class="flex gap-1">
            <Link
              v-for="link in cards.meta.links"
              :key="link.label"
              :href="link.url || '#'"
              v-html="link.label"
              :class="[
                'px-2 py-1 text-xs rounded border',
                link.active ? 'bg-primary text-primary-foreground border-primary' : 'border-border hover:bg-muted',
                !link.url ? 'opacity-50 pointer-events-none' : '',
              ]"
              preserve-scroll
            />
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import FilterAccordion from "@/Components/ui/FilterAccordion.vue";
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { AppLayout } from '@/Pages/Admin/Layout/Layout.js';
import { usePermissions } from '@/composables/usePermissions';

const { canManage } = usePermissions();
// Create/export/import are writes: hidden from read-only accounts,
// and refused by the routes behind them either way.
const canWrite = computed(() => canManage('create membership card patches', 'create own membership card patches', 'create partner membership card patches'));


const props = defineProps({
  cards: { type: Object, required: true },
  stats: {
    type: Object,
    default: () => ({ batches: 0, total_memberships: 0, completed_memberships: 0 }),
  },
  filters: {
    type: Object,
    default: () => ({ membership_number: '' }),
  },
});

// Translations — keyed under admin.card_list
const page = usePage();
const t = computed(() => page.props.translations?.admin?.card_list || {});

const userPermissions = computed(() => page.props.auth?.user?.permissions || []);
const userRoles = computed(() => page.props.auth?.user?.roles || []);
const isSuperAdmin = computed(() => userRoles.value.includes('super_admin'));
const can = (permission) => isSuperAdmin.value || userPermissions.value.includes(permission);
const canAny = (...permissions) => permissions.some((p) => can(p));

const paginationShowing = computed(() => {
  const tpl = t.value.pagination_showing || 'Showing :from–:to of :total';
  return tpl
    .replace(':from', props.cards.meta?.from ?? 0)
    .replace(':to', props.cards.meta?.to ?? 0)
    .replace(':total', props.cards.meta?.total ?? 0);
});

function batchTitle(card) {
  if (card.batch_name) return card.batch_name;
  const tpl = t.value.table?.batch_fallback || 'Batch #:id';
  return tpl.replace(':id', card.id);
}

const membershipNumber = ref(props.filters?.membership_number || '');

let mnTimeout = null;
function onMembershipNumberInput() {
  if (mnTimeout) clearTimeout(mnTimeout);
  mnTimeout = setTimeout(applyFilter, 300);
}

function applyFilter() {
  router.get(
    route('admin.membership-card-patches.list'),
    { membership_number: membershipNumber.value.trim() || undefined },
    { preserveState: true, preserveScroll: true, replace: true },
  );
}

function clearFilter() {
  if (mnTimeout) clearTimeout(mnTimeout);
  membershipNumber.value = '';
  applyFilter();
}

const completedPct = computed(() => {
  const t = Number(props.stats.total_memberships) || 0;
  if (!t) return '';
  const c = Number(props.stats.completed_memberships) || 0;
  return `(${Math.round((c / t) * 100)}%)`;
});

// ---- bulk delete: tick batches, delete together. A batch with a completed card can never be ticked. ----
const canBulkDelete = computed(() => canWrite.value);
const selected = ref(new Set());
const bulkBusy = ref(false);
const canDeleteBatch = (card) => (card.completed_count ?? 0) === 0;
const selectablePage = computed(() => (props.cards.data || []).filter(canDeleteBatch));
const allPageSelected = computed(() => selectablePage.value.length > 0 && selectablePage.value.every((c) => selected.value.has(c.id)));
function toggleOne(card) {
  if (!canDeleteBatch(card)) return;
  const next = new Set(selected.value);
  next.has(card.id) ? next.delete(card.id) : next.add(card.id);
  selected.value = next;
}
function togglePage() {
  const next = new Set(selected.value);
  if (allPageSelected.value) selectablePage.value.forEach((c) => next.delete(c.id));
  else selectablePage.value.forEach((c) => next.add(c.id));
  selected.value = next;
}
function clearSelection() {
  selected.value = new Set();
}
function confirmBulkDelete() {
  const ids = [...selected.value];
  if (!ids.length || bulkBusy.value) return;
  const ok = window.confirm(`Delete ${ids.length} batch(es)?\n\nBatches with a completed card are never deleted and stay where they are. Each deleted batch's row and PDF are removed; members and their numbers stay.`);
  if (!ok) return;
  bulkBusy.value = true;
  router.post(route('admin.membership-card-patches.bulk-destroy'), { ids }, {
    preserveScroll: true,
    onSuccess: clearSelection,
    onFinish: () => { bulkBusy.value = false; },
  });
}

function confirmDelete(card) {
  const tpl = t.value.table?.confirm_delete
    || 'Delete batch ":name"? The generated memberships will stay; only the batch row + PDF will be removed.';
  if (!confirm(tpl.replace(':name', batchTitle(card)))) return;
  router.delete(route('admin.membership-card-patches.destroy', card.id), {
    preserveScroll: true,
  });
}
</script>
