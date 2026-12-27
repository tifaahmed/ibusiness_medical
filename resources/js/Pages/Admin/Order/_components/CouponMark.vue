<template>
  <!-- Every order says whether a code was used, and whose it was: a store's own coupon or the administration's. -->
  <span class="inline-flex flex-wrap items-center gap-1" data-testid="order-promo">
    <template v-if="order.promo_code">
      <span class="chip chip-accent">{{ t.order?.coupon || 'Coupon' }}: <b class="font-mono" dir="ltr">{{ order.promo_code }}</b> −{{ money(order.promo_discount) }}</span>
      <Link v-if="order.promo_store" :href="route('admin.store.show', order.promo_store.id)" class="chip chip-info underline" data-testid="order-promo-store">{{ t.order?.coupon_store || 'Store coupon' }}: {{ order.promo_store.name }}</Link>
      <span v-else class="chip chip-neutral">{{ t.order?.coupon_platform || 'Administration code' }}</span>
    </template>
    <span v-else class="chip chip-neutral">{{ t.order?.coupon_none || 'No coupon' }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
  order: { type: Object, required: true },
  money: { type: Function, required: true },
});

const t = computed(() => usePage().props.translations?.admin || {});
</script>
