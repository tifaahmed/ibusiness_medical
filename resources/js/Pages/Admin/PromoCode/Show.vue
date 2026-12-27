<template>
  <AppLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb :title="promo.code" :breadcrumbs="[{ label: l('title'), link: route('admin.promo-codes.index') }, { label: promo.code, link: '#', active: true }]" />

      <div class="max-w-7xl mx-auto space-y-3">
        <section class="bg-card rounded-xl border border-border shadow-sm p-3 space-y-2">
          <div class="flex flex-wrap items-center gap-2">
            <span class="font-mono text-lg font-semibold" dir="ltr">{{ promo.code }}</span>
            <span class="chip chip-accent">{{ discountText(t, promo) }}</span>
            <span class="chip" :class="stateChip[promo.state]" data-testid="promo-state">{{ l(`state_${promo.state}`) }}</span>
            <span v-for="c in promo.contexts" :key="c" class="chip chip-info">{{ l(`context_${c}`) }}</span>
            <span class="flex-1" />
            <button type="button" class="h-9 min-w-[6rem] rounded-md border border-border px-3 text-sm" @click="toggle">{{ l(promo.is_active ? 'turn_off' : 'turn_on') }}</button>
            <a :href="route('admin.promo-codes.export', { promo: promo.id })" class="h-9 inline-flex items-center rounded-md border border-border px-3 text-sm">{{ l('export') }}</a>
            <Link :href="route('admin.promo-codes.edit', promo.id)" class="h-9 inline-flex items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground">{{ l('edit') }}</Link>
            <button type="button" class="h-9 min-w-[5rem] rounded-md border border-border px-3 text-sm value-negative" @click="remove">{{ l('delete') }}</button>
          </div>
          <p v-if="promo.owner" class="flex flex-wrap items-center gap-2 text-sm" data-testid="promo-owner-line">
            <img v-if="promo.owner.image" :src="promo.owner.image" alt="" class="size-8 rounded object-cover" />
            <span>{{ l('store_coupon') }}: <b>{{ promo.owner.name }}</b></span>
            <Link :href="route('admin.store.edit', promo.owner.id)" class="text-foreground underline">{{ l('open_store') }}</Link>
            <span v-if="promo.locked" class="chip chip-negative">{{ l('locked') }}</span>
          </p>
          <p v-if="promo.title" class="text-sm">{{ promo.title }}</p>
          <p v-if="promo.note" class="panel-note text-sm">{{ promo.note }}</p>
          <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
            <span v-for="rule in rules" :key="rule.label">{{ rule.label }}: <b class="text-foreground">{{ rule.value }}</b></span>
          </div>
        </section>

        <p class="text-xs text-muted-foreground">{{ l('money_note') }}</p>
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-3">
          <div v-for="key in ['completed', 'sales', 'shipping', 'given', 'shipping_given', 'collected', 'undelivered', 'held', 'released', 'refused']" :key="key" class="bg-card rounded-xl border border-border shadow-sm p-3" :data-testid="`promo-total-${key}`">
            <p class="text-xs text-muted-foreground">{{ l(`t_${key}`) }}</p>
            <p class="mt-1 text-xl font-semibold tabular-nums" dir="ltr">{{ totals[key] }}</p>
          </div>
        </section>

        <section class="bg-card rounded-xl border border-border shadow-sm overflow-hidden">
          <div class="p-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold">{{ l('uses') }}</h2>
            <div class="flex flex-wrap gap-1">
              <button v-for="s in ['', 'used', 'reserved', 'released']" :key="s" type="button" class="chip cursor-pointer" :class="filters.status === s ? 'chip-accent' : 'chip-neutral'" @click="byStatus(s)">{{ s ? l(`status_${s}`) : l('all_statuses') }}</button>
            </div>
          </div>
          <p v-if="!uses.data.length" class="p-8 text-center text-sm text-muted-foreground">{{ l('no_uses') }}</p>
          <div v-else class="divide-y divide-border">
            <div v-for="u in uses.data" :key="u.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2 text-sm" data-testid="promo-use">
              <span class="text-xs" dir="ltr">{{ u.at }}</span>
              <span class="font-medium">{{ u.name || l('guest') }}</span>
              <span class="text-xs" dir="ltr">{{ u.phone }}</span>
              <span v-if="u.membership_number" class="chip chip-neutral font-mono"># {{ u.membership_number }}</span>
              <span class="chip" :class="statusChip[u.status]">{{ l(`status_${u.status}`) }}</span>
              <span class="chip chip-info">{{ l(`context_${u.context}`) }}</span>
              <span v-if="u.status === 'used'" class="chip" :class="u.completed ? 'chip-positive' : 'chip-warning'">{{ l(u.completed ? 'delivered' : 'not_delivered') }}</span>
              <span class="flex-1" />
              <Link v-if="u.order_code && !u.order_trashed" :href="route('admin.order.show', u.order_code)" class="chip chip-info font-mono">{{ l('order') }} {{ u.order_code }}</Link>
              <span v-else-if="u.order_code" class="chip chip-neutral font-mono">{{ u.order_code }}</span>
              <Link v-if="u.subscription_id" :href="route('admin.subscription.index', { status: 'all', search: u.membership_number })" class="chip chip-info">{{ l('payment') }} #{{ u.subscription_id }}</Link>
              <span class="text-xs tabular-nums" dir="ltr">{{ u.subtotal }} − <b class="value-positive">{{ u.discount }}</b> EGP</span>
              <span v-if="u.shipping" class="text-xs tabular-nums">{{ l('shipping') }}: <b>{{ u.shipping }}</b><template v-if="u.shipping_discount"> (− <b class="value-positive">{{ u.shipping_discount }}</b>)</template></span>
              <span v-if="u.status === 'used'" class="text-xs tabular-nums">{{ l('collected') }}: <b>{{ u.collected }}</b></span>
              <span v-if="u.channel" class="text-xs text-muted-foreground">{{ l(`channel_${u.channel}`) }}</span>
              <span v-if="u.ip" class="text-xs text-muted-foreground" dir="ltr">{{ u.ip }}</span>
            </div>
          </div>
          <Pager :data="uses" />
        </section>

        <section class="bg-card rounded-xl border border-border shadow-sm overflow-hidden">
          <h2 class="p-3 border-b border-border text-sm font-semibold">{{ l('log') }}</h2>
          <p v-if="!logs.data.length" class="p-8 text-center text-sm text-muted-foreground">{{ l('no_log') }}</p>
          <div v-else class="divide-y divide-border">
            <div v-for="row in logs.data" :key="row.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2 text-xs" data-testid="promo-log">
              <span dir="ltr">{{ row.at }}</span>
              <span class="chip" :class="actionChip[row.action]">{{ l(`action_${row.action}`) }}</span>
              <span v-if="row.reason" class="chip chip-warning">{{ l(`reason_${row.reason}`) }}</span>
              <span v-if="row.context">{{ l(`context_${row.context}`) }}</span>
              <span class="font-medium">{{ row.who || row.phone || '' }}</span>
              <span v-if="row.who && row.phone" dir="ltr">{{ row.phone }}</span>
              <span class="flex-1" />
              <details v-if="row.details && Object.keys(row.details).length" class="max-w-full">
                <summary class="cursor-pointer text-muted-foreground">…</summary>
                <pre class="whitespace-pre-wrap break-all" dir="ltr">{{ JSON.stringify(row.details, null, 1) }}</pre>
              </details>
              <span v-if="row.ip" class="text-muted-foreground" dir="ltr">{{ row.ip }}</span>
            </div>
          </div>
          <Pager :data="logs" />
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, h } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { AppLayout, Breadcrumb } from '@/Pages/Admin/Layout/Layout.js';
import { actionChip, discountText, stateChip, statusChip, tx } from './labels.js';

const props = defineProps({
  promo: { type: Object, required: true },
  names: { type: Object, default: () => ({}) },
  totals: { type: Object, required: true },
  uses: { type: Object, required: true },
  logs: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const l = (key) => tx(t.value, key);

const rules = computed(() => {
  const p = props.promo;
  const out = [];
  const add = (key, value) => value !== null && value !== '' && value !== undefined && out.push({ label: l(key), value });
  const words = (items, prefix) => (items?.length ? items.map((v) => l(`${prefix}_${v}`)).join('، ') : null);
  add('sales_rep', p.sales_name);
  add('max_discount', p.max_discount);
  add('min_amount', p.min_amount);
  add('starts_at', p.starts_at?.replace('T', ' '));
  add('ends_at', p.ends_at?.replace('T', ' '));
  add('usage_limit', p.usage_limit ?? l('unlimited'));
  add('per_user_limit', p.per_user_limit ?? l('unlimited'));
  add('audience', l(`audience_${p.audience}`));
  add('products', props.names.products?.join('، ') || null);
  add('stores', props.names.stores?.join('، ') || null);
  add('product_types', props.names.productTypes?.join('، ') || null);
  add('membership_plans', words(p.membership_plans, 'plan'));
  add('relative_plans', words(p.relative_plans, 'plan'));
  add('member_kinds', words(p.member_kinds, 'kind'));
  add('channels', words(p.channels, 'channel'));
  add('allowed_phones', p.allowed_phones?.length ? p.allowed_phones.join(', ') : null);
  if (p.first_purchase_only) add('first_purchase_only', l('yes'));
  for (const key of ['allow_with_points', 'allow_with_wallet', 'allow_with_referral']) add(key, l(p[key] ? 'yes' : 'no'));
  add('created_by', p.created_by);
  return out;
});

const Pager = (p) => (p.data.last_page > 1
  ? h('nav', { class: 'flex flex-wrap gap-1 justify-center p-2 border-t border-border' }, p.data.links.filter((x) => x.url).map((x) => h(Link, {
    href: x.url, preserveScroll: true, class: ['min-w-[2.25rem] h-8 inline-flex items-center justify-center rounded-md border border-border px-2 text-sm', x.active ? 'bg-primary text-primary-foreground' : ''], innerHTML: x.label,
  })))
  : null);
Pager.props = ['data'];

const byStatus = (status) => router.get(route('admin.promo-codes.show', props.promo.id), status ? { status } : {}, { preserveScroll: true, preserveState: true, replace: true });
const toggle = () => router.post(route('admin.promo-codes.toggle', props.promo.id), {}, { preserveScroll: true });
const remove = () => window.confirm(l('delete_confirm')) && router.delete(route('admin.promo-codes.destroy', props.promo.id));
</script>
