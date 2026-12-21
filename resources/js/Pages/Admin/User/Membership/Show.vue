<template>
  <MemberLayout>
    <div class="max-w-7xl mx-auto mt-4 sm:mt-6 px-3 sm:px-4 md:px-6 lg:px-8 pb-6 sm:pb-8">
      <div class="space-y-4 sm:space-y-6">
        <!-- User Information Card -->
        <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-4 sm:p-6 border-b border-border">
            <h2 class="text-lg font-semibold text-white">{{ t.member?.user_information || 'User Information' }}</h2>
          </div>
          <div class="p-4 sm:p-6">
            <div class="flex flex-col md:flex-row gap-4 sm:gap-6">
              <!-- Avatar -->
              <div class="flex-shrink-0">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full overflow-hidden bg-gray-200 dark:bg-gray-700 flex items-center justify-center">
                  <img
                    v-if="user.avatar_url"
                    :src="user.avatar_url"
                    :alt="user.name"
                    class="w-full h-full object-cover"
                  />
                  <div
                    v-else
                    class="w-full h-full flex items-center justify-center text-xl font-semibold text-white"
                  >
                    {{ getUserInitials(user.name) }}
                  </div>
                </div>
              </div>

              <!-- User Details -->
              <div class="flex-1 grid grid-cols-2 md:grid-cols-5 gap-4 sm:gap-6">
                <div>
                  <label class="text-xs font-medium text-muted-foreground">{{ t.common?.name || 'Name' }}</label>
                  <p class="text-sm font-medium mt-0.5 text-white">{{ user.name || '—' }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-muted-foreground">{{ t.common?.email || 'Email' }}</label>
                  <p class="text-sm font-medium mt-0.5 text-white">{{ user.email || '—' }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-muted-foreground">{{ t.common?.phone || 'Phone' }}</label>
                  <p class="text-sm font-medium mt-0.5 text-white">{{ user.phone || '—' }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-muted-foreground">{{ t.member?.user_id || 'User ID' }}</label>
                  <p class="text-sm font-medium mt-0.5 text-white">#{{ user.id }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-muted-foreground">{{ t.member?.slug_label || 'Slug' }}</label>
                  <p class="text-sm font-medium mt-0.5 text-white font-mono text-xs">{{ user.slug }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- All Memberships Card -->
        <div class="bg-card text-card-foreground rounded-xl border border-border shadow-sm">
          <div class="p-4 sm:p-6 border-b border-border">
            <h2 class="text-lg font-semibold text-white">
              {{ t.member?.all_memberships || 'All Memberships' }} ({{ user.memberships?.length || 0 }})
            </h2>
          </div>
          <div class="p-4 sm:p-6">
            <div v-if="user.memberships && user.memberships.length > 0" class="space-y-3 sm:space-y-4">
              <div
                v-for="membership in user.memberships"
                :key="membership.id"
                class="border border-border rounded-lg p-4 sm:p-5 hover:bg-muted/10 transition-colors space-y-4"
                :class="membership.is_active ? 'ring-2 ring-green-500/50' : ''"
              >
                <!-- Core fields -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 text-sm">
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.membership_number || 'Membership Number' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white font-mono">{{ membership.membership_number }}</p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.registration_date || 'Registration Date' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ formatDateTime(membership.registration_date) }}</p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.job_title || 'Job Title' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ membership.job_title || '—' }}</p>
                  </div>
                </div>

                <!-- Public QR link — the exact URL this membership's QR code encodes. -->
                <div v-if="membership.slug">
                  <label class="text-xs font-medium text-white">{{ t.member?.qr_link || 'QR Code Link' }}</label>
                  <div class="mt-0.5 flex flex-wrap items-center gap-2">
                    <a
                      :href="publicMembershipUrl(membership.slug)"
                      target="_blank"
                      rel="noopener"
                      class="text-xs font-mono break-all text-white hover:underline"
                    >
                      {{ publicMembershipUrl(membership.slug) }}
                    </a>
                    <button
                      type="button"
                      @click="copyMembershipUrl(membership)"
                      class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border border-border bg-background px-2 py-1 text-xs font-medium transition-colors hover:bg-primary hover:text-primary-foreground"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                        <rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect>
                        <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path>
                      </svg>
                      {{ copiedMembershipSlug === membership.slug ? (t.common?.copied || 'Copied') : (t.common?.copy || 'Copy') }}
                    </button>
                  </div>
                </div>

                <!-- Card codes: barcode value & QR code encoded URL -->
                <CardCodes :membership="membership" />

                <!-- Status badges -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 text-sm">
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.status || 'Status' }}</label>
                    <p class="mt-0.5">
                      <span
                        :class="[
                          'inline-flex items-center px-2 py-0.5 rounded text-xs font-medium',
                          membership.is_active
                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                            : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                        ]"
                      >
                        {{ membership.is_active ? (t.member?.active || 'Active') : (t.member?.inactive || 'Inactive') }}
                      </span>
                    </p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.visibility || 'Visibility' }}</label>
                    <p class="mt-0.5">
                      <span
                        :class="[
                          'inline-flex items-center px-2 py-0.5 rounded text-xs font-medium',
                          membership.is_visible
                            ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200'
                            : 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200'
                        ]"
                      >
                        {{ membership.is_visible ? (t.member?.visible || 'Visible') : (t.member?.hidden || 'Hidden') }}
                      </span>
                    </p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.completion || 'Completion' }}</label>
                    <p class="mt-0.5">
                      <span
                        :class="[
                          'inline-flex items-center px-2 py-0.5 rounded text-xs font-medium',
                          membership.completed_at
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200'
                            : 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200'
                        ]"
                      >
                        {{ membership.completed_at ? (t.member?.completed || 'Completed') : (t.member?.incomplete || 'Incomplete') }}
                      </span>
                    </p>
                  </div>
                </div>

                <!-- Org / location -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 text-sm">
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.company || 'Company' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ membership.company_name || '—' }}</p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.partner || 'Partner' }}</label>
                    <div class="flex items-center gap-2 mt-0.5">
                      <img
                        v-if="membership.partner_image"
                        :src="membership.partner_image"
                        :alt="membership.partner_name"
                        class="w-5 h-5 rounded-full object-cover"
                      />
                      <p class="text-sm font-medium text-white truncate">{{ membership.partner_name || '—' }}</p>
                    </div>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.sales || 'Sales' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ membership.sale_name || '—' }}</p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.governorate || 'Governorate' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ membership.governorate_name || '—' }}</p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member?.city || 'City' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ membership.city_name || '—' }}</p>
                  </div>
                </div>

                <!-- Audit -->
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4 text-sm pt-2 border-t border-border/60">
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.common?.created_date || 'Created Date' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ formatDateTime(membership.created_at) }}</p>
                  </div>
                  <div>
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member_list?.table?.column_updated_date || 'Updated Date' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white">{{ formatDateTime(membership.updated_at) }}</p>
                  </div>
                  <div v-if="membership.creator">
                    <label class="text-xs font-medium text-muted-foreground">{{ t.member_list?.table?.column_creator || 'Creator' }}</label>
                    <p class="text-sm font-medium mt-0.5 text-white truncate">{{ membership.creator.name }}</p>
                    <p v-if="membership.creator.email" class="text-xs text-muted-foreground truncate">{{ membership.creator.email }}</p>
                  </div>
                </div>

                <!-- Contract image -->
                <div class="pt-4 border-t border-border">
                  <h3 class="text-sm font-semibold text-white mb-2 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                      <polyline points="14 2 14 8 20 8"/>
                    </svg>
                    {{ t.member?.contract_image_label || 'Contract Image' }}
                  </h3>
                  <div v-if="membership.contract_image_url" class="max-w-xs">
                    <a :href="membership.contract_image_url" target="_blank" rel="noopener">
                      <img :src="membership.contract_image_url" alt="Contract" class="w-full rounded-lg border border-border object-cover" />
                    </a>
                  </div>
                  <p v-else class="text-xs text-white/60">{{ t.member?.no_contract_image || 'No contract image uploaded.' }}</p>
                </div>

                <!-- Gallery -->
                <div class="pt-4 border-t border-border">
                  <h3 class="text-sm font-semibold text-white mb-2 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                      <circle cx="9" cy="9" r="2"/>
                      <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                    </svg>
                    {{ t.member?.gallery_label || 'Gallery' }}
                    <span v-if="membership.gallery_images?.length" class="text-xs text-muted-foreground">({{ membership.gallery_images.length }})</span>
                  </h3>
                  <div v-if="membership.gallery_images && membership.gallery_images.length > 0" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2">
                    <a
                      v-for="img in membership.gallery_images"
                      :key="img.id"
                      :href="img.url"
                      target="_blank"
                      rel="noopener"
                      class="aspect-square rounded-md overflow-hidden border border-border block"
                    >
                      <img :src="img.url" :alt="img.name" class="w-full h-full object-cover" />
                    </a>
                  </div>
                  <p v-else class="text-xs text-white/60">{{ t.member?.no_gallery_images || 'No gallery images uploaded.' }}</p>
                </div>

                <!-- Addresses -->
                <div class="pt-4 border-t border-border">
                  <h3 class="text-sm font-semibold text-white mb-3 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                      <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    {{ t.member?.addresses || 'Addresses' }}
                    <span v-if="membership.addresses?.length" class="text-xs text-muted-foreground">({{ membership.addresses.length }})</span>
                  </h3>
                  <div v-if="membership.addresses && membership.addresses.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                      v-for="address in membership.addresses"
                      :key="address.id"
                      class="p-4 bg-accent/30 rounded-lg border border-border hover:bg-accent/50 transition-colors"
                    >
                      <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-muted flex items-center justify-center border border-border">
                          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-white/70">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                          </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                          <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <span
                              class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border"
                              :class="addressTypeBadgeClass(address.type)"
                            >
                              {{ address.type_label || addressTypeLabel(address.type) }}
                            </span>
                          </div>
                          <p v-if="address.governorate_label || address.city_label" class="text-sm text-white mb-1">
                            <span class="font-medium">{{ [address.governorate_label, address.city_label].filter(Boolean).join(' - ') }}</span>
                          </p>
                          <p v-if="address.address" class="text-sm text-white/80 mb-2">{{ address.address }}</p>
                          <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-white/70">
                            <span v-if="address.street">
                              {{ t.member?.street || 'Street' }}: {{ address.street }}
                            </span>
                            <span v-if="address.building_number">
                              {{ t.member?.building_number || 'Building' }}: {{ address.building_number }}
                            </span>
                            <span v-if="address.apartment_number">
                              {{ t.member?.apartment_number || 'Apartment' }}: {{ address.apartment_number }}
                            </span>
                            <span v-if="address.floor_number">
                              {{ t.member?.floor_number || 'Floor' }}: {{ address.floor_number }}
                            </span>
                          </div>
                          <p v-if="address.special_mark" class="text-xs text-white/60 mt-2 italic">
                            {{ t.member?.special_mark_short || 'Mark' }}: {{ address.special_mark }}
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>
                  <p v-else class="text-xs text-white/60">{{ t.member?.no_addresses || 'No addresses added yet.' }}</p>
                </div>

                <!-- Family Members Section -->
                <div v-if="membership.family_members && membership.family_members.length > 0" class="pt-4 border-t border-border">
                  <h3 class="text-sm font-semibold text-white mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                      <circle cx="9" cy="7" r="4"></circle>
                      <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                      <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    {{ t.member?.family_members_count || 'Family Members' }} ({{ membership.family_members.length }})
                  </h3>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                      v-for="member in membership.family_members"
                      :key="member.id"
                      class="p-4 bg-accent/30 rounded-lg border border-border hover:bg-accent/50 transition-colors"
                    >
                      <div class="flex items-start gap-3">
                        <div v-if="member.photo_url" class="flex-shrink-0">
                          <img :src="member.photo_url" :alt="member.name" class="w-12 h-12 rounded-lg object-cover border border-border" />
                        </div>
                        <div v-else class="flex-shrink-0 w-12 h-12 rounded-lg bg-muted flex items-center justify-center border border-border">
                          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-white/70">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                          </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                          <div class="flex items-center gap-2 mb-1">
                            <h4 class="font-semibold text-white text-sm">{{ member.name }}</h4>
                            <span class="chip" :class="member.is_active ? 'chip-positive' : 'chip-neutral'">
                              {{ member.is_active ? (t.member?.active || 'Active') : (t.member?.inactive || 'Inactive') }}
                            </span>
                          </div>
                          <p class="text-xs text-white/80 mb-1">
                            <span class="font-medium">{{ member.relationship_label || member.relationship }}</span>
                            <span v-if="member.date_of_birth" class="ml-2">
                              • {{ t.member?.born_label || 'Born' }}: {{ formatDate(member.date_of_birth) }}
                            </span>
                          </p>
                          <div class="flex flex-wrap gap-3 text-xs text-white/70">
                            <span v-if="member.phone" class="flex items-center gap-1">
                              <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                              </svg>
                              {{ member.phone }}
                            </span>
                            <span v-if="member.email" class="flex items-center gap-1">
                              <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                              </svg>
                              {{ member.email }}
                            </span>
                          </div>
                        </div>
                        <div v-if="member.user_slug" class="flex gap-1 flex-shrink-0">
                          <Link
                            :href="route('admin.user.membership.show', member.user_slug)"
                            class="p-2 rounded-md border border-border hover:bg-accent transition-colors"
                            :title="t.common?.view || 'View'"
                            :aria-label="t.common?.view || 'View'"
                          >
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="value-info"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                          </Link>
                          <Link
                            :href="route('admin.user.membership.edit', member.user_slug)"
                            class="p-2 rounded-md border border-border hover:bg-accent transition-colors"
                            :title="t.common?.edit || 'Edit'"
                            :aria-label="t.common?.edit || 'Edit'"
                          >
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                          </Link>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div v-else-if="membership.family_members && membership.family_members.length === 0" class="pt-4 border-t border-border">
                  <p class="text-xs text-white/60">{{ t.member?.no_family_members_membership || 'No family members registered for this membership.' }}</p>
                </div>
              </div>
            </div>
            <div v-else class="text-center text-muted-foreground py-4">
              <p class="text-white">{{ t.member?.no_memberships || 'No memberships found.' }}</p>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-3 justify-end pt-2 sm:pt-4">
          <Link
            :href="route('admin.user.membership.list')"
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 px-3 py-1.5"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
              <path d="M15 18l-6-6 6-6"></path>
            </svg>
            {{ t.common?.back_to_list || 'Back to List' }}
          </Link>

          <button
            v-if="activeMembership && activeMembership.slug"
            @click="showQRCodeModal = true"
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 bg-blue-600 text-white shadow-xs hover:bg-blue-700 h-8 px-3 py-1.5"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
              <rect width="5" height="5" x="3" y="3" rx="1"></rect>
              <rect width="5" height="5" x="16" y="3" rx="1"></rect>
              <rect width="5" height="5" x="3" y="16" rx="1"></rect>
              <path d="M21 16h-3a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"></path>
              <path d="M21 8h-3a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3"></path>
            </svg>
            {{ t.member?.show_qr_code || 'Show QR Code' }}
          </button>

          <div class="flex items-center justify-center gap-2">
            <!-- Create Card -->
            <a
              :href="getCardGeneratorUrl(memberForActions)"
              target="_blank"
              class="inline-flex items-center cursor-pointer justify-center whitespace-nowrap text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 rounded-md gap-1.5 px-3"
              style="color:#D4AF6E;"
              :title="t.member_list?.table?.action_create_card || 'Create Card'"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            </a>
            <!-- Logs -->
            <Link
              :href="getLogsRoute(user.slug)"
              class="inline-flex items-center cursor-pointer justify-center whitespace-nowrap text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 rounded-md gap-1.5 px-3 text-blue-500 hover:!bg-blue-500/10 hover:!text-blue-500"
              :title="t.member_list?.table?.action_logs || 'View Activity Logs'"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-history w-3 h-3"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path><path d="M3 3v5h5"></path><path d="M12 7v5l4 2"></path></svg>
            </Link>
            <!-- Edit -->
            <Link
              v-if="user.slug"
              :href="route('admin.user.membership.edit', user.slug)"
              class="inline-flex items-center cursor-pointer justify-center whitespace-nowrap text-sm font-medium transition-all border bg-background shadow-xs hover:bg-primary hover:text-primary-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50 h-8 rounded-md gap-1.5 px-3 text-emerald-bright hover:!bg-emerald-bright/10 hover:!text-emerald-bright"
              :title="t.member?.edit_membership || 'Edit'"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-square-pen w-3 h-3"><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"></path></svg>
            </Link>
            <!-- Delete -->
            <button
              v-if="user.slug"
              @click="confirmDelete"
              class="inline-flex items-center cursor-pointer justify-center whitespace-nowrap text-sm font-medium transition-all border bg-background shadow-xs hover:bg-destructive/10 hover:text-destructive dark:bg-input/30 dark:border-input dark:hover:bg-destructive/10 h-8 rounded-md gap-1.5 px-3 text-destructive"
              :title="t.member?.delete_membership || 'Delete'"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash-2 w-3 h-3"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
            </button>
          </div>
        </div>

        <!-- Generated Cards Section -->
        <div v-for="membership in user.memberships" :key="'cards-' + membership.id" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-4">
          <h3 class="text-base font-semibold text-white flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            Cards — {{ membership.membership_number }}
          </h3>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Minimal Design -->
            <div class="rounded-lg border border-border bg-muted/20 p-3 space-y-2">
              <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-white">Card Design</span>
                <span v-if="getCardLayout(membership, 'minimal')" class="text-xs text-emerald-400">&#10003; Generated</span>
                <span v-else class="text-xs text-amber-400">Default layout</span>
              </div>
              <div class="card-flip-outer" @click="openAdminCardPopup(membership, 'minimal')">
                <div class="card-flip-container-admin" :style="{ aspectRatio: '8.5 / 5.5' }">
                  <div class="card-flip-inner-admin" :class="{ flipped: flipState[membership.id + '-minimal'] }">
                    <div class="card-face-admin card-face-front">
                      <CardPreview
                        :membership="{ membership_number: membership.membership_number, slug: membership.slug }"
                        :template="buildCardTemplate(membership, 'minimal')"
                        :partner="membership.partner_id ? { image: membership.partner_image } : null"
                        :overrides="getCardOverrides(membership, 'minimal')"
                        :values="getCardFieldValues(membership, 'minimal')"
                        display-width="100%"
                        @rendered="onCardRendered(membership.id, 'minimal', $event)"
                      />
                    </div>
                    <div class="card-face-admin card-face-back">
                      <img
                        :src="buildCardTemplate(membership, 'minimal')?.back_url || '/card-template_back_side.png'"
                        class="max-w-full h-auto rounded shadow"
                        style="max-height: 220px"
                        alt="Card back side"
                      />
                    </div>
                  </div>
                </div>
              </div>
              <div class="flex justify-end gap-2">
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-md border border-border bg-muted/30 text-white hover:bg-muted/50 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer"
                  @click="toggleCardFlip(membership.id, 'minimal')"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                  Flip
                </button>
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 text-white border border-blue-700 hover:bg-blue-700 px-2.5 py-1 text-xs font-medium shadow-sm transition-colors cursor-pointer"
                  @click="downloadCardCanvas(membership, 'minimal')"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                  Download
                </button>
              </div>
            </div>
          </div>
        </div>
        </div>
      </div>

      <!-- Loyalty points, wallet money, quiz plays, conversions, transfers and the family's own figures (read only; changes are made in Loyalty). -->
      <!-- Other numbers: notes only -->
      <ExtraPhones v-if="user.slug" :slug="user.slug" :phones="extraPhones" />

      <!-- Extra physical / soft cards: any number per member (primary or relative), same number or a different one. -->
      <div class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-4" data-testid="extra-cards">
        <h3 class="text-base font-semibold text-white flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
          {{ t.member?.extra_cards || 'Extra cards (physical / soft)' }}
        </h3>
        <p v-if="cardHolders.length === 0" class="text-xs text-muted-foreground">{{ t.member?.loyalty_none || 'Nothing yet.' }}</p>
        <div v-for="h in cardHolders" :key="'ec' + h.id" class="rounded-lg border border-border/60 p-3 space-y-2">
          <div class="flex flex-wrap items-center gap-x-3 text-sm">
            <span class="font-medium">{{ h.name }}</span>
            <span class="text-xs text-muted-foreground" dir="ltr">{{ h.number }}</span>
            <span v-if="h.isRelative" class="rounded-md bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300 px-2 py-0.5 text-xs">{{ t.member?.relative || 'Relative' }}</span>
          </div>
          <div v-for="c in (extraCards[h.id] || [])" :key="c.id" class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
            <span class="hidden rounded-md px-2 py-0.5 text-xs font-medium" :class="c.kind === 'physical' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'">{{ c.kind === 'physical' ? (t.member?.card_physical || 'Physical') : (t.member?.card_soft || 'Soft') }}</span>
            <span dir="ltr" class="tabular-nums">{{ c.card_number || h.number }}</span>
            <span v-if="!c.card_number" class="text-muted-foreground">{{ t.member?.card_same_number || 'same number' }}</span>
            <span v-if="c.source === 'order'" class="text-muted-foreground">#{{ c.order_id }}</span>
            <select :value="c.status" class="rounded-md border border-border bg-background px-1.5 py-0.5 text-xs min-w-[6rem]" @change="saveExtraCard(c, { status: $event.target.value })">
              <option value="requested">{{ t.member?.card_requested || 'Requested' }}</option>
              <option value="active">{{ t.member?.card_active || 'Active' }}</option>
              <option value="cancelled">{{ t.member?.card_cancelled || 'Cancelled' }}</option>
            </select>
            <select :value="c.kind" class="rounded-md border border-border bg-background px-1.5 py-0.5 text-xs min-w-[6rem]" @change="saveExtraCard(c, { kind: $event.target.value })">
              <option value="physical">{{ t.member?.card_physical || 'Physical' }}</option>
              <option value="soft">{{ t.member?.card_soft || 'Soft' }}</option>
            </select>
            <input v-card-number :value="c.card_number || ''" dir="ltr" inputmode="numeric" :placeholder="h.number" class="rounded-md border border-border bg-background px-1.5 py-0.5 text-xs w-28" @change="saveExtraCard(c, { card_number: $event.target.value.trim() }, h.id)" />
            <button type="button" class="ms-auto text-red-400 hover:underline" @click="removeExtraCard(c.id)">{{ t.member?.remove || 'Remove' }}</button>
          </div>
          <form class="flex flex-wrap items-end gap-2" @submit.prevent="addExtraCard(h.id)">
            <select v-model="newCard(h.id).kind" class="rounded-md border border-border bg-background px-2 py-1 text-sm min-w-[7rem]">
              <option value="physical">{{ t.member?.card_physical || 'Physical' }}</option>
              <option value="soft">{{ t.member?.card_soft || 'Soft' }}</option>
            </select>
            <input v-card-number v-model="newCard(h.id).card_number" dir="ltr" inputmode="numeric" :placeholder="t.member?.card_number_optional || 'Different number (optional)'" class="rounded-md border border-border bg-background px-2 py-1 text-sm min-w-[10rem] flex-1" />
            <input v-model.number="newCard(h.id).quantity" type="number" min="1" max="20" class="rounded-md border border-border bg-background px-2 py-1 text-sm w-20" />
            <button type="submit" class="rounded-md bg-primary px-3 py-1 text-sm text-primary-foreground min-w-[5rem]">{{ t.member?.add || 'Add' }}</button>
          </form>
          <p v-if="cardErrors[h.id]" class="text-xs text-red-400">{{ cardErrors[h.id] }}</p>
        </div>
      </div>

      <!-- Card deliveries: every hand-over of cards to this member — courier, date, cards, photos, notes. -->
      <div v-if="deliveries" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-3" data-testid="member-deliveries">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="flex items-center gap-2 text-base font-semibold text-white">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><path d="M16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            {{ t.card_deliveries?.title || 'Card deliveries' }}
            <span class="chip chip-neutral">{{ deliveries.length }}</span>
          </h3>
          <Link :href="route('admin.card-deliveries.index')" class="text-xs text-blue-400 hover:underline">{{ t.card_deliveries?.all_deliveries || 'All deliveries' }}</Link>
        </div>
        <div v-if="canManageDeliveries">
          <button v-if="!addingDelivery" type="button" class="h-9 min-w-[9rem] rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground" @click="addingDelivery = true">{{ t.card_deliveries?.add_title || 'Record a card delivery' }}</button>
          <DeliveryForm v-else :user-id="user.id" :couriers="deliveryCouriers" @done="addingDelivery = false" />
        </div>
        <p v-if="!deliveries.length" class="text-sm text-muted-foreground">{{ t.card_deliveries?.empty || 'No card deliveries yet.' }}</p>
        <div v-else class="divide-y divide-border rounded-lg border border-border">
          <DeliveryItem v-for="d in deliveries" :key="d.id" :d="d" :couriers="deliveryCouriers" :can-manage="canManageDeliveries" />
        </div>
      </div>

      <!-- Staff notes about this member: everyone reads them, only the author edits or deletes his own. -->
      <div v-if="notes" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-3" data-testid="member-notes">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="flex items-center gap-2 text-base font-semibold text-white">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
            {{ t.member_notes?.title || 'Member notes' }}
            <span class="chip chip-neutral">{{ notes.length }}</span>
          </h3>
          <Link v-if="canSeeNotesPage" :href="route('admin.member-notes.index')" class="text-xs text-blue-400 hover:underline">{{ t.member_notes?.all_notes || 'All notes' }}</Link>
        </div>
        <form v-if="canAddNotes" class="space-y-2" @submit.prevent="addNote">
          <textarea v-model="noteBody" rows="3" maxlength="5000" :placeholder="t.member_notes?.placeholder || 'Write the note…'" class="w-full rounded-md border border-border bg-background px-2 py-1.5 text-sm" data-testid="member-note-body" />
          <p v-if="noteError" class="text-xs text-red-400">{{ noteError }}</p>
          <button type="submit" :disabled="!noteBody.trim()" class="h-9 min-w-[8rem] rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50">{{ t.member_notes?.add || 'Add note' }}</button>
        </form>
        <p v-if="!notes.length" class="text-sm text-muted-foreground">{{ t.member_notes?.empty || 'No notes yet.' }}</p>
        <div v-else class="divide-y divide-border rounded-lg border border-border">
          <NoteItem v-for="n in notes" :key="n.id" :note="n" />
        </div>
      </div>

      <!-- Referral: the code this member entered (the discount it gave, what the referrer earned) and the referrer's details. Read only. -->
      <div v-if="referral" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-4" data-testid="member-referral">
        <h3 class="text-base font-semibold text-white flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
          {{ t.member?.referral || 'Referral' }}
        </h3>

        <div v-if="referral.brought_by" class="space-y-3">
          <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div class="rounded-lg border border-border p-3">
              <div class="text-xs text-muted-foreground">{{ t.member?.referral_code_entered || 'Code entered' }}</div>
              <div class="mt-1"><span class="chip chip-accent tabular-nums" dir="ltr">{{ referral.brought_by.code }}</span></div>
            </div>
            <div class="rounded-lg border border-border p-3">
              <div class="text-xs text-muted-foreground">{{ t.member?.referral_discount || 'Discount given' }}</div>
              <div class="text-lg font-bold tabular-nums value-positive" dir="ltr">{{ referral.brought_by.discount }} EGP</div>
            </div>
            <div class="rounded-lg border border-border p-3">
              <div class="text-xs text-muted-foreground">{{ t.member?.referral_entered_at || 'Entered' }}</div>
              <div class="text-sm font-medium tabular-nums" dir="ltr">{{ referral.brought_by.entered_at }}</div>
              <span class="chip chip-neutral mt-1">{{ referral.brought_by.source }}</span>
            </div>
            <div class="rounded-lg border border-border p-3">
              <div class="text-xs text-muted-foreground">{{ t.member?.referral_referrer_earned || 'Referrer earned from this member' }}</div>
              <div class="text-lg font-bold tabular-nums value-info" dir="ltr">{{ referral.brought_by.referrer_earned }} EGP</div>
            </div>
          </div>

          <div v-if="referral.brought_by.subscription" class="rounded-lg border border-border p-3 text-sm flex flex-wrap items-center gap-2">
            <span class="text-muted-foreground">{{ t.member?.referral_used_on || 'Discount used on subscription' }}</span>
            <span class="chip chip-neutral" dir="ltr">#{{ referral.brought_by.subscription.id }}</span>
            <span class="chip chip-info" dir="ltr">{{ referral.brought_by.subscription.method }} · {{ referral.brought_by.subscription.channel }}</span>
            <span class="chip" :class="referral.brought_by.subscription.status === 'accepted' ? 'chip-positive' : 'chip-warning'">{{ referral.brought_by.subscription.status }}</span>
            <span class="tabular-nums font-semibold" dir="ltr">{{ referral.brought_by.subscription.amount }} EGP / {{ referral.brought_by.subscription.months }} {{ t.member?.months || 'months' }}</span>
            <span class="value-muted tabular-nums" dir="ltr">{{ referral.brought_by.subscription.paid_at }}</span>
          </div>
          <p v-else class="text-sm value-warning">{{ t.member?.referral_not_used || 'Not subscribed yet — the discount waits for the first subscription.' }}</p>

          <div v-if="referral.brought_by.rewards.length" class="overflow-x-auto rounded-lg border border-border">
            <table class="w-full text-xs sm:text-sm">
              <thead><tr class="border-b border-border">
                <th class="text-left text-muted-foreground font-medium px-2 py-1.5">{{ t.member?.referral_reward || 'Reward to the referrer' }}</th>
                <th class="text-right text-muted-foreground font-medium px-2 py-1.5">{{ t.member?.amount || 'Amount' }}</th>
                <th class="text-center text-muted-foreground font-medium px-2 py-1.5">{{ t.member?.status || 'Status' }}</th>
                <th class="text-left text-muted-foreground font-medium px-2 py-1.5 hidden md:table-cell">{{ t.member?.payment_notes || 'Notes' }}</th>
                <th class="text-left text-muted-foreground font-medium px-2 py-1.5 hidden sm:table-cell">{{ t.member?.payment_date || 'Date' }}</th>
              </tr></thead>
              <tbody>
                <tr v-for="w in referral.brought_by.rewards" :key="w.id" class="border-b border-border last:border-0">
                  <td class="px-2 py-1.5"><span class="chip chip-accent">{{ w.kind }}</span> <span v-if="w.plan" class="chip chip-neutral">{{ w.plan }}</span></td>
                  <td class="px-2 py-1.5 text-right tabular-nums font-semibold" :class="w.status === 'reversed' ? 'value-negative' : 'value-positive'" dir="ltr">{{ w.amount }} EGP</td>
                  <td class="px-2 py-1.5 text-center"><span class="chip" :class="w.status === 'paid' ? 'chip-positive' : (w.status === 'reversed' ? 'chip-negative' : 'chip-warning')">{{ w.status }}</span></td>
                  <td class="px-2 py-1.5 value-muted hidden md:table-cell">{{ w.note || '—' }}</td>
                  <td class="px-2 py-1.5 value-muted tabular-nums whitespace-nowrap hidden sm:table-cell" dir="ltr">{{ w.at }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- The code's owner -->
          <div v-if="referral.referrer" class="rounded-lg border border-border p-3 space-y-2" data-testid="member-referrer">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="text-xs text-muted-foreground">{{ t.member?.referral_owner || 'Code owner (referrer)' }}</div>
              <a v-if="!referral.referrer.missing && !referral.referrer.deleted" :href="route('admin.user.membership.show', referral.referrer.slug)" target="_blank" rel="noopener" class="text-xs value-info hover:underline">{{ t.member?.open_new_tab || 'Open in a new tab' }} ↗</a>
              <a v-else-if="referral.referrer.deleted" :href="route('admin.user.membership.trash', { search: referral.referrer.phone || referral.referrer.number })" target="_blank" rel="noopener" class="text-xs value-info hover:underline">{{ t.member?.open_trash || 'Account deleted — open it in Trash (restore there)' }} ↗</a>
            </div>
            <p v-if="referral.referrer.missing" class="text-sm value-negative">{{ t.member?.referral_owner_missing || 'The card that owned this code no longer exists.' }} <span dir="ltr">{{ referral.referrer.number }}</span></p>
            <template v-else>
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-white">{{ referral.referrer.name }}</span>
                <span v-if="referral.referrer.deleted" class="chip chip-negative">{{ t.member?.deleted || 'Deleted' }} <span dir="ltr">{{ referral.referrer.deleted_at }}</span></span>
                <span class="chip chip-neutral tabular-nums" dir="ltr">{{ referral.referrer.number }}</span>
                <span v-if="referral.referrer.card_state" class="chip" :class="['active','trial'].includes(referral.referrer.card_state) ? (referral.referrer.card_state === 'trial' ? 'chip-warning' : 'chip-positive') : 'chip-negative'">{{ referral.referrer.card_state }}</span>
                <span v-if="referral.referrer.member_type" class="chip chip-accent">{{ referral.referrer.member_type }}</span>
              </div>
              <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-sm">
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.phone || 'Phone' }}</span><a v-if="referral.referrer.phone" :href="`tel:${referral.referrer.phone}`" class="tabular-nums value-info" dir="ltr">{{ referral.referrer.phone }}</a><span v-else>—</span></div>
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.email || 'Email' }}</span><span class="break-all">{{ referral.referrer.email || '—' }}</span></div>
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.expiration_date || 'Expires' }}</span><span class="tabular-nums" dir="ltr">{{ referral.referrer.expiration_date || '' }}</span></div>
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.joined || 'Joined' }}</span><span class="tabular-nums" dir="ltr">{{ referral.referrer.joined_at || '—' }}</span></div>
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.referral_brought || 'Members brought' }}</span><span class="tabular-nums font-semibold" dir="ltr">{{ referral.referrer.referred_count }}</span></div>
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.referral_total_earned || 'Total referral earnings' }}</span><span class="tabular-nums font-semibold value-positive" dir="ltr">{{ referral.referrer.total_earned }} EGP</span></div>
                <div><span class="text-xs text-muted-foreground block">{{ t.member?.wallet_balance || 'Wallet' }}</span><span class="tabular-nums font-semibold value-info" dir="ltr">{{ referral.referrer.wallet_balance }} EGP</span></div>
              </div>
            </template>
          </div>
        </div>
        <p v-else class="text-sm value-muted">{{ t.member?.referral_none || 'This member did not enter a referral code.' }}</p>

        <div v-if="referral.my_referrals.count" class="text-sm flex flex-wrap items-center gap-2 border-t border-border pt-3">
          <span class="text-muted-foreground">{{ t.member?.referral_this_member_brought || 'This member brought' }}</span>
          <span class="chip chip-info tabular-nums" dir="ltr">{{ referral.my_referrals.count }}</span>
          <span class="text-muted-foreground">{{ t.member?.referral_earned || 'earned' }}</span>
          <span class="chip chip-positive tabular-nums" dir="ltr">{{ referral.my_referrals.earned }} EGP</span>
          <a :href="route('admin.referrals.index', { search: user.phone || user.name })" target="_blank" rel="noopener" class="text-xs value-info hover:underline">{{ t.member?.open_new_tab || 'Open in a new tab' }} ↗</a>
        </div>
      </div>

      <div v-if="loyalty" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-4" data-testid="member-loyalty">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-base font-semibold text-white">{{ t.member?.loyalty_wallet || 'Loyalty & wallet' }}</h3>
          <Link :href="route('admin.loyalty.index', { search: user.phone || user.name })" class="text-xs text-blue-400 hover:underline">{{ t.member?.loyalty_manage || 'Give or take points / wallet money' }}</Link>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
          <div class="rounded-lg border border-border p-3"><div class="text-xs text-muted-foreground">{{ t.member?.loyalty_points || 'Loyalty points' }}</div><div class="text-lg font-bold tabular-nums" dir="ltr">{{ loyalty.balance }}</div></div>
          <div class="rounded-lg border border-border p-3"><div class="text-xs text-muted-foreground">{{ t.member?.loyalty_worth || 'Worth' }}</div><div class="text-lg font-bold tabular-nums" dir="ltr">{{ loyalty.egp_value }} EGP</div></div>
          <div class="rounded-lg border border-border p-3"><div class="text-xs text-muted-foreground">{{ t.member?.wallet_balance || 'Wallet' }}</div><div class="text-lg font-bold tabular-nums text-emerald-500" dir="ltr">{{ loyalty.wallet_balance }} EGP</div></div>
          <div class="rounded-lg border border-border p-3"><div class="text-xs text-muted-foreground">{{ t.member?.loyalty_min || 'Smallest conversion' }}</div><div class="text-lg font-bold tabular-nums" dir="ltr">{{ loyalty.min_convert_egp }} EGP</div></div>
        </div>

        <div>
          <h4 class="text-sm font-semibold mb-1">{{ t.member?.loyalty_conversions || 'Points converted to wallet' }}</h4>
          <p v-if="!loyalty.conversions.length" class="text-xs text-muted-foreground">{{ t.member?.loyalty_none || 'Nothing yet.' }}</p>
          <div v-else class="divide-y divide-border rounded-lg border border-border text-sm">
            <div v-for="(c, i) in loyalty.conversions" :key="'conv' + i" class="flex flex-wrap gap-x-3 px-2.5 py-1.5">
              <span class="tabular-nums text-red-500" dir="ltr">-{{ c.points }}</span>
              <span class="tabular-nums text-emerald-500" dir="ltr">+{{ c.egp ?? '—' }} EGP</span>
              <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ c.at }}</span>
            </div>
          </div>
        </div>

        <div>
          <h4 class="text-sm font-semibold mb-1">{{ t.member?.loyalty_plays || 'Quiz plays' }}</h4>
          <p v-if="!loyalty.plays.length" class="text-xs text-muted-foreground">{{ t.member?.loyalty_none || 'Nothing yet.' }}</p>
          <div v-else class="divide-y divide-border rounded-lg border border-border text-sm max-h-72 overflow-y-auto">
            <div v-for="p in loyalty.plays" :key="p.play_id" class="flex flex-wrap gap-x-3 px-2.5 py-1.5">
              <span class="font-mono text-xs">{{ p.quiz }}</span>
              <span class="text-emerald-500">{{ p.right }} {{ t.member?.right_word || 'right' }}</span>
              <span class="text-red-500">{{ p.wrong }} {{ t.member?.wrong_word || 'wrong' }}</span>
              <span class="tabular-nums font-semibold" :class="p.points < 0 ? 'text-red-500' : 'text-emerald-500'" dir="ltr">{{ p.points > 0 ? '+' : '' }}{{ p.points }}</span>
              <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ p.at }}</span>
            </div>
          </div>
        </div>

        <div>
          <h4 class="text-sm font-semibold mb-1">{{ t.member?.loyalty_transfers || 'Transfers to and from members' }}</h4>
          <p v-if="!loyalty.transfers.length" class="text-xs text-muted-foreground">{{ t.member?.loyalty_none || 'Nothing yet.' }}</p>
          <div v-else class="divide-y divide-border rounded-lg border border-border text-sm">
            <div v-for="(x, i) in loyalty.transfers" :key="'tr' + i" class="flex flex-wrap gap-x-3 px-2.5 py-1.5">
              <span :class="x.direction === 'out' ? 'text-red-500' : 'text-emerald-500'">{{ x.direction === 'out' ? (t.member?.sent_word || 'Sent') : (t.member?.received_word || 'Received') }}</span>
              <span class="tabular-nums font-semibold" dir="ltr">{{ x.amount }} {{ x.kind === 'wallet' ? 'EGP' : '' }}</span>
              <span>{{ x.other_name }}</span>
              <span class="text-xs text-muted-foreground" dir="ltr">{{ x.other_phone }} · {{ x.status }}</span>
              <span class="ms-auto text-xs text-muted-foreground" dir="ltr">{{ x.at }}</span>
            </div>
          </div>
        </div>

        <div v-if="loyalty.family.length">
          <h4 class="text-sm font-semibold mb-1">{{ t.member?.loyalty_family || 'Family points and wallet' }}</h4>
          <div class="divide-y divide-border rounded-lg border border-border text-sm" data-testid="loyalty-family">
            <div v-for="f in loyalty.family" :key="f.user_id" class="flex flex-wrap gap-x-3 px-2.5 py-1.5">
              <span class="font-semibold">{{ f.name }}</span>
              <span class="text-xs text-muted-foreground">{{ f.relationship }} · {{ f.membership_number }}</span>
              <span class="tabular-nums" dir="ltr">{{ f.balance }}</span>
              <span class="tabular-nums text-emerald-500" dir="ltr">{{ f.wallet_balance }} EGP</span>
              <span class="ms-auto text-xs text-muted-foreground">{{ f.plays }} {{ t.member?.loyalty_plays || 'Quiz plays' }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Subscription payments made through the app / website: method, state, amount, receipts. -->
      <div v-for="membership in user.memberships" :key="'subs-' + membership.id" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-4" data-testid="subscription-payments">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-base font-semibold text-white flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            {{ t.member?.subscription_payments || 'Subscription payments' }} — {{ membership.membership_number }}
          </h3>
          <span v-if="membership.plan === 'trial'" class="rounded-md bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300 px-2 py-0.5 text-xs font-medium">{{ t.member?.on_trial || 'On free trial' }}</span>
          <button
            v-if="user.slug"
            type="button"
            class="inline-flex h-8 min-w-[8rem] items-center justify-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium hover:bg-primary hover:text-primary-foreground"
            data-testid="trial-history-open"
            @click="trialHistoryOpen = true"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
            {{ t.member?.trial_history || 'Trial history' }}
          </button>
        </div>
        <div v-if="membership.subscriptions?.length" class="space-y-3">
          <div v-for="sub in membership.subscriptions" :key="sub.id" class="rounded-lg border border-border/60 p-3 space-y-2 text-xs sm:text-sm">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-semibold text-white">{{ formatAmount(sub.amount) }} {{ t.member?.currency || 'EGP' }}</span>
              <span class="text-muted-foreground">· {{ sub.months }} {{ t.member?.payment_months || 'Months' }}</span>
              <span class="rounded-md bg-muted px-1.5 py-0.5 text-xs font-medium">{{ subscriptionMethodLabel(sub.method) }}</span>
              <span v-if="sub.channel" class="rounded-md bg-muted px-1.5 py-0.5 text-xs">{{ sub.channel === 'mobile' ? (t.member?.channel_mobile || 'Mobile app') : (t.member?.channel_website || 'Website') }}</span>
              <span :class="['rounded-md px-1.5 py-0.5 text-xs font-medium', subscriptionStatusClass(sub.status)]">{{ subscriptionStatusLabel(sub.status) }}</span>
              <span class="ms-auto text-muted-foreground whitespace-nowrap">{{ sub.created_at }}</span>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-muted-foreground">
              <div v-if="sub.reference"><dt class="inline font-medium">{{ t.member?.payment_reference || 'Reference' }}:</dt> <dd class="inline text-white" dir="ltr">{{ sub.reference }}</dd></div>
              <div v-if="sub.email"><dt class="inline font-medium">{{ t.member?.payment_email || 'Email' }}:</dt> <dd class="inline text-white" dir="ltr">{{ sub.email }}</dd></div>
              <div v-if="sub.paid_at"><dt class="inline font-medium">{{ t.member?.payment_paid_at || 'Paid at' }}:</dt> <dd class="inline text-white">{{ sub.paid_at }}</dd></div>
              <div v-if="sub.confirmed_by"><dt class="inline font-medium">{{ t.member?.payment_confirmed_by || 'Confirmed by' }}:</dt> <dd class="inline text-white">{{ sub.confirmed_by }} ({{ sub.confirmed_at }})</dd></div>
              <div v-if="sub.paymob_transaction_id"><dt class="inline font-medium">Paymob {{ t.member?.payment_transaction || 'transaction' }}:</dt> <dd class="inline text-white" dir="ltr">{{ sub.paymob_transaction_id }}</dd></div>
              <div v-if="sub.paymob_reference"><dt class="inline font-medium">Paymob {{ t.member?.payment_reference || 'Reference' }}:</dt> <dd class="inline text-white" dir="ltr">{{ sub.paymob_reference }}</dd></div>
              <div v-if="sub.paymob_response_code"><dt class="inline font-medium">{{ t.member?.payment_response || 'Gateway response' }}:</dt> <dd class="inline text-white" dir="ltr">{{ sub.paymob_response_code }}</dd></div>
              <div v-if="sub.rejection_reason" class="text-red-400"><dt class="inline font-medium">{{ t.member?.payment_rejected || 'Rejected' }}:</dt> <dd class="inline">{{ sub.rejection_reason }}</dd></div>
            </dl>
            <!-- Receipts open in a new browser tab. -->
            <div v-if="sub.receipts?.length" class="flex flex-wrap gap-2 pt-1">
              <a v-for="receipt in sub.receipts" :key="receipt.id" :href="receipt.url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-md border border-border px-2 py-1 text-xs hover:bg-muted/40">
                🧾 {{ receipt.name }} ↗
              </a>
            </div>
          </div>
          <Link :href="route('admin.subscription.index', { status: '' })" class="inline-block text-xs text-blue-400 hover:underline">{{ t.member?.open_payments_queue || 'Open the payments queue' }}</Link>
        </div>
        <div v-else class="text-sm text-muted-foreground">{{ t.member?.no_subscription_payments || 'No subscription payments for this membership yet.' }}</div>
      </div>

      <!-- Payments Section — hidden per admin request -->
      <template v-if="false">
      <div v-for="membership in user.memberships" :key="'payments-' + membership.id" class="rounded-xl border border-border bg-card p-4 sm:p-6 space-y-4">
        <h3 class="text-base font-semibold text-white flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
          Payments — {{ membership.membership_number }}
        </h3>
        <div v-if="membership.member_payments?.length" class="overflow-x-auto">
          <table class="w-full text-xs sm:text-sm">
            <thead>
              <tr class="border-b border-border">
                <th class="text-left text-muted-foreground font-medium px-2 py-1.5">{{ t.member?.payment_amount || 'Amount' }}</th>
                <th class="text-center text-muted-foreground font-medium px-2 py-1.5">{{ t.member?.payment_months || 'Months' }}</th>
                <th class="text-center text-muted-foreground font-medium px-2 py-1.5 hidden sm:table-cell">{{ t.member?.payment_period || 'Period' }}</th>
                <th class="text-left text-muted-foreground font-medium px-2 py-1.5 hidden lg:table-cell">{{ t.member?.payment_notes || 'Notes' }}</th>
                <th class="text-left text-muted-foreground font-medium px-2 py-1.5 hidden md:table-cell">{{ t.member?.payment_date || 'Date' }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="pmt in membership.member_payments" :key="pmt.id" class="border-b border-border/50 hover:bg-muted/20">
                <td class="px-2 py-1.5 font-medium text-white">{{ formatAmount(pmt.amount) }}</td>
                <td class="px-2 py-1.5 text-center text-muted-foreground">{{ pmt.months_paid }}</td>
                <td class="px-2 py-1.5 text-center text-muted-foreground whitespace-nowrap hidden sm:table-cell">{{ pmt.from_date }} → {{ pmt.to_date }}</td>
                <td class="px-2 py-1.5 text-muted-foreground hidden lg:table-cell">{{ pmt.notes || '—' }}</td>
                <td class="px-2 py-1.5 text-muted-foreground whitespace-nowrap hidden md:table-cell">{{ pmt.created_at }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-sm text-muted-foreground">{{ t.member?.no_payments || 'No payments recorded for this membership.' }}</div>
      </div>
      </template>

      <!-- Membership Card Modal -->
    <Modal :show="showCardModal" max-width="xl" @close="showCardModal = false">
      <div class="p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold text-white">{{ t.member?.membership_card || 'Membership Card' }}</h2>
          <button
            @click="showCardModal = false"
            class="text-gray-400 hover:text-white transition-colors"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
              <path d="M18 6L6 18"></path>
              <path d="M6 6l12 12"></path>
            </svg>
          </button>
        </div>
        <div ref="membershipCardRef" class="flex justify-center mb-4 bg-white p-4 rounded-lg">
          <MembershipCard v-if="activeMembership" :user="user" :membership="activeMembership" />
        </div>
      </div>
    </Modal>

    <!-- QR Code Modal -->
    <Modal :show="showQRCodeModal" max-width="md" @close="showQRCodeModal = false">
      <div class="p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold text-white">{{ t.member?.membership_qr_code || 'Membership QR Code' }}</h2>
          <button
            @click="showQRCodeModal = false"
            class="text-gray-400 hover:text-white transition-colors"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
              <path d="M18 6L6 18"></path>
              <path d="M6 6l12 12"></path>
            </svg>
          </button>
        </div>
        <div class="flex flex-col items-center space-y-4">
          <div class="bg-white p-4 rounded-lg">
            <canvas ref="qrcodeCanvas" class="mx-auto"></canvas>
          </div>
          <div class="text-center">
            <p class="text-sm text-muted-foreground mb-2">{{ t.member?.qr_scan_help || 'Scan this QR code to view membership details' }}</p>
            <p class="text-xs text-muted-foreground font-mono break-all">{{ membershipUrl }}</p>
          </div>
          <button
            @click="downloadQRCode"
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all bg-primary text-primary-foreground shadow-xs hover:bg-primary/90 h-9 px-4 py-2"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="7 10 12 15 17 10"></polyline>
              <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            {{ t.member?.download_qr_code || 'Download QR Code' }}
          </button>
        </div>
      </div>
    </Modal>

    <!-- Card Popup Modal -->
    <Modal :show="showAdminCardPopup" max-width="2xl" @close="showAdminCardPopup = false">
      <div class="p-4 sm:p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold text-white">
            {{ 'Card Design' }} — {{ adminPopupMembership?.membership_number }}
          </h2>
          <button
            @click="showAdminCardPopup = false"
            class="text-gray-400 hover:text-white transition-colors"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
              <path d="M18 6L6 18"></path>
              <path d="M6 6l12 12"></path>
            </svg>
          </button>
        </div>
        <div class="flex justify-center mb-3">
          <div class="w-full max-w-lg">
            <div class="card-flip-outer">
              <div class="card-flip-container-admin" :style="{ aspectRatio: '8.5 / 5.5' }">
                <div class="card-flip-inner-admin" :class="{ flipped: flipState['popup'] }">
                  <div class="card-face-admin card-face-front">
                    <div class="bg-white rounded-md p-2 flex justify-center">
                      <CardPreview
                        v-if="adminPopupMembership"
                        :membership="{ membership_number: adminPopupMembership.membership_number, slug: adminPopupMembership.slug }"
                        :template="buildCardTemplate(adminPopupMembership, adminPopupMode)"
                        :partner="adminPopupMembership.partner_id ? { image: adminPopupMembership.partner_image } : null"
                        :overrides="getCardOverrides(adminPopupMembership, adminPopupMode)"
                        :values="getCardFieldValues(adminPopupMembership, adminPopupMode)"
                        display-width="100%"
                        @rendered="onPopupCardRendered($event)"
                      />
                    </div>
                  </div>
                  <div class="card-face-admin card-face-back">
                    <div class="bg-white rounded-md p-2 flex justify-center">
                      <img
                        :src="buildCardTemplate(adminPopupMembership, adminPopupMode)?.back_url || '/card-template_back_side.png'"
                        class="max-w-full h-auto rounded shadow"
                        alt="Card back side"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="flex justify-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-md border border-border bg-muted/30 text-white hover:bg-muted/50 px-3 py-1.5 text-sm font-medium shadow-sm transition-colors cursor-pointer"
            @click="toggleCardFlip('popup', '')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
            Flip Card
          </button>
        </div>
      </div>
    </Modal>
    <TrialHistoryDialog :open="trialHistoryOpen" :user-slug="user?.slug" @close="trialHistoryOpen = false" />
  </MemberLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted, reactive } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import QRCode from "qrcode";
import html2canvas from "html2canvas";
import MemberLayout from "../Member/MemberLayout.vue";
import Modal from "@/Components/Modal.vue";
import MembershipCard from "./_components/MembershipCard.vue";
import NoteItem from "@/Pages/Admin/MemberNotes/NoteItem.vue";
import DeliveryForm from "@/Pages/Admin/CardDeliveries/DeliveryForm.vue";
import DeliveryItem from "@/Pages/Admin/CardDeliveries/DeliveryItem.vue";
import CardCodes from "@/Pages/Admin/MembershipCard/_components/CardCodes.vue";
import CardPreview from "@/Pages/Admin/MembershipCard/_components/CardPreview.vue";
import ExtraPhones from "@/Pages/Admin/User/Member/QuickAdd/ExtraPhones.vue";
import TrialHistoryDialog from "@/Pages/Admin/User/Member/_components/Form/TrialHistoryDialog.vue";
import { publicMembershipUrl, membershipQrUrl } from "@/composables/usePublicMembershipUrl.js";

const trialHistoryOpen = ref(false);
const props = defineProps({
  user: {
    type: Object,
    required: true,
  },
  extraPhones: { type: Array, default: () => [] },
  cardTemplates: {
    type: Object,
    default: () => ({}),
  },
  loyalty: {
    type: Object,
    default: null,
  },
  referral: { type: Object, default: null },
  notes: {
    type: Array,
    default: null,
  },
  deliveries: { type: Array, default: null },
  deliveryCouriers: { type: Array, default: () => [] },
  canManageDeliveries: { type: Boolean, default: false },
  extraCards: {
    type: Object,
    default: () => ({}),
  },
});

// Staff notes: the permission list comes from the shared auth user (the super admin holds everything).
const canNote = (perm) => (page.props.auth?.user?.roles || []).includes('super_admin') || (page.props.auth?.user?.permissions || []).includes(perm);
const canAddNotes = computed(() => canNote('add member notes'));
const canSeeNotesPage = computed(() => canNote('view member notes'));
const addingDelivery = ref(false);
const noteBody = ref("");
const noteError = ref("");
function addNote() {
  noteError.value = "";
  router.post(route('admin.member-notes.store'), { user_id: props.user.id, body: noteBody.value }, {
    preserveScroll: true,
    onSuccess: () => { noteBody.value = ""; },
    onError: (e) => { noteError.value = Object.values(e)[0] || 'Could not save.'; },
  });
}

// Extra cards: every member on this page (each primary card and its relatives) can hold several.
const cardHolders = computed(() => (props.user.memberships || []).flatMap((m) => [
  { id: m.id, name: props.user.name, number: m.membership_number, isRelative: false },
  ...(m.family_members || []).map((r) => ({ id: r.id, name: r.name, number: r.membership_number, isRelative: true })),
]));
const newCards = reactive({});
const cardErrors = reactive({});
const newCard = (id) => (newCards[id] ||= { kind: 'physical', card_number: '', quantity: 1 });
function addExtraCard(id) {
  const f = newCard(id);
  router.post(route('admin.member-extra-cards.store'), { membership_id: id, ...f }, {
    preserveScroll: true,
    onSuccess: () => { cardErrors[id] = ''; newCards[id] = { kind: f.kind, card_number: '', quantity: 1 }; },
    onError: (e) => { cardErrors[id] = e.card_number || Object.values(e)[0] || ''; },
  });
}
function saveExtraCard(c, change, holderId) {
  router.put(route('admin.member-extra-cards.update', c.id), { kind: c.kind, card_number: c.card_number, status: c.status, note: c.note, ...change }, {
    preserveScroll: true,
    onError: (e) => { cardErrors[holderId ?? 0] = e.card_number || Object.values(e)[0] || ''; },
  });
}
function removeExtraCard(cardId) {
  if (!confirm(t.value.member?.confirm_remove_card || 'Remove this card?')) return;
  router.delete(route('admin.member-extra-cards.destroy', cardId), { preserveScroll: true });
}

const page = usePage();
const t = computed(() => page.props.translations?.admin || {});

const SUBSCRIPTION_METHODS = {
  paymob: ['member.method_paymob', 'Online (Paymob)'],
  vodafone_cash: ['member.method_vodafone_cash', 'Vodafone Cash'],
  instapay: ['member.method_instapay', 'Instapay'],
  cash_on_delivery: ['member.method_cod', 'Cash on delivery'],
};
const SUBSCRIPTION_STATUSES = {
  pending: ['member.status_pending', 'Pending', 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'],
  accepted: ['member.status_accepted', 'Paid', 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'],
  rejected: ['member.status_rejected', 'Rejected', 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'],
  refunded: ['member.status_refunded', 'Refunded', 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200'],
  canceled: ['member.status_canceled', 'Canceled', 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200'],
};
const lookup = (path) => path.split('.').reduce((o, k) => o?.[k], t.value);
const subscriptionMethodLabel = (m) => (SUBSCRIPTION_METHODS[m] ? lookup(SUBSCRIPTION_METHODS[m][0]) || SUBSCRIPTION_METHODS[m][1] : m);
const subscriptionStatusLabel = (s) => (SUBSCRIPTION_STATUSES[s] ? lookup(SUBSCRIPTION_STATUSES[s][0]) || SUBSCRIPTION_STATUSES[s][1] : s);
const subscriptionStatusClass = (s) => SUBSCRIPTION_STATUSES[s]?.[2] || 'bg-muted';

const showCardModal = ref(false);
const showQRCodeModal = ref(false);
const showAdminCardPopup = ref(false);
const adminPopupMembership = ref(null);
const adminPopupMode = ref('minimal');
const qrcodeCanvas = ref(null);
const membershipCardRef = ref(null);
const membershipUrl = ref("");
const copiedMembershipSlug = ref(null);
const flipState = reactive({});
const renderedCanvases = reactive({});
const popupRenderedCanvas = ref(null);

function toggleCardFlip(membershipId, mode) {
  const key = `${membershipId}-${mode}`;
  flipState[key] = !flipState[key];
}

function openAdminCardPopup(membership, mode) {
  adminPopupMembership.value = membership;
  adminPopupMode.value = mode;
  flipState['popup'] = false;
  showAdminCardPopup.value = true;
}

function onPopupCardRendered(event) {
  popupRenderedCanvas.value = event.canvas;
}

/* Address type rendered read-only here; the edit page owns the CRUD. */
function addressTypeLabel(type) {
  if (!type) return t.value.member?.address_type || 'Address';
  return t.value.member?.[`address_type_${type}`] || type;
}

function addressTypeBadgeClass(type) {
  switch (type) {
    case 'home':
      return 'bg-emerald-500/20 text-emerald-200 border-emerald-500/40';
    case 'work':
      return 'bg-blue-500/20 text-blue-200 border-blue-500/40';
    default:
      return 'bg-slate-500/20 text-slate-200 border-slate-500/40';
  }
}

const activeMembership = computed(() => {
  if (!props.user.memberships || props.user.memberships.length === 0) {
    return null;
  }
  return props.user.memberships.find((m) => m.is_active) || props.user.memberships[0];
});

const memberForActions = computed(() => {
  const m = activeMembership.value;
  if (!m) return null;
  return {
    name: props.user.name,
    avatar_url: props.user.avatar_url,
    membership: m,
  };
});

const getCardGeneratorUrl = (member) => {
  if (!member) return '#';
  const params = new URLSearchParams();
  if (member.name) params.set('name', member.name);
  if (member.membership?.membership_number) params.set('policy', member.membership.membership_number);
  if (member.membership?.expiration_date) {
    const d = new Date(member.membership.expiration_date);
    params.set('valid', `${d.getMonth() + 1} / ${d.getFullYear()}`);
  }
  if (member.membership?.slug) {
    params.set('slug', member.membership.slug);
    params.set('url', membershipQrUrl(member.membership.slug));
  }
  if (member.avatar_url) params.set('avatar', member.avatar_url);
  if (member.membership?.job_title_ar) params.set('member_ar', member.membership.job_title_ar);
  if (member.membership?.job_title_en) params.set('member_en', member.membership.job_title_en);
  if (member.membership?.job_title) params.set('member', member.membership.job_title);
  if (member.membership?.company_name_ar) params.set('status_ar', member.membership.company_name_ar);
  if (member.membership?.company_name_en) params.set('status_en', member.membership.company_name_en);
  if (member.membership?.company_name) params.set('status', member.membership.company_name);
  if (member.membership?.partner_id) params.set('partner', String(member.membership.partner_id));
  return `${route('admin.card-generator')}?${params.toString()}`;
};

const getLogsRoute = (slug) => {
  if (!slug) {
    return route('admin.user.membership.list');
  }
  try {
    return route('admin.user.membership.logs', slug);
  } catch (error) {
    console.error('Error generating logs route:', error);
    return route('admin.user.membership.list');
  }
};

const copyMembershipUrl = async (membership) => {
  const url = publicMembershipUrl(membership?.slug);
  if (!url) {
    return;
  }

  try {
    await navigator.clipboard.writeText(url);
  } catch {
    // Clipboard API is unavailable (older browser / insecure context) — fall
    // back to a throwaway textarea so the button still works.
    const textarea = document.createElement("textarea");
    textarea.value = url;
    textarea.style.position = "fixed";
    textarea.style.opacity = "0";
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand("copy");
    document.body.removeChild(textarea);
  }

  copiedMembershipSlug.value = membership.slug;
  setTimeout(() => {
    if (copiedMembershipSlug.value === membership.slug) {
      copiedMembershipSlug.value = null;
    }
  }, 2000);
};

const generateQRCode = async () => {
  if (!activeMembership.value || !activeMembership.value.slug) {
    return;
  }

  try {
    membershipUrl.value = membershipQrUrl(activeMembership.value?.slug);

    if (qrcodeCanvas.value) {
      await QRCode.toCanvas(qrcodeCanvas.value, membershipUrl.value, {
        width: 300,
        margin: 2,
        color: {
          dark: "#000000",
          light: "#FFFFFF",
        },
      });
    }
  } catch (error) {
    console.error("Error generating QR code:", error);
  }
};

const downloadQRCode = () => {
  if (!qrcodeCanvas.value) return;

  const link = document.createElement("a");
  link.download = `membership-qrcode-${activeMembership.value?.membership_number || "qr"}.png`;
  link.href = qrcodeCanvas.value.toDataURL("image/png");
  link.click();
};

watch(showQRCodeModal, (newVal) => {
  if (newVal) {
    setTimeout(() => {
      generateQRCode();
    }, 100);
  }
});

const getUserInitials = (name) => {
  if (!name) return "??";
  return name
    .split(" ")
    .map((n) => n[0])
    .join("")
    .toUpperCase()
    .slice(0, 2);
};

const formatDateTime = (dateString) => {
  if (!dateString) return "—";
  try {
    const date = new Date(dateString);
    return date.toLocaleString("en-US", {
      year: "numeric",
      month: "short",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch (error) {
    return dateString;
  }
};

const formatDate = (dateString) => {
  if (!dateString) return "";
  try {
    const date = new Date(dateString);
    return date.toLocaleDateString("en-US", { year: "numeric", month: "short", day: "numeric" });
  } catch (error) {
    return dateString;
  }
};

const formatAmount = (amount) => {
  if (amount === null || amount === undefined) return '-';
  return Number(amount).toFixed(2);
};

function onCardRendered(membershipId, mode, event) {
  const key = `${membershipId}-${mode}`;
  renderedCanvases[key] = event.canvas;
}

function getCardLayout(membership, mode) {
  if (!membership.card_layouts) return null;
  const layout = membership.card_layouts.find((cl) => cl.mode === mode) || null;
  if (!layout) return null;
  return layout;
}

function getCardOverrides(membership, mode) {
  const layout = getCardLayout(membership, mode);
  if (!layout) return null;
  return {
    qr: layout.qr_x != null ? { x: Number(layout.qr_x), y: Number(layout.qr_y), scale: Number(layout.qr_scale) } : undefined,
    fields: layout.fields_x != null ? { x: Number(layout.fields_x), y: Number(layout.fields_y), scale: Number(layout.fields_scale) } : undefined,
    partner: layout.partner_x != null ? { x: Number(layout.partner_x), y: Number(layout.partner_y), scale: Number(layout.partner_scale) } : undefined,
  };
}

function buildCardTemplate(membership, mode) {
  const cl = getCardLayout(membership, mode);
  if (cl?.card_template) {
    return {
      ...cl.card_template,
      layout: cl.layout || cl.card_template.layout,
      card_empty_url: cl.card_template.card_empty_url,
      hidden_fields: cl.card_template.hidden_fields,
    };
  }
  const wanted = membership.partner_id ? 'with_partner' : 'no_partner';
  const fallback = props.cardTemplates[wanted] || props.cardTemplates.with_partner || props.cardTemplates.no_partner || null;
  if (!fallback) return null;
  return {
    ...fallback,
    layout: fallback.layout,
    card_empty_url: fallback.card_empty_url,
    hidden_fields: fallback.hidden_fields,
  };
}

function getCardFieldValues(membership, mode) {
  const cl = getCardLayout(membership, mode);
  if (!cl?.field_values) return null;
  return cl.field_values;
}

function downloadCardCanvas(membership, mode) {
  const key = `${membership.id}-${mode}`;
  const canvas = renderedCanvases[key];
  if (!canvas) return;
  const a = document.createElement('a');
  a.download = `card-${membership.membership_number}-${mode}.png`;
  a.href = canvas.toDataURL('image/png');
  a.click();
}

function confirmDelete() {
  if (!confirm('Are you sure you want to delete this member? They will be moved to trash.')) return;
  router.delete(route('admin.user.membership.destroy', props.user.slug), {
    preserveScroll: true,
    onSuccess: () => {
      router.visit(route('admin.user.membership.list'));
    },
  });
}

onMounted(() => {
});
</script>

<style lang="scss" scoped>
.card-flip-outer {
  cursor: pointer;
}

.card-flip-container-admin {
  width: 100%;
  perspective: 1200px;
  contain: layout paint;
}

.card-flip-inner-admin {
  position: relative;
  width: 100%;
  height: 100%;
  transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
  transform-style: preserve-3d;
}

.card-flip-inner-admin.flipped {
  transform: rotateY(180deg);
}

.card-face-admin {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
  -webkit-transform: translate3d(0, 0, 0);
  transform: translate3d(0, 0, 0);
  border-radius: 8px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.card-face-front {
  z-index: 2;
}

.card-face-back {
  -webkit-transform: rotateY(180deg) translate3d(0, 0, 0);
  transform: rotateY(180deg) translate3d(0, 0, 0);
}
</style>
