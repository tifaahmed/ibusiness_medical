<template>
  <OrderLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb
        :title="t.order?.ship_title || 'Ship with ABS'"
        :breadcrumbs="[
          { label: t.order?.management || 'Orders', link: route('admin.order.list'), active: false },
          { label: orderCode, link: route('admin.order.show', orderCode), active: false },
          { label: t.order?.ship_title || 'Ship with ABS', link: '#', active: true },
        ]"
      />

      <div class="max-w-3xl mx-auto mt-2 space-y-3">
        <!-- Cannot ship: say why instead of showing a form that can only fail. -->
        <div v-if="blocker" class="rounded-md border border-amber-500/40 bg-amber-500/10 p-4 text-sm text-amber-700 dark:text-amber-400" data-testid="ship-blocked">
          {{ blocker }}
          <Link v-if="needsWarehouse" :href="route('admin.store.edit', needsWarehouse)" class="ms-2 font-semibold underline" data-testid="ship-add-warehouse">Add the warehouse number</Link>
          <Link :href="route('admin.order.show', orderCode)" class="ms-2 underline">{{ t.order?.view_order || 'View Order' }}</Link>
        </div>

        <!-- Several stores: one parcel each. The stores are independent — each is shipped, and collected, on its own. -->
        <div v-else-if="multi && !storeId" class="rounded-xl border border-border bg-card text-card-foreground shadow-sm" data-testid="ship-parts">
          <div class="border-b border-border p-3 sm:p-4">
            <h2 class="text-sm font-semibold sm:text-base">{{ t.order?.ship_parts_title || 'This order has products from several stores' }}</h2>
            <p class="text-xs text-muted-foreground">{{ t.order?.ship_parts_hint || 'Each store ships its own parcel, from its own warehouse, with its own waybill. Choose a store to ship.' }}</p>
          </div>
          <ul class="divide-y divide-border">
            <li v-for="p in parts" :key="p.store_id" class="flex flex-wrap items-center gap-2 p-3 sm:p-4" :data-testid="`ship-part-${p.store_id}`">
              <div class="min-w-0 flex-1">
                <p class="truncate font-medium">{{ p.name || `#${p.store_id}` }}</p>
                <p class="text-xs text-muted-foreground">{{ p.items_count }} · {{ p.subtotal }} EGP
                  <span v-if="p.location_id"> · ABS #<span dir="ltr">{{ p.location_id }}</span></span>
                  <span v-else class="text-amber-600 dark:text-amber-400"> · no ABS warehouse</span>
                </p>
              </div>
              <span v-if="p.courier_requested_at && !p.abs_awb" class="chip chip-warning">{{ t.order?.courier_requested || 'Courier requested' }}</span>
              <span v-if="p.abs_awb" class="chip chip-positive font-mono text-[11px]" dir="ltr">{{ p.abs_awb }}</span>
              <Link
                v-else-if="p.order_status !== 'failed' && !p.location_id"
                :href="route('admin.store.edit', p.store_id)"
                class="text-sm font-semibold underline"
                :data-testid="`ship-add-warehouse-${p.store_id}`"
              >Add the warehouse number</Link>
              <Link
                v-else-if="p.order_status !== 'failed'"
                :href="route('admin.order.ship.page', { order: orderCode, store_id: p.store_id })"
                class="btn-golden inline-flex h-9 items-center justify-center rounded-md bg-primary px-3 text-sm font-semibold text-primary-foreground"
              >{{ t.order?.ship_action || 'Ship with ABS' }}</Link>
              <span v-else class="chip chip-negative">{{ t.order?.rejected || 'Rejected by the store' }}</span>
            </li>
          </ul>
        </div>

        <template v-else>
          <Link v-if="multi" :href="route('admin.order.ship.page', orderCode)" class="inline-block text-xs text-muted-foreground underline">← {{ t.order?.ship_all_parts || 'All stores of this order' }}</Link>
          <OrderShipDialog
            inline
            open
            :order-code="orderCode"
            :store-id="storeId"
            @close="back"
          />
        </template>
      </div>
    </div>
  </OrderLayout>
</template>

<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import OrderLayout from "./OrderLayout.vue";
import OrderShipDialog from "./Show/OrderShipDialog.vue";
import { Breadcrumb } from "@/Pages/Admin/Layout/Layout.js";

const props = defineProps({
  orderCode: { type: String, required: true },
  absConfigured: { type: Boolean, default: false },
  absAwb: { type: String, default: null },
  deleted: { type: Boolean, default: false },
  parts: { type: Array, default: () => [] },
  selectedStoreId: { type: Number, default: null },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});

const multi = computed(() => props.parts.length > 1);
/* The store being shipped: the one chosen, or the order's only store. */
const storeId = computed(() => (multi.value ? props.selectedStoreId : props.parts[0]?.store_id ?? null));

/* The store being shipped, when it has no warehouse number in ABS yet. */
const needsWarehouse = computed(() => {
  const part = props.parts.find((p) => p.store_id === storeId.value);
  return part && !part.location_id && !part.abs_awb && !props.absAwb ? part.store_id : null;
});

const blocker = computed(() => {
  if (props.absAwb && !multi.value) return `${t.value.order?.ship_shipped_at || 'Already shipped'} — AWB ${props.absAwb}`;
  if (props.deleted) return 'A deleted order cannot be shipped. Restore it first.';
  if (!props.absConfigured) return 'ABS is not set up (ABS_API_KEY is missing), so nothing can be shipped yet.';
  if (!props.parts.length) return 'This order has no store products, so ABS delivery does not apply to it.';
  if (needsWarehouse.value) return 'This store has no ABS warehouse number, so nothing can be shipped for it.';
  return null;
});

function back() {
  router.visit(route('admin.order.list'));
}
</script>
