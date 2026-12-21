<template>
  <div class="space-y-4">
    <!-- User Information Card -->
    <div class="bg-card text-card-foreground flex flex-col gap-4 rounded-xl border border-border py-4 shadow-sm">
      <div class="py-2 px-6">
        <div class="title-golden leading-none font-semibold">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="title-icon">
            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          {{ t.member?.personal_information || 'Personal Information' }}
        </div>
      </div>
      <div class="px-6">
        <div class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
            <FormInput
              v-model="memberStore.form.name"
              :label="t.common?.name || 'Name'"
              :error="memberStore.validationErrors?.name"
              :placeholder="t.member?.name_placeholder || 'Enter member name'"
              required
            />
            <div>
              <FormInput
                v-model="phone"
                :label="t.common?.phone || 'Phone'"
                type="tel"
                inputmode="numeric"
                :maxlength="PHONE_LENGTH"
                :counter-max="PHONE_LENGTH"
                :error="memberStore.validationErrors?.phone || phoneHint || phoneCheck.message.value"
                :placeholder="t.member?.phone_placeholder || 'Enter phone number'"
                required
              />
              <div v-if="phoneCheck.status.value === 'checking' || phoneCheck.status.value === 'ok' || phoneCheck.canRecheck.value" class="mt-1 flex items-center gap-2 text-xs">
                <span v-if="phoneCheck.status.value === 'checking'" class="text-muted-foreground">{{ t.member?.checking || 'Checking…' }}</span>
                <span v-else-if="phoneCheck.status.value === 'ok'" class="text-green-600">{{ t.member?.phone_available || 'Phone is available.' }}</span>
                <button v-if="phoneCheck.canRecheck.value" type="button" class="rounded border border-border px-2 py-0.5 text-xs text-foreground hover:bg-muted" @click="phoneCheck.run()">
                  {{ t.member?.recheck || 'Recheck' }}
                </button>
              </div>
              <PhoneConflict
                v-if="phoneCheck.status.value === 'taken' || /already belongs/i.test(String(memberStore.validationErrors?.phone || ''))"
                :phone="phone"
                :exclude-user-id="editingUserId"
                :exclude-membership-id="editingMembershipId"
                @released="onPhoneReleased"
              />
              <div class="mt-2">
                <FormCheckbox
                  v-model="memberStore.form.phone_verified"
                  :label="t.member?.phone_verified || 'Phone verified'"
                  :error="memberStore.validationErrors?.phone_verified"
                  data-testid="member-phone-verified"
                />
                <p class="text-xs text-white/70 mt-1">
                  {{ t.member?.phone_verified_help || 'Tick once the phone is confirmed. Changing the phone clears it unless you tick it again.' }}
                </p>
              </div>
            </div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
            <div>
              <FormInput
                v-model="nationalId"
                :label="t.member?.national_id || 'National ID Number'"
                inputmode="numeric"
                :maxlength="NATIONAL_ID_LENGTH"
                :counter-max="NATIONAL_ID_LENGTH"
                :error="memberStore.validationErrors?.national_id || nationalIdCheck.message.value"
                :placeholder="t.member?.national_id_placeholder || 'Enter 14-digit National ID number'"
                :required="!memberStore.form.is_trial"
              />
              <div v-if="nationalIdCheck.status.value === 'checking' || nationalIdCheck.status.value === 'ok' || nationalIdCheck.canRecheck.value" class="mt-1 flex items-center gap-2 text-xs">
                <span v-if="nationalIdCheck.status.value === 'checking'" class="text-muted-foreground">{{ t.member?.checking || 'Checking…' }}</span>
                <span v-else-if="nationalIdCheck.status.value === 'ok'" class="text-green-600">{{ t.member?.national_id_available || 'National ID is available.' }}</span>
                <button v-if="nationalIdCheck.canRecheck.value" type="button" class="rounded border border-border px-2 py-0.5 text-xs text-foreground hover:bg-muted" @click="nationalIdCheck.run()">
                  {{ t.member?.recheck || 'Recheck' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Duplicate Membership Number Modal -->
    <Modal :show="!!duplicateMember && showDuplicate" @close="closeDuplicate" max-width="lg">
      <div class="bg-card text-card-foreground rounded-xl border border-border shadow-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-border flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-destructive/10 text-destructive flex items-center justify-center flex-shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
              <line x1="12" y1="9" x2="12" y2="13"></line>
              <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
          </div>
          <div class="min-w-0">
            <h3 class="text-base font-semibold text-foreground">{{ t.member?.duplicate_title || 'Membership number already in use' }}</h3>
            <p class="text-xs text-muted-foreground">{{ t.member?.duplicate_subtitle || 'This membership number belongs to another member.' }}</p>
          </div>
        </div>
        <div v-if="duplicateMember" class="p-5 space-y-4">
          <div class="flex items-start gap-3">
            <img
              v-if="duplicateMember.avatar_url"
              :src="duplicateMember.avatar_url"
              :alt="duplicateMember.name"
              class="w-14 h-14 rounded-full object-cover flex-shrink-0"
            />
            <div class="flex-1 min-w-0 space-y-1">
              <div class="font-semibold text-foreground truncate" :title="duplicateMember.name">
                {{ duplicateMember.name }}
              </div>
              <div v-if="duplicateMember.email" class="text-xs text-muted-foreground truncate">{{ duplicateMember.email }}</div>
              <div v-if="duplicateMember.phone" class="text-xs text-muted-foreground truncate">{{ duplicateMember.phone }}</div>
            </div>
          </div>
          <dl class="grid grid-cols-2 gap-3 text-xs">
            <div>
              <dt class="text-muted-foreground">{{ t.member?.membership_number || 'Membership #' }}</dt>
              <dd class="font-mono text-foreground">{{ duplicateMember.membership?.membership_number }}</dd>
            </div>
            <div>
              <dt class="text-muted-foreground">{{ t.member?.status || 'Status' }}</dt>
              <dd class="text-foreground">{{ duplicateMember.membership?.is_active ? (t.member?.active || 'Active') : (t.member?.inactive || 'Inactive') }}</dd>
            </div>
            <div v-if="duplicateMember.membership?.registration_date">
              <dt class="text-muted-foreground">{{ t.member?.duplicate_registration || 'Registration' }}</dt>
              <dd class="text-foreground">{{ duplicateMember.membership.registration_date }}</dd>
            </div>
            <div v-if="false && duplicateMember.membership?.expiration_date">
              <dt class="text-muted-foreground">{{ t.member?.duplicate_expiration || 'Expiration' }}</dt>
              <dd class="text-foreground">{{ duplicateMember.membership.expiration_date }}</dd>
            </div>
            <div v-if="duplicateMember.membership?.company_name">
              <dt class="text-muted-foreground">{{ t.member?.duplicate_company || 'Company' }}</dt>
              <dd class="text-foreground truncate">{{ duplicateMember.membership.company_name }}</dd>
            </div>
            <div v-if="duplicateMember.membership?.partner_name">
              <dt class="text-muted-foreground">{{ t.member?.duplicate_partner || 'Partner' }}</dt>
              <dd class="text-foreground truncate">{{ duplicateMember.membership.partner_name }}</dd>
            </div>
          </dl>
        </div>
        <!-- Delete the other card and use its number: two confirmations, then it is done. -->
        <p v-if="duplicateMember?.takeover && !duplicateMember.takeover.can_take_over" class="px-5 pb-4 text-xs text-muted-foreground" data-testid="takeover-out-of-scope">{{ t.member?.takeover_out_of_scope || 'This membership is outside your permissions, so its number cannot be taken.' }}</p>
        <div v-if="duplicateMember?.takeover?.can_take_over" class="px-5 pb-4 space-y-2" data-testid="takeover-box">
          <div class="rounded-md border border-border bg-muted/40 p-3 text-xs space-y-1">
            <p class="font-medium" :class="duplicateMember.takeover.is_complete ? 'text-amber-500' : 'text-sky-500'">
              {{ duplicateMember.takeover.is_complete ? (t.member?.takeover_complete || 'This is a COMPLETE membership.') : (t.member?.takeover_incomplete || 'This membership is incomplete.') }}
            </p>
            <p v-if="duplicateMember.takeover.relatives_count">{{ (t.member?.takeover_relatives || 'Its :n relative(s) will be deleted with it.').replace(':n', duplicateMember.takeover.relatives_count) }}</p>
            <p v-if="duplicateMember.takeover.batches?.length">{{ (t.member?.takeover_batches || 'It belongs to card batch(es): :names — they will point to this membership instead.').replace(':names', duplicateMember.takeover.batches.map((b) => b.name).join('، ')) }}</p>
            <p class="text-muted-foreground">{{ t.member?.takeover_note || 'It goes to the trash (nothing is erased for good) and its number is renamed so this one can use it.' }}</p>
          </div>
          <p v-if="takeoverError" class="text-xs text-destructive">{{ takeoverError }}</p>
          <div v-if="takeoverStep === 0">
            <button type="button" class="inline-flex items-center justify-center rounded-md text-sm font-medium bg-destructive text-white hover:bg-destructive/90 h-9 px-4 min-w-[12rem]" data-testid="takeover-start" @click="takeoverStep = 1">
              {{ t.member?.takeover_button || 'Delete it and use its number' }}
            </button>
          </div>
          <div v-else class="rounded-md border border-destructive/50 p-3 space-y-2" data-testid="takeover-confirm">
            <p class="text-sm font-semibold text-destructive">
              {{ takeoverStep === 1
                ? (t.member?.takeover_confirm_1 || 'Are you sure you want to delete this membership?')
                : (t.member?.takeover_confirm_2 || 'Last chance: really delete it and take number :number?').replace(':number', form.membership_number) }}
            </p>
            <div class="flex flex-wrap gap-2">
              <button type="button" class="rounded-md border border-border h-9 px-4 text-sm min-w-[7rem] hover:bg-muted" @click="takeoverStep = 0">{{ t.member?.cancel || 'Cancel' }}</button>
              <button type="button" class="rounded-md bg-destructive text-white h-9 px-4 text-sm min-w-[9rem] disabled:opacity-60" :disabled="takeoverBusy" data-testid="takeover-yes" @click="takeoverStep === 1 ? (takeoverStep = 2) : runTakeover()">
                {{ takeoverStep === 1 ? (t.member?.takeover_yes_1 || 'Yes, continue') : (t.member?.takeover_yes_2 || 'Yes, delete it now') }}
              </button>
            </div>
          </div>
        </div>
        <div class="px-5 py-3 border-t border-border flex justify-end gap-2">
          <button
            type="button"
            @click="closeDuplicate"
            class="inline-flex items-center justify-center rounded-md text-sm font-medium border bg-background shadow-xs hover:bg-muted h-9 px-4"
          >
            {{ t.member?.close || 'Close' }}
          </button>
          <a
            v-if="duplicateMember?.slug"
            :href="route('admin.user.membership.edit', duplicateMember.slug)"
            target="_blank"
            class="inline-flex items-center justify-center rounded-md text-sm font-medium bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-9 px-4 btn-golden"
          >
            {{ t.member?.view_member_button || 'View Member' }}
          </a>
        </div>
      </div>
    </Modal>

    <!-- Membership Information Card -->
    <div class="bg-card text-card-foreground flex flex-col gap-4 rounded-xl border border-border py-4 shadow-sm">
      <div class="py-2 px-6">
        <div class="title-golden leading-none font-semibold">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="title-icon">
            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>
          </svg>
          {{ t.member?.membership_info || 'Membership Information' }}
        </div>
      </div>
      <div class="px-6">
        <div class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start mb-4">
            <FormTranslatableInput
              v-model="jobTitle"
              :label="t.member?.job_title || 'Job Title'"
              :error="memberStore.validationErrors?.job_title"
              :placeholder="t.member?.job_title_placeholder || 'e.g. Software Engineer'"
              :locales="['ar', 'en']"
            />
            <FormSelect
              v-model="memberStore.form.company_id"
              :label="t.member?.company || 'Company'"
              :options="[{ value: null, label: t.member?.none_option || '— None —' }, ...companyOptions]"
              :error="memberStore.validationErrors?.company_id"
              :placeholder="t.member?.company_placeholder || 'Select a company (optional)'"
              :required="requiresPaidMonthlyFields"
            />
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start mb-4">
            <div v-if="partnerLocked">
              <label class="block text-sm font-medium text-white mb-1">
                {{ t.member?.partner || 'Partner' }} <span class="text-destructive">*</span>
              </label>
              <input
                type="text"
                :value="lockedPartnerLabel"
                disabled
                class="w-full py-2 px-3 border border-border text-foreground placeholder:text-white/70 bg-muted/40 rounded-md cursor-not-allowed opacity-75"
              />
              <p class="mt-1 text-[11px] text-muted-foreground">
                {{ t.member?.partner_locked_help || 'Locked to your assigned partner.' }}
              </p>
              <p v-if="memberStore.validationErrors?.partner_id" class="mt-1 text-sm text-destructive">
                {{ memberStore.validationErrors.partner_id }}
              </p>
            </div>
            <FormSelect
              v-else
              v-model="memberStore.form.partner_id"
              :label="t.member?.partner || 'Partner'"
              :options="[{ value: null, label: t.member?.none_option || '— None —' }, ...partnerOptions]"
              :error="memberStore.validationErrors?.partner_id"
              :placeholder="t.member?.partner_placeholder || 'Select a partner (optional)'"
            />
            <FormSelect
              v-model="memberStore.form.sales_id"
              :label="t.sales?.name || 'Sales'"
              :options="[{ value: null, label: t.member?.none_option || '— None —' }, ...salesOptions]"
              :error="memberStore.validationErrors?.sales_id"
              :placeholder="t.member?.sales_placeholder || 'Select sales (optional)'"
              :required="requiresPaidMonthlyFields"
            />
          </div>
          <!-- Address — only governorate + city are shown here. The rest of the
               primary address (street, building, ...) is managed from the
               Addresses tab; its stored values are preserved on save because
               the form still carries them invisibly. -->
          <div class="rounded-lg border border-border p-4 mb-4 space-y-4">
            <div class="flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-golden-yellow">
                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                <circle cx="12" cy="10" r="3"></circle>
              </svg>
              <h3 class="text-sm font-semibold">{{ t.member?.address_information || 'Address' }}</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <FormSelect
                v-model="memberStore.form.governorate_id"
                :label="t.member?.governorate || 'Governorate'"
                :options="governorateSelectOptions"
                :error="memberStore.validationErrors?.governorate_id"
                :placeholder="t.member?.governorate_select || 'Select a governorate'"
                :required="!memberStore.form.is_trial"
                @update:modelValue="onGovernorateChange"
              />
              <FormSelect
                v-model="memberStore.form.city_id"
                :label="t.member?.city || 'City'"
                :options="[{ value: null, label: t.member?.none_option || '— None —' }, ...citySelectOptions]"
                :error="memberStore.validationErrors?.city_id"
                :placeholder="memberStore.form.governorate_id ? (t.member?.city_placeholder_required || 'Select a city') : (t.member?.city_select_governorate_first || 'Select a governorate first')"
                :disabled="!memberStore.form.governorate_id"
                :required="!memberStore.form.is_trial"
              />
            </div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
            <div>
              <FormInput
                v-card-number v-model="memberStore.form.membership_number"
                inputmode="numeric"
                :label="t.member?.membership_number || 'Membership Number'"
                :error="memberStore.validationErrors?.membership_number || (duplicateMember ? (t.member?.number_in_use || 'This membership number is already in use.') : '')"
                :placeholder="t.member?.membership_number_placeholder || 'Leave empty to auto-generate'"
              />
              <p v-if="checkingNumber" class="text-xs text-muted-foreground mt-1">{{ t.member?.checking_number || 'Checking…' }}</p>
              <!-- The number belongs to another card: look at it (and, if the admin decides, delete it and take the number). -->
              <button
                v-if="duplicateMember && !checkingNumber"
                type="button"
                class="mt-2 inline-flex items-center justify-center gap-1.5 rounded-md border border-destructive/40 bg-destructive/10 px-3 h-8 text-xs font-medium text-destructive hover:bg-destructive/15 min-w-[10rem]"
                data-testid="view-duplicate-membership"
                @click="showDuplicate = true"
              >
                {{ t.member?.view_other_membership || 'View the other membership' }}
              </button>
              <p v-if="reservedBatch" class="text-xs text-sky-500 mt-1" data-testid="reserved-by-batch">{{ (t.member?.reserved_by_batch || 'This number belongs to card batch :name — the member will be linked to it when you save.').replace(':name', reservedBatch.name) }}</p>
              <p v-if="takeoverDone" class="text-xs text-emerald-500 mt-1" data-testid="takeover-done">{{ t.member?.takeover_done || 'The number is free now. Save the form to use it.' }}</p>
            </div>
            <FormDateInput
              v-model="memberStore.form.registration_date"
              :label="t.member?.registration_date || 'Registration Date'"
              :error="memberStore.validationErrors?.registration_date"
              required
            />
            <div>
            <FormDateInput
              v-model="memberStore.form.expiration_date"
              :label="t.member?.expiration_date || 'Expiration Date'"
              :error="memberStore.validationErrors?.expiration_date"
            >
              <template #label-action>
                <button
                  type="button"
                  :disabled="!memberStore.form.registration_date"
                  @click="setExpirationOneYearOut"
                  :title="memberStore.form.registration_date
                    ? (t.member?.expiration_one_year_hint || 'Set to one year after the registration date')
                    : (t.member?.expiration_needs_registration || 'Pick a registration date first')"
                  :aria-label="t.member?.expiration_one_year_hint || 'Set to one year after the registration date'"
                  class="inline-flex items-center gap-1 rounded-md border border-border px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground transition-colors hover:text-foreground hover:border-foreground disabled:opacity-40 disabled:pointer-events-none cursor-pointer"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 2v4"></path>
                    <path d="M16 2v4"></path>
                    <rect width="18" height="18" x="3" y="4" rx="2"></rect>
                    <path d="M3 10h18"></path>
                    <path d="M12 14v4"></path>
                    <path d="M10 16h4"></path>
                  </svg>
                  {{ t.member?.expiration_one_year || '+1 year' }}
                </button>
              </template>
            </FormDateInput>
            <div class="mt-2 flex flex-wrap items-center gap-1.5" data-testid="expiration-presets">
              <button
                v-for="p in expirationPresets"
                :key="p.months"
                type="button"
                :disabled="!memberStore.form.registration_date"
                class="chip chip-neutral min-w-[3.5rem] justify-center cursor-pointer disabled:opacity-40 disabled:pointer-events-none"
                @click="memberStore.form.expiration_date = addMonths(memberStore.form.registration_date, p.months)"
              >{{ p.label }}</button>
              <!-- Unlimited = no end date (the column stays empty). Selected while the date is empty; press it to clear a date. -->
              <button
                type="button"
                data-testid="expiration-unlimited"
                :aria-pressed="!memberStore.form.expiration_date"
                :class="['chip min-w-[3.5rem] justify-center cursor-pointer', memberStore.form.expiration_date ? 'chip-neutral' : 'chip-accent']"
                @click="memberStore.form.expiration_date = ''"
              >∞ {{ t.member?.expiration_unlimited || 'Unlimited' }}</button>
            </div>
            <p
              v-if="expirationSummary"
              class="mt-2 text-xs"
              :class="expirationSummary.cls"
              data-testid="expiration-summary"
            >{{ expirationSummary.text }}</p>
            <p v-else class="mt-2 text-xs value-muted">{{ t.member?.expiration_none || 'No end date — the card does not expire.' }}</p>
            </div>
          </div>
          <div class="pt-2 space-y-4">
            <div>
              <FormCheckbox
                v-model="memberStore.form.is_active"
                :label="t.member?.active_membership || 'Active Membership'"
                :error="memberStore.validationErrors?.is_active"
              />
              <p class="text-xs text-white/70 mt-1">
                {{ t.member?.active_membership_help || 'When enabled, this membership will be set as active and all other memberships for this user will be deactivated.' }}
              </p>
            </div>
            <div>
              <FormCheckbox
                v-model="memberStore.form.is_visible"
                :label="t.member?.visible_membership || 'Visible Membership'"
                :error="memberStore.validationErrors?.is_visible"
              />
              <p class="text-xs text-white/70 mt-1">
                {{ t.member?.visible_membership_help || 'When enabled, this membership will be visible to the member on their card. Disable to hide this membership from the card view.' }}
              </p>
            </div>
            <div>
              <FormCheckbox
                v-model="memberStore.form.is_paid"
                :label="t.member?.paid_membership || 'Paid Membership'"
                :error="memberStore.validationErrors?.is_paid"
              />
              <p class="text-xs text-white/70 mt-1">
                {{ t.member?.paid_membership_help || 'Check if this membership has been paid for.' }}
              </p>
            </div>
            <div>
              <FormCheckbox
                v-model="memberStore.form.is_trial"
                :label="t.member?.trial_membership || 'Trial Membership'"
                :error="memberStore.validationErrors?.is_trial"
                :disabled="trialLocked"
                data-testid="trial-checkbox"
              />
              <p v-if="trialLocked" class="panel-note mt-1 p-2 text-xs" data-testid="trial-locked-note">
                {{ t.member?.trial_locked || 'The trial has ended, so the trial box is locked.' }}
              </p>
              <button
                v-if="memberStore.form.slug"
                type="button"
                class="mt-2 inline-flex h-8 min-w-[8rem] items-center justify-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium hover:bg-primary hover:text-primary-foreground"
                data-testid="trial-history-open"
                @click="trialHistoryOpen = true"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
                {{ t.member?.trial_history || 'Trial history' }}
              </button>
              <TrialHistoryDialog :open="trialHistoryOpen" :user-slug="memberStore.form.slug" @close="trialHistoryOpen = false" />
              <div v-if="memberStore.form.id && memberStore.form.is_trial" class="mt-2 space-y-1" data-testid="trial-extend">
                <p class="text-xs text-white/70">{{ t.member?.trial_extend_title || 'Extend the trial' }}</p>
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="opt in trialExtendOptions"
                    :key="opt.key"
                    type="button"
                    class="inline-flex h-8 min-w-[9rem] items-center justify-center rounded-md border border-border bg-background px-3 text-xs font-medium hover:bg-primary hover:text-primary-foreground"
                    :data-testid="`trial-extend-${opt.key}`"
                    @click="extendTrial(opt)"
                  >
                    {{ opt.label }}
                  </button>
                </div>
              </div>
              <p class="text-xs text-white/70 mt-1">
                {{ t.member?.trial_membership_help || 'A free trial card: it ends on its expiry date, earns no member price once expired and cannot hold relatives. Untick to make it a regular card (the same as the ✕ on the members list).' }}
              </p>
              <div v-if="memberStore.form.is_trial" class="mt-2">
                <FormDateInput
                  v-model="memberStore.form.trial_ends_at"
                  :label="t.member?.trial_ends_at || 'Trial ends on'"
                  :error="memberStore.validationErrors?.trial_ends_at"
                  :max="memberStore.form.expiration_date || undefined"
                  :disabled="trialLocked"
                  required
                  data-testid="trial-ends-at"
                />
                <p class="text-xs text-white/70 mt-1">
                  {{ t.member?.trial_ends_at_help || 'Required for a trial account. It must be on or before the membership expiry date. Once it passes while the membership is still running, the member counts as a paid member.' }}
                </p>
              </div>
            </div>
            <div v-if="!memberStore.form.id && isSuperAdmin" class="md:col-span-2 rounded-md border border-amber-400/40 p-3 space-y-2">
              <FormInput
                v-model="memberStore.form.fixed_code"
                :label="t.member?.fixed_login_code || 'Fixed login code (optional)'"
                :error="memberStore.validationErrors?.fixed_code"
                inputmode="numeric"
                maxlength="8"
                placeholder="4–8 digits"
              />
              <FormInput
                v-if="memberStore.form.fixed_code"
                v-model="memberStore.form.fixed_code_expires_at"
                type="datetime-local"
                :label="t.member?.fixed_login_code_expires || 'Code expires at (optional)'"
                :error="memberStore.validationErrors?.fixed_code_expires_at"
              />
              <p class="text-xs text-white/70">
                {{ t.member?.fixed_login_code_help || 'This member signs in with this code instead of an SMS code. Stored hashed; every use is audited. Leave empty to follow the site login setting. Anyone who knows it can sign in as this member.' }}
              </p>
            </div>
            <div>
              <FormSelect
                v-model="memberStore.form.member_kind"
                :label="t.member?.member_kind || 'Member type'"
                :options="memberKindOptions"
                :error="memberStore.validationErrors?.member_kind"
                data-testid="member-kind"
              />
              <p class="text-xs text-white/70 mt-1">
                {{ t.member?.member_kind_help || 'Individual or company: decides which subscription prices the member is offered (set in Settings).' }}
              </p>
            </div>
            <div v-if="memberStore.form.is_paid">
              <FormSelect
                v-model="memberStore.form.payment_type"
                :label="t.member?.payment_type || 'Payment Type'"
                :options="paymentTypeOptions"
                :error="memberStore.validationErrors?.payment_type"
                data-testid="member-payment-type"
              />
              <p class="text-xs text-white/70 mt-1">
                {{ t.member?.company_monthly_only || 'A company subscribes monthly only. Individuals can choose monthly, half-yearly or yearly.' }}
              </p>
            </div>
            <div v-if="isCompany" class="panel-note md:col-span-2" data-testid="company-ibusiness-notice" role="note">
              {{ t.member?.company_phone_ibusiness_notice || 'Company member: this phone number must be registered in ibusiness.' }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Card — hidden per admin request; only when creating a new, paid membership -->
    <div v-if="false && showInitialPaymentCard" class="bg-card text-card-foreground flex flex-col gap-4 rounded-xl border border-border py-4 shadow-sm">
      <div class="py-2 px-6">
        <div class="title-golden leading-none font-semibold">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="title-icon">
            <path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2z"></path>
            <path d="M12 6v6l4 2"></path>
          </svg>
          {{ t.member?.payment_card_title || 'Payment' }}
        </div>
      </div>
      <div class="px-6">
        <div class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
            <FormInput
              v-model="memberStore.form.initial_payment_amount"
              :label="t.member_payment?.amount || 'Amount'"
              type="number"
              step="0.01"
              :error="memberStore.validationErrors?.initial_payment_amount"
              :placeholder="t.member_payment?.amount_placeholder || '0.00'"
              :disabled="memberStore.form.initial_payment_type === 'free'"
              required
            />
            <FormSelect
              v-model="memberStore.form.initial_payment_type"
              :label="t.member_payment?.type || 'Type'"
              :options="initialPaymentTypeOptions"
              :error="memberStore.validationErrors?.initial_payment_type"
            />
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
            <FormInput
              v-model="memberStore.form.initial_payment_months_paid"
              :label="t.member_payment?.months_paid || 'Months Paid'"
              type="number"
              min="1"
              :error="memberStore.validationErrors?.initial_payment_months_paid"
              :placeholder="t.member_payment?.months_paid_placeholder || 'e.g. 3'"
              required
            />
            <FormDateInput
              v-model="memberStore.form.initial_payment_from_date"
              :label="t.member_payment?.from_date || 'From Date'"
              :error="memberStore.validationErrors?.initial_payment_from_date"
              readonly
              class="opacity-60 cursor-not-allowed"
              required
            />
            <FormDateInput
              v-model="memberStore.form.initial_payment_to_date"
              :label="t.member_payment?.to_date || 'To Date'"
              :error="memberStore.validationErrors?.initial_payment_to_date"
              readonly
              class="opacity-60 cursor-not-allowed"
              required
            />
          </div>
          <div>
            <FormInput
              v-model="memberStore.form.initial_payment_notes"
              :label="t.member_payment?.notes || 'Notes'"
              :error="memberStore.validationErrors?.initial_payment_notes"
              :placeholder="t.member_payment?.notes_placeholder || 'Optional notes...'"
            />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { FormInput, FormDateInput, FormCheckbox, FormSelect, FormTranslatableInput } from "@/Components/form";
import Modal from "@/Components/Modal.vue";
import { useMemberStore } from "../../Stores/MemberStore";
import { router, usePage } from "@inertiajs/vue3";
import { useNotification } from "@/composables/useNotification";
import PhoneConflict from './PhoneConflict.vue';
import TrialHistoryDialog from './TrialHistoryDialog.vue';
import { computed, ref, watch } from "vue";
import { storeToRefs } from "pinia";

const memberStore = useMemberStore();
const { form } = storeToRefs(memberStore);
const page = usePage();
const t = computed(() => page.props.translations?.admin || {});
const isSuperAdmin = computed(() => (page.props.authUserRoles || page.props.auth?.user?.roles || []).includes('super_admin'));
const companyOptions = computed(() => page.props.companyOptions || []);
const partnerOptions = computed(() => page.props.partnerOptions || []);
const salesOptions = computed(() => page.props.salesOptions || []);
const partnerLocked = computed(() => Boolean(page.props.partnerLocked));
const lockedPartnerId = computed(() => page.props.lockedPartnerId ?? null);
const lockedPartnerLabel = computed(() => {
  const id = lockedPartnerId.value;
  if (id === null) return "";
  const match = partnerOptions.value.find((p) => p.value === id || p.value === Number(id));
  return match?.label ?? "";
});

// Partner-scoped admins can't change the partner — keep the form value pinned
// to the locked partner id at all times, even if a stale value loads from edit.
watch(
  [partnerLocked, lockedPartnerId],
  ([locked, id]) => {
    if (locked && memberStore.form.partner_id !== id) {
      memberStore.form.partner_id = id;
    }
  },
  { immediate: true }
);
const requiresPaidMonthlyFields = computed(() => Boolean(memberStore.form.is_paid) && memberStore.form.payment_type === 'monthly' && memberStore.form.member_kind === 'company');

// Phone and National ID are digit-only fields with a fixed length, so both are
// sanitised as they're typed and surfaced with a live counter. Phone must be an
// Egyptian mobile number, which always starts with 01.
const PHONE_LENGTH = 11;
const NATIONAL_ID_LENGTH = 14;
const PHONE_PREFIX = '01';

const digitsOnly = (value, max) => String(value ?? '').replace(/\D/g, '').slice(0, max);

const phone = computed({
  get: () => form.value.phone ?? '',
  set: (value) => { form.value.phone = digitsOnly(value, PHONE_LENGTH); },
});

const nationalId = computed({
  get: () => form.value.national_id ?? '',
  set: (value) => { form.value.national_id = digitsOnly(value, NATIONAL_ID_LENGTH); },
});

const phoneHint = computed(() => {
  const value = phone.value;
  if (!value) return '';
  if (!PHONE_PREFIX.startsWith(value) && !value.startsWith(PHONE_PREFIX)) {
    return t.value.member?.phone_must_start_with || 'Phone number must start with 01.';
  }
  return '';
});

const memberKindOptions = computed(() => [
  { value: 'individual', label: t.value.member?.kind_individual || 'Individual' },
  { value: 'company', label: t.value.member?.kind_company || 'Company' },
]);
const trialHistoryOpen = ref(false);
// Staff give a trial more time: one week or one month, from its end date or from today (ExtendTrialCard, backend).
const trialExtendOptions = [
  { key: 'week-expiry', days: 7, from: 'from_expiry', label: t.value.member?.trial_extend_week_expiry || '+1 week from the end date' },
  { key: 'week-today', days: 7, from: 'from_today', label: t.value.member?.trial_extend_week_today || '+1 week from today' },
  { key: 'month-expiry', days: 30, from: 'from_expiry', label: t.value.member?.trial_extend_month_expiry || '+1 month from the end date' },
  { key: 'month-today', days: 30, from: 'from_today', label: t.value.member?.trial_extend_month_today || '+1 month from today' },
];
const extendTrial = (opt) => {
  if (!window.confirm(t.value.member?.trial_extend_confirm || 'Extend this trial? The card is switched back on with the new end date.')) return;
  router.post(
    route('admin.user.membership.trial.extend', memberStore.form.slug),
    { days: opt.days, from: opt.from },
    {
      preserveScroll: true,
      onSuccess: () => {
        // Refresh the form's date box and flags from the server's answer (the store only reads the props once, on mount).
        memberStore.setMember(page.props.member);
        // Say what happened: the answer comes back as a flash (done, or refused with the reason). Silent = the admin thinks the button is broken.
        const flash = page.props.flash || {};
        if (flash.error) useNotification().error(flash.error);
        else if (flash.success) useNotification().success(flash.success);
      },
    },
  );
};
// The trial's own end date has passed: the box and its date are locked (the backend refuses a change too).
const trialLocked = computed(() => Boolean(memberStore.form.trial_locked));
const isCompany = computed(() => memberStore.form.member_kind === 'company');
// A company subscribes monthly only; an individual picks monthly, half-yearly or yearly.
const paymentTypeOptions = computed(() => {
  const monthly = { value: 'monthly', label: t.value.member?.payment_type_monthly || 'Monthly' };
  if (isCompany.value) return [monthly];
  return [
    monthly,
    { value: 'half_yearly', label: t.value.member?.payment_type_half_yearly || 'Half-yearly' },
    { value: 'yearly', label: t.value.member?.payment_type_yearly || 'Yearly' },
  ];
});

// A NEW company member gets "Unlimited" at once (the end date is cleared). The admin can still pick a date by hand.
// Editing an existing member never touches its date.
watch(() => memberStore.form.member_kind, (kind) => {
  if (kind === 'company' && !editingMembershipId.value) memberStore.form.expiration_date = '';
});

// Switching to a company locks the plan to monthly.
watch([() => memberStore.form.member_kind, () => memberStore.form.is_paid], ([kind, paid]) => {
  if (kind === 'company' && paid) memberStore.form.payment_type = 'monthly';
});

// Default payment_type to monthly when partner is selected
watch(() => memberStore.form.partner_id, (partnerId) => {
  if (partnerId && !memberStore.form.payment_type && memberStore.form.is_paid) {
    memberStore.form.payment_type = 'monthly';
  }
});

// Reset payment_type when is_paid becomes false
watch(() => memberStore.form.is_paid, (isPaid) => {
  if (!isPaid) {
    memberStore.form.payment_type = '';
  } else if (memberStore.form.partner_id && !memberStore.form.payment_type) {
    memberStore.form.payment_type = 'monthly';
  }
});

// Payment card — same fields as the standalone member-payment create form.
// On create, shown whenever the membership is paid. On edit, shown as soon as
// the admin marks the membership paid while it has no payment recorded yet, so
// the first payment can be entered here instead of in a second trip to the
// member-payment form. Once a payment exists it belongs to that module.
const showInitialPaymentCard = computed(() => {
  if (!memberStore.form.is_paid) return false;
  if (!memberStore.form.id) return true;
  return !memberStore.form.has_member_payments;
});

const initialPaymentTypeOptions = computed(() => [
  { value: 'commission', label: t.value.member_payment?.type_commission || 'Commission' },
  { value: 'profit', label: t.value.member_payment?.type_profit || 'Profit' },
  { value: 'free', label: t.value.member_payment?.type_free || 'Free' },
]);

const addMonths = (dateStr, months) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  d.setMonth(d.getMonth() + months);
  return d.toISOString().split('T')[0];
};

// Payment period is fully derived, never hand-edited: From Date always
// mirrors the membership's Registration Date, and To Date is From Date +
// Months Paid — both inputs are read-only in the template.
const recalcPaymentPeriod = () => {
  const months = parseInt(memberStore.form.initial_payment_months_paid) || 0;
  const fromDate = memberStore.form.registration_date;
  if (months <= 0 || !fromDate) return;
  memberStore.form.initial_payment_from_date = fromDate;
  memberStore.form.initial_payment_to_date = addMonths(fromDate, months);
};

const expirationPresets = [
  { months: 1, label: '1 M' },
  { months: 3, label: '3 M' },
  { months: 6, label: '6 M' },
  { months: 12, label: '1 Y' },
  { months: 24, label: '2 Y' },
];

// Plain-words summary under the field: how long the card lasts, and when it ends.
const expirationSummary = computed(() => {
  const from = memberStore.form.registration_date;
  const to = memberStore.form.expiration_date;
  if (!to) return null;
  const end = new Date(to);
  if (isNaN(end)) return null;
  const DAY = 86400000;
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const left = Math.round((end - today) / DAY);
  let text = '';
  if (from) {
    const start = new Date(from);
    const total = Math.round((end - start) / DAY);
    if (total <= 0) return { text: t.value.member?.expiration_before_reg || 'The end date must be after the registration date.', cls: 'value-negative' };
    let months = (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth());
    const probe = new Date(start); probe.setMonth(probe.getMonth() + months);
    if (probe > end) months -= 1;
    const rest = new Date(start); rest.setMonth(rest.getMonth() + months);
    const days = Math.round((end - rest) / DAY);
    const parts = [];
    if (months >= 12) parts.push(Math.floor(months / 12) + ' y');
    if (months % 12) parts.push((months % 12) + ' mo');
    if (days) parts.push(days + ' d');
    text = (t.value.member?.card_lasts || 'The card lasts') + ' ' + (parts.join(' ') || '0 d') + ' (' + total + ' ' + (t.value.member?.days || 'days') + ') — ';
  }
  text += left < 0
    ? (t.value.member?.card_ended || 'ended') + ' ' + to + ' (' + (-left) + ' ' + (t.value.member?.days_ago || 'days ago') + ')'
    : (t.value.member?.card_ends || 'ends on') + ' ' + to + ' (' + left + ' ' + (t.value.member?.days_left || 'days left') + ')';
  return { text, cls: left < 0 ? 'value-negative' : left <= 30 ? 'value-warning' : 'value-positive' };
});

// Shortcut on the Expiration Date label: the usual membership term is one year
// from registration, so offer it in one click rather than making admins count.
const setExpirationOneYearOut = () => {
  const registration = memberStore.form.registration_date;
  if (!registration) return;
  memberStore.form.expiration_date = addMonths(registration, 12);
};

watch(() => memberStore.form.initial_payment_months_paid, recalcPaymentPeriod);
watch(() => memberStore.form.registration_date, recalcPaymentPeriod);

watch(() => memberStore.form.initial_payment_type, (newType) => {
  if (newType === 'free') {
    memberStore.form.initial_payment_amount = 0;
  }
});

const governorateOptions = computed(() => page.props.governorateOptions || []);
const governorateSelectOptions = computed(() => governorateOptions.value.map(g => ({ value: g.value, label: g.label })));
const citySelectOptions = computed(() => {
  const id = memberStore.form.governorate_id;
  if (!id) return [];
  const g = governorateOptions.value.find(g => g.value === id || g.value === Number(id));
  return g?.cities ? g.cities.map(c => ({ value: c.value, label: c.label })) : [];
});

function onGovernorateChange() {
  const currentCityId = memberStore.form.city_id;
  if (!currentCityId) return;
  const stillValid = citySelectOptions.value.some(c => c.value === currentCityId);
  if (!stillValid) memberStore.form.city_id = null;
}

const jobTitle = computed({
  get: () => {
    const jt = form.value.job_title;
    if (!jt || typeof jt !== 'object' || Array.isArray(jt)) return {};
    return jt;
  },
  set: (value) => { form.value.job_title = value; },
});

const duplicateMember = ref(null);
// A card batch reserved this number: saving files the member under that batch.
const reservedBatch = ref(null);
const showDuplicate = ref(false);
const takeoverStep = ref(0);
const takeoverBusy = ref(false);
const takeoverError = ref('');
const takeoverDone = ref(false);
let takeoverNumber = '';
function closeDuplicate() {
  showDuplicate.value = false;
  takeoverStep.value = 0;
  takeoverError.value = '';
}
async function runTakeover() {
  takeoverBusy.value = true;
  takeoverError.value = '';
  try {
    const params = { membership_number: String(form.value.membership_number).trim(), confirmations: 2 };
    if (editingMembershipId.value) params.exclude_membership_id = editingMembershipId.value;
    if (editingUserId.value) params.exclude_user_id = editingUserId.value;
    const { data } = await axios.post('/api/membership-number/release', params);
    // Remembered so the save moves the deleted card's batches onto this one.
    memberStore.form.takeover_membership_id = data.released_membership_id;
    takeoverNumber = params.membership_number;
    takeoverDone.value = true;
    duplicateMember.value = null;
    closeDuplicate();
    // Editing an existing member: the admin has confirmed twice, so save the
    // member now instead of making them press the update button too. (On the
    // create page the form is still being filled in, so it waits for Save.)
    if (editingMembershipId.value) await memberStore.updateMember();
  } catch (e) {
    takeoverError.value = e?.response?.data?.message || (t.value.member?.takeover_failed || 'Could not free the number. Nothing was changed.');
    takeoverStep.value = 0;
  } finally {
    takeoverBusy.value = false;
  }
}

const checkingNumber = ref(false);
let checkTimer = null;
let checkSeq = 0;

const editingUserId = computed(() => page.props.member?.id ?? null);
const editingMembershipId = computed(() => page.props.member?.membership?.id ?? null);

// Membership number is digits only: drop anything else as it is typed or pasted.
watch(() => form.value.membership_number, (raw) => {
  const digits = String(raw ?? '').replace(/\D/g, '');
  if (String(raw ?? '') !== digits) {
    form.value.membership_number = digits;
    return;
  }
}, { flush: 'sync' });

watch(() => form.value.membership_number, (raw) => {
  const value = String(raw ?? '').trim();
  if (checkTimer) clearTimeout(checkTimer);
  duplicateMember.value = null;
  reservedBatch.value = null;
  showDuplicate.value = false;
  takeoverStep.value = 0;
  if (value !== takeoverNumber) { memberStore.form.takeover_membership_id = ''; takeoverDone.value = false; }
  if (!value) {
    checkingNumber.value = false;
    return;
  }
  checkingNumber.value = true;
  const seq = ++checkSeq;
  checkTimer = setTimeout(async () => {
    try {
      const params = { membership_number: value };
      if (editingMembershipId.value) params.exclude_membership_id = editingMembershipId.value;
      if (editingUserId.value) params.exclude_user_id = editingUserId.value;
      const { data } = await axios.get('/api/membership-number/check', { params });
      if (seq !== checkSeq) return;
      duplicateMember.value = data?.unique === false ? data.member : null;
      reservedBatch.value = data?.unique !== false ? (data?.reserved_by_batch ?? null) : null;
    } catch (e) {
      if (seq === checkSeq) duplicateMember.value = null;
    } finally {
      if (seq === checkSeq) checkingNumber.value = false;
    }
  }, 400);
});
// Live uniqueness check for phone / national ID. Fires once the value reaches
// its full length; a taken value or a failed request leaves a small "Recheck"
// button so the admin can retry after fixing the other record or the network.
function useUniqueCheck(field, valueRef, length, takenText, failedText) {
  const status = ref('idle'); // idle | checking | ok | taken | error
  const message = computed(() => {
    if (status.value === 'taken') return takenText();
    if (status.value === 'error') return failedText();
    return '';
  });
  const canRecheck = computed(() => status.value === 'taken' || status.value === 'error');
  let timer = null;
  let seq = 0;

  const run = async () => {
    const value = valueRef.value;
    if (value.length !== length) { status.value = 'idle'; return; }
    const mine = ++seq;
    status.value = 'checking';
    try {
      const params = { field, value };
      if (editingMembershipId.value) params.exclude_membership_id = editingMembershipId.value;
      if (editingUserId.value) params.exclude_user_id = editingUserId.value;
      const { data } = await axios.get('/api/member-field/check', { params });
      if (mine !== seq) return;
      status.value = data?.unique === false ? 'taken' : 'ok';
    } catch (e) {
      if (mine !== seq) return;
      status.value = 'error';
      axios.post('/api/v1/client-errors', {
        message: `Member ${field} uniqueness check failed: ${e?.message || e}`,
        stack: e?.stack,
        route: window.location.pathname,
        extra: { field, step: 'member-form-unique-check' },
      }).catch(() => {});
    }
  };

  watch(valueRef, () => {
    if (timer) clearTimeout(timer);
    seq++;
    status.value = 'idle';
    if (valueRef.value.length === length) timer = setTimeout(run, 300);
  });

  return { status, message, canRecheck, run };
}

function onPhoneReleased() {
  if (memberStore.validationErrors) memberStore.validationErrors = { ...memberStore.validationErrors, phone: undefined };
  phoneCheck.run();
}

const phoneCheck = useUniqueCheck(
  'phone', phone, PHONE_LENGTH,
  () => t.value.member?.phone_taken || 'This phone number already belongs to another member.',
  () => t.value.member?.check_failed || 'Could not check right now.',
);
const nationalIdCheck = useUniqueCheck(
  'national_id', nationalId, NATIONAL_ID_LENGTH,
  () => t.value.member?.national_id_taken || 'This National ID already belongs to another card.',
  () => t.value.member?.check_failed || 'Could not check right now.',
);

</script>

<style lang="scss" scoped></style>
