<template>
  <MemberLayout>
    <div class="space-y-2 sm:space-y-3 md:space-y-4 p-2 sm:p-3 md:p-4 lg:p-6 w-full max-w-full">
    <Breadcrumb
      :title="t.member?.edit || 'Edit Member'"
      :breadcrumbs="[
        { label: t.member?.title || 'Members', link: route('admin.user.membership.list'), active: false },
        { label: t.member?.edit || 'Edit Member', link: '#', active: true },
      ]"
    />

    <div class="max-w-7xl mx-auto">
      <!-- Tabs -->
      <TabBar v-model="activeTab" :tabs="tabs" class="mb-4" />

      <form v-show="activeTab === 'profile'" @submit.prevent="handleSubmit" class="space-y-4">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
          <!-- Left Column: Main Form Fields -->
          <div class="lg:col-span-3 space-y-4">
            <MemberForm />
          </div>

          <!-- Right Column: Profile Picture + Contract Image -->
          <div class="lg:col-span-2 space-y-4">
            <ProfilePictureCard />
            <ContractImageCard />
          </div>
        </div>

        <!-- Gallery — full width below the two columns -->
        <GalleryImagesCard />

        <!-- Family Members - Full Width -->
        <!-- Only a primary member holds relatives -->
        <div v-if="member?.membership?.is_relative" class="panel-note">
          {{ t.member?.relative_holds_none || 'This member is a relative: relatives are added to the main member only.' }}
          <Link
            v-if="member.membership.primary?.user_slug"
            :href="route('admin.user.membership.edit', member.membership.primary.user_slug)"
            class="underline font-semibold"
          >{{ member.membership.primary.name }} ({{ member.membership.primary.membership_number }})</Link>
        </div>
        <FamilyMemberCard
          v-else-if="member?.membership?.slug"
          :family-members="member?.membership?.family_members || []"
          :user-slug="member?.slug"
          :membership-slug="member?.membership?.slug"
        />

        <!-- Sticky Form Actions -->
        <div class="sticky bottom-0 z-10 bg-card border border-border rounded-lg shadow-sm">
          <div class="flex flex-col sm:flex-row p-4 gap-3">
            <div class="flex-1"></div>
            <div class="flex gap-3 justify-end">
              <Link
                :href="route('admin.user.membership.list')"
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-9 px-4 py-2"
              >
                {{ t.common?.cancel || 'Cancel' }}
              </Link>
              <div class="relative inline-flex">
                <SaveStayButton />
                <button
                  type="submit"
                  :disabled="memberStore.form.processing"
                  class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-9 px-4 py-2 min-w-[140px]"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"></path>
                    <path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"></path>
                    <path d="M7 3v4a1 1 0 0 0 1 1h7"></path>
                  </svg>
                  {{ t.member?.update || 'Update Member' }}
                </button>
                <!-- Shows only when a submit failed validation — the per-field
                     messages can be scrolled out of view, so this opens a full list. -->
                <button
                  v-if="hasValidationErrors"
                  type="button"
                  title="View all validation errors"
                  @click="showValidationDialog = true"
                  class="absolute -top-1.5 -end-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-destructive text-[10px] font-bold leading-none text-destructive-foreground ring-2 ring-card"
                >
                  i
                </button>
              </div>
            </div>
          </div>
        </div>
      </form>

      <ValidationErrorsDialog
        v-model:open="showValidationDialog"
        :errors="memberStore.validationErrors || {}"
        :debug-log="memberStore.debugLog"
      />

      <!-- Password tab — its own form, independent of the profile form above -->
      <div v-show="activeTab === 'password'">
        <ChangePasswordCard :user-slug="member?.slug" :password-set="!!member?.password_set" />
      </div>

      <!-- Addresses tab — multiple addresses per member, each with a type
           (home / work / other), managed independently of the profile form. -->
      <div v-show="activeTab === 'addresses'">
        <MemberAddressesCard
          v-if="member?.membership?.slug"
          :addresses="member?.membership?.addresses || []"
          :user-slug="member?.slug"
          :membership-slug="member?.membership?.slug"
        />
      </div>

      <!-- Loyalty points tab — balance, add / take, and one ledger line per change. -->
      <div v-if="activeTab === 'loyalty' && member?.id">
        <MemberLoyaltyCard :user-id="member.id" />
      </div>

      <!-- Wallet tab — balance in EGP, add / take, one ledger line per change. -->
      <div v-if="activeTab === 'wallet' && member?.id">
        <MemberWalletCard :user-id="member.id" />
        <MemberReferralCard class="mt-4" :user-id="member.id" />
      </div>
    </div>
    </div>
  </MemberLayout>
</template>

<script setup>
import SaveStayButton from '@/Components/ui/SaveStayButton.vue';
import { Link, usePage } from "@inertiajs/vue3";
import MemberLayout from "../MemberLayout.vue";
import { Breadcrumb } from "@/Pages/Admin/Layout/Layout.js";
import { useMemberStore } from "../Stores/MemberStore";
import { MemberForm, ProfilePictureCard, ContractImageCard, GalleryImagesCard, FamilyMemberCard, ChangePasswordCard, MemberAddressesCard, MemberLoyaltyCard, MemberWalletCard, MemberReferralCard } from "../_components/Form";
import TabBar from "@/Components/ui/TabBar.vue";
import ValidationErrorsDialog from "@/Components/ui/ValidationErrorsDialog.vue";
import { onMounted, computed, ref, watch } from "vue";

// Tabs live in the URL (?tab=...) so a switch is linkable and
// refresh/back keeps the tab the admin was working in.
// 'payments' kept out of the visible tab list per admin request (payment UI hidden here).
const TAB_KEYS = ['profile', 'password', 'addresses', 'loyalty', 'wallet'];

const initialTab = new URLSearchParams(window.location.search).get('tab');
const activeTab = ref(TAB_KEYS.includes(initialTab) ? initialTab : 'profile');

watch(activeTab, (key) => {
  const url = new URL(window.location.href);
  // Default tab stays canonical: .../edit instead of .../edit?tab=profile
  if (key === 'profile') {
    url.searchParams.delete('tab');
  } else {
    url.searchParams.set('tab', key);
  }
  window.history.replaceState(window.history.state, '', url);
});

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});

const memberStore = useMemberStore();
const props = defineProps({
  member: {
    type: Object,
    required: true,
  },
});

const addressesCount = computed(() => props.member?.membership?.addresses?.length || 0);
const showValidationDialog = ref(false);
// Also true on a failed submit that carried no field-level message (a raw
// exception, a network drop) — the advanced tab still has a full log to show.
const hasValidationErrors = computed(() =>
  (!!memberStore.validationErrors && Object.keys(memberStore.validationErrors).length > 0)
  || !!memberStore.debugLog?.response
);

const tabs = computed(() => [
  { key: 'profile', label: t.value.member?.tab_profile || 'Profile' },
  { key: 'password', label: t.value.member?.tab_password || 'Password' },
  {
    key: 'addresses',
    label: addressesCount.value
      ? `${t.value.member?.addresses || 'Addresses'} (${addressesCount.value})`
      : (t.value.member?.addresses || 'Addresses'),
  },
  { key: 'loyalty', label: t.value.member?.tab_loyalty || 'Loyalty points' },
  { key: 'wallet', label: t.value.member?.tab_wallet || 'Wallet' },
]);

onMounted(() => {
  memberStore.setMember(props.member);
});

const handleSubmit = () => {
  memberStore.updateMember();
};
</script>

<style lang="scss" scoped></style>
