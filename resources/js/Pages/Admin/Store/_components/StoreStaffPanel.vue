<template>
  <div data-slot="card" class="bg-card text-card-foreground rounded-xl border border-border shadow-sm p-4 sm:p-6 space-y-4 min-h-[28rem]">
    <h3 class="flex items-center gap-2 text-base sm:text-lg font-semibold">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></svg>
      Store team &amp; permissions (فريق المتجر)
    </h3>

    <p v-if="!hasSuper" class="panel-note !p-2 text-xs">
      This store has no super admin yet — add one in the "Add a person" tab (role: Super admin).
    </p>

    <div role="tablist" class="flex flex-wrap gap-1.5 border-b border-border">
      <button
        v-for="t in tabs" :key="t.key" type="button" role="tab" :aria-selected="tab === t.key" :data-testid="`staff-tab-${t.key}`"
        class="-mb-px rounded-t-lg border border-b-0 px-4 py-2.5 text-sm sm:text-base font-semibold"
        :class="tab === t.key ? 'border-border bg-background text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'"
        @click="goTab(t.key)"
      >{{ t.label }}<span v-if="t.count !== undefined" class="chip chip-neutral ms-1.5">{{ t.count }}</span></button>
    </div>

    <template v-if="tab === 'team'">
    <div v-for="m in staff" :key="m.user_id" class="rounded-lg border border-border p-4 space-y-2 text-sm sm:text-base">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
          <p class="font-medium truncate">{{ m.name || m.email }}</p>
          <p dir="ltr" class="text-xs text-muted-foreground truncate">{{ m.email }}<span v-if="m.phone"> · {{ m.phone }}</span></p>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="chip" :class="roleChip(m.role)">{{ roleLabel(m.role) }}</span>
          <span v-if="m.status !== 'active'" class="chip chip-negative">Suspended</span>
        </div>
      </div>

      <div class="flex flex-wrap gap-1">
        <span v-for="k in m.permissions" :key="k" class="chip chip-neutral">{{ permLabel(k) }}</span>
      </div>
      <div v-if="canManage" class="flex flex-wrap gap-2">
        <button type="button" data-testid="staff-edit" class="rounded-md border border-border px-3 py-1.5 text-xs" @click="startEdit(m)">Edit</button>
      </div>
    </div>
    <p v-if="!staff.length" class="text-sm text-muted-foreground">Nobody is linked to this store yet.</p>
    </template>

    <div v-if="tab === 'roles'" class="space-y-3 text-sm">
      <div v-for="r in roleGuide" :key="r.value" class="rounded-lg border border-border p-3 space-y-1.5">
        <div class="flex items-center gap-2"><span class="chip" :class="roleChip(r.value)">{{ roleLabel(r.value) }}</span><span class="text-xs text-muted-foreground">{{ r.note }}</span></div>
        <div class="flex flex-wrap gap-1">
          <span v-for="p in merchantPermissions" :key="p.key" class="chip" :class="r.keys.includes(p.key) ? 'chip-positive' : 'chip-neutral opacity-60 line-through'">{{ p.en }}</span>
        </div>
      </div>
    </div>

    <div v-if="tab === 'activity'" class="space-y-2 text-sm">
      <div v-for="l in log" :key="l.id" class="rounded-lg border border-border p-3 space-y-1">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="chip" :class="actionChip(l.action)">{{ actionLabel(l.action) }}</span>
          <span class="text-xs text-muted-foreground">{{ l.at }}<span v-if="l.actor"> · {{ l.actor }}</span></span>
        </div>
        <p dir="ltr" class="text-xs font-medium">{{ l.user_email }}</p>
        <p v-if="describe(l)" class="text-xs text-muted-foreground">{{ describe(l) }}</p>
      </div>
      <p v-if="!log.length" class="text-sm text-muted-foreground">No team changes recorded yet. From now on every add and edit is listed here.</p>
    </div>

    <!-- Add a person: a page of its own (?tab=add) -->
    <div v-if="tab === 'add' && canManage" class="rounded-lg border border-dashed border-border p-3 sm:p-4 space-y-3" data-testid="staff-add-page">
      <p class="text-sm font-medium">Add a person</p>
      <div class="grid gap-3 grid-cols-1 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-medium">Email (login) <span class="text-destructive">*</span></label>
          <input v-model="addForm.email" dir="ltr" type="email" data-testid="staff-email" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm" />
          <p v-if="addErr.email" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ addErr.email }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium">Name <span v-if="!emailKnown" class="text-destructive">*</span></label>
          <input v-model="addForm.name" type="text" placeholder="Name (new account)" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm" />
          <p v-if="addErr.name" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ addErr.name }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium">Phone (optional)</label>
          <input v-model="addForm.phone" dir="ltr" type="text" inputmode="numeric" maxlength="11" placeholder="01xxxxxxxxx" data-testid="staff-phone" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm" @input="addForm.phone = addForm.phone.replace(/\D/g, '').slice(0, 11)" />
          <p v-if="addErr.phone" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ addErr.phone }}</p>
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-medium">Password <span v-if="!emailKnown" class="text-destructive">*</span> <span class="font-normal text-muted-foreground">(new account only, 6+ — numbers are fine)</span></label>
          <div class="pw relative" dir="ltr">
            <input v-model="addForm.password" dir="ltr" :type="showPw ? 'text' : 'password'" autocomplete="new-password" data-testid="staff-password" class="w-full rounded-md border border-border bg-background py-1.5 ps-2 pe-9 text-sm" />
            <button type="button" class="absolute inset-y-0 end-0 flex w-9 items-center justify-center text-muted-foreground hover:text-foreground" :aria-label="showPw ? 'Hide password' : 'Show password'" data-testid="staff-password-toggle" @click="showPw = !showPw">
          <svg v-if="!showPw" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></svg>
          <svg v-else xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22" /></svg>
        </button>
          </div>
          <p v-if="addErr.password" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ addErr.password }}</p>
        </div>
      </div>
      <p class="text-xs text-muted-foreground">An existing account (same email) is only linked — its password and name are not changed.</p>
      <PermissionFields :form="addForm" :permissions="merchantPermissions" :roles="roles" />
      <p v-if="addForm.errors.role" class="panel-danger !px-2 !py-1.5 text-xs">{{ addForm.errors.role }}</p>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-testid="staff-add-save" class="rounded-md bg-primary px-3 py-1.5 text-xs text-primary-foreground disabled:opacity-50" :disabled="addForm.processing" @click="add(false)">Add to store</button>
        <button type="button" data-testid="staff-add-save-stay" class="rounded-md border border-border px-3 py-1.5 text-xs disabled:opacity-50" :disabled="addForm.processing" @click="add(true)">Save and stay</button>
        <span v-if="addTried && Object.keys(addErr).length" class="text-xs text-destructive">Fix the fields marked above first.</span>
      </div>
    </div>

    <!-- Edit a person: a page of its own (?tab=edit&user=ID) -->
    <div v-if="tab === 'edit' && canManage && editingMember" class="rounded-lg border border-border p-3 sm:p-4 space-y-3" data-testid="staff-edit-page">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-medium">Edit {{ editingMember.name || editingMember.email }}</p>
        <button type="button" class="rounded-md border border-border px-2.5 py-1 text-xs" @click="goTab('team')">← Back to the team</button>
      </div>
      <div v-if="shared" class="panel-note !p-2 text-xs" data-testid="staff-shared-note">This account is also used elsewhere (another store or the admin panel): only the role, permissions and suspension can be changed here.</div>
      <div class="grid gap-3 grid-cols-1 sm:grid-cols-2">
        <div>
          <label class="mb-1 flex items-center justify-between text-xs font-medium"><span>Name <span class="text-destructive">*</span></span><button v-if="isChanged('name')" type="button" class="text-primary hover:underline" @click="resetField('name')">Reset</button></label>
          <input v-model="editForm.name" type="text" :disabled="shared" data-testid="edit-name" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm disabled:opacity-60" />
          <p v-if="isChanged('name')" class="mt-1 text-xs text-muted-foreground">Old value: {{ original.name || '—' }}</p>
          <p v-if="editErr.name" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ editErr.name }}</p>
        </div>
        <div>
          <label class="mb-1 flex items-center justify-between text-xs font-medium"><span>Email (login) <span class="text-destructive">*</span></span><button v-if="isChanged('email')" type="button" class="text-primary hover:underline" @click="resetField('email')">Reset</button></label>
          <input v-model="editForm.email" dir="ltr" type="email" :disabled="shared" data-testid="edit-email" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm disabled:opacity-60" />
          <p v-if="isChanged('email')" class="mt-1 text-xs text-muted-foreground" dir="ltr">Old value: {{ original.email || '—' }}</p>
          <p v-if="editErr.email" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ editErr.email }}</p>
        </div>
        <div>
          <label class="mb-1 flex items-center justify-between text-xs font-medium"><span>Phone</span><button v-if="isChanged('phone')" type="button" class="text-primary hover:underline" @click="resetField('phone')">Reset</button></label>
          <input v-model="editForm.phone" dir="ltr" type="text" inputmode="numeric" maxlength="11" placeholder="01xxxxxxxxx" :disabled="shared" data-testid="edit-phone" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm disabled:opacity-60" @input="editForm.phone = editForm.phone.replace(/\D/g, '').slice(0, 11)" />
          <p v-if="isChanged('phone')" class="mt-1 text-xs text-muted-foreground" dir="ltr">Old value: {{ original.phone || '—' }}</p>
          <p v-if="editErr.phone" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ editErr.phone }}</p>
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium">New password <span class="font-normal text-muted-foreground">(leave empty to keep)</span></label>
          <div class="pw relative" dir="ltr">
            <input v-model="editForm.password" dir="ltr" :type="showEditPw ? 'text' : 'password'" autocomplete="new-password" :disabled="shared" data-testid="edit-password" class="w-full rounded-md border border-border bg-background py-1.5 ps-2 pe-9 text-sm disabled:opacity-60" />
            <button type="button" class="absolute inset-y-0 end-0 flex w-9 items-center justify-center text-muted-foreground hover:text-foreground" :aria-label="showEditPw ? 'Hide password' : 'Show password'"  @click="showEditPw = !showEditPw">
          <svg v-if="!showEditPw" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></svg>
          <svg v-else xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22" /></svg>
        </button>
          </div>
          <p v-if="editErr.password" class="panel-danger mt-1 !px-2 !py-1.5 text-xs">{{ editErr.password }}</p>
        </div>
      </div>
      <p v-if="!shared" class="text-xs text-muted-foreground">Name, email, phone and password belong to the person's account, so they change in every store this person is linked to.</p>
      <PermissionFields :form="editForm" :permissions="merchantPermissions" :roles="roles" />
      <label class="flex items-center gap-2 text-xs"><input v-model="editForm.suspended" type="checkbox" /> Suspended (cannot sign in to this store)</label>
      <p v-if="editForm.errors.role" class="panel-danger !px-2 !py-1.5 text-xs">{{ editForm.errors.role }}</p>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" data-testid="staff-edit-save" class="rounded-md bg-primary px-3 py-1.5 text-xs text-primary-foreground disabled:opacity-50" :disabled="editForm.processing" @click="askSave(false)">Save</button>
          <button type="button" data-testid="staff-edit-save-stay" class="rounded-md border border-border px-3 py-1.5 text-xs disabled:opacity-50" :disabled="editForm.processing" @click="askSave(true)">Save and stay</button>
          <button type="button" class="rounded-md border border-border px-3 py-1.5 text-xs" @click="goTab('team')">Cancel</button>
          <span v-if="editTried && Object.keys(editErr).length" class="text-xs text-destructive">Fix the fields marked above first.</span>
          <span v-else-if="saved" role="status" class="chip chip-positive">Saved</span>
        </div>
        <button v-if="editingMember.role !== 'super_admin'" type="button" data-testid="staff-unlink" class="rounded-md border border-destructive/40 px-3 py-1.5 text-xs text-destructive hover:bg-destructive/10" @click="confirmUnlink = true">Unlink from this store</button>
      </div>
    </div>

    <!-- Confirmations (allowed as popups: they only confirm) -->
    <div v-if="confirmChanges" class="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4" @click.self="confirmChanges = null" data-testid="staff-changes-dialog">
      <div class="w-full max-w-lg rounded-xl border-2 border-amber-500 bg-card p-5 space-y-3 max-h-[85vh] overflow-y-auto">
        <p class="font-semibold">Confirm changes ({{ confirmChanges.list.length }})</p>
        <ul class="space-y-2 text-sm">
          <li v-for="c in confirmChanges.list" :key="c.label" class="rounded-lg border border-border p-2">
            <div class="font-medium">{{ c.label }}</div>
            <div class="text-xs text-muted-foreground" dir="auto">{{ c.from }} → <span class="text-foreground">{{ c.to }}</span></div>
          </li>
        </ul>
        <p v-if="!confirmChanges.list.length" class="text-sm text-muted-foreground">Nothing changed.</p>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-md border border-border px-3 py-1.5 text-xs" @click="confirmChanges = null">Back</button>
          <button type="button" data-testid="staff-changes-confirm" class="rounded-md bg-primary px-3 py-1.5 text-xs text-primary-foreground disabled:opacity-50" :disabled="!confirmChanges.list.length" @click="saveEdit(confirmChanges.stay)">Confirm and save</button>
        </div>
      </div>
    </div>
    <div v-if="confirmUnlink && editingMember" class="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4" @click.self="confirmUnlink = false" data-testid="staff-unlink-dialog">
      <div class="w-full max-w-md rounded-xl border-2 border-amber-500 bg-card p-5 space-y-3">
        <p class="font-semibold">Unlink {{ editingMember.name || editingMember.email }}?</p>
        <p class="text-sm text-muted-foreground">They lose access to this store only. Their account stays and can be linked again.</p>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-md border border-border px-3 py-1.5 text-xs" @click="confirmUnlink = false">Cancel</button>
          <button type="button" data-testid="staff-unlink-confirm" class="rounded-md bg-destructive px-3 py-1.5 text-xs text-white" @click="unlink">Unlink</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import PermissionFields from './StoreStaffPermissionFields.vue';

const props = defineProps({
  storeId: { type: Number, required: true },
  staff: { type: Array, default: () => [] },
  merchantPermissions: { type: Array, default: () => [] },
  log: { type: Array, default: () => [] },
  canManage: { type: Boolean, default: false },
});

const qs = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : new URLSearchParams();
const wanted = qs.get('tab');
const valid = (t) => ['team', 'roles', 'activity'].includes(t) || (props.canManage && ['add', 'edit'].includes(t));
const tab = ref(valid(wanted) ? wanted : 'team');
const tabs = computed(() => [
  { key: 'team', label: 'Team', count: props.staff.length },
  { key: 'roles', label: 'Roles guide' },
  { key: 'activity', label: 'Activity log', count: props.log.length },
  ...(props.canManage ? [{ key: 'add', label: 'Add a person' }] : []),
  ...(tab.value === 'edit' ? [{ key: 'edit', label: 'Edit person' }] : []),
]);
/** The tab (and the person being edited) live in the address, so a reload or a shared link lands in the same place. */
function syncUrl() {
  if (typeof window === 'undefined') return;
  const u = new URL(window.location.href);
  if (tab.value === 'team') { u.searchParams.delete('tab'); u.searchParams.delete('user'); }
  else { u.searchParams.set('tab', tab.value); if (tab.value === 'edit' && editingId.value) u.searchParams.set('user', editingId.value); else u.searchParams.delete('user'); }
  window.history.replaceState(window.history.state, '', u);
}
function goTab(k) { tab.value = k; if (k !== 'edit') editingId.value = null; saved.value = false; syncUrl(); }

const roles = [
  { value: 'super_admin', label: 'Super admin (مدير المتجر الأعلى) — everything, one per store' },
  { value: 'owner', label: 'Owner (مالك) — all operations' },
  { value: 'manager', label: 'Manager (مدير) — all operations' },
  { value: 'staff', label: 'Staff (موظف) — only what is ticked' },
];
const roleGuide = computed(() => roles.map((r) => ({
  value: r.value,
  note: r.label.split('—')[1]?.trim() || '',
  keys: r.value === 'staff' ? ['products.view', 'orders.view'] : props.merchantPermissions.map((p) => p.key).filter((k) => r.value === 'super_admin' || k !== 'staff.manage'),
})));
const actionLabel = (a) => ({ linked: 'Added', updated: 'Changed', unlinked: 'Unlinked' }[a] || a);
const actionChip = (a) => ({ linked: 'chip-positive', updated: 'chip-info', unlinked: 'chip-negative' }[a] || 'chip-neutral');
function describe(l) {
  if (l.action !== 'updated' || !l.old || !l.new) return l.new ? `${roleLabel(l.new.role)} · ${l.new.permissions?.length ?? 0} permissions` : '';
  const out = [];
  for (const f of ['name', 'email', 'phone']) if ((l.old[f] ?? '') !== (l.new[f] ?? '')) out.push(`${f} ${l.old[f] || '—'} → ${l.new[f] || '—'}`);
  if (l.new.password_changed) out.push('password changed');
  if (l.old.role !== l.new.role) out.push(`role ${roleLabel(l.old.role)} → ${roleLabel(l.new.role)}`);
  if (l.old.status !== l.new.status) out.push(`status ${l.old.status} → ${l.new.status}`);
  const added = (l.new.permissions || []).filter((k) => !(l.old.permissions || []).includes(k));
  const removed = (l.old.permissions || []).filter((k) => !(l.new.permissions || []).includes(k));
  if (added.length) out.push(`+ ${added.map(permLabel).join(', ')}`);
  if (removed.length) out.push(`− ${removed.map(permLabel).join(', ')}`);
  return out.join(' · ');
}
const roleLabel = (r) => ({ super_admin: 'Super admin', owner: 'Owner', manager: 'Manager', staff: 'Staff' }[r] || r);
const roleChip = (r) => (r === 'super_admin' ? 'chip-accent' : r === 'staff' ? 'chip-neutral' : 'chip-info');
const permLabel = (k) => props.merchantPermissions.find((p) => p.key === k)?.en || k;
const hasSuper = computed(() => props.staff.some((m) => m.role === 'super_admin' && m.status === 'active'));

const defaultsFor = (role) => (role === 'staff' ? ['products.view', 'orders.view'] : props.merchantPermissions.map((p) => p.key).filter((k) => role === 'super_admin' || k !== 'staff.manage'));

const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const showPw = ref(false);
const addForm = useForm({ email: '', name: '', phone: '', password: '', role: 'staff', permissions: ['products.view', 'orders.view'], replace_super_admin: false });
const addTried = ref(false);
const emailKnown = computed(() => props.staff.some((m) => (m.email || '').toLowerCase() === addForm.email.trim().toLowerCase()));
/** Same rules as the server, checked in the browser first; the server answer shows under the field too. */
const addErr = computed(() => {
  const e = {};
  const f = addForm;
  if (addTried.value) {
    if (!emailRe.test(f.email.trim())) e.email = 'Enter a valid email address.';
    else if (emailKnown.value) e.email = 'This person is already linked to this store. Edit them in the list.';
    if (!emailKnown.value && f.name.trim() === '') e.name = 'The name is required for a new account.';
    if (!emailKnown.value && f.password.length < 6) e.password = 'At least 6 characters.';
  }
  if (f.phone !== '' && !/^01\d{9}$/.test(f.phone)) e.phone = 'The phone must be 11 digits and start with 01.';
  if (f.password !== '' && f.password.length < 6) e.password = 'At least 6 characters.';
  for (const k of ['email', 'name', 'phone', 'password']) if (!e[k] && f.errors[k]) e[k] = f.errors[k];
  return e;
});
const base = () => `/admin/store/${props.storeId}/staff`;

function add(stay) {
  addTried.value = true;
  const typed = { ...addErr.value };
  if (Object.keys(typed).some((k) => !addForm.errors[k] || typed[k] !== addForm.errors[k])) return;
  const email = addForm.email.trim().toLowerCase();
  addForm.post(base(), {
    preserveScroll: true,
    onSuccess: () => {
      addForm.reset();
      addTried.value = false;
      const m = props.staff.find((x) => (x.email || '').toLowerCase() === email);
      if (stay && m) { startEdit(m); saved.value = true; } else goTab('team');
    },
  });
}

const editingId = ref(null);
const saved = ref(false);
const showEditPw = ref(false);
const editTried = ref(false);
const confirmChanges = ref(null);
const confirmUnlink = ref(false);
const original = ref({});
const editForm = useForm({ name: '', email: '', phone: '', password: '', role: 'staff', permissions: [], suspended: false, replace_super_admin: false });
const editingMember = computed(() => props.staff.find((m) => m.user_id === editingId.value) || null);
const shared = computed(() => !!editingMember.value?.shared);
function startEdit(m) {
  editingId.value = m.user_id;
  showEditPw.value = false;
  editTried.value = false;
  saved.value = false;
  confirmChanges.value = null;
  editForm.clearErrors();
  fill(m);
  tab.value = 'edit';
  syncUrl();
}
function fill(m) {
  editForm.name = m.name || '';
  editForm.email = m.email || '';
  editForm.phone = m.phone || '';
  editForm.password = '';
  editForm.role = m.role;
  editForm.permissions = m.permissions.length || m.role === 'staff' ? [...m.permissions] : defaultsFor(m.role);
  editForm.suspended = m.status !== 'active';
  editForm.replace_super_admin = false;
  original.value = { name: editForm.name, email: editForm.email, phone: editForm.phone, role: editForm.role, suspended: editForm.suspended, permissions: [...editForm.permissions] };
}
const isChanged = (k) => (editForm[k] ?? '') !== (original.value[k] ?? '');
const resetField = (k) => { editForm[k] = original.value[k]; };
const editErr = computed(() => {
  const e = {};
  const f = editForm;
  if (editTried.value) {
    if (f.name.trim() === '') e.name = 'The name is required.';
    if (!emailRe.test(f.email.trim())) e.email = 'Enter a valid email address.';
  }
  if (f.phone !== '' && !/^01\d{9}$/.test(f.phone)) e.phone = 'The phone must be 11 digits and start with 01.';
  if (f.password !== '' && f.password.length < 6) e.password = 'At least 6 characters.';
  for (const k of ['name', 'email', 'phone', 'password']) if (!e[k] && f.errors[k]) e[k] = f.errors[k];
  return e;
});
const sameList = (a, b) => [...a].sort().join() === [...b].sort().join();
function changeList() {
  const o = original.value;
  const f = editForm;
  const out = [];
  for (const [k, label] of [['name', 'Name'], ['email', 'Email'], ['phone', 'Phone']]) if ((f[k] ?? '') !== (o[k] ?? '')) out.push({ label, from: o[k] || '—', to: f[k] || '—' });
  if (f.password) out.push({ label: 'Password', from: '••••••', to: 'a new password' });
  if (f.role !== o.role) out.push({ label: 'Role', from: roleLabel(o.role), to: roleLabel(f.role) });
  if (f.suspended !== o.suspended) out.push({ label: 'Status', from: o.suspended ? 'Suspended' : 'Active', to: f.suspended ? 'Suspended' : 'Active' });
  if (f.role !== 'super_admin' && !sameList(f.permissions, o.permissions)) {
    const add = f.permissions.filter((k) => !o.permissions.includes(k)).map(permLabel);
    const del = o.permissions.filter((k) => !f.permissions.includes(k)).map(permLabel);
    out.push({ label: 'Permissions', from: del.length ? `− ${del.join(', ')}` : '—', to: add.length ? `+ ${add.join(', ')}` : '—' });
  }
  return out;
}
function askSave(stay) {
  editTried.value = true;
  if (Object.keys(editErr.value).some((k) => !editForm.errors[k] || editErr.value[k] !== editForm.errors[k])) return;
  confirmChanges.value = { stay, list: changeList() };
}
function saveEdit(stay) {
  const id = editingId.value;
  confirmChanges.value = null;
  editForm
    .transform((d) => ({ name: d.name, email: d.email, phone: d.phone, password: d.password, role: d.role, status: d.suspended ? 'suspended' : 'active', permissions: d.permissions, replace_super_admin: d.replace_super_admin }))
    .put(`${base()}/${id}`, {
      preserveScroll: true,
      onSuccess: () => {
        const m = props.staff.find((x) => x.user_id === id);
        if (stay && m) { fill(m); saved.value = true; } else goTab('team');
      },
    });
}
function unlink() {
  const id = editingId.value;
  confirmUnlink.value = false;
  router.delete(`${base()}/${id}`, { preserveScroll: true, onSuccess: () => goTab('team') });
}
if (tab.value === 'edit') {
  const m = props.staff.find((x) => String(x.user_id) === qs.get('user'));
  if (m) startEdit(m); else tab.value = 'team';
}
</script>
