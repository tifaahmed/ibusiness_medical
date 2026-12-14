<template>
  <AppLayout title="Stores">
    <div class="w-full max-w-full">
      <div class="space-y-2 sm:space-y-3 md:space-y-4 p-2 sm:p-3 md:p-4 lg:p-6 w-full max-w-full">
        <div data-slot="card" class="bg-card text-card-foreground rounded-xl border border-border py-2 sm:py-3 md:py-4 shadow-sm w-full">
          <div class="flex flex-row items-center justify-between py-2 px-3 sm:px-4 md:px-6 gap-2 sm:gap-4">
            <div class="leading-none font-semibold min-w-0 flex-1">
              <div class="title-golden flex items-center gap-2 min-w-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="title-icon flex-shrink-0 text-orange-400">
                  <path d="M2 3h20l-2 8H4L2 3Z"></path>
                  <path d="M4 11v9a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-9"></path>
                  <path d="M9 21v-6h6v6"></path>
                </svg>
                <span class="text-sm sm:text-base truncate min-w-0">Stores</span>
              </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
            <StoreExportMenu :search="search" :options="exportOptions" />
            <Link
              v-if="canManage"
              :href="route('admin.store.migration.page')"
              class="inline-flex items-center gap-1.5 h-8 sm:h-9 px-3 rounded-md border bg-background text-xs sm:text-sm font-medium hover:bg-muted"
              title="Move stores with their images between servers, or take a full copy"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8v13H3V8" /><path d="M1 3h22v5H1z" /><path d="M10 12h4" /></svg>
              <span class="hidden sm:inline">Migration</span>
            </Link>
            <Link
              v-if="canManage"
              :href="route('admin.store.import.page')"
              class="inline-flex items-center gap-1.5 h-8 sm:h-9 px-3 rounded-md border bg-background text-xs sm:text-sm font-medium hover:bg-muted"
              title="Import stores from a spreadsheet"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" y1="3" x2="12" y2="15" /></svg>
              <span class="hidden sm:inline">Import</span>
            </Link>
            <Link
              v-if="canManage"
              :href="route('admin.store.create')"
              class="inline-flex items-center gap-1.5 h-8 sm:h-9 px-3 rounded-md bg-primary text-primary-foreground text-xs sm:text-sm font-medium hover:bg-primary/90"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14"></path><path d="M12 5v14"></path>
              </svg>
              Add Store
            </Link>
            </div>
          </div>
        </div>

        <div data-slot="card" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 sm:p-4">
            <FilterAccordion>
            <StoreListFilter :filters="filters" :options="exportOptions" :filter-options="filterOptions" />
            </FilterAccordion>
          </div>

          <div v-if="stores.data.length > 0" class="overflow-x-auto">
            <table class="w-full caption-bottom text-sm">
              <thead class="[&_tr]:border-b [&_tr]:border-border">
                <tr>
                  <th class="h-10 px-3 text-left align-middle font-medium">Logo</th>
                  <th class="h-10 px-3 text-left align-middle font-medium">Title</th>
                  <th class="h-10 px-3 text-left align-middle font-medium">Categories</th>
                  <th class="h-10 px-3 text-left align-middle font-medium">Linked members</th>
                  <th class="h-10 px-3 text-center align-middle font-medium">Branches</th>
                  <th class="h-10 px-3 text-center align-middle font-medium">Products</th>
                  <th class="h-10 px-3 text-left align-middle font-medium">Created</th>
                  <th class="h-10 px-3 text-center align-middle font-medium">Actions</th>
                </tr>
              </thead>
              <tbody class="[&_tr:last-child]:border-0">
                <tr v-for="store in stores.data" :key="store.id" class="border-b border-border hover:bg-muted/50">
                  <td class="p-3 align-middle">
                    <img v-if="store.logo" :src="store.logo" class="h-9 w-9 rounded object-cover border border-border" />
                    <div v-else class="h-9 w-9 rounded bg-muted"></div>
                  </td>
                  <td class="p-3 align-middle font-medium">
                    {{ getTranslatedName(store.title) }}
                    <span v-if="store.online_only" class="ms-1 inline-flex items-center rounded-full bg-violet-500/15 text-violet-500 px-2 py-0.5 text-[10px] font-medium" data-testid="type-online">{{ T('badge_online', 'Online only') }}</span>
                    <span v-else-if="store.supports_shipping" class="ms-1 inline-flex items-center rounded-full bg-emerald-500/15 text-emerald-500 px-2 py-0.5 text-[10px] font-medium" data-testid="type-hybrid">{{ T('badge_hybrid', 'Physical + online') }}</span>
                    <span v-else class="ms-1 inline-flex items-center rounded-full bg-amber-500/15 text-amber-500 px-2 py-0.5 text-[10px] font-medium" data-testid="type-physical">{{ T('badge_physical', 'Physical') }}</span>
                  </td>
                  <td class="p-3 align-middle">
                    <div v-if="store.categories?.length" class="flex flex-wrap gap-1">
                      <span v-for="(c, i) in store.categories" :key="i" class="inline-flex items-center gap-1 rounded-full bg-sky-500/15 text-sky-600 px-2 py-0.5 text-xs font-medium">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"></path><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"></circle></svg>
                        {{ getTranslatedName(c) }}
                      </span>
                    </div>
                    <span v-else class="text-xs text-muted-foreground">—</span>
                  </td>
                  <td class="p-3 align-middle" data-testid="store-team">
                    <div v-if="store.team?.length" class="space-y-1">
                      <div v-for="m in store.team.slice(0, 3)" :key="m.user_id" class="flex items-center gap-1.5 text-xs">
                        <span class="chip" :class="m.role === 'super_admin' ? 'chip-accent' : m.role === 'staff' ? 'chip-neutral' : 'chip-info'">{{ roleLabel(m.role) }}</span>
                        <span class="truncate max-w-[10rem]" :class="m.status !== 'active' ? 'line-through text-muted-foreground' : ''" :title="m.email">{{ m.name }}</span>
                      </div>
                      <Link :href="route('admin.store.show', store.id)" class="text-xs text-primary hover:underline">
                        {{ store.team.length > 3 ? `+${store.team.length - 3} · ` : '' }}{{ store.team.length }} {{ store.team.length === 1 ? 'member' : 'members' }}
                      </Link>
                    </div>
                    <Link v-else :href="route('admin.store.show', store.id) + '?tab=add'" class="chip chip-warning">No members — add</Link>
                    <Link v-if="canManageStaff && store.team?.length" :href="route('admin.store.show', store.id) + '?tab=add'" data-testid="store-add-person" class="mt-1 inline-flex h-6 items-center rounded-md border border-border px-2 text-xs hover:bg-muted">+ Add person</Link>
                    <span v-if="store.team?.length && !store.team.some((m) => m.role === 'super_admin' && m.status === 'active')" class="chip chip-warning mt-1">No super admin</span>
                  </td>
                  <td class="p-3 align-middle text-center"><span v-if="store.online_only && !store.branches_count" class="text-xs text-muted-foreground">—</span><span v-else>{{ store.branches_count }}</span></td>
                  <td class="p-3 align-middle text-center">{{ store.products_count }}</td>
                  <td class="p-3 align-middle">{{ store.created_at }}</td>
                  <td class="p-3 align-middle text-center">
                    <div class="flex items-center justify-center gap-1.5">
                      <Link :href="route('admin.store.show', store.id)" class="h-7 px-2 inline-flex items-center rounded-md border border-border text-xs hover:bg-muted">View</Link>
                      <Link :href="route('admin.store.show', store.id) + '?tab=team'" data-testid="store-open-team" class="h-7 px-2 inline-flex items-center rounded-md border border-border text-xs hover:bg-muted">Team<span class="chip chip-neutral ms-1.5" data-testid="store-team-count">{{ store.team?.length || 0 }}</span></Link>
                      <Link v-if="canManage" :href="route('admin.store.edit', store.id)" class="h-7 px-2 inline-flex items-center rounded-md border border-border text-xs hover:bg-muted">Edit</Link>
                      <button v-if="canManage" @click="destroyStore(store)" class="h-7 px-2 inline-flex items-center rounded-md border border-destructive/40 text-destructive text-xs hover:bg-destructive/10">Delete</button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="p-12 text-center text-muted-foreground text-sm">No stores yet.</div>

          <div class="border-t border-border px-4 py-3">
            <Pagination v-if="stores.links?.length > 0" :links="stores.links" />
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import FilterAccordion from "@/Components/ui/FilterAccordion.vue";
import { computed } from 'vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Pages/_components/Pagination.vue';
import StoreListFilter from './StoreListFilter.vue';
import StoreExportMenu from '../_components/StoreExportMenu.vue';

const props = defineProps({
  stores: { type: Object, required: true },
  filters: { type: Object, default: () => ({ search: '' }) },
  filterOptions: { type: Object, default: () => ({ tags: [], creators: [] }) },
  canManage: { type: Boolean, default: false },
  canManageStaff: { type: Boolean, default: false },
  exportOptions: { type: Object, default: () => ({ categories: [], sales: [], governorates: [], cities: [], columns: [] }) },
});

const page = usePage();
const T = (k, d) => page.props.translations?.admin?.store_filters?.[k] || d;
const roleLabel = (r) => ({ super_admin: 'Super admin', owner: 'Owner', manager: 'Manager', staff: 'Staff' }[r] || r);
const search = computed(() => props.filters.search || '');

const getTranslatedName = (title) => {
  if (typeof title === 'string') return title;
  if (title && typeof title === 'object') return title['ar'] || title['en'] || Object.values(title)[0] || '';
  return '';
};

const destroyStore = (store) => {
  if (!confirm(`Delete "${getTranslatedName(store.title)}"? This cannot be undone.`)) return;
  router.delete(route('admin.store.destroy', store.id), { preserveScroll: true });
};
</script>
