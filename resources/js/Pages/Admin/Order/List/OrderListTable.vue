<template>
  <div data-slot="card" class="bg-card text-card-foreground flex flex-col h-full lg:h-auto rounded-xl border border-border shadow-sm" :key="`order-table-${locale}`">
    <!--
      Bulk order status. Appears only once rows are ticked, so the table reads
      the same as it always did until an admin is actually about to change
      something — and never at all for an account that may only look.
    -->
    <div
      v-if="canManage && selectedIds.length > 0"
      class="flex flex-wrap items-center gap-2 border-b border-border bg-muted/40 px-3 py-2 sm:px-4"
    >
      <span class="text-xs sm:text-sm font-medium text-foreground">
        {{ (t.order?.selected_count || ':count selected').replace(':count', selectedIds.length) }}
      </span>
      <button
        type="button"
        @click="clearSelection"
        class="text-xs text-muted-foreground underline hover:text-foreground cursor-pointer"
      >
        {{ t.order?.clear_selection || 'Clear' }}
      </button>

      <div class="flex flex-wrap items-center gap-2 ms-auto">
        <label class="text-xs font-medium text-muted-foreground whitespace-nowrap" for="bulk-order-status">
          {{ t.order?.bulk_status_label || 'Set order status' }}
        </label>
        <Select
          v-model="bulkStatus"
          :options="statusOptions.map(option => ({ value: option.value ?? option, label: `${ orderStatusLabel(t, option.value) }` }))"
          :placeholder="t.order?.bulk_status_placeholder || 'Choose a status'"
        />
        <button
          type="button"
          :disabled="!bulkStatus || bulkSaving"
          @click="applyBulkStatus"
          class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-md bg-primary text-primary-foreground h-8 px-3 text-xs sm:text-sm font-semibold shadow-xs transition-all hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50 cursor-pointer btn-golden"
        >
          <svg v-if="bulkSaving" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="animate-spin">
            <path d="M21 12a9 9 0 1 1-6.22-8.56"></path>
          </svg>
          <svg v-else xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6 9 17l-5-5"></path>
          </svg>
          {{ t.order?.bulk_status_apply || 'Apply' }}
        </button>
      </div>
    </div>

    <div v-if="orders?.data?.length > 0" class="flex flex-col h-full lg:h-auto min-h-0 lg:min-h-fit">
      <div class="flex-1 min-h-0 lg:min-h-fit overflow-y-auto lg:overflow-y-visible overflow-x-auto">
        <div data-slot="table-container" class="relative w-full py-3 sm:py-4">
          <table data-slot="table" class="w-full caption-bottom text-xs sm:text-sm min-w-full">
            <thead data-slot="table-header" class="[&_tr]:border-b [&_tr]:border-border">
              <tr data-slot="table-row" class="hover:bg-muted/50 data-[state=selected]:bg-muted border-b border-border transition-colors">
                <th v-if="canManage" data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium w-10 text-center">
                  <input
                    type="checkbox"
                    :checked="allOnPageSelected"
                    :indeterminate.prop="someOnPageSelected"
                    @change="toggleAllOnPage"
                    class="h-3.5 w-3.5 rounded border-border accent-primary cursor-pointer align-middle"
                    :aria-label="t.order?.select_all_rows || 'Select all orders on this page'"
                  />
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 text-left align-middle font-medium whitespace-nowrap min-w-[170px]">
                  {{ t.order?.order_code || 'Order Code' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 text-left align-middle font-medium whitespace-nowrap min-w-[180px]">
                  {{ t.order?.customer || 'Customer' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-32 text-center hidden md:table-cell">
                  {{ t.order?.membership_number || 'Membership No.' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-48 text-center hidden md:table-cell">
                  {{ t.order?.order_cost || 'Order cost' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-24 text-center hidden md:table-cell">
                  {{ t.order?.paid_points || 'Points' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-24 text-center hidden md:table-cell">
                  {{ t.order?.paid_wallet || 'Wallet' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-24 text-center hidden md:table-cell">
                  {{ t.order?.paid_real || 'Real money' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-28 text-center">
                  {{ t.order?.payment_status || 'Payment' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-32 text-center">
                  {{ t.order?.delivery_status || 'Delivery' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-28 text-center">
                  {{ t.order?.order_status || 'Order Status' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-36 text-center hidden lg:table-cell">
                  {{ t.order?.created_at || 'Created At' }}
                </th>
                <th data-slot="table-head" class="text-foreground h-9 sm:h-10 px-2 sm:px-3 align-middle font-medium whitespace-nowrap w-24 text-center">
                  {{ t.order?.actions || 'Actions' }}
                </th>
              </tr>
            </thead>
            <tbody data-slot="table-body" class="[&_tr:last-child]:border-0">
              <tr
                v-for="order in orders.data"
                :key="order.id"
                data-slot="table-row"
                :data-state="isSelected(order.id) ? 'selected' : undefined"
                :class="['data-[state=selected]:bg-muted border-b border-border transition-colors', rowMarkClass(order)]"
                :data-mark="order.admin_mark || undefined"
              >
                <!-- Row selection, for the bulk status change above -->
                <td v-if="canManage" data-slot="table-cell" class="p-2 align-middle text-center">
                  <input
                    type="checkbox"
                    :checked="isSelected(order.id)"
                    @change="toggleRow(order.id)"
                    class="h-3.5 w-3.5 rounded border-border accent-primary cursor-pointer align-middle"
                    :aria-label="t.order?.select_row || 'Select this order'"
                  />
                </td>
                <!-- Order code + payment type -->
                <td data-slot="table-cell" class="p-2 sm:p-3 align-middle">
                  <div class="flex items-start gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow shrink-0 mt-0.5">
                      <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                    <div class="min-w-0">
                      <span class="font-mono font-semibold text-sm text-foreground block break-all">{{ order.order_code }}</span>
                      <span v-if="order.hidden_by_customer_at" class="chip chip-warning mt-1" :title="order.hidden_by_customer_at">🙈 {{ t.order?.hidden_by_customer || 'Hidden by the customer' }}</span>
                      <span
                        data-slot="badge"
                        :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs leading-[1.5] w-fit whitespace-nowrap font-bold mt-1', order.kind === 'cards' ? 'border-amber-400/60 bg-amber-400/15 text-amber-400' : order.kind === 'relatives' ? 'border-emerald-400/50 bg-emerald-400/10 text-emerald-400' : 'border-sky-400/50 bg-sky-400/10 text-sky-400']"
                      >{{ order.kind === 'cards' ? (t.order?.kind_cards || 'Physical cards') : order.kind === 'relatives' ? (t.order?.kind_relatives || 'Relatives') : (t.order?.kind_products || 'Products') }}</span>
                      <span
                        v-if="order.channel"
                        data-slot="badge"
                        data-testid="order-channel"
                        :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs leading-[1.5] w-fit whitespace-nowrap font-bold mt-1', order.channel === 'icafe' ? 'border-rose-500/50 bg-rose-500/15 text-rose-500' : order.channel === 'app' ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-500' : 'border-border bg-muted/50 text-muted-foreground']"
                      >{{ order.channel === 'icafe' ? 'iCafe' : order.channel === 'app' ? (t.order?.channel_app || 'Mobile app') : (t.order?.channel_website || 'Deilar website') }}</span>
                      <span
                        v-for="tag in paymentMethodTags(order)"
                        :key="tag.kind"
                        data-slot="badge"
                        :data-testid="`order-pay-${tag.kind}`"
                        :class="['relative inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs leading-[1.5] w-fit whitespace-nowrap font-medium mt-1', tag.kind === 'type' ? paymentTypeClass[order.payment_type?.value] : paymentTagClass[tag.kind]]"
                        :title="tag.kind === 'type' ? order.payment_type?.label : undefined"
                      >
                        <template v-if="tag.kind !== 'type'">{{ tag.kind === 'wallet' ? (t.order?.paid_wallet || 'Wallet') : (t.order?.paid_points || 'Points') }}</template>
                        <template v-else>
                        <svg v-if="order.payment_type?.value === 'cod'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <rect width="20" height="12" x="2" y="6" rx="2"></rect>
                          <circle cx="12" cy="12" r="2"></circle>
                          <path d="M6 12h.01M18 12h.01"></path>
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path>
                          <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>
                        </svg>
                        {{ paymentTypeLabel(order.payment_type) }}
                        </template>
                      </span>
                    </div>
                  </div>
                </td>
                <!-- Customer name + phone -->
                <td data-slot="table-cell" class="p-2 sm:p-3 align-middle">
                  <div class="min-w-0">
                    <span class="font-semibold text-sm text-foreground block break-words">{{ order.customer_full_name }}</span>
                    <span class="text-xs text-muted-foreground block mt-0.5" dir="ltr">{{ order.customer_phone }}</span>
                  </div>
                </td>
                <!-- Membership number -->
                <td data-slot="table-cell" class="p-2 align-middle whitespace-nowrap text-center hidden md:table-cell">
                  <span
                    v-if="order.membership_number"
                    class="font-mono text-sm text-foreground"
                  >{{ order.membership_number }}</span>
                  <span v-else class="text-muted-foreground text-xs">—</span>
                </td>
                <!--
                  What the customer owes: the lines plus the delivery they were
                  charged. The breakdown sits under the total because the two
                  halves are billed by different rules — an admin asking "why is
                  this 20?" gets the answer without opening the order.
                -->
                <td data-slot="table-cell" class="p-2 align-middle text-center hidden md:table-cell">
                  <div class="inline-flex flex-col items-center gap-0.5">
                    <span
                      v-if="order.total_amount_before_discount !== null && order.total_amount_before_discount !== undefined && savedAmount(order)"
                      class="text-xs text-muted-foreground line-through"
                    >
                      {{ formatPrice(order.total_amount_before_discount) }}
                    </span>
                    <span class="text-sm font-semibold text-foreground">{{ formatPrice(order.total_amount) }}</span>
                    <span
                      class="text-[11px] text-muted-foreground whitespace-nowrap"
                      dir="ltr"
                      :title="costBreakdown(order)"
                    >
                      {{ formatPrice(order.products_total) }} + {{ formatPrice(order.delivery_price) }}
                    </span>
                    <span
                      v-if="savedAmount(order)"
                      class="text-[11px] font-medium text-emerald-500"
                      :title="t.order?.membership_discount || 'Membership discount'"
                    >
                      −{{ formatPrice(savedAmount(order)) }}
                    </span>
                  </div>
                </td>
                <!-- How the order was covered: points / wallet / real money (real money shows what is still due while unpaid) -->
                <td data-slot="table-cell" class="p-2 align-middle text-center hidden md:table-cell" data-testid="order-points">
                  <span v-if="order.promo_code" class="chip chip-accent font-mono" dir="ltr">{{ order.promo_code }} −{{ formatPrice(order.promo_discount) }}</span>
                  <div v-if="order.points_amount > 0" class="inline-flex flex-col items-center gap-0.5">
                    <span class="text-sm font-semibold text-amber-500">{{ formatPrice(order.points_amount) }}</span>
                    <span class="text-[11px] text-muted-foreground whitespace-nowrap">{{ order.points_used }} {{ t.order?.paid_points || 'Points' }}</span>
                  </div>
                  <span v-else class="text-muted-foreground text-xs">—</span>
                </td>
                <td data-slot="table-cell" class="p-2 align-middle text-center hidden md:table-cell" data-testid="order-wallet">
                  <span v-if="order.wallet_amount > 0" class="text-sm font-semibold text-violet-500">{{ formatPrice(order.wallet_amount) }}</span>
                  <span v-else class="text-muted-foreground text-xs">—</span>
                </td>
                <td data-slot="table-cell" class="p-2 align-middle text-center hidden md:table-cell" data-testid="order-real-paid">
                  <div class="inline-flex flex-col items-center gap-0.5">
                    <span v-if="order.real_paid > 0" class="text-sm font-semibold text-emerald-500">{{ formatPrice(order.real_paid) }}</span>
                    <span v-else class="text-muted-foreground text-xs">—</span>
                    <span v-if="order.real_due > 0 && order.payment_status?.value === 'pending'" class="text-[11px] font-medium text-amber-500 whitespace-nowrap" data-testid="order-real-due">{{ t.order?.still_due || 'Still due' }}: {{ formatPrice(order.real_due) }}</span>
                  </div>
                </td>
                <!-- Payment status badge -->
                <td data-slot="table-cell" class="p-2 align-middle whitespace-nowrap text-center">
                  <span
                    data-slot="badge"
                    :class="['relative inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs leading-[1.5] w-fit whitespace-nowrap font-medium capitalize', statusClass.payment[order.payment_status?.value]]"
                    :title="order.cancel_reason || ''"
                  >
                    <svg v-if="order.payment_status?.value === 'pending'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <svg v-else-if="order.payment_status?.value === 'accepted'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M20 6 9 17l-5-5"></path>
                    </svg>
                    <svg v-else-if="order.payment_status?.value === 'rejected'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M18 6 6 18"></path><path d="m6 6 12 12"></path>
                    </svg>
                    <svg v-else xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"></circle><path d="m4.9 4.9 14.2 14.2"></path>
                    </svg>
                    {{ paymentStatusLabel(order.payment_status) }}
                  </span>
                </td>
                <!-- Delivery status badge -->
                <td data-slot="table-cell" class="p-2 align-middle whitespace-nowrap text-center">
                  <span v-if="order.kind === 'relatives'" class="text-muted-foreground" :title="t.order?.relative_no_delivery || 'No delivery for relatives'">—</span>
                  <span
                    v-else
                    data-slot="badge"
                    :class="['relative inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs leading-[1.5] w-fit whitespace-nowrap font-medium capitalize', statusClass.delivery[order.delivery_status?.value]]"
                  >
                    <svg v-if="order.delivery_status?.value === 'pending'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <svg v-else-if="order.delivery_status?.value === 'processing'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 12a9 9 0 1 1-6.22-8.56"></path>
                    </svg>
                    <svg v-else-if="order.delivery_status?.value === 'on-delivery'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
                      <path d="M15 18H9"></path>
                      <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
                      <circle cx="17" cy="18" r="2"></circle>
                      <circle cx="7" cy="18" r="2"></circle>
                    </svg>
                    <svg v-else xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M18 6 7 17l-5-5"></path><path d="m22 10-7.5 7.5L13 16"></path>
                    </svg>
                    {{ deliveryStatusLabel(order.delivery_status) }}
                  </span>
                </td>
                <!-- Order status badge -->
                <td data-slot="table-cell" class="p-2 align-middle whitespace-nowrap text-center">
                  <span v-if="order.kind === 'relatives'" class="text-muted-foreground" :title="t.order?.relative_no_approval || 'Paying is the approval'">—</span>
                  <span
                    v-else
                    data-slot="badge"
                    :class="['relative inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs leading-[1.5] w-fit whitespace-nowrap font-medium capitalize', statusClass.order[order.order_status?.value]]"
                  >
                    <svg v-if="order.order_status?.value === 'pending'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <svg v-else-if="order.order_status?.value === 'success'" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21.801 10A10 10 0 1 1 17 3.335"></path><path d="m9 11 3 3L22 4"></path>
                    </svg>
                    <svg v-else xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path>
                    </svg>
                    {{ orderStatusLabel(t, order.order_status) }}
                  </span>
                </td>
                <!-- Created at -->
                <td data-slot="table-cell" class="p-2 align-middle whitespace-nowrap text-center hidden lg:table-cell">
                  <span class="text-xs text-muted-foreground tabular-nums">{{ order.created_at }}</span>
                </td>
                <!-- Actions: the order page, and the form for changing it -->
                <td data-slot="table-cell" class="p-2 align-middle whitespace-nowrap text-center">
                  <div class="inline-flex items-center gap-1">
                    <!-- Private mark: none -> done (finished, real money) -> test (blacked out) -> none -->
                    <button
                      v-if="canManage"
                      type="button"
                      data-testid="order-mark"
                      class="inline-flex items-center justify-center rounded-md border border-border bg-background px-1.5 py-1 text-[11px] font-medium transition-colors hover:bg-muted"
                      :title="t.order?.mark_hint || 'Mark: done / test / none'"
                      @click="cycleMark(order)"
                    >{{ markLabel(order.admin_mark) }}</button>
                    <Link
                      :href="route('admin.order.show', order.order_code)"
                      class="inline-flex items-center justify-center rounded-md border border-border bg-background p-1.5 text-muted-foreground transition-colors hover:bg-primary hover:text-primary-foreground"
                      :title="t.order?.view_order || 'View Order'"
                      :aria-label="t.order?.view_order || 'View Order'"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </Link>
                    <!-- Hand the order to the courier (ABS): opens the details page, nothing is sent until it is confirmed there. -->
                    <Link
                      v-if="canShip(order)"
                      :href="route('admin.order.ship.page', order.order_code)"
                      data-testid="order-ship"
                      class="inline-flex items-center justify-center rounded-md border border-border bg-background p-1.5 text-muted-foreground transition-colors hover:bg-primary hover:text-primary-foreground"
                      :title="t.order?.ship_action || 'Ship with ABS'"
                      :aria-label="t.order?.ship_action || 'Ship with ABS'"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
                        <path d="M15 18H9"></path>
                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
                        <circle cx="17" cy="18" r="2"></circle>
                        <circle cx="7" cy="18" r="2"></circle>
                      </svg>
                    </Link>
                    <span
                      v-if="order.abs_parts"
                      class="chip font-mono text-[11px]"
                      :class="order.abs_parts.requested ? 'chip-warning' : 'chip-info'"
                      :title="t.order?.ship_parts_title || 'Parcels shipped / stores'"
                    >{{ order.abs_parts.shipped }}/{{ order.abs_parts.total }}</span>
                    <span
                      v-else-if="order.abs_awb"
                      class="chip chip-info font-mono text-[11px]"
                      dir="ltr"
                      :title="t.order?.ship_shipped_at || 'Shipped with ABS'"
                    >{{ order.abs_awb }}</span>
                    <Link
                      v-if="canManage"
                      :href="route('admin.order.edit', order.order_code)"
                      class="inline-flex items-center justify-center rounded-md border border-border bg-background p-1.5 text-muted-foreground transition-colors hover:bg-primary hover:text-primary-foreground"
                      :title="t.order?.edit_order || 'Edit Order'"
                      :aria-label="t.order?.edit_order || 'Edit Order'"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                    </Link>
                    <!--
                      Soft delete: the order goes to the trash, where it can be
                      restored or erased for good. Nothing on this page deletes
                      an order outright.
                    -->
                    <button
                      v-if="canManage"
                      type="button"
                      @click="deleteOrder(order)"
                      :disabled="deletingCode === order.order_code"
                      class="inline-flex items-center justify-center rounded-md border border-border bg-background p-1.5 text-destructive transition-colors hover:bg-destructive/10 disabled:pointer-events-none disabled:opacity-50"
                      :title="t.order?.delete_order || 'Move to trash'"
                      :aria-label="t.order?.delete_order || 'Move to trash'"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18"></path>
                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                        <line x1="10" x2="10" y1="11" y2="17"></line>
                        <line x1="14" x2="14" y1="11" y2="17"></line>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="border-t border-border flex-shrink-0">
        <div class="border-t border-border/50 px-3 sm:px-4 md:px-6 py-2.5 sm:py-3 md:py-4 w-full">
          <div class="flex flex-row items-center justify-between gap-2 sm:gap-3 lg:gap-4 w-full flex-wrap">
            <div class="text-xs sm:text-sm text-muted-foreground order-1 flex-shrink-0 min-w-0">
              <span class="hidden sm:inline">{{ (t.common?.showing_results || 'Showing :from to :to of :total results').replace(':from', orders.meta?.from || 0).replace(':to', orders.meta?.to || 0).replace(':total', orders.meta?.total || 0) }}</span>
              <span class="sm:hidden">{{ orders.meta?.from || 0 }}-{{ orders.meta?.to || 0 }}/{{ orders.meta?.total || 0 }}</span>
            </div>
            <div class="flex items-center gap-2 order-2 flex-shrink-0">
              <p class="text-xs sm:text-sm font-medium whitespace-nowrap hidden sm:inline">{{ t.common?.rows_per_page || 'Rows per page' }}</p>
              <p class="text-xs sm:text-sm font-medium whitespace-nowrap sm:hidden">{{ t.common?.per_page || 'Per page' }}</p>
              <PerPageSelect
                :model-value="orders.meta?.per_page || 15"
                @update:model-value="handlePerPageChange"
              />
            </div>
            <div class="order-3 flex-shrink-0 min-w-0">
              <Pagination
                v-if="orders?.meta?.links?.length > 0"
                :links="orders?.meta?.links"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty state -->
    <div v-else data-slot="card-content" class="p-12">
      <div class="text-center max-w-md mx-auto space-y-6">
        <div class="inline-flex items-center justify-center w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-golden-yellow/10 border border-golden-yellow/20 mb-6 shadow-lg shadow-golden-yellow/10">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-10 h-10 sm:w-12 sm:h-12 text-golden-yellow subtle-float">
            <circle cx="8" cy="21" r="1"></circle>
            <circle cx="19" cy="21" r="1"></circle>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
          </svg>
        </div>
        <h3 class="text-xl sm:text-2xl font-bold mb-1 text-foreground">{{ t.order?.not_found || 'No Orders Found' }}</h3>
        <p class="text-muted-foreground text-sm sm:text-base leading-relaxed">{{ t.order?.not_found_message || 'No orders match your current filters. Try adjusting your search criteria.' }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import Pagination from "@/Pages/_components/Pagination.vue";
import Select from '@/Components/ui/Select.vue';
import PerPageSelect from '@/Components/ui/PerPageSelect.vue';
import { orderStatusLabel, paymentMethodTags, paymentTagClass } from "../orderDisplay";
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from 'vue';
import { useNotification } from '@/composables/useNotification';

const props = defineProps({
  orders: {
    type: Object,
    required: true,
  },
  /* Served by the list controller straight from the enum, so the bulk control
     cannot offer a status the request would then refuse. */
  orderStatuses: {
    type: Array,
    default: () => [],
  },
  /* Whether an ABS key is configured; without one the ship button is not drawn. */
  absConfigured: {
    type: Boolean,
    default: false,
  },
});

const page = usePage();
const locale = computed(() => page.props.locale || 'ar');
const t = computed(() => page.props.translations?.admin || {});

/* The edit icon is only offered to admins the edit route would let through —
   `authUserPermissions` is shared on every request, unlike `auth.user`'s
   permission list, which is only there when the relation happens to load. */
const canManage = computed(() => {
  const roles = page.props.authUserRoles || page.props.auth?.user?.roles || [];
  if (roles.includes('super_admin')) return true;

  const permissions = page.props.authUserPermissions || page.props.auth?.user?.permissions || [];
  return permissions.includes('manage orders') || permissions.includes('manage own orders');
});

/* Same conditions as the order page's button: manageable, ABS set up, not a relatives' fee order, not already shipped. */
function canShip(order) {
  if (order.abs_parts) return canManage.value && props.absConfigured && order.abs_parts.shipped < order.abs_parts.total;
  return canManage.value && props.absConfigured && !['relatives', 'cards'].includes(order.kind) && !order.abs_awb;
}

// Badge palettes per AGENTS.md: matching colors for every state.
const statusClass = {
  payment: {
    pending: 'border-amber-500/30 bg-amber-500/10 text-amber-500',
    accepted: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-500',
    rejected: 'border-red-500/30 bg-red-500/10 text-red-500',
    canceled: 'border-zinc-500/30 bg-zinc-500/10 text-zinc-400',
    refunded: 'border-fuchsia-500/30 bg-fuchsia-500/10 text-fuchsia-500',
  },
  delivery: {
    pending: 'border-amber-500/30 bg-amber-500/10 text-amber-500',
    processing: 'border-blue-500/30 bg-blue-500/10 text-blue-500',
    'on-delivery': 'border-violet-500/30 bg-violet-500/10 text-violet-500',
    completed: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-500',
  },
  order: {
    pending: 'border-amber-500/30 bg-amber-500/10 text-amber-500',
    success: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-500',
    failed: 'border-red-500/30 bg-red-500/10 text-red-500',
  },
};

const paymentTypeClass = {
  cod: 'border-sky-500/30 bg-sky-500/10 text-sky-500',
  'transfer-wallet': 'border-violet-500/30 bg-violet-500/10 text-violet-500',
  paymob: 'border-indigo-500/30 bg-indigo-500/10 text-indigo-500',
};

const paymentStatusLabel = (status) => {
  const map = {
    pending: t.value.order?.status_pending,
    accepted: t.value.order?.status_accepted,
    rejected: t.value.order?.status_rejected,
    canceled: t.value.order?.status_canceled,
    refunded: t.value.order?.status_refunded,
  };
  return map[status?.value] || status?.label || status?.value || '—';
};

const deliveryStatusLabel = (status) => {
  const map = {
    pending: t.value.order?.delivery_pending,
    processing: t.value.order?.delivery_processing,
    'on-delivery': t.value.order?.delivery_on_delivery,
    completed: t.value.order?.delivery_completed,
  };
  return map[status?.value] || status?.label || status?.value || '—';
};

const paymentTypeLabel = (type) => {
  const map = {
    cod: t.value.order?.type_cod,
    'transfer-wallet': t.value.order?.type_transfer_wallet,
    paymob: t.value.order?.type_paymob,
  };
  return map[type?.value] || type?.label || type?.value || '';
};

const formatPrice = (price) => {
  if (price === null || price === undefined) return '';
  return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(price);
};

/*
 * The two halves of the order cost, spelled out for the tooltip — the row
 * itself only has room for "10.00 + 10.00", which says nothing about which
 * figure is which.
 */
const costBreakdown = (order) => {
  const template = t.value.order?.order_cost_breakdown || 'Order :order + delivery :delivery';
  return template
    .replace(':order', formatPrice(order.products_total))
    .replace(':delivery', formatPrice(order.delivery_price));
};

// What the membership saved the customer: before-discount minus payable.
const savedAmount = (order) => {
  const before = Number(order.total_amount_before_discount);
  const after = Number(order.total_amount);
  if (!Number.isFinite(before) || !Number.isFinite(after)) return null;
  const diff = Math.round((before - after) * 100) / 100;
  return diff > 0 ? diff : null;
};

/* ---- Move one order to the trash ------------------------------------ */

/* Shared with the bulk action further down: both report their failures the
   same way, since neither reloads the page on the way to an error. */
const notification = useNotification();

/* The code of the row being deleted, so only that button goes dead while the
   request is in flight — a page-wide flag would freeze every row. */
const deletingCode = ref('');

const deleteOrder = (order) => {
  if (deletingCode.value) return;

  const question = (t.value.order?.confirm_delete
      || 'Move order :code to the trash? It leaves the list but can be restored.')
    .replace(':code', order.order_code);

  if (!confirm(question)) return;

  deletingCode.value = order.order_code;
  router.delete(route('admin.order.destroy', order.order_code), {
    preserveScroll: true,
    onError: (errors) => {
      notification.error(
        Object.values(errors || {})[0]
          || t.value.order?.deleted_failed
          || 'Could not move the order to trash.'
      );
    },
    onFinish: () => { deletingCode.value = ''; },
  });
};

/* ---- Row mark: done (finished, real money) / test (blacked out) ------ */
const rowMarkClass = (order) => order.admin_mark === 'test'
  ? 'bg-black text-white/70 hover:bg-black [&_*]:!text-white/70 opacity-80'
  : order.admin_mark === 'done'
    ? 'bg-emerald-500/10 hover:bg-emerald-500/15 opacity-70'
    : 'hover:bg-muted/50';
const markLabel = (mark) => mark === 'done'
  ? (t.value.order?.mark_done || 'Done')
  : mark === 'test'
    ? (t.value.order?.mark_test || 'Test')
    : (t.value.order?.mark_none || 'Mark');
const cycleMark = (order) => {
  const next = { null: 'done', done: 'test', test: null }[order.admin_mark ?? 'null'];
  router.post(route('admin.order.mark', order.order_code), { mark: next }, { preserveScroll: true, preserveState: true });
};

/* ---- Bulk order status ---------------------------------------------- */

const selectedIds = ref([]);
const bulkStatus = ref('');
const bulkSaving = ref(false);

const statusOptions = computed(() => (
  props.orderStatuses.length
    ? props.orderStatuses
    : [{ value: 'pending' }, { value: 'success' }, { value: 'failed' }]
));

const pageIds = computed(() => (props.orders?.data || []).map((order) => order.id));
const isSelected = (id) => selectedIds.value.includes(id);
const allOnPageSelected = computed(() => pageIds.value.length > 0 && pageIds.value.every(isSelected));
const someOnPageSelected = computed(() => !allOnPageSelected.value && pageIds.value.some(isSelected));

const toggleRow = (id) => {
  selectedIds.value = isSelected(id)
    ? selectedIds.value.filter((selected) => selected !== id)
    : [...selectedIds.value, id];
};

const toggleAllOnPage = () => {
  selectedIds.value = allOnPageSelected.value ? [] : [...pageIds.value];
};

const clearSelection = () => {
  selectedIds.value = [];
  bulkStatus.value = '';
};

/* A selection only ever means the rows on screen. Paging or re-filtering
   replaces them, and carrying ids the admin can no longer see into an Apply
   is how a bulk action changes orders nobody meant to touch. */
watch(pageIds, (ids) => {
  selectedIds.value = selectedIds.value.filter((id) => ids.includes(id));
}, { deep: true });

const applyBulkStatus = () => {
  if (!bulkStatus.value || !selectedIds.value.length || bulkSaving.value) return;

  const label = orderStatusLabel(t.value, bulkStatus.value);
  const question = (t.value.order?.bulk_status_confirm || 'Move :count order(s) to ":status"?')
    .replace(':count', selectedIds.value.length)
    .replace(':status', label);

  if (!confirm(question)) return;

  bulkSaving.value = true;
  router.post(route('admin.order.bulk-status'), {
    ids: selectedIds.value,
    order_status: bulkStatus.value,
  }, {
    preserveScroll: true,
    /* The rows have to come back carrying their new status, so the list is
       re-read rather than preserved. */
    preserveState: false,
    onSuccess: () => clearSelection(),
    onError: (errors) => {
      notification.error(
        Object.values(errors || {})[0]
          || t.value.order?.bulk_status_failed
          || 'The selected orders could not be updated.'
      );
    },
    onFinish: () => { bulkSaving.value = false; },
  });
};

const handlePerPageChange = (event) => {
  // The shared picker emits the value; a native select would send an event.
  const perPage = event?.target?.value ?? event;
  const currentUrl = new URL(window.location.href);
  currentUrl.searchParams.set('per_page', perPage);
  currentUrl.searchParams.set('page', '1');
  router.visit(currentUrl.toString(), {
    preserveState: false,
    preserveScroll: false,
  });
};
</script>
