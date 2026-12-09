<template>
  <MemberLayout>
    <div class="w-full max-w-full p-2 sm:p-3 md:p-4 lg:p-6 space-y-3" data-testid="print-cards-select">
      <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold">Print members' cards · 1. Choose the members</h1>
          <p class="text-xs text-muted-foreground mt-1">Filter like the members list, tick the members (across pages, the list on the side keeps them), then go to the sheet.</p>
        </div>
        <Link :href="route('admin.user.membership.list')" class="inline-flex h-10 items-center rounded-md border border-border px-3 text-sm hover:bg-muted" data-testid="pc-back">← Members</Link>
      </div>

      <div class="rounded-xl border border-border bg-card p-3">
        <UserMembershipListFilterContent :initial-filters="filters" list-route="admin.user.membership.print-cards" />
      </div>

      <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_22rem] gap-3 items-start">
        <!-- Results -->
        <div class="rounded-xl border border-border bg-card overflow-hidden">
          <div class="flex flex-wrap items-center gap-2 border-b border-border px-3 py-2 text-xs">
            <span class="chip chip-neutral tabular-nums">{{ users.meta?.total ?? users.data.length }} members found</span>
            <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="pc-pick-page" @click="pickPage">Select this page</button>
            <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="pc-unpick-page" @click="unpickPage">Unselect this page</button>
            <label class="ms-auto inline-flex items-center gap-1">Per page
              <select :value="users.meta?.per_page || 15" class="rounded-md border border-border bg-background px-2 py-1" @change="setPerPage($event.target.value)">
                <option v-for="n in [15, 30, 50, 100]" :key="n" :value="n">{{ n }}</option>
              </select></label>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-muted/40"><tr>
                <th class="w-10 px-3 py-2"></th>
                <th class="px-3 py-2 text-left font-medium">Number</th>
                <th class="px-3 py-2 text-left font-medium">Name</th>
                <th class="px-3 py-2 text-left font-medium">Phone</th>
                <th class="px-3 py-2 text-center font-medium">Own design</th>
              </tr></thead>
              <tbody>
                <tr v-if="!rows.length"><td colspan="5" class="px-3 py-6 text-center italic text-muted-foreground">No members match these filters.</td></tr>
                <tr v-for="r in rows" :key="r.id" class="cursor-pointer border-t border-border hover:bg-muted/40" :class="picked.has(r.id) ? 'bg-primary/5' : ''" :data-testid="'pc-row-' + r.id" @click="toggle(r)">
                  <td class="px-3 py-2 text-center"><input type="checkbox" class="h-4 w-4" :checked="picked.has(r.id)" @click.stop @change="toggle(r)" /></td>
                  <td class="px-3 py-2 font-mono">{{ r.number }}</td>
                  <td class="px-3 py-2">{{ r.name || '—' }}</td>
                  <td class="px-3 py-2 tabular-nums" dir="ltr">{{ r.phone || '—' }}</td>
                  <td class="px-3 py-2 text-center"><span v-if="r.custom" class="chip chip-accent">Yes</span><span v-else class="text-muted-foreground">—</span></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="users.meta?.links?.length > 3" class="border-t border-border p-2"><Pagination :links="users.meta.links" /></div>
        </div>

        <!-- Chosen members -->
        <div class="rounded-xl border border-border bg-card p-3 space-y-2 xl:sticky xl:top-2" data-testid="pc-chosen">
          <div class="flex items-center gap-2">
            <h2 class="text-sm font-semibold">Selected</h2>
            <span class="chip chip-info tabular-nums" data-testid="pc-count">{{ chosen.length }}</span>
            <button type="button" :disabled="!chosen.length" class="ms-auto rounded-md border border-border px-2 py-1 text-xs hover:bg-muted disabled:opacity-50 cursor-pointer" data-testid="pc-clear" @click="clearAll">Clear all</button>
          </div>
          <p v-if="chosen.length > maxCards" class="text-xs value-negative">At most {{ maxCards }} cards at a time.</p>
          <ul class="max-h-[50vh] overflow-y-auto space-y-1">
            <li v-if="!chosen.length" class="text-xs text-muted-foreground italic">Nobody selected yet.</li>
            <li v-for="(c, i) in chosen" :key="c.id" class="flex items-center gap-2 rounded-md border border-border px-2 py-1 text-xs" :data-testid="'pc-chosen-' + c.id">
              <span class="w-6 text-muted-foreground tabular-nums">{{ i + 1 }}</span>
              <span class="font-mono">{{ c.number }}</span>
              <span class="min-w-0 flex-1 truncate">{{ c.name || '' }}</span>
              <button type="button" class="value-negative font-bold cursor-pointer" title="Remove" @click="remove(c.id)">✕</button>
            </li>
          </ul>
          <button type="button" :disabled="!chosen.length || chosen.length > maxCards" class="h-11 w-full rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer" data-testid="pc-next" @click="next">
            Next: put them on a sheet →
          </button>
        </div>
      </div>
    </div>
  </MemberLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import MemberLayout from '../Member/MemberLayout.vue';
import UserMembershipListFilterContent from '../Member/List/UserMembershipListFilterContent.vue';
import Pagination from '@/Pages/_components/Pagination.vue';

const KEY = 'print_cards_selection'; // [{id, number, name}] — kept in the browser so it survives filtering and paging

const props = defineProps({
  users: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
  maxCards: { type: Number, default: 500 },
});

const rows = computed(() => (props.users.data || []).filter((u) => u.membership?.id).map((u) => ({
  id: u.membership.id, number: String(u.membership.membership_number ?? ''), name: u.name, phone: u.phone, custom: !!u.membership.has_custom_card,
})));

const load = () => { try { const v = JSON.parse(sessionStorage.getItem(KEY) || '[]'); return Array.isArray(v) ? v : []; } catch { return []; } };
const chosen = ref(load());
const picked = computed(() => new Set(chosen.value.map((c) => c.id)));
watch(chosen, (v) => sessionStorage.setItem(KEY, JSON.stringify(v)), { deep: true });

function add(r) { if (!picked.value.has(r.id)) chosen.value = [...chosen.value, { id: r.id, number: r.number, name: r.name }]; }
function remove(id) { chosen.value = chosen.value.filter((c) => c.id !== id); }
function toggle(r) { picked.value.has(r.id) ? remove(r.id) : add(r); }
function pickPage() { rows.value.forEach(add); }
function unpickPage() { const ids = new Set(rows.value.map((r) => r.id)); chosen.value = chosen.value.filter((c) => !ids.has(c.id)); }
function clearAll() { chosen.value = []; }

function setPerPage(n) {
  const q = Object.fromEntries(new URLSearchParams(window.location.search));
  delete q.page;
  router.get(route('admin.user.membership.print-cards'), { ...q, per_page: n }, { preserveState: true, preserveScroll: true, replace: true });
}
function next() { router.visit(route('admin.user.membership.print-cards.sheet')); }
</script>
