<template>
  <AppLayout>
    <div class="space-y-3 p-3 sm:p-4 lg:p-6 w-full max-w-full">
      <Breadcrumb
        :title="t.loyalty?.title || 'Loyalty points & badges'"
        :breadcrumbs="[{ label: t.loyalty?.title || 'Loyalty points & badges', link: '#', active: true }]"
      />

      <div class="max-w-7xl mx-auto space-y-4">
        <!-- ===== How many points a pound is worth, and how a right answer is paid by speed ===== -->
        <section class="bg-card text-card-foreground rounded-xl border border-border shadow-sm p-3 space-y-2">
          <h2 class="text-base font-semibold">{{ t.loyalty?.rates_title || 'Points rates' }}</h2>
          <p class="text-sm">
            {{ t.loyalty?.egp_rate || '1 EGP =' }} <b>{{ pointsPerEgp }}</b> {{ t.loyalty?.points_word || 'points' }}
            <a href="/admin/setting" class="text-primary underline ms-2">{{ t.loyalty?.edit_rate || 'Change it in Settings' }} (loyalty_points_per_egp)</a>
          </p>
          <ul class="text-sm flex flex-wrap gap-2">
            <li v-for="tier in speedTiers" :key="tier.up_to_seconds" class="rounded-md border border-border px-2 py-1">
              ≤ {{ tier.up_to_seconds }} {{ t.loyalty?.seconds_word || 's' }} → <b>{{ tier.points }}</b>
            </li>
            <li class="rounded-md border border-border px-2 py-1 text-red-600">{{ t.loyalty?.wrong_word || 'Wrong / out of time' }} → <b dir="ltr">{{ pointsWrong }}</b></li>
          </ul>
        </section>

        <!-- ===== Transfers between members and their fee ===== -->
        <section class="bg-card text-card-foreground rounded-xl border border-border shadow-sm p-3 space-y-2" data-testid="transfer-fee-section">
          <h2 class="text-base font-semibold">{{ t.loyalty?.transfers_title || 'Transfers between members' }}</h2>
          <p class="text-sm">
            {{ t.loyalty?.transfer_fee || 'Transfer fee' }}: <b>{{ transferFee.percent }}%</b>
            <span class="text-muted-foreground"> — {{ t.loyalty?.transfer_fee_help || 'the sender gives the whole amount, the recipient gets the rest (points and wallet)' }}</span>
            <a href="/admin/setting" class="text-primary underline ms-2">{{ t.loyalty?.edit_rate || 'Change it in Settings' }} (loyalty_transfers_fee_percent)</a>
          </p>
          <div class="flex flex-wrap gap-2 text-xs" data-testid="transfer-switches">
            <a href="/admin/setting?search=loyalty_transfers_points_enabled" class="chip" :class="transferFee.points_enabled ? 'chip-positive' : 'chip-warning'">
              {{ t.loyalty?.share_points || 'Sharing points' }}: {{ transferFee.points_enabled ? (t.loyalty?.on || 'ON') : (t.loyalty?.off || 'OFF') }} (loyalty_transfers_points_enabled)
            </a>
            <a href="/admin/setting?search=loyalty_transfers_wallet_enabled" class="chip" :class="transferFee.wallet_enabled ? 'chip-positive' : 'chip-warning'">
              {{ t.loyalty?.share_wallet || 'Sending wallet money' }}: {{ transferFee.wallet_enabled ? (t.loyalty?.on || 'ON') : (t.loyalty?.off || 'OFF') }} (loyalty_transfers_wallet_enabled)
            </a>
          </div>
          <p class="text-sm">
            {{ t.loyalty?.fees_collected || 'Fees collected' }}:
            <b dir="ltr">{{ transferFee.points_collected }}</b> {{ t.loyalty?.points_word || 'points' }} ·
            <b dir="ltr">{{ transferFee.wallet_collected }}</b> EGP
          </p>
          <div v-if="transfers.length" class="divide-y divide-border rounded-lg border border-border">
            <div v-for="tr in transfers" :key="tr.id" class="flex flex-wrap items-center gap-x-3 gap-y-0.5 px-2.5 py-1.5 text-sm">
              <span class="font-semibold tabular-nums" dir="ltr">{{ tr.amount }} {{ tr.kind === 'points' ? (t.loyalty?.points_word || 'points') : 'EGP' }}</span>
              <span>{{ tr.from || '—' }} → {{ tr.to || '—' }}</span>
              <span class="text-xs text-muted-foreground" dir="ltr">{{ tr.from_phone }} → {{ tr.to_phone }}</span>
              <span class="text-xs text-amber-600" dir="ltr">{{ t.loyalty?.fee_word || 'fee' }} {{ tr.fee }} · {{ t.loyalty?.net_word || 'received' }} {{ tr.net }}</span>
              <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ tr.status }} · {{ tr.at }}</span>
            </div>
          </div>
        </section>

        <!-- ===== Give points by hand ===== -->
        <section class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 border-b border-border flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
            <h1 class="text-lg font-semibold">{{ t.loyalty?.grant_title || 'Give loyalty points to a member' }}</h1>
          </div>

          <div class="p-3 space-y-3">
            <form class="flex flex-wrap items-center gap-2" @submit.prevent="searchMembers">
              <input v-model="searchText" type="search" :placeholder="t.loyalty?.search || 'Name, phone or card number'" class="h-8 w-64 rounded-md border border-border bg-background px-2 text-sm" />
              <button type="submit" class="h-8 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground cursor-pointer">{{ t.loyalty?.find || 'Find' }}</button>
            </form>

            <p v-if="search && !members.length" class="text-sm text-muted-foreground">{{ t.loyalty?.no_members || 'No member matches.' }}</p>

            <div v-for="member in members" :key="member.id" class="rounded-lg border border-border p-2.5 space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold">{{ member.name || '—' }}</span>
                <span class="text-xs text-muted-foreground" dir="ltr">{{ member.phone }}</span>
                <span v-if="member.membership_number" class="font-mono text-xs text-muted-foreground">{{ member.membership_number }}</span>
                <span class="ms-auto text-sm tabular-nums">{{ t.loyalty?.balance || 'Balance' }}: <b :class="member.balance < 0 ? 'text-red-500' : 'text-emerald-500'" dir="ltr">{{ member.balance }}</b></span>
                <span class="text-sm tabular-nums">{{ t.loyalty?.wallet || 'Wallet' }}: <b class="text-emerald-500" dir="ltr">{{ member.wallet_balance }} EGP</b></span>
                <button type="button" class="h-7 rounded-md border border-border px-2 text-xs cursor-pointer" @click="toggleLedger(member)">{{ ledgerOpen === member.id ? (t.loyalty?.hide_ledger || 'Hide history') : (t.loyalty?.show_ledger || 'History') }}</button>
              </div>
              <form class="flex flex-wrap items-center gap-2" @submit.prevent="giveTo(member)">
                <input v-model.number="grantForm(member.id).points" type="number" step="1" :placeholder="t.loyalty?.points || 'Points (negative = take back)'" class="h-8 w-52 rounded-md border border-border bg-background px-2 text-sm" dir="ltr" required />
                <input v-model="grantForm(member.id).note" type="text" maxlength="255" required :placeholder="t.loyalty?.note || 'Note the member will see'" class="h-8 w-64 rounded-md border border-border bg-background px-2 text-sm" />
                <button type="submit" :disabled="grantForm(member.id).processing" class="h-8 rounded-md bg-emerald-600 px-3 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">{{ t.loyalty?.give || 'Save points' }}</button>
              </form>
              <p v-if="grantForm(member.id).errors.points || grantForm(member.id).errors.note" class="text-xs text-red-500">{{ grantForm(member.id).errors.points || grantForm(member.id).errors.note }}</p>

              <form class="flex flex-wrap items-center gap-2" @submit.prevent="adjustWalletOf(member)">
                <input v-model.number="walletForm(member.id).amount" type="number" step="0.01" :placeholder="t.loyalty?.wallet_amount || 'EGP (negative = take out)'" class="h-8 w-52 rounded-md border border-border bg-background px-2 text-sm" dir="ltr" required />
                <input v-model="walletForm(member.id).note" type="text" maxlength="255" required :placeholder="t.loyalty?.wallet_note || 'Reason (kept in the log with your name)'" class="h-8 w-64 rounded-md border border-border bg-background px-2 text-sm" />
                <button type="submit" :disabled="walletForm(member.id).processing" class="h-8 rounded-md bg-sky-600 px-3 text-sm font-medium text-white hover:bg-sky-700 disabled:opacity-50 cursor-pointer">{{ t.loyalty?.save_wallet || 'Save wallet' }}</button>
              </form>
              <p v-if="walletForm(member.id).errors.amount || walletForm(member.id).errors.note" class="text-xs text-red-500">{{ walletForm(member.id).errors.amount || walletForm(member.id).errors.note }}</p>

              <!-- Turn some of this member's points into pounds in their wallet (one step) -->
              <form class="flex flex-wrap items-center gap-2" @submit.prevent="convertFor(member)">
                <input v-model.number="convertForm(member.id).egp" type="number" min="1" step="1" :placeholder="t.loyalty?.convert_egp || 'EGP to convert from points'" class="h-8 w-52 rounded-md border border-border bg-background px-2 text-sm" dir="ltr" required />
                <input v-model="convertForm(member.id).note" type="text" maxlength="255" required :placeholder="t.loyalty?.wallet_note || 'Reason (kept in the log with your name)'" class="h-8 w-64 rounded-md border border-border bg-background px-2 text-sm" />
                <button type="submit" :disabled="convertForm(member.id).processing" class="h-8 rounded-md bg-amber-600 px-3 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50 cursor-pointer">{{ t.loyalty?.convert_points || 'Points → wallet' }}</button>
              </form>
              <p v-if="convertForm(member.id).errors.egp || convertForm(member.id).errors.note" class="text-xs text-red-500">{{ convertForm(member.id).errors.egp || convertForm(member.id).errors.note }}</p>

              <!-- Move points or wallet money to another member (one step; both lines carry your name) -->
              <form class="flex flex-wrap items-center gap-2" @submit.prevent="moveFrom(member)">
                <select v-model="moveForm(member.id).kind" class="h-8 rounded-md border border-border bg-background px-2 text-sm">
                  <option value="wallet">{{ t.loyalty?.kind_wallet || 'Wallet (EGP)' }}</option>
                  <option value="points">{{ t.loyalty?.kind_points || 'Points' }}</option>
                </select>
                <input v-model.number="moveForm(member.id).amount" type="number" min="0" step="0.01" :placeholder="t.loyalty?.move_amount || 'Amount'" class="h-8 w-28 rounded-md border border-border bg-background px-2 text-sm" dir="ltr" required />
                <input v-model="moveForm(member.id).to_phone" type="text" maxlength="20" :placeholder="t.loyalty?.to_phone || 'Receiver phone'" class="h-8 w-40 rounded-md border border-border bg-background px-2 text-sm" dir="ltr" />
                <input v-card-number v-model="moveForm(member.id).to_card" type="text" maxlength="32" :placeholder="t.loyalty?.to_card || 'or card number'" class="h-8 w-36 rounded-md border border-border bg-background px-2 text-sm" dir="ltr" />
                <input v-model="moveForm(member.id).note" type="text" maxlength="255" required :placeholder="t.loyalty?.wallet_note || 'Reason (kept in the log with your name)'" class="h-8 w-56 rounded-md border border-border bg-background px-2 text-sm" />
                <button type="submit" :disabled="moveForm(member.id).processing" class="h-8 rounded-md bg-violet-600 px-3 text-sm font-medium text-white hover:bg-violet-700 disabled:opacity-50 cursor-pointer">{{ t.loyalty?.move_to_member || 'Send to member' }}</button>
              </form>
              <p v-if="Object.values(moveForm(member.id).errors).length" class="text-xs text-red-500">{{ Object.values(moveForm(member.id).errors)[0] }}</p>

              <!-- Whole history of this member: both ledgers, who did what -->
              <div v-if="ledgerOpen === member.id" class="rounded-lg border border-border divide-y divide-border max-h-72 overflow-y-auto">
                <p v-if="ledgerLoading" class="px-2.5 py-1.5 text-sm text-muted-foreground">…</p>
                <p v-else-if="!ledgerRows.length" class="px-2.5 py-1.5 text-sm text-muted-foreground">{{ t.loyalty?.no_history || 'Nothing yet.' }}</p>
                <div v-for="row in ledgerRows" :key="row.ledger + row.id" class="flex flex-wrap items-center gap-x-3 gap-y-0.5 px-2.5 py-1.5 text-sm">
                  <span class="text-xs rounded px-1.5 py-0.5" :class="row.ledger === 'wallet' ? 'bg-sky-500/15 text-sky-600' : 'bg-amber-500/15 text-amber-600'">{{ row.ledger === 'wallet' ? (t.loyalty?.wallet || 'Wallet') : (t.loyalty?.points_word || 'Points') }}</span>
                  <span class="font-semibold tabular-nums" :class="row.value < 0 ? 'text-red-500' : 'text-emerald-500'" dir="ltr">{{ row.value > 0 ? '+' : '' }}{{ row.value }}</span>
                  <span class="text-xs text-muted-foreground">{{ row.source }}</span>
                  <span v-if="row.note" class="text-xs">{{ row.note }}</span>
                  <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ row.at }}<template v-if="row.by"> · {{ row.by }}</template></span>
                </div>
              </div>
            </div>

            <!-- Latest grants -->
            <div v-if="grants.length" class="pt-1">
              <h2 class="text-sm font-semibold mb-1">{{ t.loyalty?.latest || 'Latest grants' }}</h2>
              <div class="divide-y divide-border rounded-lg border border-border">
                <div v-for="g in grants" :key="g.id" class="flex flex-wrap items-center gap-x-3 gap-y-0.5 px-2.5 py-1.5 text-sm">
                  <span class="font-semibold tabular-nums" :class="g.points < 0 ? 'text-red-500' : 'text-emerald-500'" dir="ltr">{{ g.points > 0 ? '+' : '' }}{{ g.points }}</span>
                  <span>{{ g.member_name || '—' }}</span>
                  <span class="text-xs text-muted-foreground" dir="ltr">{{ g.member_phone }}</span>
                  <span v-if="g.note" class="text-xs text-muted-foreground">{{ g.note }}</span>
                  <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ g.at }}<template v-if="g.by"> · {{ g.by }}</template></span>
                </div>
              </div>
            </div>

            <!-- Latest wallet changes by hand -->
            <div v-if="wallet_adjustments.length" class="pt-1">
              <h2 class="text-sm font-semibold mb-1">{{ t.loyalty?.latest_wallet || 'Latest wallet changes' }}</h2>
              <div class="divide-y divide-border rounded-lg border border-border">
                <div v-for="w in wallet_adjustments" :key="w.id" class="flex flex-wrap items-center gap-x-3 gap-y-0.5 px-2.5 py-1.5 text-sm">
                  <span class="font-semibold tabular-nums" :class="w.amount < 0 ? 'text-red-500' : 'text-emerald-500'" dir="ltr">{{ w.amount > 0 ? '+' : '' }}{{ w.amount }} EGP</span>
                  <span>{{ w.member_name || '—' }}</span>
                  <span class="text-xs text-muted-foreground" dir="ltr">{{ w.member_phone }}</span>
                  <span v-if="w.note" class="text-xs text-muted-foreground">{{ w.note }}</span>
                  <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ w.at }}<template v-if="w.by"> · {{ w.by }}</template></span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- ===== Badges ===== -->
        <section class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-3 border-b border-border flex flex-wrap items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow"><circle cx="12" cy="8" r="6"></circle><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path></svg>
            <h2 class="text-lg font-semibold">{{ t.loyalty?.badges_title || 'Quiz badges' }}</h2>
            <span class="text-xs text-muted-foreground">{{ badges.length }}</span>
            <button type="button" class="ms-auto h-8 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="showCreate = !showCreate">+ {{ t.loyalty?.new_badge || 'New badge' }}</button>
          </div>
          <p class="px-3 pt-2 text-xs text-muted-foreground">{{ t.loyalty?.badges_help || 'A member earns a badge the moment their quiz record reaches its number, and gets its reward points once. Switch a badge off instead of deleting it: members who already hold it keep it.' }}</p>

          <div class="p-3 space-y-2">
            <!-- New badge -->
            <form v-if="showCreate" class="rounded-lg border border-dashed border-border p-2.5" @submit.prevent="createBadge">
              <BadgeFields :form="createForm" :sections="sections" :kinds="kinds" :labels="kindLabel" :t="t" />
              <div class="mt-2 flex items-center gap-2">
                <button type="submit" :disabled="createForm.processing" class="h-8 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer">{{ t.loyalty?.save || 'Save' }}</button>
                <p v-if="firstError(createForm)" class="text-xs text-red-500">{{ firstError(createForm) }}</p>
              </div>
            </form>

            <div v-if="!badges.length" class="p-8 text-center text-sm text-muted-foreground">{{ t.loyalty?.empty || 'No badges yet.' }}</div>

            <div v-for="badge in badges" :key="badge.id" class="rounded-lg border border-border p-2.5" :class="{ 'opacity-60': !badge.is_active }">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-2xl leading-none">{{ badge.icon || '🏅' }}</span>
                <div class="min-w-0">
                  <div class="text-sm font-semibold">{{ badge.title || kindLabel(badge.kind, badge.threshold) }}</div>
                  <div class="text-xs text-muted-foreground">{{ badge.quiz_key }} · {{ kindLabel(badge.kind, badge.threshold) }} · {{ t.loyalty?.reward || 'Reward' }} <b dir="ltr">{{ badge.reward_points }}</b></div>
                </div>
                <span v-if="!badge.is_active" class="rounded-md border border-zinc-500/30 bg-zinc-500/10 px-1.5 py-0.5 text-xs text-zinc-400">{{ t.loyalty?.off || 'Off' }}</span>
                <button type="button" class="ms-auto inline-flex items-center gap-1 rounded-md border border-border px-2 h-8 text-xs hover:bg-muted cursor-pointer" @click="toggleHolders(badge)">
                  👥 {{ badge.earned_count }} {{ t.loyalty?.holders || 'members' }}
                </button>
                <button type="button" class="h-8 rounded-md border border-border px-3 text-xs hover:bg-muted cursor-pointer" @click="startEdit(badge)">{{ t.loyalty?.edit || 'Edit' }}</button>
              </div>

              <form v-if="editingId === badge.id" class="mt-2 border-t border-border pt-2" @submit.prevent="saveBadge(badge)">
                <BadgeFields :form="editForm" :sections="sections" :kinds="kinds" :labels="kindLabel" :t="t" />
                <div class="mt-2 flex items-center gap-2">
                  <button type="submit" :disabled="editForm.processing" class="h-8 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground disabled:opacity-50 cursor-pointer">{{ t.loyalty?.save || 'Save' }}</button>
                  <button type="button" class="h-8 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="editingId = null">{{ t.loyalty?.cancel || 'Cancel' }}</button>
                  <p v-if="firstError(editForm)" class="text-xs text-red-500">{{ firstError(editForm) }}</p>
                </div>
              </form>

              <div v-if="holdersOpen === badge.id" class="mt-2 border-t border-border pt-2">
                <p v-if="holdersLoading" class="text-xs text-muted-foreground">…</p>
                <p v-else-if="!holders.length" class="text-xs text-muted-foreground">{{ t.loyalty?.nobody || 'Nobody holds this badge yet.' }}</p>
                <div v-else class="max-h-64 overflow-auto divide-y divide-border rounded-md border border-border">
                  <div v-for="h in holders" :key="h.user_id + h.earned_at" class="flex flex-wrap items-center gap-x-3 px-2 py-1 text-xs">
                    <span class="font-medium">{{ h.name || '—' }}</span>
                    <span class="text-muted-foreground" dir="ltr">{{ h.phone }}</span>
                    <span class="text-emerald-500" dir="ltr">+{{ h.reward_points }}</span>
                    <span class="ms-auto text-muted-foreground" dir="ltr">{{ h.earned_at }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, h, reactive, ref } from "vue";
import { AppLayout, Breadcrumb } from "@/Pages/Admin/Layout/Layout.js";
import { useNotification } from "@/composables/useNotification";

const props = defineProps({
  badges: { type: Array, default: () => [] },
  sections: { type: Array, default: () => [] },
  pointsPerEgp: { type: Number, default: 0 },
  speedTiers: { type: Array, default: () => [] },
  pointsWrong: { type: Number, default: 0 },
  kinds: { type: Array, default: () => [] },
  search: { type: String, default: "" },
  members: { type: Array, default: () => [] },
  grants: { type: Array, default: () => [] },
  wallet_adjustments: { type: Array, default: () => [] },
  transferFee: { type: Object, default: () => ({ percent: 0, enabled: false, points_collected: 0, wallet_collected: 0 }) },
  transfers: { type: Array, default: () => [] },
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});

const kindWords = {
  solved: (n) => (t.value.loyalty?.kind_solved || "Right answers: :n").replace(":n", n),
  streak: (n) => (t.value.loyalty?.kind_streak || "Right in a row: :n").replace(":n", n),
  stage: (n) => (t.value.loyalty?.kind_stage || "Stage reached: :n").replace(":n", n),
};
const kindLabel = (kind, threshold) => (kindWords[kind] ? kindWords[kind](threshold) : `${kind} ${threshold}`);

/* ----- Give points ----- */
const searchText = ref(props.search);
const searchMembers = () => router.get(route("admin.loyalty.index"), { search: searchText.value }, { preserveState: true, replace: true });

const grantForms = reactive({});
const grantForm = (id) => (grantForms[id] ??= useForm({ user_id: id, points: null, note: "" }));
const giveTo = (member) => {
  const form = grantForm(member.id);
  form.post(route("admin.loyalty.grants.store"), {
    preserveScroll: true,
    onSuccess: (response) => {
      const flash = response.props.flash || {};
      if (flash.error) useNotification().error(flash.error);
      else useNotification().success(flash.success || "Saved");
      form.reset("points", "note");
    },
    onError: (errors) => reportClientError("Loyalty grant failed", { member_id: member.id, errors }),
  });
};

/* ----- Wallet money by hand ----- */
const walletForms = reactive({});
const walletForm = (id) => (walletForms[id] ??= useForm({ user_id: id, amount: null, note: "" }));
const adjustWalletOf = (member) => {
  const form = walletForm(member.id);
  form.post(route("admin.loyalty.wallet.adjust"), {
    preserveScroll: true,
    onSuccess: (response) => {
      const flash = response.props.flash || {};
      if (flash.error) useNotification().error(flash.error);
      else useNotification().success(flash.success || "Saved");
      form.reset("amount", "note");
      if (ledgerOpen.value === member.id) loadLedger(member);
    },
    onError: (errors) => reportClientError("Wallet adjustment failed", { member_id: member.id, errors }),
  });
};

/* ----- Points -> wallet for a member, and moving a balance to another member (each one step, logged with the admin) ----- */
const convertForms = reactive({});
const convertForm = (id) => (convertForms[id] ??= useForm({ user_id: id, egp: null, note: "" }));
const moveForms = reactive({});
const moveForm = (id) => (moveForms[id] ??= useForm({ user_id: id, kind: "wallet", amount: null, to_phone: "", to_card: "", note: "" }));
const afterMove = (member, form, fields) => ({
  preserveScroll: true,
  onSuccess: (response) => {
    const flash = response.props.flash || {};
    if (flash.error) useNotification().error(flash.error);
    else {
      useNotification().success(flash.success || "Saved");
      form.reset(...fields);
      if (ledgerOpen.value === member.id) loadLedger(member);
    }
  },
  onError: (errors) => reportClientError("Admin ledger move failed", { member_id: member.id, errors }),
});
const convertFor = (member) => {
  const form = convertForm(member.id);
  form.post(route("admin.loyalty.convert"), afterMove(member, form, ["egp", "note"]));
};
const moveFrom = (member) => {
  const form = moveForm(member.id);
  form.post(route("admin.loyalty.transfer"), afterMove(member, form, ["amount", "to_phone", "to_card", "note"]));
};

/* ----- One member's history (both ledgers, who did what) ----- */
const ledgerOpen = ref(null);
const ledgerRows = ref([]);
const ledgerLoading = ref(false);
const loadLedger = async (member) => {
  ledgerLoading.value = true;
  try {
    const response = await fetch(route("admin.loyalty.members.ledger", member.id), { headers: { Accept: "application/json" }, credentials: "same-origin" });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    ledgerRows.value = (await response.json()).data;
  } catch (error) {
    useNotification().error("Could not load the history.");
    reportClientError("Member ledger failed", { member_id: member.id, message: String(error) });
  } finally {
    ledgerLoading.value = false;
  }
};
const toggleLedger = (member) => {
  if (ledgerOpen.value === member.id) {
    ledgerOpen.value = null;
    return;
  }
  ledgerOpen.value = member.id;
  ledgerRows.value = [];
  loadLedger(member);
};

/* ----- Badges ----- */
const blank = () => ({ quiz_key: props.sections[0] || "", kind: props.kinds[0] || "solved", threshold: null, title: "", icon: "", reward_points: 0, is_active: true });
const showCreate = ref(false);
const createForm = useForm(blank());
const createBadge = () => {
  createForm.post(route("admin.loyalty.badges.store"), {
    preserveScroll: true,
    onSuccess: () => {
      useNotification().success("Badge created");
      createForm.defaults(blank()).reset();
      showCreate.value = false;
    },
    onError: (errors) => reportClientError("Badge create failed", { errors }),
  });
};

const editingId = ref(null);
const editForm = useForm(blank());
const startEdit = (badge) => {
  editingId.value = badge.id;
  editForm.defaults({ quiz_key: badge.quiz_key, kind: badge.kind, threshold: badge.threshold, title: badge.title || "", icon: badge.icon || "", reward_points: badge.reward_points, is_active: badge.is_active }).reset();
  editForm.clearErrors();
};
const saveBadge = (badge) => {
  editForm.put(route("admin.loyalty.badges.update", badge.id), {
    preserveScroll: true,
    onSuccess: () => {
      useNotification().success("Badge updated");
      editingId.value = null;
    },
    onError: (errors) => reportClientError("Badge update failed", { badge_id: badge.id, errors }),
  });
};
const firstError = (form) => Object.values(form.errors)[0] || "";

/* ----- Who holds a badge ----- */
const holdersOpen = ref(null);
const holders = ref([]);
const holdersLoading = ref(false);
const toggleHolders = async (badge) => {
  if (holdersOpen.value === badge.id) {
    holdersOpen.value = null;
    return;
  }
  holdersOpen.value = badge.id;
  holders.value = [];
  holdersLoading.value = true;
  try {
    const response = await fetch(route("admin.loyalty.badges.holders", badge.id), { headers: { Accept: "application/json" }, credentials: "same-origin" });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    holders.value = (await response.json()).data;
  } catch (error) {
    useNotification().error("Could not load the members.");
    reportClientError("Badge holders failed", { badge_id: badge.id, message: String(error) });
  } finally {
    holdersLoading.value = false;
  }
};

/* The fields of a badge form, shared by "new" and "edit". */
const BadgeFields = {
  props: { form: Object, sections: Array, kinds: Array, labels: Function, t: Object },
  setup(p) {
    const input = "h-8 rounded-md border border-border bg-background px-2 text-sm";
    const field = (label, child) => h("label", { class: "flex flex-col gap-0.5 text-xs text-muted-foreground" }, [label, child]);
    return () => {
      const f = p.form;
      const L = p.t.loyalty || {};
      return h("div", { class: "grid gap-2 sm:grid-cols-2 lg:grid-cols-4" }, [
        field(L.f_section || "Section", h("select", { class: input, value: f.quiz_key, onChange: (e) => (f.quiz_key = e.target.value) }, p.sections.map((s) => h("option", { value: s }, s)))),
        field(L.f_kind || "Earned by", h("select", { class: input, value: f.kind, onChange: (e) => (f.kind = e.target.value) }, p.kinds.map((k) => h("option", { value: k }, p.labels(k, "N"))))),
        field(L.f_threshold || "Number to reach", h("input", { class: input, type: "number", min: 1, dir: "ltr", value: f.threshold, onInput: (e) => (f.threshold = e.target.value === "" ? null : Number(e.target.value)), required: true })),
        field(L.f_reward || "Reward points", h("input", { class: input, type: "number", min: 0, dir: "ltr", value: f.reward_points, onInput: (e) => (f.reward_points = Number(e.target.value || 0)), required: true })),
        field(L.f_title || "Title shown to the member", h("input", { class: input, type: "text", maxlength: 120, value: f.title, onInput: (e) => (f.title = e.target.value) })),
        field(L.f_icon || "Icon (an emoji)", h("input", { class: input, type: "text", maxlength: 16, value: f.icon, onInput: (e) => (f.icon = e.target.value) })),
        field(L.f_active || "Active", h("select", { class: input, value: f.is_active ? "1" : "0", onChange: (e) => (f.is_active = e.target.value === "1") }, [h("option", { value: "1" }, L.on || "On"), h("option", { value: "0" }, L.off || "Off")])),
      ]);
    };
  },
};

/* AGENTS.md: front-end failures go to the client-error endpoint. */
function reportClientError(message, extra) {
  try {
    fetch("/api/v1/client-errors", {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ message, route: window.location.pathname, fatal: false, extra }),
    }).catch(() => {});
  } catch {
    // Reporting is never worth a second error.
  }
}
</script>
