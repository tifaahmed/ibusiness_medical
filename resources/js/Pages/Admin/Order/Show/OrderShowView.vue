<template>
  <OrderLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb
        :title="t.order?.view_order || 'View Order'"
        :breadcrumbs="[
          { label: t.order?.management || 'Orders', link: route('admin.order.list'), active: false },
          { label: order.order_code, link: '#', active: true },
        ]"
      />

      <div class="max-w-7xl mx-auto mt-2 space-y-3">
        <!--
          Opened out of the trash. Said before anything else on the page,
          because every figure below it belongs to an order that is not on the
          list any more — and an admin who missed that would go looking for it.
        -->
        <div
          v-if="order.deleted_at"
          class="flex items-start gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-sm text-amber-600 dark:text-amber-400"
        >
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0">
            <path d="M3 6h18"></path>
            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
          </svg>
          <span>{{ (t.order?.deleted_banner || 'This order is in the trash. It was deleted on :date.').replace(':date', order.deleted_at) }}</span>
        </div>

        <!-- Header: the code, what state it is in, and what can be done to it -->
        <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 space-y-2">
              <div class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow shrink-0">
                  <circle cx="8" cy="21" r="1"></circle>
                  <circle cx="19" cy="21" r="1"></circle>
                  <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                </svg>
                <span class="font-mono text-lg font-semibold break-all">{{ order.order_code }}</span>
                <span :class="['inline-flex items-center rounded-md border px-1.5 py-0.5 text-xs font-bold', order.kind === 'cards' ? 'border-amber-400/60 bg-amber-400/15 text-amber-400' : order.kind === 'relatives' ? 'border-emerald-400/50 bg-emerald-400/10 text-emerald-400' : 'border-sky-400/50 bg-sky-400/10 text-sky-400']">{{ order.kind === 'cards' ? (t.order?.kind_cards || 'Physical cards') : order.kind === 'relatives' ? (t.order?.kind_relatives || 'Relatives') : (t.order?.kind_products || 'Products') }}</span>
              </div>
              <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs font-medium cursor-pointer transition hover:brightness-125 focus:outline-none focus:ring-2 focus:ring-primary/40', statusClass.payment[order.payment_status?.value]]" :title="t.order?.status_click_hint || 'Click for details and history'" @click="statusDialog = 'payment'">
                  {{ paymentStatusLabel(t, order.payment_status) }}
                </button>
                <button v-if="order.kind !== 'relatives'" type="button" :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs font-medium cursor-pointer transition hover:brightness-125 focus:outline-none focus:ring-2 focus:ring-primary/40', statusClass.delivery[order.delivery_status?.value]]" :title="t.order?.status_click_hint || 'Click for details and history'" @click="statusDialog = 'delivery'">
                  {{ deliveryStatusLabel(t, order.delivery_status) }}
                </button>
                <button v-if="order.kind !== 'relatives'" type="button" :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs font-medium cursor-pointer transition hover:brightness-125 focus:outline-none focus:ring-2 focus:ring-primary/40', statusClass.order[order.order_status?.value]]" :title="t.order?.status_click_hint || 'Click for details and history'" @click="statusDialog = 'order'">
                  {{ orderStatusLabel(t, order.order_status) }}
                </button>
                <template v-for="tag in paymentMethodTags(order)" :key="tag.kind">
                  <span v-if="tag.kind !== 'type'" :data-testid="`order-pay-${tag.kind}`" :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs font-medium', paymentTagClass[tag.kind]]">
                    {{ tag.kind === 'wallet' ? (t.order?.paid_wallet || 'Wallet') : (t.order?.paid_points || 'Points') }}
                  </span>
                  <button v-else type="button" :class="['inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs font-medium cursor-pointer transition hover:brightness-125 focus:outline-none focus:ring-2 focus:ring-primary/40', paymentTypeClass[order.payment_type?.value]]" :title="t.order?.status_click_hint || 'Click for details and history'" @click="statusDialog = 'type'">
                  {{ paymentTypeLabel(t, order.payment_type) }}
                </button>
                </template>
                <button v-if="order.source" type="button" class="inline-flex items-center gap-1 rounded-md border border-border bg-muted/50 px-1.5 py-0.5 text-xs font-medium text-muted-foreground cursor-pointer transition hover:brightness-125 focus:outline-none focus:ring-2 focus:ring-primary/40" :title="t.order?.status_click_hint || 'Click for details and history'" @click="statusDialog = 'source'">
                  {{ order.source }}
                </button>
                <span
                  v-if="order.awaiting_receipt"
                  class="inline-flex items-center gap-1 rounded-md border border-amber-500/30 bg-amber-500/10 px-1.5 py-0.5 text-xs font-medium text-amber-500"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4"></path><path d="M12 17h.01"></path>
                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                  </svg>
                  {{ t.order?.awaiting_receipt || 'Awaiting receipt' }}
                </span>
              </div>
              <p v-if="order.cancel_reason" class="text-sm text-destructive">
                <span class="text-xs font-medium text-muted-foreground me-1">{{ t.order?.cancel_reason || 'Cancel Reason' }}:</span>
                {{ order.cancel_reason }}
              </p>
            </div>

            <div class="flex flex-wrap gap-2 shrink-0">
              <!--
                Two printable copies, never one with a checkbox. The internal
                one carries cost, margin, the buyer's IP and the audit trail;
                the customer's carries none of it. See orderPdf.js.

                Each is a pair of halves: the wide one opens the document in
                the viewer so it can be read before it goes anywhere, the
                narrow one writes the same file straight to disk. Same
                document either way — the preview IS the file.
              -->
              <div
                v-for="variant in pdfVariants"
                :key="variant.key"
                class="inline-flex items-stretch overflow-hidden rounded-md border bg-background shadow-xs dark:bg-input/30 dark:border-input"
              >
                <button
                  type="button"
                  @click="openPreview(variant.key)"
                  :disabled="exporting !== null"
                  :title="t.order?.export_preview_hint || 'Check the copy before it is printed or sent.'"
                  class="inline-flex items-center justify-center gap-2 whitespace-nowrap text-sm font-medium transition-all hover:bg-primary hover:text-primary-foreground dark:hover:bg-input/50 h-8 px-3 py-1.5 disabled:opacity-50 disabled:pointer-events-none cursor-pointer"
                >
                  <svg v-if="variant.key === 'admin'" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M6 9V2h12v7"></path>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8" rx="1"></rect>
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
                    <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path>
                    <path d="M12 17.5v-11"></path>
                  </svg>
                  {{ exporting === variant.key
                    ? (t.order?.export_generating || 'Generating…')
                    : variant.label }}
                </button>
                <span class="w-px self-stretch bg-border" aria-hidden="true"></span>
                <button
                  type="button"
                  @click="downloadPdf(variant.key)"
                  :disabled="exporting !== null"
                  :title="`${t.order?.export_download || 'Download'} — ${variant.label}`"
                  :aria-label="`${t.order?.export_download || 'Download'} — ${variant.label}`"
                  class="inline-flex items-center justify-center transition-all hover:bg-primary hover:text-primary-foreground dark:hover:bg-input/50 h-8 px-2 disabled:opacity-50 disabled:pointer-events-none cursor-pointer"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <path d="M7 10l5 5 5-5"></path>
                    <path d="M12 15V3"></path>
                  </svg>
                </button>
              </div>
              <Link
                :href="route('admin.order.list')"
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 px-3 py-1.5"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                  <path d="M15 18l-6-6 6-6"></path>
                </svg>
                {{ t.common?.back || 'Back to List' }}
              </Link>
              <Link
                v-if="order.deleted_at"
                :href="route('admin.order.trash')"
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 px-3 py-1.5"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                  <path d="M3 6h18"></path>
                  <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                  <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                </svg>
                {{ t.order?.trash_title || 'Trash - Deleted Orders' }}
              </Link>
              <!--
                Hand the order to the courier. Offered only while there is
                something to hand over: an order that already carries an AWB
                shows that number instead (below), because a second booking is
                a second courier sent for one parcel and a second delivery fee.
              -->
              <button
                v-if="canShip"
                type="button"
                @click="startShipping"
                class="btn-golden inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md bg-primary px-3 py-1.5 h-8 text-sm font-semibold text-primary-foreground shadow-xs transition-all hover:bg-primary/90 cursor-pointer"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                  <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
                  <path d="M15 18H9"></path>
                  <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
                  <circle cx="17" cy="18" r="2"></circle>
                  <circle cx="7" cy="18" r="2"></circle>
                </svg>
                {{ t.order?.ship_action || 'Ship with ABS' }}
              </button>
              <!-- Already shipped: the waybill, not the button. -->
              <div
                v-else-if="order.abs_awb"
                class="inline-flex items-center gap-2 whitespace-nowrap rounded-md border border-green-600/40 bg-green-600/10 px-3 py-1.5 h-8 text-sm text-green-700 dark:text-green-400"
                :title="order.abs_shipped_at ? `${t.order?.ship_shipped_at || 'Shipped'} ${order.abs_shipped_at}` : undefined"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 shrink-0">
                  <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path>
                  <path d="M15 18H9"></path>
                  <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path>
                  <circle cx="17" cy="18" r="2"></circle>
                  <circle cx="7" cy="18" r="2"></circle>
                </svg>
                <span class="font-mono text-xs font-semibold" dir="ltr">{{ order.abs_awb }}</span>
              </div>
              <!-- The edit form refuses a trashed order, so the page does not
                   offer it one: restore it first, from the trash page. -->
              <Link
                v-if="canManage && !order.deleted_at"
                :href="route('admin.order.edit', order.order_code)"
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-8 px-3 py-1.5"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                {{ t.order?.edit_order || 'Edit Order' }}
              </Link>
            </div>
          </div>
        </div>

        <!-- Tabs: the order itself, the payment gateway's record, and everything done to it -->
        <div class="flex flex-wrap items-center gap-1 rounded-xl border border-border bg-card p-1 shadow-sm">
          <button
            v-for="entry in tabs"
            :key="entry.key"
            type="button"
            @click="tab = entry.key"
            :class="[
              'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition-colors cursor-pointer',
              tab === entry.key ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted',
            ]"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="entry.icon"></svg>
            {{ entry.label }}
            <span v-if="entry.count" class="rounded-full bg-background/20 px-1.5 text-xs tabular-nums">{{ entry.count }}</span>
          </button>
        </div>

        <div v-show="tab === 'details'" class="space-y-3">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
          <!-- Customer -->
          <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm lg:col-span-2">
            <div class="p-3 border-b border-border flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>
              </svg>
              <h2 class="text-lg font-semibold">{{ t.order?.customer || 'Customer' }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_name || 'Full Name' }}</label>
                <p class="text-sm font-medium mt-0.5">{{ order.customer_full_name || '—' }}</p>
              </div>
              <div>
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_phone || 'Phone' }}</label>
                <p class="text-sm font-medium mt-0.5" dir="ltr">{{ order.customer_phone || '—' }}</p>
              </div>
              <div v-if="order.receipt_email">
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_email || 'Email' }}</label>
                <p class="text-sm font-medium mt-0.5 break-all" dir="ltr">{{ order.receipt_email }}</p>
              </div>
              <div>
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.membership_number || 'Membership No.' }}</label>
                <p class="text-sm font-mono mt-0.5">{{ order.membership_number || '—' }}</p>
              </div>
              <div>
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.created_at || 'Created At' }}</label>
                <p class="text-sm mt-0.5 tabular-nums">{{ order.created_at || '—' }}</p>
              </div>
              <div class="sm:col-span-2">
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_address || 'Address' }}</label>
                <p class="text-sm mt-0.5 whitespace-pre-wrap">{{ order.customer_address || '—' }}</p>
              </div>

              <!-- Delivery address in detail — where the courier is actually
                   being sent. Hidden entirely when the order carries none,
                   e.g. one placed before these fields existed. -->
              <template v-if="hasAddressDetails">
                <div class="sm:col-span-2 border-t border-border my-1"></div>
                <div class="sm:col-span-2">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.address_details || 'Address Details' }}</label>
                  <span
                    v-if="order.customer_address_type?.value"
                    class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border align-middle"
                    :class="{
                      'bg-sky-500/25 text-sky-200 border-sky-500/40': order.customer_address_type.value === 'home',
                      'bg-violet-500/25 text-violet-200 border-violet-500/40': order.customer_address_type.value === 'work',
                      'bg-amber-500/25 text-amber-200 border-amber-500/40': order.customer_address_type.value === 'other',
                    }"
                  >
                    {{ order.customer_address_type.label || order.customer_address_type.value }}
                  </span>
                </div>
                <div v-if="order.customer_governorate || order.customer_city">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_governorate_city || 'Government & City' }}</label>
                  <p class="text-sm mt-0.5">{{ [order.customer_governorate, order.customer_city].filter(Boolean).join(' - ') }}</p>
                </div>
                <div v-if="order.customer_street">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_street || 'Street' }}</label>
                  <p class="text-sm mt-0.5">{{ order.customer_street }}</p>
                </div>
                <div v-if="order.customer_building_number">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_building_number || 'Building No.' }}</label>
                  <p class="text-sm mt-0.5">{{ order.customer_building_number }}</p>
                </div>
                <div v-if="order.customer_apartment_number">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_apartment_number || 'Apartment No.' }}</label>
                  <p class="text-sm mt-0.5">{{ order.customer_apartment_number }}</p>
                </div>
                <div v-if="order.customer_floor_number">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_floor_number || 'Floor No.' }}</label>
                  <p class="text-sm mt-0.5">{{ order.customer_floor_number }}</p>
                </div>
                <div v-if="order.customer_special_mark" class="sm:col-span-2">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.customer_special_mark || 'Special Mark' }}</label>
                  <p class="panel-note mt-1 text-sm italic">{{ order.customer_special_mark }}</p>
                </div>
              </template>
              <div v-if="order.notes" class="sm:col-span-2">
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.notes || 'Notes' }}</label>
                <p class="panel-note mt-1 text-sm whitespace-pre-wrap">{{ order.notes }}</p>
              </div>
            </div>
          </div>

          <!-- Amounts -->
          <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
            <div class="p-3 border-b border-border flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow">
                <line x1="12" x2="12" y1="2" y2="22"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
              </svg>
              <h2 class="text-lg font-semibold">{{ t.order?.amounts || 'Amounts' }}</h2>
            </div>
            <div class="p-3 space-y-3">
              <div v-if="order.total_amount_before_discount !== null && order.total_amount_before_discount !== undefined">
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.total_amount_before_discount || 'Before Discount' }}</label>
                <p class="text-sm mt-0.5 value-muted line-through">{{ formatPrice(order.total_amount_before_discount) }}</p>
              </div>
              <div>
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.total_amount || 'Total Amount' }}</label>
                <p class="text-lg font-semibold mt-0.5">{{ formatPrice(order.total_amount) }}</p>
                <div class="mt-1"><CouponMark :order="order" :money="formatPrice" /></div>
              </div>
              <div v-if="saved">
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.membership_discount || 'Membership discount' }}</label>
                <p class="text-sm font-medium mt-0.5 text-emerald-500">−{{ formatPrice(saved) }}</p>
              </div>
              <!-- The cash-on-delivery fee this order was placed with. Absent when zero. -->
              <div v-if="Number(order.cod_fee) > 0" class="flex items-center justify-between gap-2 rounded-md border border-sky-500/30 bg-sky-500/10 px-2 py-1.5">
                <label class="text-xs font-medium text-sky-500">{{ t.order?.cod_fee || 'Cash on delivery fee' }}</label>
                <p class="text-sm font-medium">{{ formatPrice(order.cod_fee) }}</p>
              </div>
              <!--
                Delivery as it was archived on THIS order: what the courier
                charged us, what the buyer paid, and the difference. The buyer's
                own page shows the price alone — the other two are ours.
              -->
              <div class="rounded-md border border-border bg-muted/30 px-2 py-1.5 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.delivery_price || 'Delivery price' }}</label>
                  <p class="text-sm font-medium">{{ formatPrice(order.delivery_price) }}</p>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.delivery_cost || 'Delivery cost' }}</label>
                  <p class="text-sm value-muted">{{ formatPrice(order.delivery_cost) }}</p>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.delivery_profit || 'Delivery profit' }}</label>
                  <p class="text-sm font-medium" :class="Number(order.delivery_profit) < 0 ? 'text-red-500' : 'text-emerald-500'">
                    {{ formatPrice(order.delivery_profit) }}
                  </p>
                </div>
                <!--
                  Why the price above is zero, when it is. A zero delivery line
                  with nothing beside it reads as a pricing bug; this says the
                  basket crossed the storefront's free-delivery line, and what
                  that line was on the day the order was placed. The negative
                  profit above is then a decision rather than a mistake.
                -->
                <div
                  v-if="order.delivery_free_reason"
                  class="rounded border border-emerald-500/30 bg-emerald-500/10 px-2 py-1.5"
                >
                  <p class="text-xs font-medium text-emerald-500">
                    {{ deliveryFreeReasonLabel }}
                  </p>
                  <p v-if="order.free_delivery_threshold !== null" class="text-xs value-muted mt-0.5">
                    {{ t.order?.free_delivery_threshold || 'Free over' }}:
                    {{ formatPrice(order.free_delivery_threshold) }}
                  </p>
                </div>
                <!--
                  The line the shop had set even when this basket did NOT reach
                  it — the figure is archived on every order, so it explains an
                  order that was charged for delivery just as readily as one
                  that was not.
                -->
                <div
                  v-else-if="order.free_delivery_threshold !== null && order.free_delivery_threshold !== undefined"
                  class="flex items-center justify-between gap-2"
                >
                  <label class="text-xs font-medium text-muted-foreground">{{ t.order?.free_delivery_threshold || 'Free over' }}</label>
                  <p class="text-sm value-muted">{{ formatPrice(order.free_delivery_threshold) }}</p>
                </div>
              </div>
              <div>
                <label class="text-xs font-medium text-muted-foreground">{{ t.order?.total_paid || 'Total Paid' }}</label>
                <p class="text-sm font-medium mt-0.5" :class="paidInFull ? 'text-emerald-500' : 'text-amber-500'">
                  {{ formatPrice(order.total_paid) }}
                </p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                  <span class="chip chip-positive">{{ t.order?.paid_real || 'Real money' }}: {{ formatPrice(order.real_paid) }}</span>
                  <span v-if="order.wallet_amount > 0" class="chip chip-info">{{ t.order?.paid_wallet || 'Wallet' }}: {{ formatPrice(order.wallet_amount) }}</span>
                  <span v-if="order.points_used > 0 || order.points_amount > 0" class="chip chip-accent">{{ t.order?.paid_points || 'Points' }}: {{ order.points_used }} {{ t.order?.points_unit || 'points' }} = {{ formatPrice(order.points_amount) }}</span>
                </div>
                <p v-if="order.points_rate" class="mt-1 text-xs text-muted-foreground">
                  {{ (t.order?.points_rate_line || 'Rate at the sale: :points points = 1 EGP').replace(':points', order.points_rate) }}
                </p>
                <p v-if="order.channel" class="text-xs text-muted-foreground">{{ t.order?.channel || 'Channel' }}: {{ order.channel === 'icafe' ? 'iCafe' : order.channel === 'app' ? (t.order?.channel_app || 'Mobile app') : (t.order?.channel_website || 'Deilar website') }}</p>
              </div>
              <!-- The gap the courier or the wallet still has to close. -->
              <div v-if="outstanding > 0" class="rounded-md border border-amber-500/30 bg-amber-500/10 px-2 py-1.5">
                <p class="text-xs font-medium text-amber-500">
                  {{ t.order?.outstanding || 'Outstanding' }}: {{ formatPrice(outstanding) }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- The buyer hid this order from their own list because they no longer want it. -->
        <div v-if="order.hidden_by_customer_at" class="panel-note flex flex-wrap items-center gap-2 rounded-xl border border-border px-4 py-3 text-sm">
          <span class="chip chip-warning">🙈 {{ t.order?.hidden_by_customer || 'Hidden by the customer' }}</span>
          <span>{{ t.order?.hidden_by_customer_note || 'The customer does not want this order any more and removed it from their own list. Nothing was deleted.' }}</span>
          <span class="chip chip-neutral">{{ new Date(order.hidden_by_customer_at).toLocaleString() }}</span>
        </div>

        <!-- Physical-card orders: whose card each line is, who is the primary, and where it is posted. -->
        <div v-if="order.cards?.length" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm" data-testid="order-cards">
          <div class="p-3 border-b border-border flex flex-wrap items-center gap-2">
            <h2 class="text-lg font-semibold">{{ t.order?.cards_title || 'Cards in this order' }}</h2>
            <span class="chip chip-info">{{ order.cards.length }}</span>
          </div>
          <div class="p-3 border-b border-border text-sm space-y-0.5">
            <p class="text-xs font-medium text-muted-foreground">{{ t.order?.cards_ship_to || 'Send to' }}</p>
            <p class="font-medium">{{ order.customer_full_name || '—' }} · <span dir="ltr">{{ order.customer_phone || '—' }}</span></p>
            <p>{{ [order.customer_governorate, order.customer_city, order.customer_address].filter(Boolean).join(' — ') || '—' }}</p>
            <p v-if="order.customer_address_type?.label" class="text-xs text-muted-foreground">{{ order.customer_address_type.label }}</p>
          </div>
          <div class="grid gap-3 p-3 md:grid-cols-2">
            <div v-for="c in order.cards" :key="c.membership_number" class="rounded-lg border border-border p-3 space-y-1.5 text-sm">
              <p v-if="c.missing" class="text-muted-foreground">#{{ c.membership_number }} — {{ t.order?.card_missing || 'This card no longer exists' }}</p>
              <template v-else>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-semibold">{{ c.name || '—' }}</span>
                  <span :class="['chip', c.is_relative ? 'chip-warning' : 'chip-info']">{{ c.is_relative ? `${t.order?.card_relative || 'Relative'}${c.relationship_label ? ' · ' + c.relationship_label : ''}` : (t.order?.card_primary || 'Primary member') }}</span>
                  <span class="chip">× {{ c.quantity }} · {{ formatPrice(c.amount) }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-1">
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_number || 'Card number' }}</dt><dd dir="ltr" class="text-end font-mono">{{ c.membership_number }}</dd>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_phone || 'Phone' }}</dt><dd dir="ltr" class="text-end">{{ c.phone || '—' }}</dd>
                  <template v-if="c.is_relative">
                    <dt class="text-xs text-muted-foreground">{{ t.order?.card_primary_is || 'Primary member' }}</dt><dd class="text-end">{{ c.primary_name || '—' }}</dd>
                    <dt class="text-xs text-muted-foreground">{{ t.order?.card_primary_number || 'Primary card' }}</dt><dd dir="ltr" class="text-end font-mono">{{ c.primary_number || '—' }}</dd>
                    <dt class="text-xs text-muted-foreground">{{ t.order?.card_primary_phone || 'Primary phone' }}</dt><dd dir="ltr" class="text-end">{{ c.primary_phone || '—' }}</dd>
                  </template>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_expires || 'Active until' }}</dt><dd dir="ltr" class="text-end">{{ c.expiration_date || '—' }}</dd>
                </dl>
                <div class="flex flex-wrap gap-3 text-xs">
                  <a :href="c.card_url" target="_blank" rel="noopener" class="text-primary underline">{{ t.order?.card_view || 'View the card' }}</a>
                  <a v-if="c.user_slug" :href="route('admin.user.membership.edit', c.user_slug)" class="text-primary underline">{{ t.order?.relative_open || 'Open the member' }}</a>
                </div>
              </template>
            </div>
          </div>
        </div>

        <!-- Relative-fee orders: which relative each line is for, their type and what was entered. -->
        <div v-if="order.relatives?.length" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm" data-testid="order-relatives">
          <div class="p-3 border-b border-border flex items-center gap-2">
            <h2 class="text-lg font-semibold">{{ t.order?.relatives_title || 'Relatives in this order' }}</h2>
            <span class="chip chip-info">{{ order.relatives.length }}</span>
          </div>
          <div class="grid gap-3 p-3 md:grid-cols-2">
            <div v-for="r in order.relatives" :key="r.id" class="rounded-lg border border-border p-3 space-y-1.5 text-sm">
              <p v-if="r.missing" class="text-muted-foreground">#{{ r.id }} — {{ t.order?.relative_missing || 'This relative no longer exists' }}</p>
              <template v-else>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-semibold">{{ r.name || '—' }}</span>
                  <span class="chip chip-info">{{ r.relationship_label || r.relationship || '—' }}</span>
                  <span class="chip">{{ r.plan === 'month' ? (t.order?.relative_plan_month || 'Month') : (t.order?.relative_plan_year || 'Year') }} · {{ formatPrice(r.amount) }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-1">
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_phone || 'Phone' }}</dt><dd dir="ltr" class="text-end">{{ r.phone || '—' }}</dd>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_dob || 'Date of birth' }}</dt><dd dir="ltr" class="text-end">{{ r.date_of_birth || '—' }}</dd>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_national_id || 'National ID' }}</dt><dd dir="ltr" class="text-end">{{ r.national_id || '—' }}</dd>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_email || 'Email' }}</dt><dd dir="ltr" class="text-end break-all">{{ r.email || '—' }}</dd>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_number || 'Card number' }}</dt><dd dir="ltr" class="text-end">{{ r.membership_number || '—' }}</dd>
                  <dt class="text-xs text-muted-foreground">{{ t.order?.relative_expires || 'Active until' }}</dt><dd dir="ltr" class="text-end">{{ r.expiration_date || '—' }}</dd>
                </dl>
                <a v-if="r.user_slug" :href="route('admin.user.membership.edit', r.user_slug)" class="text-xs text-primary underline">{{ t.order?.relative_open || 'Open the relative' }}</a>
              </template>
            </div>
          </div>
        </div>

        <!-- Parcels: the order split by store (or shared warehouse), each with its own shipping and invoice. -->
        <div v-if="shipments.length" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle></svg>
              <h2 class="text-lg font-semibold">Shipments</h2>
              <span class="chip chip-info">{{ shipments.length }}</span>
            </div>
            <a :href="invoiceAllUrl" target="_blank" rel="noopener" class="chip chip-accent px-3 py-1.5">Invoice — whole order</a>
          </div>
          <div class="divide-y divide-border">
            <div v-for="s in shipments" :key="s.id" class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
              <div class="min-w-0">
                <div class="font-medium">{{ s.name || '—' }}</div>
                <div class="text-xs text-muted-foreground">
                  Goods {{ formatPrice(s.subtotal) }} · Shipping {{ formatPrice(s.delivery_price) }}
                  <span v-if="s.delivery_free_reason" class="chip chip-positive ms-1">free</span>
                  <span class="chip chip-neutral ms-1">{{ s.price_source }}</span>
                </div>
              </div>
              <a :href="s.invoice_url" target="_blank" rel="noopener" class="chip chip-info px-3 py-1.5">Invoice</a>
            </div>
          </div>
        </div>

        <!-- Store parts: each store moves only its own part; the order's overall statuses follow the parts. -->
        <div v-if="parts.length" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm" data-testid="order-parts">
          <div class="p-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow"><path d="M2 3h20l-2 8H4L2 3Z"></path><path d="M4 11v9a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-9"></path><path d="M9 21v-6h6v6"></path></svg>
              <h2 class="text-lg font-semibold">Store parts</h2>
              <span class="chip chip-info">{{ parts.length }}</span>
            </div>
            <p class="text-xs text-muted-foreground">Each store changes only its own part. The order's overall status follows its parts; changing the whole order here changes every part that was not rejected.</p>
          </div>
          <div class="divide-y divide-border">
            <div v-for="p in parts" :key="p.id" class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
              <div class="min-w-0">
                <Link :href="route('admin.store.show', p.store_id)" class="font-medium hover:underline">{{ p.name || ('Store #' + p.store_id) }}</Link>
                <span v-if="order.promo_store && order.promo_store.id === p.store_id" class="chip chip-accent" data-testid="part-promo">{{ t.order?.coupon_store || 'Store coupon' }} <b class="font-mono" dir="ltr">{{ order.promo_code }}</b> −{{ formatPrice(order.promo_discount) }}</span>
                <div class="text-xs text-muted-foreground">{{ p.items_count }} items · {{ formatPrice(p.subtotal) }}<span v-if="p.tracking_number"> · {{ p.courier }} {{ p.tracking_number }}</span><span v-if="p.cancel_reason"> · {{ p.cancel_reason }}</span></div>
              </div>
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="chip" :class="{ pending: 'chip-warning', success: 'chip-positive', failed: 'chip-negative' }[p.order_status] || 'chip-neutral'">Order: {{ p.order_status }}</span>
                <span class="chip" :class="{ pending: 'chip-warning', processing: 'chip-info', 'on-delivery': 'chip-info', completed: 'chip-positive' }[p.delivery_status] || 'chip-neutral'">Delivery: {{ p.delivery_status }}</span>
                <span class="chip" :class="{ pending: 'chip-warning', accepted: 'chip-positive', rejected: 'chip-negative', canceled: 'chip-negative', refunded: 'chip-info' }[p.payment_status] || 'chip-neutral'">Payment: {{ p.payment_status }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Lines -->
        <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 border-b border-border flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow">
                <path d="m7.5 4.27 9 5.15"></path>
                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                <path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path>
              </svg>
              <h2 class="text-lg font-semibold">{{ t.order?.products || 'Products' }}</h2>
            </div>
            <span class="text-xs text-muted-foreground">{{ order.products?.length || 0 }} {{ t.order?.lines || 'lines' }}</span>
          </div>

          <div v-if="order.products?.length" class="overflow-x-auto">
            <table class="w-full caption-bottom text-xs sm:text-sm">
              <thead class="[&_tr]:border-b [&_tr]:border-border">
                <tr class="border-b border-border">
                  <th class="text-foreground h-9 px-3 text-left align-middle font-medium whitespace-nowrap">{{ t.order?.product || 'Product' }}</th>
                  <th class="text-foreground h-9 px-3 text-center align-middle font-medium whitespace-nowrap w-20">{{ t.order?.quantity || 'Qty' }}</th>
                  <th class="text-foreground h-9 px-3 text-center align-middle font-medium whitespace-nowrap w-28">{{ t.order?.unit_price || 'Unit Price' }}</th>
                  <th class="text-foreground h-9 px-3 text-center align-middle font-medium whitespace-nowrap w-28 hidden md:table-cell">{{ t.order?.cost_price || 'Cost' }}</th>
                  <th class="text-foreground h-9 px-3 text-center align-middle font-medium whitespace-nowrap w-28 hidden md:table-cell">{{ t.order?.profit_price || 'Profit' }}</th>
                  <th class="text-foreground h-9 px-3 text-center align-middle font-medium whitespace-nowrap w-28">{{ t.order?.line_total || 'Line Total' }}</th>
                </tr>
              </thead>
              <tbody class="[&_tr:last-child]:border-0">
                <tr v-for="line in order.products" :key="line.id" class="border-b border-border transition-colors hover:bg-muted/50">
                  <td class="p-3 align-middle">
                    <div class="flex items-center gap-2 min-w-0">
                      <img
                        v-if="line.image"
                        :src="line.image"
                        :alt="translatedName(line.name, locale)"
                        class="w-10 h-10 rounded-md border border-border object-cover shrink-0 cursor-zoom-in"
                        @click="openLightbox(line.image)"
                      />
                      <div class="min-w-0">
                        <span class="font-medium block break-words">{{ translatedName(line.name, locale) }}</span>
                        <!-- Where the product comes from: its store and its section. -->
                        <span v-if="line.store_name || line.section_name" class="mt-0.5 flex flex-wrap gap-1 text-xs">
                          <span v-if="line.store_name" class="chip chip-info" data-testid="line-store">{{ t.order?.line_store || 'Store' }}: {{ translatedName(line.store_name, locale) }}</span>
                          <span v-if="line.section_name" class="chip" data-testid="line-section">{{ t.order?.line_section || 'Section' }}: {{ translatedName(line.section_name, locale) }}</span>
                        </span>
                        <!-- The catalogue row, while it still exists: an order
                             outlives the product it was sold from. -->
                        <Link
                          v-if="line.product_exists && line.product_slug"
                          :href="route('admin.product.show', line.product_slug)"
                          class="text-xs text-primary hover:underline"
                        >
                          {{ t.order?.view_product || 'View product' }}
                        </Link>
                        <span v-else class="text-xs text-muted-foreground">{{ t.order?.product_removed || 'Archived line' }}</span>
                      </div>
                    </div>
                  </td>
                  <td class="p-3 align-middle text-center tabular-nums">{{ line.quantity }}</td>
                  <td class="p-3 align-middle text-center">
                    <div class="inline-flex flex-col items-center leading-tight">
                      <span v-if="line.old_price" class="text-xs text-muted-foreground line-through">{{ formatPrice(line.old_price) }}</span>
                      <span class="tabular-nums">{{ formatPrice(line.new_price) }}</span>
                    </div>
                  </td>
                  <td class="p-3 align-middle text-center tabular-nums hidden md:table-cell">{{ formatPrice(line.cost_price) }}</td>
                  <td class="p-3 align-middle text-center tabular-nums hidden md:table-cell text-emerald-500">{{ formatPrice(line.profit_price) }}</td>
                  <td class="p-3 align-middle text-center font-semibold tabular-nums">{{ formatPrice(line.line_total) }}</td>
                </tr>
              </tbody>
              <tfoot>
                <tr class="border-t border-border bg-muted/30">
                  <td class="p-3 font-medium" colspan="5">{{ t.order?.lines_total || 'Lines total' }}</td>
                  <td class="p-3 text-center font-semibold tabular-nums">{{ formatPrice(linesTotal) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>

          <div v-else class="p-6 text-center text-sm text-muted-foreground">
            {{ t.order?.no_products || 'This order has no product lines.' }}
          </div>
        </div>

        <!-- Receipts -->
        <div v-if="order.receipts?.length" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 border-b border-border flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow">
              <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>
              <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 17.5v-11"></path>
            </svg>
            <h2 class="text-lg font-semibold">{{ t.order?.receipts || 'Transfer Receipts' }}</h2>
            <span class="text-xs font-medium text-muted-foreground">{{ order.receipts.length }}</span>
            <!-- A receipt is a claim, never a confirmation: the payment status
                 is moved by an admin who checked it against the wallet. -->
            <span class="text-xs text-muted-foreground">{{ t.order?.receipt_hint || 'A receipt is a claim — confirm it against the wallet.' }}</span>
          </div>
          <div class="p-3 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            <figure v-for="receipt in order.receipts" :key="receipt.id" class="space-y-1">
              <!-- A PDF has no thumbnail to draw. It used to go through the
                   <img> below and render as a broken picture; now it opens in
                   a tab, which is the only thing that can read one anyway. -->
              <img
                v-if="!isPdf(receipt)"
                :src="receipt.url"
                :alt="receipt.name"
                class="w-full h-32 rounded-lg border border-border object-cover cursor-zoom-in transition hover:opacity-90"
                @click="openLightbox(receipt.url)"
              />
              <a
                v-else
                :href="receipt.url"
                target="_blank"
                rel="noopener"
                class="w-full h-32 rounded-lg border border-border bg-muted/40 flex flex-col items-center justify-center gap-1 text-muted-foreground hover:bg-muted/60 transition-colors"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                  <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                </svg>
                <span class="text-[10px]">PDF</span>
              </a>
              <figcaption class="space-y-0.5">
                <span class="block text-[11px] text-muted-foreground truncate" :title="receipt.name">{{ receipt.name }}</span>
                <!-- When it arrived: receipts land days apart on a transfer
                     paid in parts, and the dates are how that reads. -->
                <span v-if="receipt.uploaded_at" class="block text-[10px] text-muted-foreground">{{ receiptDate(receipt.uploaded_at) }}</span>
              </figcaption>
            </figure>
          </div>
        </div>

        <!-- Where the order came from -->
        <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 border-b border-border flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow">
              <circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path><path d="M2 12h20"></path>
            </svg>
            <h2 class="text-lg font-semibold">{{ t.order?.origin || 'Origin' }}</h2>
          </div>
          <div class="p-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="text-xs font-medium text-muted-foreground">{{ t.order?.source || 'Source' }}</label>
              <p class="text-sm mt-0.5">{{ order.source || '—' }}</p>
            </div>
            <div>
              <!-- The BUYER's address as the storefront forwarded it, not the
                   caller's — the storefront server would be the same IP on
                   every order. -->
              <label class="text-xs font-medium text-muted-foreground">{{ t.order?.visitor_ip || 'Visitor IP' }}</label>
              <p class="text-sm mt-0.5 font-mono" dir="ltr">{{ order.ip_address || '—' }}</p>
            </div>
            <div>
              <label class="text-xs font-medium text-muted-foreground">{{ t.order?.updated_at || 'Last Updated' }}</label>
              <p class="text-sm mt-0.5 tabular-nums">{{ order.updated_at || '—' }}</p>
            </div>
            <div class="sm:col-span-3">
              <label class="text-xs font-medium text-muted-foreground">{{ t.order?.user_agent || 'User Agent' }}</label>
              <p class="text-xs mt-0.5 text-muted-foreground break-all" dir="ltr">{{ order.user_agent || '—' }}</p>
            </div>
          </div>
        </div>

        </div>
        <OrderPaymentTab v-show="tab === 'payment'" :order="order" :can-manage="canManage" />
        <div v-show="tab === 'activity'">
          <OrderLogTimeline :logs="order.logs || []" />
        </div>
      </div>
    </div>

    <ImageLightbox :images="lightboxImages" v-model:index="lightboxIndex" />

    <OrderPdfPreview
      :url="preview?.url || null"
      :filename="preview?.filename || ''"
      :title="preview?.title || ''"
      @close="closePreview"
    />
    <!-- The payload ABS would receive, before any courier is booked. -->
    <OrderStatusDialog :order="order" :kind="statusDialog" @close="statusDialog = null" />

    <OrderShipDialog
      :open="shipping"
      :order-code="order.order_code"
      @close="shipping = false"
    />
  </OrderLayout>
</template>

<script setup>
import CouponMark from '../_components/CouponMark.vue';
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import OrderLayout from "../OrderLayout.vue";
import OrderLogTimeline from "./OrderLogTimeline.vue";
import OrderPaymentTab from "./OrderPaymentTab.vue";
import OrderPdfPreview from "./OrderPdfPreview.vue";
import OrderShipDialog from "./OrderShipDialog.vue";
import OrderStatusDialog from "./OrderStatusDialog.vue";
import ImageLightbox from "@/Components/ui/ImageLightbox.vue";
import { useNotification } from "@/composables/useNotification";
import { Breadcrumb } from "@/Pages/Admin/Layout/Layout.js";
import {
  deliveryStatusLabel,
  formatPrice,
  orderStatusLabel,
  paymentStatusLabel,
  paymentTypeClass,
  paymentTagClass,
  paymentMethodTags,
  paymentTypeLabel,
  savedAmount,
  statusClass,
  translatedName,
} from "../orderDisplay.js";

const props = defineProps({
  order: {
    type: Object,
    required: true,
  },
  shipments: { type: Array, default: () => [] },
  parts: { type: Array, default: () => [] },
  /* The stores' parcels (ABS); more than one means each is shipped from its own screen. */
  shipParts: { type: Array, default: () => [] },
  invoiceAllUrl: { type: String, default: '' },
  absConfigured: {
    type: Boolean,
    default: false,
  },
});

const page = usePage();
const locale = computed(() => page.props.locale || 'ar');
const t = computed(() => page.props.translations?.admin || {});

/* The edit button is hidden from a view-only admin rather than shown and
   refused: the route is gated on `manage orders` either way, so this only
   decides whether the button is worth offering.

   `authUserPermissions` / `authUserRoles` are the props the Inertia middleware
   shares for every request; `auth.user.permissions` is only present when the
   relation happens to be loaded, so it is a fallback rather than the source. */
const canManage = computed(() => {
  const roles = page.props.authUserRoles || page.props.auth?.user?.roles || [];
  if (roles.includes('super_admin')) return true;

  const permissions = page.props.authUserPermissions || page.props.auth?.user?.permissions || [];
  return permissions.includes('manage orders') || permissions.includes('manage own orders');
});

const saved = computed(() => savedAmount(props.order));

/* Which tab is open. Remembered per browser tab so a refresh after pressing
   "Check with Paymob" lands back on the payment record, not the details. */
const readTab = () => {
  try {
    const stored = sessionStorage.getItem('order-tab');
    return ['details', 'payment', 'activity'].includes(stored) ? stored : 'details';
  } catch {
    return 'details';
  }
};
const tab = ref(readTab());
watch(tab, (value) => {
  try { sessionStorage.setItem('order-tab', value); } catch { /* storage may be blocked */ }
});
const tabs = computed(() => [
  { key: 'details', label: t.value.order?.tab_details || 'Details', icon: '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path>' },
  { key: 'payment', label: t.value.order?.payment_tab || 'Payment', icon: '<rect width="20" height="14" x="2" y="5" rx="2"></rect><line x1="2" x2="22" y1="10" y2="10"></line>', count: (props.order.payment_logs || []).length },
  { key: 'activity', label: t.value.order?.activity_log || 'Activity Log', icon: '<path d="M12 8v4l3 3"></path><path d="M3.05 11a9 9 0 1 1 .5 4"></path><path d="M3 21v-6h6"></path>', count: (props.order.logs || []).length },
]);

/*
 * Why delivery was not charged, read in the admin's own language.
 *
 * The order stores a slug (`order_total_reached_threshold`) rather than a
 * sentence, so a report can group by it and so this screen can say it in
 * Arabic or English. An unknown slug falls back to itself instead of rendering
 * blank — a reason added on the API side without a translation here should show
 * up as something odd to fix, not as an empty green box.
 */
const deliveryFreeReasonLabel = computed(() => {
  const reason = props.order?.delivery_free_reason;

  if (!reason) {
    return '';
  }

  return t.value.order?.[`delivery_free_${reason}`]
    || t.value.order?.delivery_free
    || 'Free delivery — the order reached the free-delivery total';
});

/** Which header tag's history popup is open (payment | delivery | order | type | source), or null. */
const statusDialog = ref(null);

/** Whether the ship dialog is open. */
const shipping = ref(false);

/* One store: the dialog. Several stores: each parcel has its own screen, so go to the page that lists them. */
function startShipping() {
  if (props.shipParts.length > 1) {
    router.visit(route('admin.order.ship.page', props.order.order_code));
    return;
  }
  shipping.value = true;
}

/* Every condition that has to hold before an order can go to the courier.
   A trashed order is one somebody decided should not exist; an order with an
   AWB has already gone; and with no ABS key the button could only ever fail,
   so it is not offered at all. The server checks all three again. */
const canShip = computed(() => Boolean(
  canManage.value
  && !['relatives', 'cards'].includes(props.order.kind)
  && props.absConfigured
  && !props.order.deleted_at
  && !props.order.abs_awb,
));

/* Which export is running, or null. One at a time: both rasterise a node into
   the same document body, and two at once would measure each other. */
const exporting = ref(null);

/** The document on screen: `{ url, filename, title, revoke }`, or null. */
const preview = ref(null);

/* The two copies, in the order they are offered. Labelled here rather than in
   the markup so the button pair is written once. */
const pdfVariants = computed(() => [
  { key: 'admin', label: t.value.order?.export_admin_pdf || 'Full details (PDF)' },
  { key: 'receipt', label: t.value.order?.export_receipt_pdf || 'Customer receipt (PDF)' },
]);

const pdfOptions = () => ({
  order: props.order,
  t: t.value,
  locale: locale.value,
  appName: page.props.appName || '',
  logoUrl: page.props.appLogo || null,
  currency: t.value.order?.currency || 'EGP',
  // Shared by HandleInertiaRequests from the Settings table — the printed
  // document's header and footer are the shop's, not the application's.
  site: page.props.siteDetails || {},
});

/**
 * Build one of the two documents, reporting a failure rather than swallowing
 * it. `run` is handed the module so the caller decides what to do with the
 * result — save it, or hold on to a blob URL for the viewer.
 */
const withPdf = async (variant, run) => {
  if (exporting.value !== null) return;
  exporting.value = variant;
  try {
    // Dynamic import — jsPDF and html2canvas are chunked, and an admin who
    // never prints an order should never download them.
    const orderPdf = await import('../orderPdf.js');
    await run(orderPdf);
  } catch (error) {
    // AGENTS.md: front-end failures are reported, not swallowed.
    useNotification().error(t.value.order?.export_failed || 'Could not generate the PDF.');
    reportClientError('Order PDF export failed', { variant, message: error?.message }, props.order.order_code);
  } finally {
    exporting.value = null;
  }
};

const downloadPdf = (variant) => withPdf(variant, ({ exportOrderPdf }) => (
  exportOrderPdf(variant, pdfOptions())
));

/* The viewer shows the very file the download writes — same jsPDF document,
   handed over as a blob URL instead of saved. */
const openPreview = (variant) => withPdf(variant, async ({ previewOrderPdf }) => {
  const built = await previewOrderPdf(variant, pdfOptions());
  closePreview();
  preview.value = {
    ...built,
    title: pdfVariants.value.find(entry => entry.key === variant)?.label || '',
  };
});

/* A blob URL holds its document in memory until it is revoked, so closing the
   viewer — or leaving the page with it open — has to let go of it. */
const closePreview = () => {
  preview.value?.revoke?.();
  preview.value = null;
};

onBeforeUnmount(closePreview);

/**
 * Ship the failure to the client-error endpoint so a PDF nobody can generate
 * shows up in /admin/client-error-logs rather than only in the admin's face.
 */
function reportClientError(message, extra, orderCode) {
  try {
    fetch('/api/v1/client-errors', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        message,
        route: window.location.pathname,
        fatal: false,
        extra: { order_code: orderCode, ...extra },
      }),
    }).catch(() => {});
  } catch {
    // Reporting is never worth a second error.
  }
}

/* Any one detail present is enough to show the block; orders placed before
   these fields existed stay as they were. */
const hasAddressDetails = computed(() => Boolean(
  props.order.customer_address_type?.value
  || props.order.customer_street
  || props.order.customer_governorate
  || props.order.customer_city
  || props.order.customer_building_number
  || props.order.customer_apartment_number
  || props.order.customer_floor_number
  || props.order.customer_special_mark
));

const linesTotal = computed(() =>
  (props.order.products || []).reduce((sum, line) => sum + (Number(line.line_total) || 0), 0)
);

const paidInFull = computed(() => {
  const paid = Number(props.order.total_paid);
  const due = Number(props.order.total_amount);
  return Number.isFinite(paid) && Number.isFinite(due) && paid >= due;
});

const outstanding = computed(() => {
  const paid = Number(props.order.total_paid) || 0;
  const due = Number(props.order.total_amount) || 0;
  return Math.round((due - paid) * 100) / 100;
});

// One viewer for every picture on the page, so paging walks receipts and line
// images together.
const lightboxImages = computed(() => [
  ...(props.order.products || [])
    .filter(line => line.image)
    .map(line => ({ url: line.image, alt: translatedName(line.name, locale.value) })),
  ...(props.order.receipts || [])
    .filter(receipt => !isPdf(receipt))
    .map(receipt => ({ url: receipt.url, alt: receipt.name })),
]);

const isPdf = (receipt) => /\.pdf$/i.test(receipt?.name || '');

const receiptDate = (value) => {
  try {
    return new Date(value).toLocaleDateString(locale.value === 'ar' ? 'ar-EG' : 'en-GB', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    });
  } catch {
    return '';
  }
};

const lightboxIndex = ref(null);

const openLightbox = (url) => {
  const at = lightboxImages.value.findIndex(img => img.url === url);
  if (at !== -1) lightboxIndex.value = at;
};
</script>
