<template>
  <AppLayout>
    <div class="p-3 sm:p-4 md:p-6 space-y-4" data-testid="sheets-index">
      <div>
        <h1 class="text-lg sm:text-xl font-semibold">Sheets</h1>
        <p class="text-xs text-muted-foreground mt-1">The A4 sheet designs cards are printed on — make as many as you need, each for 8 or 10 cards per page, each with its own card size, card places, cut lines and pin mark.</p>
      </div>

      <!-- New sheet -->
      <div v-if="canManage" data-testid="sheet-new">
        <button type="button" :disabled="busy" class="h-11 rounded-md bg-primary px-5 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer" data-testid="sheet-create" @click="create">Create</button>
      </div>

      <!-- The sheets -->
      <div class="rounded-xl border border-border bg-card overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-muted/40"><tr>
            <th class="px-3 py-2 text-center font-medium w-12">#</th>
            <th class="px-3 py-2 text-center font-medium">Card</th>
            <th class="px-3 py-2 text-left font-medium">Name</th>
            <th class="px-3 py-2 text-center font-medium">Per page</th>
            <th class="px-3 py-2 text-center font-medium">Card size</th>
            <th class="px-3 py-2 text-center font-medium">Changed</th>
            <th class="px-3 py-2 text-center font-medium">Actions</th>
          </tr></thead>
          <tbody>
            <tr v-if="!sheets.length"><td colspan="7" class="px-3 py-6 text-center text-muted-foreground italic">No sheets yet. Create one above.</td></tr>
            <tr v-for="(s, i) in sheets" :key="s.id" class="border-t border-border" :data-testid="'sheet-row-' + s.id">
              <td class="px-3 py-2 text-center text-xs text-muted-foreground tabular-nums">{{ i + 1 }}</td>
              <td class="px-3 py-2 text-center">
                <img v-if="s.image" :src="s.image" :alt="s.design_name || s.name" loading="lazy" class="mx-auto h-14 w-auto max-w-[6rem] rounded border border-border object-contain bg-white" :data-testid="'sheet-image-' + s.id" />
                <span v-else class="text-xs text-muted-foreground">—</span>
              </td>
              <td class="px-3 py-2 font-medium">{{ s.name }} <span v-if="s.id === defaultId" class="chip chip-positive ms-1" data-testid="sheet-default-badge">Batch default</span></td>
              <td class="px-3 py-2 text-center"><span class="chip chip-accent tabular-nums">{{ s.per_page }}</span></td>
              <td class="px-3 py-2 text-center tabular-nums" dir="ltr">{{ s.width && s.height ? `${s.width} × ${s.height} cm` : '—' }}</td>
              <td class="px-3 py-2 text-center text-xs text-muted-foreground tabular-nums">{{ s.updated_at || '—' }}</td>
              <td class="px-3 py-2">
                <div class="flex flex-wrap items-center justify-center gap-2">
                  <Link :href="route('admin.card-sheets.edit', s.id)" class="inline-flex h-9 items-center rounded-md bg-emerald-600 px-3 text-xs font-medium text-white hover:bg-emerald-700" :data-testid="'sheet-edit-' + s.id">{{ canManage ? 'Edit' : 'View' }}</Link>
                  <template v-if="canManage">
                    <button v-if="s.id !== defaultId" type="button" class="h-9 rounded-md bg-blue-600 px-3 text-xs font-medium text-white hover:bg-blue-700 cursor-pointer" :data-testid="'sheet-default-' + s.id" @click="makeDefault(s)">Use for batches</button>
                    <button type="button" class="h-9 rounded-md border border-border px-3 text-xs hover:bg-muted cursor-pointer" :data-testid="'sheet-copy-' + s.id" @click="duplicate(s)">Duplicate</button>
                    <button type="button" class="h-9 rounded-md bg-red-600 px-3 text-xs font-medium text-white hover:bg-red-700 cursor-pointer" :data-testid="'sheet-delete-' + s.id" @click="remove(s)">Delete</button>
                  </template>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { AppLayout } from '@/Pages/Admin/Layout/Layout.js';

const props = defineProps({
  sheets: { type: Array, default: () => [] },
  defaultId: { type: Number, default: 0 },
  canManage: { type: Boolean, default: false },
});

const form = reactive({ name: '' });
const busy = ref(false);
function create() {
  if (busy.value) return;
  busy.value = true;
  router.post(route('admin.card-sheets.store'), {}, { onFinish: () => { busy.value = false; } });
}
function makeDefault(s) { router.post(route('admin.card-sheets.make-default', s.id), {}, { preserveScroll: true }); }
const duplicate = (s) => router.post(route('admin.card-sheets.duplicate', s.id));
function remove(s) {
  if (!confirm(`Delete the sheet "${s.name}"?`)) return;
  router.delete(route('admin.card-sheets.destroy', s.id));
}
</script>
