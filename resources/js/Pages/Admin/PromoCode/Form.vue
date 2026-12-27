<template>
  <AppLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb :title="promo ? promo.code : l('new_code')" :breadcrumbs="[{ label: l('title'), link: route('admin.promo-codes.index') }, { label: promo ? promo.code : l('new_code'), link: '#', active: true }]" />

      <form class="max-w-4xl mx-auto space-y-3" @submit.prevent="submit">
        <div v-if="Object.keys(form.errors).length" class="panel-danger text-sm" data-testid="promo-errors">
          <p v-for="(message, key) in form.errors" :key="key">{{ message }}</p>
        </div>

        <section class="card-box">
          <h2 class="head">{{ l('s_code') }}</h2>
          <label class="field"><span>{{ l(promo ? 'code' : 'code_prefix') }}</span><input v-model="form.code" class="box font-mono uppercase" dir="ltr" required maxlength="40" :disabled="promo?.has_uses" /></label>
          <label v-if="!promo" class="field"><span>{{ l('count') }}</span><input v-model.number="form.count" type="number" min="1" max="500" class="box" /><small>{{ l('count_hint') }}</small></label>
          <label class="field"><span>{{ l('name') }}</span><input v-model="form.title" class="box" maxlength="190" /></label>
          <label class="field"><span>{{ l('note') }}</span><input v-model="form.note" class="box" maxlength="2000" /></label>
          <StorePicker v-model="form.owner_store_id" :items="stores" :label="l('owner')" :empty-label="l('owner_platform')" :open-label="l('open_store')" :placeholder="l('search_items')" />
          <p v-if="owned" class="col-span-full panel-note text-xs" data-testid="owner-note">{{ l('owner_hint') }}</p>
          <label class="field"><span>{{ l('sales_rep') }}</span>
            <select v-model="form.sales_id" class="box" data-testid="promo-sales"><option value="">{{ l('no_sales') }}</option><option v-for="s in sales" :key="s.value" :value="s.value">{{ s.label }}</option></select>
          </label>
          <label class="tick"><input v-model="form.is_active" type="checkbox" /> {{ l('active') }}</label>
        </section>

        <section class="card-box">
          <h2 class="head">{{ l('s_discount') }}</h2>
          <label class="field"><span>{{ l('discount_type') }}</span>
            <select v-model="form.discount_type" class="box"><option v-for="v in (owned ? ['percent', 'fixed'] : ['percent', 'fixed', 'free_shipping'])" :key="v" :value="v">{{ l(`type_${v}`) }}</option></select>
          </label>
          <label v-if="form.discount_type !== 'free_shipping'" class="field"><span>{{ l('value') }} {{ form.discount_type === 'percent' ? '%' : 'EGP' }}</span><input v-model="form.value" type="number" min="0" step="0.01" class="box" required /></label>
          <label v-if="form.discount_type !== 'fixed'" class="field"><span>{{ l('max_discount') }}</span><input v-model="form.max_discount" type="number" min="0" step="0.01" class="box" /></label>
          <label class="field"><span>{{ l('min_amount') }}</span><input v-model="form.min_amount" type="number" min="0" step="0.01" class="box" /></label>
        </section>

        <section class="card-box">
          <h2 class="head">{{ l('s_where') }}</h2>
          <div v-if="!owned" class="col-span-full flex flex-wrap gap-4">
            <label v-for="c in contexts" :key="c" class="tick"><input v-model="form.contexts" type="checkbox" :value="c" :data-testid="`context-${c}`" /> {{ l(`context_${c}`) }}</label>
          </div>
          <div v-if="form.contexts.includes('products')" class="col-span-full space-y-2">
            <p class="text-xs text-muted-foreground">{{ l('which_products') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <label v-for="v in ['all', 'some']" :key="v" class="flex items-start gap-2 rounded-lg border p-3 cursor-pointer" :class="scope === v ? 'border-primary bg-primary/5' : 'border-border'">
                <input v-model="scope" type="radio" name="product-scope" :value="v" class="mt-1" :data-testid="`scope-${v}`" />
                <span><b class="block text-sm">{{ l(`scope_${v}`) }}</b><small class="text-xs text-muted-foreground">{{ l(`scope_${v}_hint`) }}</small></span>
              </label>
            </div>
            <div v-if="scope === 'some'" class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <PickList v-model="form.product_ids" :items="ownedProducts" :label="l('products')" :placeholder="l('search_items')" :selected-word="l('selected')" />
              <PickList v-if="!owned" v-model="form.store_ids" :items="stores" :label="l('stores')" :placeholder="l('search_items')" :selected-word="l('selected')" />
              <PickList v-if="!owned" v-model="form.product_type_ids" :items="productTypes" :label="l('product_types')" :placeholder="l('search_items')" :selected-word="l('selected')" />
              <p v-if="!owned" class="col-span-full text-xs text-muted-foreground">{{ l('any_hint') }}</p>
              <p v-if="nothingPicked" class="col-span-full panel-danger text-sm" data-testid="scope-empty">{{ l('scope_empty') }}</p>
            </div>
          </div>
          <div v-if="form.contexts.includes('membership')" class="field"><span>{{ l('membership_plans') }}</span>
            <div class="flex flex-wrap gap-4"><label v-for="v in ['month', 'half', 'year']" :key="v" class="tick"><input v-model="form.membership_plans" type="checkbox" :value="v" /> {{ l(`plan_${v}`) }}</label></div>
          </div>
          <div v-if="form.contexts.includes('relative_fee')" class="field"><span>{{ l('relative_plans') }}</span>
            <div class="flex flex-wrap gap-4"><label v-for="v in ['month', 'year']" :key="v" class="tick"><input v-model="form.relative_plans" type="checkbox" :value="v" /> {{ l(`plan_${v}`) }}</label></div>
          </div>
        </section>

        <section class="card-box">
          <h2 class="head">{{ l('s_when') }}</h2>
          <p class="col-span-full panel-note text-xs" data-testid="limit-note">{{ l('limit_note') }}</p>
          <label class="field"><span>{{ l('starts_at') }}</span><input v-model="form.starts_at" type="datetime-local" class="box" /></label>
          <label class="field"><span>{{ l('ends_at') }}</span><input v-model="form.ends_at" type="datetime-local" class="box" /></label>
          <label class="field"><span>{{ l('usage_limit') }}</span><input v-model="form.usage_limit" type="number" min="1" class="box" /></label>
          <label class="field"><span>{{ l('per_user_limit') }}</span><input v-model="form.per_user_limit" type="number" min="1" class="box" /></label>
        </section>

        <section class="card-box">
          <h2 class="head">{{ l('s_who') }}</h2>
          <label class="field"><span>{{ l('audience') }}</span>
            <select v-model="form.audience" class="box"><option v-for="v in ['all', 'signed_in', 'members']" :key="v" :value="v">{{ l(`audience_${v}`) }}</option></select>
          </label>
          <div class="field"><span>{{ l('member_kinds') }}</span>
            <div class="flex flex-wrap gap-4"><label v-for="v in ['individual', 'company']" :key="v" class="tick"><input v-model="form.member_kinds" type="checkbox" :value="v" /> {{ l(`kind_${v}`) }}</label></div>
          </div>
          <div class="field"><span>{{ l('channels') }}</span>
            <div class="flex flex-wrap gap-4"><label v-for="v in ['mobile', 'website']" :key="v" class="tick"><input v-model="form.channels" type="checkbox" :value="v" /> {{ l(`channel_${v}`) }}</label></div>
          </div>
          <label class="tick"><input v-model="form.first_purchase_only" type="checkbox" /> {{ l('first_purchase_only') }}</label>
          <label class="field col-span-full"><span>{{ l('allowed_phones') }}</span><textarea v-model="form.allowed_phones" rows="3" class="box !h-auto py-1" dir="ltr" /></label>
        </section>

        <section class="card-box">
          <h2 class="head">{{ l('s_stack') }}</h2>
          <label v-for="key in ['allow_with_points', 'allow_with_wallet', 'allow_with_referral']" :key="key" class="tick"><input v-model="form[key]" type="checkbox" /> {{ l(key) }}</label>
        </section>

        <div class="flex flex-wrap gap-2">
          <button type="submit" :disabled="form.processing || nothingPicked" class="h-9 min-w-[8rem] rounded-md bg-primary px-5 text-sm font-medium text-primary-foreground disabled:opacity-50" data-testid="promo-save">{{ l('save') }}</button>
          <Link :href="route('admin.promo-codes.index')" class="h-9 min-w-[8rem] inline-flex items-center justify-center rounded-md border border-border px-5 text-sm">{{ l('cancel') }}</Link>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { AppLayout, Breadcrumb } from '@/Pages/Admin/Layout/Layout.js';
import PickList from './PickList.vue';
import StorePicker from './StorePicker.vue';
import { contexts, tx } from './labels.js';

const props = defineProps({
  promo: { type: Object, default: null },
  products: { type: Array, default: () => [] },
  stores: { type: Array, default: () => [] },
  productTypes: { type: Array, default: () => [] },
  sales: { type: Array, default: () => [] },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const l = (key) => tx(t.value, key);

const p = props.promo;
const list = (key) => [...(p?.[key] || [])];
const form = useForm({
  owner_store_id: p?.owner_store_id ?? '',
  code: p?.code || '', sales_id: p?.sales_id ?? '', count: 1, title: p?.title || '', note: p?.note || '', is_active: p?.is_active ?? true,
  discount_type: p?.discount_type || 'percent', value: p?.value ?? '', max_discount: p?.max_discount ?? '', min_amount: p?.min_amount ?? '',
  contexts: p ? list('contexts') : ['products'], product_ids: list('product_ids'), store_ids: list('store_ids'), product_type_ids: list('product_type_ids'),
  membership_plans: list('membership_plans'), relative_plans: list('relative_plans'), member_kinds: list('member_kinds'), channels: list('channels'),
  allowed_phones: (p?.allowed_phones || []).join('\n'),
  starts_at: p?.starts_at || '', ends_at: p?.ends_at || '', usage_limit: p?.usage_limit ?? '', per_user_limit: p ? (p.per_user_limit ?? '') : 1,
  audience: p?.audience || 'all', first_purchase_only: p?.first_purchase_only ?? false,
  allow_with_points: p?.allow_with_points ?? true, allow_with_wallet: p?.allow_with_wallet ?? true, allow_with_referral: p?.allow_with_referral ?? true,
});

// A store's coupon works on that store's shop products only, and never on delivery.
const owned = computed(() => form.owner_store_id !== '' && form.owner_store_id !== null);
const ownedProducts = computed(() => (owned.value ? props.products.filter((x) => x.store_id === form.owner_store_id) : props.products));
watch(() => form.owner_store_id, () => {
  if (!owned.value) return;
  form.contexts = ['products'];
  form.store_ids = [];
  form.product_type_ids = [];
  form.product_ids = form.product_ids.filter((id) => ownedProducts.value.some((x) => x.id === id));
  if (form.discount_type === 'free_shipping') form.discount_type = 'percent';
});

// «All products» is simply no restriction; «specific» must name at least one, or the code would silently cover everything.
const picked = () => form.product_ids.length + form.store_ids.length + form.product_type_ids.length;
const scope = ref(picked() ? 'some' : 'all');
const nothingPicked = computed(() => form.contexts.includes('products') && scope.value === 'some' && !picked());

const submit = () => {
  if (nothingPicked.value) return;
  form.transform((data) => (scope.value === 'all' ? { ...data, product_ids: [], store_ids: [], product_type_ids: [] } : data));
  if (p) form.put(route('admin.promo-codes.update', p.id));
  else form.post(route('admin.promo-codes.store'));
};
</script>

<style scoped>
.card-box { @apply bg-card rounded-xl border border-border shadow-sm p-3 grid grid-cols-1 sm:grid-cols-2 gap-3 items-start; }
.head { @apply col-span-full text-sm font-semibold; }
.field { @apply flex flex-col gap-1 min-w-0 text-xs text-muted-foreground; }
.box { @apply h-9 w-full rounded-md border border-border bg-background px-2 text-sm text-foreground; }
.tick { @apply flex items-center gap-2 text-sm cursor-pointer; }
</style>
