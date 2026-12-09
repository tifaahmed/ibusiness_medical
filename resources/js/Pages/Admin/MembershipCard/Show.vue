<template>
  <AppLayout>
    <div class="p-3 sm:p-4 md:p-6 space-y-4">
      <!-- Header -->
      <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold">
            {{ card.batch_name || `Batch #${card.id}` }}
          </h1>
          <div class="text-xs text-muted-foreground mt-1">
            {{ card.quantity }} cards · numbers
            <span class="font-mono">{{ card.start_number }}</span>
            –
            <span class="font-mono">{{ card.end_number }}</span>
            · created by {{ card.creator?.name || '—' }} on {{ card.created_at }}
          </div>
          <div v-if="card.prefix || card.display_prefix || card.display_groups" class="text-xs text-muted-foreground mt-0.5">
            <template v-if="card.prefix">
              stored prefix: <span class="font-mono font-medium">{{ card.prefix }}</span>
            </template>
            <template v-if="card.prefix && (card.display_prefix || card.display_groups)"> · </template>
            <template v-if="card.display_prefix">
              display prefix (printed only): <span class="font-mono font-medium">{{ card.display_prefix }}</span>
            </template>
            <template v-if="card.display_prefix && card.display_groups"> · </template>
            <template v-if="card.display_groups">
              number grouping (printed only): <span class="font-mono font-medium">{{ card.display_groups }}</span>
            </template>
          </div>
        </div>
        <div class="flex gap-2 flex-wrap">
          <button
            v-if="card.has_pdf"
            type="button"
            data-testid="preview-stored"
            @click="openStoredPreview"
            class="inline-flex items-center gap-1.5 rounded-md h-9 px-3 text-sm bg-blue-600 text-white hover:bg-blue-700"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
            Preview PDF (whole batch, as saved)
          </button>
          <Link
            :href="route('admin.membership-card-patches.print-pages', { card: card.id, mode: 'mirror' })"
            data-testid="print-pages"
            class="inline-flex items-center gap-1.5 rounded-md h-9 px-3 text-sm bg-fuchsia-600 text-white hover:bg-fuchsia-700"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print
          </Link>
          <div class="relative inline-block" data-testid="excel-menu">
            <button
              type="button"
              data-testid="download-excel"
              @click="excelOpen = !excelOpen"
              class="inline-flex items-center gap-1.5 rounded-md h-9 px-3 text-sm bg-teal-600 text-white hover:bg-teal-700"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              Export
              <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div v-if="excelOpen" class="absolute z-50 mt-1 w-96 max-w-[90vw] rounded-md border border-border bg-popover text-popover-foreground shadow-2xl p-3 space-y-3 end-0">
              <div>
                <div class="text-[11px] font-semibold uppercase text-muted-foreground mb-1.5">Include</div>
                <div class="grid grid-cols-2 gap-1">
                  <button type="button" @click="excelFamily = false" :class="excelFamily ? 'border-border bg-background text-foreground' : 'border-primary bg-primary text-primary-foreground'" class="text-xs px-2 py-1.5 rounded border font-medium">Members</button>
                  <button type="button" @click="excelFamily = true" :class="excelFamily ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground'" class="text-xs px-2 py-1.5 rounded border font-medium">+ Family</button>
                </div>
              </div>
              <div>
                <div class="text-[11px] font-semibold uppercase text-muted-foreground mb-1.5">Split into files of</div>
                <div class="grid grid-cols-5 gap-1 mb-1.5">
                  <button v-for="opt in [0, 100, 200, 300, 500]" :key="opt" type="button" @click="excelChunk = opt" :class="excelChunk === opt ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground'" class="text-[11px] px-1 py-1.5 rounded border font-medium">{{ opt === 0 ? 'None' : opt }}</button>
                </div>
                <div class="flex items-center gap-2">
                  <span class="text-[11px] text-muted-foreground whitespace-nowrap">Custom:</span>
                  <input type="number" min="1" step="1" v-model.number="excelChunk" placeholder="rows / file" class="flex-1 h-7 px-2 text-xs rounded border border-input bg-background text-foreground focus:outline-none focus:ring-1 focus:ring-primary" />
                </div>
              </div>
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-[11px] font-semibold uppercase text-muted-foreground">Columns</span>
                  <button type="button" @click="excelColumns = excelAllSelected ? [] : excelColumnOptions.map(c => c.key)" class="text-[10px] text-muted-foreground hover:text-foreground underline">{{ excelAllSelected ? 'Deselect all' : 'Select all' }}</button>
                </div>
                <div class="max-h-56 overflow-y-auto grid grid-cols-2 gap-x-2 gap-y-0.5">
                  <label v-for="col in excelColumnOptions" :key="col.key" class="flex items-center gap-1.5 py-0.5 cursor-pointer">
                    <input type="checkbox" :value="col.key" v-model="excelColumns" class="h-3 w-3 rounded border-border accent-primary" />
                    <span class="text-[11px] text-foreground truncate">{{ col.label }}</span>
                  </label>
                </div>
              </div>
              <div class="pt-2 border-t border-border">
                <a :href="excelUrl" @click="excelOpen = false" class="block w-full text-center bg-primary text-primary-foreground rounded-md px-3 py-2 text-xs font-semibold hover:bg-primary/90 btn-golden">{{ excelChunk > 0 ? 'Download ZIP' : 'Download Excel' }}</a>
              </div>
            </div>
          </div>
          <Link
            :href="route('admin.membership-card-patches.sheet', card.id)"
            class="inline-flex items-center gap-1.5 rounded-md h-9 px-3 text-sm bg-emerald-600 text-white hover:bg-emerald-700"
            data-testid="open-sheet-editor"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 3v18"/><path d="M3 9h18"/><path d="M3 15h18"/></svg>
            Edit the print sheet
          </Link>
          <Link :href="route('admin.membership-card-patches.list')" class="inline-flex items-center gap-1.5 rounded-md h-9 px-3 text-sm border border-border hover:bg-muted">
            ← Back
          </Link>
          <button
            type="button"
            @click="confirmDelete"
            class="inline-flex items-center gap-1.5 rounded-md h-9 px-3 text-sm bg-red-600 text-white hover:bg-red-700 cursor-pointer"
          >
            Delete batch
          </button>
        </div>
      </div>

      <!-- Memberships table -->
      <div class="rounded-xl border border-border bg-card overflow-hidden">
        <div class="px-3 py-2 border-b border-border flex flex-col sm:flex-row sm:items-center gap-2">
          <div class="text-sm font-medium">
            Memberships in this batch
            ({{ filteredMemberships.length }}<template v-if="filteredMemberships.length !== card.memberships.length"> of {{ card.memberships.length }}</template>)
          </div>
          <div class="flex flex-wrap items-center gap-2 text-xs" data-testid="card-selection">
            <span class="rounded-md border border-border px-2 py-1 tabular-nums" data-testid="selected-count">{{ selectedMemberships.length }} / {{ card.memberships.length }} selected · {{ sheetCount }} sheet(s) of {{ perSheet }}</span>
            <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" @click="selectAll">All</button>
            <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" @click="selectNone">None</button>
            <span class="inline-flex items-center gap-1">
              <input v-model.number="firstN" type="number" min="1" :max="card.memberships.length" class="w-16 rounded-md border border-border bg-background px-2 py-1" data-testid="first-n" />
              <button type="button" class="rounded-md border border-border px-2 py-1 hover:bg-muted cursor-pointer" data-testid="select-first" @click="selectFirst">first</button>
            </span>
          </div>
          <div class="ml-auto flex items-center gap-2 w-full sm:w-auto">
            <input
              v-model="numberFilter"
              type="text"
              placeholder="Filter by membership number…"
              class="w-full sm:w-72 rounded-md border border-border bg-background px-3 py-1.5 text-xs font-mono"
            />
            <button
              v-if="numberFilter"
              type="button"
              class="text-xs rounded-md bg-red-600 text-white border border-red-700 hover:bg-red-700 px-2 py-1 transition-colors cursor-pointer"
              @click="numberFilter = ''"
            >
              Clear
            </button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-muted/40">
              <tr>
                <th class="px-3 py-2 text-center font-medium w-10">
                  <input type="checkbox" :checked="allShownSelected" :title="'Tick / untick all shown'" class="h-4 w-4 cursor-pointer" data-testid="select-shown" @change="toggleShown" />
                </th>
                <th class="px-3 py-2 text-left font-medium">#</th>
                <th class="px-3 py-2 text-left font-medium">Code</th>
                <th class="px-3 py-2 text-left font-medium">Member</th>
                <th class="px-3 py-2 text-center font-medium">Family</th>
                <th class="px-3 py-2 text-center font-medium">Completed</th>
                <th class="px-3 py-2 text-center font-medium">Active</th>
                <th class="px-3 py-2 text-center font-medium">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!filteredMemberships.length">
                <td colspan="8" class="px-3 py-6 text-center text-sm text-muted-foreground italic">
                  No memberships match this filter.
                </td>
              </tr>
              <tr v-for="(m, idx) in filteredMemberships" :key="m.id" class="border-t border-border">
                <td class="px-3 py-1.5 text-center">
                  <input type="checkbox" :checked="selected.has(m.id)" class="h-4 w-4 cursor-pointer" :data-testid="'pick-' + m.id" @change="toggleCard(m.id)" />
                </td>
                <td class="px-3 py-1.5 text-muted-foreground">{{ idx + 1 }}</td>
                <td class="px-3 py-1.5 font-mono">{{ m.membership_number }}</td>
                <td class="px-3 py-1.5">{{ m.user?.name || '—' }}</td>
                <td class="px-3 py-1.5 text-center">{{ m.family_members?.length || 0 }}</td>
                <td class="px-3 py-1.5 text-center">
                  <span :class="[
                    'inline-block rounded px-1.5 py-0.5 text-xs',
                    m.completed_at ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white',
                  ]">{{ m.completed_at ? 'Yes' : 'No' }}</span>
                </td>
                <td class="px-3 py-1.5 text-center">
                  <span :class="[
                    'inline-block rounded px-1.5 py-0.5 text-xs',
                    m.is_active ? 'bg-emerald-500 text-white' : 'bg-gray-500 text-white',
                  ]">{{ m.is_active ? 'Yes' : 'No' }}</span>
                </td>
                <td class="px-3 py-1.5 text-center">
                  <div class="inline-flex items-center gap-2 flex-wrap justify-center">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-md bg-blue-600 text-white border border-blue-700 hover:bg-blue-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer"
                      @click="openDetail(m)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                      View
                    </button>
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-md bg-purple-600 text-white border border-purple-700 hover:bg-purple-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer"
                      @click="openCard(m)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                      Card
                    </button>
                    <Link
                      v-if="m.is_unissued"
                      :href="route('admin.user.membership.create', { membership_number: m.membership_number })"
                      class="inline-flex items-center gap-1 rounded-md bg-emerald-600 text-white border border-emerald-700 hover:bg-emerald-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors"
                      :data-testid="'add-' + m.membership_number"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                      Add
                    </Link>
                    <Link
                      v-else-if="m.user?.slug"
                      :href="route('admin.user.membership.edit', m.user.slug)"
                      class="inline-flex items-center gap-1 rounded-md bg-emerald-600 text-white border border-emerald-700 hover:bg-emerald-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                      Edit
                    </Link>
                    <span
                      v-else
                      class="inline-flex items-center gap-1 rounded-md bg-slate-400 text-white border border-slate-500 px-2.5 py-1 text-xs font-medium italic cursor-not-allowed opacity-70"
                      title="No user attached to this membership"
                    >
                      Edit
                    </span>
                    <button
                      v-if="m.is_unissued && !m.completed_at && canManageTemplate"
                      type="button"
                      class="inline-flex items-center gap-1 rounded-md bg-red-600 text-white border border-red-700 hover:bg-red-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer"
                      :data-testid="'delete-' + m.membership_number"
                      @click="deleteNumber(m)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Card visuals -->
      <div class="rounded-xl border border-border bg-card p-3 sm:p-4">
        <div class="text-sm font-medium mb-3 flex flex-wrap items-center gap-2">
          <span>Cards preview</span>
          <span v-if="partner" class="text-xs text-muted-foreground">
            · partner: <span class="font-medium">{{ partner.title }}</span>
          </span>
          <label v-if="physicalTemplates.length > 1" class="ms-auto inline-flex items-center gap-2 text-xs text-muted-foreground">
            <span>Card design</span>
            <select
              class="rounded-md border border-border bg-background px-2 py-1 text-xs text-foreground disabled:opacity-60"
              :value="cardTemplate?.id ?? ''"
              :disabled="!canManageTemplate || switchingTemplate"
              @change="switchTemplate($event.target.value)"
            >
              <option v-for="t in physicalTemplates" :key="t.id" :value="t.id">
                {{ t.name }} (#{{ t.id }})
              </option>
            </select>
          </label>
        </div>
        <div v-if="!filteredMemberships.length" class="text-sm text-muted-foreground italic">
          No memberships match this filter.
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 justify-items-center">
          <div v-for="m in filteredMemberships" :key="m.id" class="flex flex-col items-center gap-1.5">
            <button
              type="button"
              class="cursor-zoom-in"
              title="Click to see the card full size"
              @click="zoomed = m"
            >
              <CardPreview
                :membership="printedMembership(m)"
                :partner="effectivePartner"
                :template="cardTemplate"
                :overrides="card.layout_overrides"
                :contact="card.layout_overrides?.contact_text"
              />
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-md bg-blue-600 text-white border border-blue-700 hover:bg-blue-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-wait"
              :disabled="downloadingId === m.id"
              @click="openCardPreview(m)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              {{ downloadingId === m.id ? 'Preparing…' : 'Preview PDF' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Detail modal -->
    <div
      v-if="detail"
      class="fixed inset-0 z-50 flex items-start justify-center bg-black/70 p-4 overflow-y-auto"
      @click.self="detail = null"
    >
      <div class="relative bg-popover text-popover-foreground rounded-xl border border-border w-full max-w-3xl my-8 shadow-2xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-border">
          <h2 class="text-sm font-semibold">
            Membership <span class="font-mono">{{ detail.membership_number }}</span>
          </h2>
          <button type="button" class="text-muted-foreground hover:text-foreground" @click="detail = null">✕</button>
        </div>

        <div class="p-4 space-y-4 text-sm">
          <!-- Member -->
          <section>
            <h3 class="text-xs uppercase font-semibold text-muted-foreground mb-1">Member</h3>
            <div class="grid grid-cols-2 gap-x-4 gap-y-1">
              <div><span class="text-muted-foreground">Name:</span> {{ detail.user?.name || '—' }}</div>
              <div><span class="text-muted-foreground">Email:</span> {{ detail.user?.email || '—' }}</div>
              <div><span class="text-muted-foreground">Phone:</span> {{ detail.user?.phone || '—' }}</div>
              <div><span class="text-muted-foreground">Job title:</span> {{ jobTitleText(detail.job_title) }}</div>
              <div><span class="text-muted-foreground">Slug:</span> <span class="font-mono">{{ detail.slug }}</span></div>
              <div>
                <span class="text-muted-foreground">Public URL:</span>
                <a v-if="detail.public_url" :href="detail.public_url" target="_blank" class="text-blue-600 hover:underline ml-1">open</a>
              </div>
            </div>
          </section>

          <!-- Status -->
          <section>
            <h3 class="text-xs uppercase font-semibold text-muted-foreground mb-1">Status</h3>
            <div class="grid grid-cols-2 gap-x-4 gap-y-1">
              <div><span class="text-muted-foreground">Completed at:</span> {{ detail.completed_at || '—' }}</div>
              <div><span class="text-muted-foreground">Active:</span> {{ detail.is_active ? 'Yes' : 'No' }}</div>
              <div><span class="text-muted-foreground">Visible:</span> {{ detail.is_visible ? 'Yes' : 'No' }}</div>
              <div><span class="text-muted-foreground">Deleted:</span> {{ detail.is_deleted ? 'Yes' : 'No' }}</div>
              <div><span class="text-muted-foreground">Registered:</span> {{ detail.registration_date || '—' }}</div>
              <div><span class="text-muted-foreground">Expires:</span> {{ detail.expiration_date || '—' }}</div>
              <div><span class="text-muted-foreground">Created:</span> {{ detail.created_at || '—' }}</div>
            </div>
          </section>

          <!-- Location / Partner / Company -->
          <section>
            <h3 class="text-xs uppercase font-semibold text-muted-foreground mb-1">Affiliations</h3>
            <div class="grid grid-cols-2 gap-x-4 gap-y-1">
              <div><span class="text-muted-foreground">Partner:</span> {{ detail.partner?.title || '—' }}</div>
              <div><span class="text-muted-foreground">Company:</span> {{ detail.company?.name || '—' }}</div>
              <div><span class="text-muted-foreground">Governorate:</span> {{ detail.governorate?.name || '—' }}</div>
              <div><span class="text-muted-foreground">City:</span> {{ detail.city?.name || '—' }}</div>
            </div>
          </section>

          <!-- What the card's codes encode -->
          <section>
            <h3 class="text-xs uppercase font-semibold text-muted-foreground mb-1">Card codes</h3>
            <CardCodes :membership="printedMembership(detail)" />
          </section>

          <!-- Family -->
          <section>
            <h3 class="text-xs uppercase font-semibold text-muted-foreground mb-1">
              Family members ({{ detail.family_members?.length || 0 }})
            </h3>
            <div v-if="!detail.family_members?.length" class="text-muted-foreground italic">
              No family members.
            </div>
            <div v-else class="overflow-x-auto rounded-md border border-border">
              <table class="w-full text-xs">
                <thead class="bg-muted/40">
                  <tr>
                    <th class="px-2 py-1 text-left font-medium">Name</th>
                    <th class="px-2 py-1 text-left font-medium">Relationship</th>
                    <th class="px-2 py-1 text-left font-medium">Date of birth</th>
                    <th class="px-2 py-1 text-left font-medium">Phone</th>
                    <th class="px-2 py-1 text-left font-medium">Email</th>
                    <th class="px-2 py-1 text-center font-medium">Active</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="f in detail.family_members" :key="f.id" class="border-t border-border">
                    <td class="px-2 py-1">{{ f.name }}</td>
                    <td class="px-2 py-1 capitalize">{{ f.relationship || '—' }}</td>
                    <td class="px-2 py-1">{{ f.date_of_birth || '—' }}</td>
                    <td class="px-2 py-1">{{ f.phone || '—' }}</td>
                    <td class="px-2 py-1">{{ f.email || '—' }}</td>
                    <td class="px-2 py-1 text-center">{{ f.is_active ? 'Yes' : 'No' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <div class="px-4 py-3 border-t border-border flex justify-end">
          <button
            type="button"
            class="rounded-md h-9 px-3 text-sm border border-border hover:bg-muted"
            @click="detail = null"
          >
            Close
          </button>
        </div>
      </div>
    </div>

    <!-- Card modal -->
    <div
      v-if="cardModal"
      class="fixed inset-0 z-50 flex items-start justify-center bg-black/70 p-4 overflow-y-auto"
      @click.self="cardModal = null"
    >
      <div class="relative bg-popover text-popover-foreground rounded-xl border border-border w-full max-w-2xl my-8 shadow-2xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-border">
          <h2 class="text-sm font-semibold">
            Card <span class="font-mono">{{ cardModal.membership_number }}</span>
          </h2>
          <button type="button" class="text-muted-foreground hover:text-foreground" @click="cardModal = null">✕</button>
        </div>

        <div class="p-4 flex flex-col items-center gap-4">
          <button
            type="button"
            class="cursor-zoom-in"
            title="Click to see the card full size"
            @click="zoomed = cardModal"
          >
            <CardPreview
              :membership="printedMembership(cardModal)"
              :partner="effectivePartner"
              :template="cardTemplate"
              :overrides="card.layout_overrides"
              :contact="card.layout_overrides?.contact_text"
            />
          </button>
          <p class="-mt-2 text-[11px] text-muted-foreground">Click the card to see it full size.</p>

          <div class="w-full">
            <CardCodes :membership="printedMembership(cardModal)" />
          </div>

          <div class="flex flex-wrap items-center justify-center gap-2">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 text-white border border-blue-700 hover:bg-blue-700 px-3 py-1.5 text-xs font-medium shadow-sm transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-wait"
              :disabled="downloadingId === cardModal.id"
              @click="openCardPreview(cardModal)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              {{ downloadingId === cardModal.id ? 'Preparing…' : 'Preview PDF' }}
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600 text-white border border-emerald-700 hover:bg-emerald-700 px-3 py-1.5 text-xs font-medium shadow-sm transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-wait"
              :disabled="downloadingId === cardModal.id"
              @click="openCardPreview(cardModal, 'png')"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-4.586-4.586a2 2 0 0 0-2.828 0L3 21"/></svg>
              {{ downloadingId === cardModal.id ? 'Preparing…' : 'Preview image (PNG)' }}
            </button>
          </div>
        </div>

        <div class="px-4 py-3 border-t border-border flex justify-end">
          <button
            type="button"
            class="rounded-md h-9 px-3 text-sm border border-border hover:bg-muted"
            @click="cardModal = null"
          >
            Close
          </button>
        </div>
      </div>
    </div>

    <!-- Full-size card. Sits above the card modal it can be opened from, so
         closing it drops back to that modal rather than out of both. -->
    <div
      v-if="zoomed"
      class="fixed inset-0 z-[60] flex flex-col items-center justify-center gap-3 bg-black/85 p-4"
      @click.self="zoomed = null"
    >
      <!-- Sized so the whole card fits the viewport: the card's own aspect
           ratio turns a height limit into a width one. -->
      <div class="flex flex-col gap-3" :style="{ width: 'min(1400px, 92vw, 120vh)' }" @click.self="zoomed = null">
        <div class="flex items-center justify-between gap-3">
          <h2 class="text-sm font-semibold text-white">
            Card <span class="font-mono">{{ printedMembership(zoomed).membership_number }}</span>
          </h2>
          <button
            type="button"
            class="rounded-md border border-white/30 px-2 py-1 text-xs text-white hover:bg-white/10 cursor-pointer"
            @click="zoomed = null"
          >
            Close ✕
          </button>
        </div>

        <CardPreview
          :membership="printedMembership(zoomed)"
          :partner="effectivePartner"
          :template="cardTemplate"
          :overrides="card.layout_overrides"
          :contact="card.layout_overrides?.contact_text"
          display-width="100%"
        />

        <div class="bg-popover text-popover-foreground rounded-md">
          <CardCodes :membership="printedMembership(zoomed)" />
        </div>
      </div>
    </div>
    <div v-if="preview" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-3" data-testid="pdf-preview" @click.self="closePreview">
      <div class="w-full max-w-4xl max-h-[95vh] flex flex-col rounded-xl bg-card text-card-foreground shadow-xl">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-border">
          <h2 class="text-sm font-semibold truncate">{{ preview.title }}</h2>
          <button type="button" class="text-muted-foreground hover:text-foreground" @click="closePreview">✕</button>
        </div>
        <p class="px-4 pt-3 text-xs text-muted-foreground">
          <template v-if="preview.saved">The saved file, made when this batch was created. It can differ from the current design.</template>
          <template v-else>This is how the file will look now, with the current design and sheet layout. Nothing is downloaded until you press Download.</template>
        </p>
        <div class="flex-1 min-h-0 p-3 overflow-auto">
          <img v-if="preview.kind === 'png'" :src="preview.url" alt="" class="mx-auto max-w-full h-auto" />
          <iframe v-else :src="preview.url" title="PDF preview" class="w-full h-[70vh] rounded-md border border-border bg-white"></iframe>
        </div>
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-t border-border">
          <span v-if="buildingBack" class="text-xs text-muted-foreground">Preparing… {{ backProgress }}%</span>
          <template v-if="preview.mode">
            <label v-if="physicalTemplates.length > 1 && canManageTemplate" class="inline-flex items-center gap-2 text-xs text-muted-foreground">
              <span>Card design of this batch</span>
              <select
                data-testid="preview-template"
                class="rounded-md border border-border bg-background px-2 py-1 text-xs text-foreground disabled:opacity-60"
                :value="cardTemplate?.id ?? ''"
                :disabled="switchingTemplate || !!buildingBack"
                @change="switchTemplate($event.target.value)"
              >
                <option v-for="t in physicalTemplates" :key="t.id" :value="t.id">{{ t.name }} (#{{ t.id }})</option>
              </select>
            </label>
            <Link :href="route('admin.membership-card-patches.sheet', card.id)" class="inline-flex h-9 items-center rounded-md border border-border px-3 text-xs hover:bg-muted">
              Edit the sheet layout (applies to every batch)
            </Link>
          </template>
          <div class="ms-auto flex gap-2">
            <button type="button" class="h-9 rounded-md border border-border px-3 text-sm hover:bg-muted cursor-pointer" @click="closePreview">Close</button>
            <button type="button" data-testid="preview-download" class="h-9 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 cursor-pointer" @click="downloadPreview">
              Download {{ preview.filename }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { jsPDF } from 'jspdf';
import { AppLayout } from '@/Pages/Admin/Layout/Layout.js';
import CardPreview from './_components/CardPreview.vue';
import CardCodes from './_components/CardCodes.vue';
import { cardPrintedNumber, renderCardCanvas } from './_components/cardRenderer.js';
import { buildBackPdf, sheetLayout } from './_components/PdfBuilder.js';

const excelOpen = ref(false);
const excelFamily = ref(false);
const excelChunk = ref(0);
const excelColumnOptions = [
  { key: 'index', label: '#' }, { key: 'name', label: 'Name' }, { key: 'email', label: 'Email' }, { key: 'phone', label: 'Phone' },
  { key: 'membership_number', label: 'Membership No.' }, { key: 'national_id', label: 'National ID' }, { key: 'status', label: 'Status' },
  { key: 'visibility', label: 'Visibility' }, { key: 'job_title', label: 'Job Title' }, { key: 'company', label: 'Company' },
  { key: 'partner', label: 'Partner' }, { key: 'sales', label: 'Sales' }, { key: 'governorate', label: 'Governorate' }, { key: 'city', label: 'City' },
  { key: 'registration_date', label: 'Reg. Date' }, { key: 'created_at', label: 'Created At' }, { key: 'updated_at', label: 'Updated At' },
  { key: 'family_members', label: 'Family Members' }, { key: 'last_active_history', label: 'Last Activation' }, { key: 'creator', label: 'Created By' },
];
const excelColumns = ref(excelColumnOptions.map(c => c.key));
const excelAllSelected = computed(() => excelColumns.value.length === excelColumnOptions.length);
const excelUrl = computed(() => {
  const q = new URLSearchParams();
  if (excelFamily.value) q.set('include_family', 1);
  if (excelChunk.value > 0) q.set('chunk_size', excelChunk.value);
  if (excelColumns.value.length < excelColumnOptions.length) q.set('columns', excelColumns.value.join(','));
  const qs = q.toString();
  return route('admin.membership-card-patches.excel', props.card.id) + (qs ? `?${qs}` : '');
});

const props = defineProps({
  card: { type: Object, required: true },
  partner: { type: Object, default: null },
  cardTemplate: { type: Object, default: null },
  /** Every physical card design this batch can be printed with. */
  physicalTemplates: { type: Array, default: () => [] },
  /** Whether this viewer may change the batch's design (same rights as creating a batch). */
  canManageTemplate: { type: Boolean, default: false },
  /** Printed card size from the project settings (cm). */
  cardPrint: { type: Object, default: () => ({ width: 8.5, height: 5.5, back_width: 8, back_height: 5 }) },
});

// If a per-batch logo override was uploaded at creation, prefer it over the
// partner's stored logo so the show page mirrors the saved PDF exactly.
const effectivePartner = computed(() => {
  const override = props.card?.partner_logo_url;
  if (override) {
    return { ...(props.partner || {}), image: override };
  }
  return props.partner;
});

const batchPdfDownloadName = computed(() => {
  const raw = props.card?.batch_name?.trim() || `batch-${props.card?.id}`;
  const safe = raw.replace(/[^A-Za-z0-9_-]+/g, '_').replace(/^_+|_+$/g, '') || `batch-${props.card?.id}`;
  return `${safe}.pdf`;
});

const switchingTemplate = ref(false);
function switchTemplate(id) {
  const next = Number(id);
  if (!next || next === props.cardTemplate?.id) return;
  switchingTemplate.value = true;
  router.post(
    route('admin.membership-card-patches.template.update', props.card.id),
    { card_template_id: next },
    {
      preserveScroll: true,
      onFinish: () => { switchingTemplate.value = false; },
    },
  );
}

function deleteNumber(m) {
  if (!confirm(`Delete card ${m.membership_number} from this batch? Nobody holds it yet; only the number leaves the batch.`)) return;
  router.delete(route('admin.membership-card-patches.numbers.destroy', props.card.id), { data: { number: m.membership_number }, preserveScroll: true });
}

function confirmDelete() {
  if (!confirm(`Delete batch "${props.card.batch_name || `#${props.card.id}`}"? The ${props.card.memberships.length} generated memberships will stay; only the batch row + PDF will be removed.`)) return;
  router.delete(route('admin.membership-card-patches.destroy', props.card.id));
}

const detail = ref(null);
function openDetail(m) {
  detail.value = m;
}

function jobTitleText(jt) {
  if (!jt) return '—';
  if (typeof jt === 'string') return jt;
  // Spatie translatable: an object like { en: '...', ar: '...' }
  return jt.en || jt.ar || Object.values(jt)[0] || '—';
}

// Which cards go into the PDF you build. Everything starts selected; untick (or pick the first N) BEFORE downloading,
// e.g. 8 or 10 of an 11-card batch. The batch's saved PDF below is one fixed file and always holds the whole batch.
const selected = ref(new Set((props.card?.memberships || []).map((m) => m.id)));
const selectedMemberships = computed(() => (props.card?.memberships || []).filter((m) => selected.value.has(m.id)));
const perSheet = computed(() => sheetLayout(props.cardPrint).perPage);
const sheetCount = computed(() => Math.ceil(selectedMemberships.value.length / perSheet.value));
function toggleCard(id) {
  const next = new Set(selected.value);
  next.has(id) ? next.delete(id) : next.add(id);
  selected.value = next;
}
function selectAll() { selected.value = new Set((props.card?.memberships || []).map((m) => m.id)); }
function selectNone() { selected.value = new Set(); }
const firstN = ref(8);
function selectFirst() {
  const n = Math.max(0, Math.floor(Number(firstN.value) || 0));
  selected.value = new Set((props.card?.memberships || []).slice(0, n).map((m) => m.id));
}
// The ticks of the rows currently shown (a filtered view): all on / all off.
const allShownSelected = computed(() => filteredMemberships.value.length > 0 && filteredMemberships.value.every((m) => selected.value.has(m.id)));
function toggleShown() {
  const next = new Set(selected.value);
  filteredMemberships.value.forEach((m) => (allShownSelected.value ? next.delete(m.id) : next.add(m.id)));
  selected.value = next;
}

const numberFilter = ref('');
const filteredMemberships = computed(() => {
  const q = numberFilter.value.trim().toLowerCase();
  if (!q) return props.card?.memberships || [];
  return (props.card?.memberships || []).filter((m) => {
    const stored = String(m.membership_number || '').toLowerCase();
    // Typing the number the way it reads on the card has to find it too.
    const printed = String(printedMembership(m).membership_number).toLowerCase();
    return stored.includes(q) || printed.includes(q);
  });
});

function printedMembership(m) {
  return {
    ...m,
    membership_number: cardPrintedNumber(m.membership_number, {
      displayPrefix: props.card?.display_prefix,
      groups: props.card?.display_groups,
    }),
    // The prefix and the dashes are printed, never stored — the bars keep the
    // stored number so a scan still finds the membership.
    stored_number: m.membership_number,
  };
}

const cardModal = ref(null);
function openCard(m) {
  cardModal.value = m;
}

/** The card being shown full size, opened from a preview or the card modal. */
const zoomed = ref(null);

// Escape closes the topmost layer only, so zooming out of a card leaves the
// card modal it was opened from still standing.
function onKeydown(event) {
  if (event.key !== 'Escape') return;
  if (preview.value) closePreview();
  else if (zoomed.value) zoomed.value = null;
  else if (cardModal.value) cardModal.value = null;
  else if (detail.value) detail.value = null;
}
onMounted(() => {
  window.addEventListener('keydown', onKeydown);
  // Arriving from the batch list: show the PDF in the preview popup first; nothing downloads by itself.
  const params = new URLSearchParams(window.location.search);
  const wanted = params.get('download');
  // Old links (?download=mirror, from the batch list) now open the print pages instead of building a PDF here.
  if (['both', 'fronts', 'flipped', 'mirror'].includes(wanted)) router.visit(route('admin.membership-card-patches.print-pages', { card: props.card.id, mode: wanted }), { replace: true });
  if (params.get('preview') === 'stored') openStoredPreview();
});
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

// ---- preview before any download -----------------------------------------------------------------------------------
// Every PDF / PNG is built here first and shown in a popup. Nothing is downloaded until the admin presses Download.
const preview = ref(null); // { title, kind: 'pdf'|'png', url, blob, filename, mode, saved }
const buildingBack = ref(null);
const backProgress = ref(0);
const downloadingId = ref(null);

const MODE_LABEL = { both: 'front & flipped back', fronts: 'fronts', flipped: 'flipped backs', mirror: 'mirror' };
const batchBaseName = computed(() => batchPdfDownloadName.value.replace(/\.pdf$/, ''));

function safeFile(name) {
  return String(name ?? '').replace(/[^A-Za-z0-9_-]+/g, '_').replace(/^_+|_+$/g, '') || 'card';
}

function releasePreview() {
  if (preview.value?.blob && preview.value.url) URL.revokeObjectURL(preview.value.url);
}

function closePreview() {
  releasePreview();
  preview.value = null;
}

function downloadPreview() {
  const p = preview.value;
  if (!p) return;
  const a = document.createElement('a');
  a.href = p.url;
  a.download = p.filename;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
}

// Re-draw the open batch preview when the admin switches the batch's design.
watch(() => props.cardTemplate?.id, () => {
  if (preview.value?.mode) renderBatchPreview(preview.value.mode);
});

// The batch PDF exactly as it would print now: current design, sheet layout and the cards selected.
async function renderBatchPreview(mode) {
  if (buildingBack.value) return;
  if (!selectedMemberships.value.length) { alert('Tick at least one card first.'); return; }
  buildingBack.value = mode;
  backProgress.value = 0;
  try {
    const blob = await buildBackPdf(
      selectedMemberships.value.map(printedMembership),
      effectivePartner.value,
      props.cardTemplate,
      props.cardPrint,
      mode,
      (p) => { backProgress.value = Math.round(p * 100); },
      () => props.card?.layout_overrides ?? null,
      props.card?.layout_overrides?.contact_text ?? null,
    );
    const suffix = { both: '-front-back', mirror: '-mirror', fronts: '-fronts', flipped: '-flipped-backs' }[mode] || '';
    releasePreview();
    preview.value = {
      title: `${batchBaseName.value} · ${MODE_LABEL[mode] || mode}`,
      kind: 'pdf',
      mode,
      saved: false,
      blob,
      url: URL.createObjectURL(blob),
      filename: `${batchBaseName.value}${suffix}.pdf`,
    };
  } catch (e) {
    alert(e?.message || 'Could not build the PDF.');
  } finally {
    buildingBack.value = null;
  }
}

// The PDF stored when the batch was created (the list's old download). Shown as saved, not rebuilt.
function openStoredPreview() {
  if (!props.card?.pdf_url) return;
  releasePreview();
  preview.value = {
    title: `${batchBaseName.value} · saved file`,
    kind: 'pdf',
    mode: null,
    saved: true,
    blob: null,
    url: props.card.pdf_url,
    filename: batchPdfDownloadName.value,
  };
}

// One card as a PDF (the card's size) or a PNG, built the same way the batch is.
async function buildCardBlob(m, kind) {
  const canvas = await renderCardCanvas({
    membership: printedMembership(m),
    partner: effectivePartner.value,
    template: props.cardTemplate,
    overrides: props.card?.layout_overrides ?? null,
    contact: props.card?.layout_overrides?.contact_text ?? null,
  });
  if (kind === 'png') {
    return new Promise((resolve, reject) => canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('Could not render the card'))), 'image/png'));
  }
  const pdf = new jsPDF({ unit: 'cm', format: [props.cardPrint.width, props.cardPrint.height], orientation: 'landscape' });
  pdf.addImage(canvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, props.cardPrint.width, props.cardPrint.height, undefined, 'FAST');
  return pdf.output('blob');
}

async function openCardPreview(m, kind = 'pdf') {
  if (downloadingId.value) return;
  downloadingId.value = m.id;
  try {
    const blob = await buildCardBlob(m, kind);
    releasePreview();
    preview.value = {
      title: `Card ${m.membership_number}`,
      kind,
      mode: null,
      saved: false,
      blob,
      url: URL.createObjectURL(blob),
      filename: `${safeFile(m.membership_number ?? `card-${m.id}`)}.${kind === 'png' ? 'png' : 'pdf'}`,
    };
  } catch (e) {
    alert(e?.message || 'Could not build the card.');
  } finally {
    downloadingId.value = null;
  }
}
</script>
