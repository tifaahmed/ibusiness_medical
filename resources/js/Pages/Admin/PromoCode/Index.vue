<template>
  <AppLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb :title="l('title')" :breadcrumbs="[{ label: l('title'), link: '#', active: true }]" />

      <div class="max-w-7xl mx-auto space-y-3">
        <div class="flex flex-wrap items-center gap-2" :class="enabled ? '' : 'panel-danger'">
          <span class="chip" :class="enabled ? 'chip-positive' : 'chip-negative'" data-testid="promo-main-state">{{ l(enabled ? 'main_on' : 'main_off') }}</span>
          <button type="button" class="h-9 min-w-[8rem] rounded-md border border-border px-3 text-sm" @click="switchMain">{{ l(enabled ? 'main_turn_off' : 'main_turn_on') }}</button>
          <span class="flex-1" />
          <a :href="route('admin.promo-codes.export')" class="h-9 inline-flex items-center rounded-md border border-border px-3 text-sm">{{ l('export') }}</a>
          <Link :href="route('admin.promo-codes.create')" class="h-9 inline-flex items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground">+ {{ l('new_code') }}</Link>
        </div>

        <p class="text-xs text-muted-foreground">{{ l('money_note') }}</p>
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-3">
          <div v-for="key in ['codes', 'completed', 'sales', 'shipping', 'given', 'shipping_given', 'collected', 'undelivered', 'held']" :key="key" class="bg-card rounded-xl border border-border shadow-sm p-3">
            <p class="text-xs text-muted-foreground">{{ l(`t_${key}`) }}</p>
            <p class="mt-1 text-xl font-semibold tabular-nums" dir="ltr">{{ totals[key] }}</p>
          </div>
        </section>

        <form class="bg-card rounded-xl border border-border shadow-sm p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" @submit.prevent="apply">
          <input v-model="form.search" type="search" :placeholder="l('search')" class="h-9 rounded-md border border-border bg-background px-2 text-sm" />
          <select v-model="form.state" class="h-9 rounded-md border border-border bg-background px-2 text-sm">
            <option value="">{{ l('all_states') }}</option>
            <option v-for="s in ['running', 'scheduled', 'expired', 'off']" :key="s" :value="s">{{ l(`state_${s}`) }}</option>
          </select>
          <select v-model="form.context" class="h-9 rounded-md border border-border bg-background px-2 text-sm">
            <option value="">{{ l('all_contexts') }}</option>
            <option v-for="c in contexts" :key="c" :value="c">{{ l(`context_${c}`) }}</option>
          </select>
          <select v-model="form.sales_id" class="h-9 rounded-md border border-border bg-background px-2 text-sm" data-testid="promo-sales-filter">
            <option value="">{{ l('all_sales') }}</option>
            <option v-for="s in sales" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
          <StorePicker v-model="owner" :items="owners" :label="l('owner')" :empty-label="l('all_owners')" :open-label="l('open_store')" :placeholder="l('search_items')" />
          <label class="flex items-center gap-2 text-sm cursor-pointer"><input v-model="platformOnly" type="checkbox" data-testid="promo-platform-only" /> {{ l('owner_platform_only') }}</label>
          <div class="flex flex-wrap gap-2">
            <button type="submit" class="h-9 min-w-[6rem] rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground">{{ l('filter') }}</button>
            <button type="button" class="h-9 min-w-[6rem] rounded-md border border-border px-4 text-sm" @click="reset">{{ l('reset') }}</button>
          </div>
        </form>

        <section class="bg-card rounded-xl border border-border shadow-sm overflow-hidden">
          <p v-if="!rows.length" class="p-10 text-center text-sm text-muted-foreground">{{ l('empty') }}</p>
          <div v-else class="divide-y divide-border">
            <Link v-for="r in rows" :key="r.id" :href="route('admin.promo-codes.show', r.id)" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2.5 text-sm hover:bg-muted/30" data-testid="promo-row">
              <div class="min-w-[11rem]">
                <p class="font-mono font-semibold" dir="ltr">{{ r.code }}</p>
                <p class="text-xs text-muted-foreground">{{ r.title }}</p>
              </div>
              <span class="chip chip-accent">{{ discountText(t, r) }}</span>
              <span class="chip" :class="stateChip[r.state]">{{ l(`state_${r.state}`) }}</span>
              <span v-for="c in r.contexts" :key="c" class="chip chip-info">{{ l(`context_${c}`) }}</span>
              <span v-if="r.owner" class="chip chip-accent inline-flex items-center gap-1" data-testid="promo-owner-chip"><img v-if="r.owner.image" :src="r.owner.image" alt="" class="size-4 rounded object-cover" />{{ l('store_coupon') }}: {{ r.owner.name }}</span>
              <span v-if="r.locked" class="chip chip-negative">{{ l('locked') }}</span>
              <span v-if="r.sales_name" class="chip chip-neutral">{{ l('sales_rep') }}: {{ r.sales_name }}</span>
              <span class="flex-1" />
              <span class="chip chip-neutral">{{ l('open_linked') }}: {{ r.used + r.held - r.completed }}</span>
              <span class="chip chip-positive">{{ l('t_completed') }}: {{ r.completed }}<template v-if="r.usage_limit"> / {{ r.usage_limit }}</template></span>
              <span v-if="r.held" class="chip chip-warning">{{ l('status_reserved') }}: {{ r.held }}</span>
              <span class="text-xs tabular-nums">{{ l('t_sales') }}: <b>{{ r.sales }}</b> · {{ l('t_given') }}: <b>{{ r.given }}</b> · {{ l('t_collected') }}: <b>{{ r.collected }}</b></span>
              <span v-if="r.ends_at" class="text-xs text-muted-foreground" dir="ltr">→ {{ r.ends_at.replace('T', ' ') }}</span>
            </Link>
          </div>
        </section>

        <nav v-if="meta.last_page > 1" class="flex flex-wrap gap-1 justify-center">
          <template v-for="(link, i) in meta.links" :key="i">
            <Link v-if="link.url" :href="link.url" preserve-scroll class="min-w-[2.25rem] h-9 inline-flex items-center justify-center rounded-md border border-border px-2 text-sm" :class="link.active ? 'bg-primary text-primary-foreground' : 'bg-background'" v-html="link.label" />
          </template>
        </nav>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { AppLayout, Breadcrumb } from '@/Pages/Admin/Layout/Layout.js';
import StorePicker from './StorePicker.vue';
import { contexts, discountText, stateChip, tx } from './labels.js';

const props = defineProps({
  enabled: { type: Boolean, default: true },
  rows: { type: Array, default: () => [] },
  meta: { type: Object, default: () => ({ last_page: 1, links: [] }) },
  totals: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
  sales: { type: Array, default: () => [] },
  owners: { type: Array, default: () => [] },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const l = (key) => tx(t.value, key);
const form = reactive({ search: props.filters.search || '', state: props.filters.state || '', context: props.filters.context || '', sales_id: props.filters.sales_id || '', owner: props.filters.owner || '' });
// One URL parameter, two controls: a store, or «the administration's codes only».
const owner = computed({ get: () => (typeof form.owner === 'number' ? form.owner : ''), set: (v) => { form.owner = v; } });
const platformOnly = computed({ get: () => form.owner === 'platform', set: (v) => { form.owner = v ? 'platform' : ''; } });
const apply = () => router.get(route('admin.promo-codes.index'), Object.fromEntries(Object.entries(form).filter(([, v]) => v)), { preserveState: true, replace: true });
const reset = () => { Object.assign(form, { search: '', state: '', context: '', sales_id: '', owner: '' }); apply(); };
const switchMain = () => router.post(route('admin.promo-codes.enabled'), { enabled: !props.enabled }, { preserveScroll: true });
</script>
