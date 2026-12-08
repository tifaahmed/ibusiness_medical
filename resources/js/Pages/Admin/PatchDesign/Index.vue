<template>
  <AppLayout>
    <div class="p-3 sm:p-4 md:p-6 space-y-6" data-testid="patch-designs">
      <div>
        <h1 class="text-lg sm:text-xl font-semibold">Patch card design</h1>
        <p class="text-sm text-muted-foreground mt-1">
          Choose the design every membership card patch uses. A new batch starts with the default below; the batches already made can be moved to another design here. A single batch can still be switched on its own page.
        </p>
      </div>

      <div v-if="flash.success" class="panel-note" data-testid="patch-designs-success">{{ flash.success }}</div>
      <div v-if="errorText" class="panel-danger" data-testid="patch-designs-error">{{ errorText }}</div>

      <!-- Defaults for new batches -->
      <section class="rounded-xl border border-border bg-card p-3 sm:p-4 space-y-3">
        <h2 class="text-sm font-semibold">Default for new batches</h2>
        <div class="grid gap-3 md:grid-cols-2">
          <div v-for="s in statuses" :key="s.value" class="rounded-lg border border-border p-3 space-y-2" :data-testid="'default-' + s.value">
            <div class="flex items-center justify-between gap-2">
              <span class="text-sm font-medium">{{ s.label }}</span>
              <span v-if="defaults[s.value]" class="chip chip-positive">#{{ defaults[s.value] }}</span>
              <span v-else class="chip chip-neutral">newest design</span>
            </div>
            <div class="flex flex-wrap gap-2">
              <select v-model="pick[s.value]" class="h-10 min-w-[12rem] flex-1 rounded-md border border-border bg-background px-2 text-sm" :data-testid="'default-select-' + s.value">
                <option value="">Newest design (no fixed default)</option>
                <option v-for="d in designs" :key="d.id" :value="d.id">{{ d.name }} (#{{ d.id }})</option>
              </select>
              <button type="button" class="h-10 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 cursor-pointer" :data-testid="'default-save-' + s.value" @click="saveDefault(s.value)">
                Save default
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Designs and the batches printed with them -->
      <section class="rounded-xl border border-border bg-card p-3 sm:p-4 space-y-3">
        <div class="flex items-center justify-between gap-2 flex-wrap">
          <h2 class="text-sm font-semibold">Designs in use</h2>
          <span class="chip chip-neutral tabular-nums">{{ batchesTotal }} batch(es) in total</span>
        </div>
        <div v-if="!designs.length" class="text-sm text-muted-foreground italic">No physical card design yet. Make one in Card templates.</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="text-left text-muted-foreground border-b border-border">
                <th class="py-2 pe-3 font-medium">Design</th>
                <th class="py-2 pe-3 font-medium">Used for</th>
                <th class="py-2 pe-3 font-medium">Batches</th>
                <th class="py-2 font-medium">Move all its batches to</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="d in designs" :key="d.id" class="border-b border-border/60 align-middle" :data-testid="'design-' + d.id">
                <td class="py-2 pe-3">
                  <div class="font-medium">{{ d.name }}</div>
                  <div class="mt-1 flex flex-wrap gap-1">
                    <span class="chip chip-neutral">#{{ d.id }}</span>
                    <span v-for="st in d.defaults" :key="st" class="chip chip-positive">default: {{ statusLabel(st) }}</span>
                  </div>
                </td>
                <td class="py-2 pe-3"><span class="chip chip-accent">{{ statusLabel(d.status) }}</span></td>
                <td class="py-2 pe-3"><span class="chip chip-info tabular-nums">{{ d.batches }}</span></td>
                <td class="py-2">
                  <div class="flex flex-wrap gap-2">
                    <select v-model="moveTo[d.id]" :disabled="d.batches === 0" class="h-10 min-w-[12rem] flex-1 rounded-md border border-border bg-background px-2 text-sm disabled:opacity-60" :data-testid="'move-select-' + d.id">
                      <option value="">Choose a design…</option>
                      <option v-for="other in designs.filter((x) => x.id !== d.id)" :key="other.id" :value="other.id">{{ other.name }} (#{{ other.id }})</option>
                    </select>
                    <button type="button" :disabled="!moveTo[d.id] || d.batches === 0" class="h-10 rounded-md border border-border px-3 text-sm hover:bg-muted disabled:opacity-50 cursor-pointer" :data-testid="'move-go-' + d.id" @click="moveAll(d)">
                      Move {{ d.batches }} batch(es)
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="text-xs text-muted-foreground">
          Moving changes only the design of those batches; their members, numbers and PDFs stay. To change one batch alone, open it and use its Card design list.
        </p>
      </section>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { AppLayout } from '@/Pages/Admin/Layout/Layout.js';

const props = defineProps({
  designs: { type: Array, default: () => [] },
  defaults: { type: Object, default: () => ({}) },
  statuses: { type: Array, default: () => [] },
  batchesTotal: { type: Number, default: 0 },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});
const errorText = computed(() => Object.values(page.props.errors || {})[0] || '');

const statusLabel = (value) => props.statuses.find((s) => s.value === value)?.label || value;

// Picks for the two defaults start on what is saved.
const pick = reactive(Object.fromEntries(props.statuses.map((s) => [s.value, props.defaults[s.value] ?? ''])));
const moveTo = reactive({});

function saveDefault(status) {
  const id = pick[status] === '' ? null : Number(pick[status]);
  router.post(route('admin.patch-designs.defaults'), { status, card_template_id: id }, { preserveScroll: true });
}

function moveAll(from) {
  const to = props.designs.find((d) => d.id === Number(moveTo[from.id]));
  if (!to) return;
  const ok = window.confirm(`Move ${from.batches} batch(es) from “${from.name}” to “${to.name}”?\n\nOnly the design changes. Members, numbers and each batch's own PDF stay as they are.`);
  if (!ok) return;
  router.post(route('admin.patch-designs.move'), { from_card_template_id: from.id, to_card_template_id: to.id }, {
    preserveScroll: true,
    onSuccess: () => { moveTo[from.id] = ''; },
  });
}
</script>
