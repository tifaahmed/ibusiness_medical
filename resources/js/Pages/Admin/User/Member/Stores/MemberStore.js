import { recordResponse } from '@/utils/errorTrack';
import { defineStore } from 'pinia';
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { useNotification } from '@/composables/useNotification';
import { validateMemberForm } from '../validation/memberValidation';
import { afterSave } from '@/composables/useSaveAndStay';

// Every field the create/update form actually owns — used to take a clean
// snapshot of what is about to be sent, without dragging along the
// useForm() helper's own methods (transform, reset, data, ...).
const FORM_FIELD_KEYS = [
    'id', 'slug', 'name', 'email', 'phone', 'phone_verified', 'password', 'password_confirmation',
    'avatar', 'avatar_url', 'membership_number', 'takeover_membership_id', 'national_id', 'registration_date',
    'expiration_date', 'is_active', 'is_visible', 'is_paid', 'is_trial', 'trial_ends_at', 'trial_locked', 'fixed_code', 'fixed_code_expires_at', 'payment_type', 'member_kind',
    'membership_completed_at', 'has_member_payments', 'initial_payment_amount',
    'initial_payment_type', 'initial_payment_months_paid', 'initial_payment_from_date',
    'initial_payment_to_date', 'initial_payment_notes', 'job_title', 'company_id',
    'partner_id', 'sales_id', 'governorate_id', 'city_id', 'address_type', 'address',
    'street', 'building_number', 'apartment_number', 'floor_number', 'special_mark',
    'contract_image', 'contract_image_url', 'contract_image_remove', 'gallery_images',
    'gallery_existing', 'gallery_remove_ids',
];

// A File isn't worth (or safe) to serialize whole — swap it for a description.
// Passwords are masked the same way: whether one was typed matters for
// debugging, the characters typed do not.
const describeValue = (key, value) => {
    if (value instanceof File) return `<file: ${value.name}, ${value.size} bytes, ${value.type || 'unknown type'}>`;
    if (Array.isArray(value)) return value.map((item) => describeValue(key, item));
    if ((key === 'password' || key === 'password_confirmation') && value) return `<hidden, ${String(value).length} chars>`;
    return value;
};

// A plain-object snapshot of the form as it stands right now, safe to
// JSON.stringify and hand to a programmer alongside whatever the server sent
// back — the two halves of "what happened" on one screen.
const snapshotFormFields = (form) => {
    const snapshot = {};
    FORM_FIELD_KEYS.forEach((key) => {
        snapshot[key] = describeValue(key, form[key]);
    });
    return snapshot;
};

// The literal wire payload — every entry actually appended to the FormData
// that goes over the network, in the order it was appended. This is what a
// programmer needs when a field silently didn't make it into the request at
// all, which a snapshot of the form's own state can't show.
const formDataToLog = (formData) => {
    const entries = [];
    for (const [key, value] of formData.entries()) {
        const isPassword = key === 'password' || key === 'password_confirmation';
        entries.push({
            key,
            value: value instanceof File
                ? `<file: ${value.name}, ${value.size} bytes, ${value.type || 'unknown type'}>`
                : (isPassword && value ? `<hidden, ${String(value).length} chars>` : value),
        });
    }
    return entries;
};

export const useMemberStore = defineStore('member', {
    state: () => ({
        form: useForm({
            id: null,
            slug: '',
            name: '',
            email: '',
            phone: '',
            phone_verified: false,
            password: '',
            password_confirmation: '',
            avatar: null,
            avatar_url: null,
            membership_number: '',
            takeover_membership_id: '',
            national_id: '',
            registration_date: '',
            expiration_date: '',
            is_active: false,  // Default to false - will be set properly in setMember
            is_visible: true,  // Default to true
            is_paid: false,  // Default to false
            is_trial: false, // plan = trial
            trial_ends_at: '', // required with is_trial; <= expiration_date
            trial_locked: false, // the trial date has passed: the box is closed (server-decided)
            fixed_code: '',  // create only: a fixed login code for this member (super admin)
            fixed_code_expires_at: '',
            payment_type: '',
            member_kind: '',  // individual | company — chosen by the admin on create
            membership_completed_at: null,  // read-only, from server
            has_member_payments: false,     // read-only, from server — gates the edit-mode Payment card
            initial_payment_amount: '',
            initial_payment_type: 'commission',
            initial_payment_months_paid: '',
            initial_payment_from_date: '',
            initial_payment_to_date: '',
            initial_payment_notes: '',
            job_title: { ar: '', en: '' },
            company_id: null,
            partner_id: null,
            sales_id: null,
            governorate_id: null,
            city_id: null,
            address_type: 'home',
            address: '',
            street: '',
            building_number: '',
            apartment_number: '',
            floor_number: '',
            special_mark: '',
            contract_image: null,           // new File pending upload
            contract_image_url: null,       // existing URL (edit mode)
            contract_image_remove: false,   // ask the server to drop the existing one
            gallery_images: [],             // new Files pending upload
            gallery_existing: [],           // [{ id, url, name }, ...] for edit mode
            gallery_remove_ids: [],         // IDs of existing media to delete
        }),
        validationErrors: null,
        members: reactive([]),
        isLoading: false,
        // What the last submit actually sent and what the server actually sent
        // back — for the "Advanced Error Track" tab, so a failure can be
        // handed to a programmer as a full trace instead of a screenshot of
        // the field-level messages alone.
        debugLog: null,
    }),

    actions: {
        async initializeForm() {
            // Reset all form fields for new member creation
            this.debugLog = null;
            this.form.id = null;
            this.form.slug = '';
            this.form.name = '';
            this.form.email = '';
            this.form.phone = '';
            this.form.password = '';
            this.form.password_confirmation = '';
            this.form.avatar = null;
            this.form.avatar_url = null;

            this.form.national_id = '';

            // Generate unique 4-digit membership number from API
            try {
                const response = await axios.get('/api/membership-number/generate');
                this.form.membership_number = response.data.membership_number;
                console.log('Generated unique membership number:', response.data.membership_number);
            } catch (error) {
                console.error('Failed to generate membership number:', error);
                // Fallback to client-side generation if API fails
                const randomFourDigit = Math.floor(1000 + Math.random() * 9000);
                this.form.membership_number = randomFourDigit.toString();
                console.log('Using fallback membership number:', this.form.membership_number);
            }

            // Set registration_date to today's date
            const today = new Date();
            const year = today.getFullYear();
            const month = String(today.getMonth() + 1).padStart(2, '0');
            const day = String(today.getDate()).padStart(2, '0');
            this.form.registration_date = `${year}-${month}-${day}`;
            this.form.expiration_date = '';
            this.form.is_active = true;  // Default to true for new members
            this.form.is_visible = true;  // Default to true for new members
            this.form.is_paid = false;  // Default to false for new members
            this.form.is_trial = false;
            this.form.trial_ends_at = '';
            this.form.trial_locked = false;
            this.form.fixed_code = '';
            this.form.fixed_code_expires_at = '';
            this.form.payment_type = '';
            this.form.member_kind = '';
            this.form.membership_completed_at = null;
            this.form.has_member_payments = false;
            this.form.initial_payment_amount = '';
            this.form.initial_payment_type = 'commission';
            this.form.initial_payment_months_paid = '';
            this.form.initial_payment_from_date = '';
            this.form.initial_payment_to_date = '';
            this.form.initial_payment_notes = '';
            this.form.job_title = { ar: '', en: '' };
            this.form.company_id = null;
            this.form.partner_id = null;
            this.form.sales_id = null;
            this.form.governorate_id = null;
            this.form.city_id = null;
            this.form.address_type = 'home';
            this.form.address = '';
            this.form.street = '';
            this.form.building_number = '';
            this.form.apartment_number = '';
            this.form.floor_number = '';
            this.form.special_mark = '';
            this.form.contract_image = null;
            this.form.contract_image_url = null;
            this.form.contract_image_remove = false;
            this.form.gallery_images = [];
            this.form.gallery_existing = [];
            this.form.gallery_remove_ids = [];
            this.validationErrors = null;
        },

        setMembers(members) {
            this.members = members;
        },

        setMember(member) {
            // Reset form first, then set values to ensure proper reactivity
            this.form.id = member.id;
            this.form.slug = member.slug || '';
            this.form.name = member.name || '';
            this.form.email = member.email || '';
            this.form.phone = member.phone || '';
            this.form.phone_verified = !!member.phone_verified;
            this.form.password = '';
            this.form.password_confirmation = '';
            this.form.avatar = null;
            this.form.avatar_url = member.avatar_url || null;
            this.form.membership_number = member.membership?.membership_number || '';
            this.form.national_id = member.membership?.national_id || '';
            this.form.registration_date = member.membership?.registration_date_formatted || member.membership?.registration_date || '';
            this.form.expiration_date = member.membership?.expiration_date_formatted || member.membership?.expiration_date || '';
            // Explicitly set is_active based on membership data - use Boolean() to ensure proper type
            this.form.is_active = Boolean(member.membership?.is_active);
            this.form.is_visible = Boolean(member.membership?.is_visible ?? true);
            this.form.is_paid = Boolean(member.membership?.is_paid);
            this.form.is_trial = Boolean(member.membership?.is_trial);
            this.form.trial_ends_at = member.membership?.trial_ends_at || '';
            this.form.trial_locked = Boolean(member.membership?.trial_locked);
            this.form.payment_type = member.membership?.payment_type || '';
            this.form.member_kind = member.membership?.member_kind || 'individual';
            this.form.membership_completed_at = member.membership?.completed_at || null;
            this.form.has_member_payments = Boolean(member.membership?.has_member_payments);
            this.form.initial_payment_amount = '';
            this.form.initial_payment_type = 'commission';
            this.form.initial_payment_months_paid = '';
            this.form.initial_payment_from_date = '';
            this.form.initial_payment_to_date = '';
            this.form.initial_payment_notes = '';
            this.form.job_title = member.membership?.job_title || { ar: '', en: '' };
            this.form.company_id = member.membership?.company_id ?? null;
            this.form.partner_id = member.membership?.partner_id ?? null;
            this.form.sales_id = member.membership?.sales_id ?? null;
            this.form.governorate_id = member.membership?.governorate_id ?? null;
            this.form.city_id = member.membership?.city_id ?? null;
            // Prefill the primary address the form edits (first row; null on
            // a member who somehow has none — governorate still comes from
            // the membership columns).
            const primaryAddress = member.membership?.address;
            this.form.address_type = primaryAddress?.type || 'home';
            this.form.address = primaryAddress?.address || '';
            this.form.street = primaryAddress?.street || '';
            if (primaryAddress?.governorate_id) this.form.governorate_id = primaryAddress.governorate_id;
            if (primaryAddress?.city_id) this.form.city_id = primaryAddress.city_id;
            this.form.building_number = primaryAddress?.building_number || '';
            this.form.apartment_number = primaryAddress?.apartment_number || '';
            this.form.floor_number = primaryAddress?.floor_number || '';
            this.form.special_mark = primaryAddress?.special_mark || '';
            this.form.contract_image = null;
            this.form.contract_image_url = member.membership?.contract_image_url || null;
            this.form.contract_image_remove = false;
            this.form.gallery_images = [];
            this.form.gallery_existing = Array.isArray(member.membership?.gallery_images)
                ? member.membership.gallery_images.map((img) => ({ id: img.id, url: img.url, name: img.name }))
                : [];
            this.form.gallery_remove_ids = [];
        },

        async submitForm(familyMembers = []) {
            this.isLoading = true;
            try {
                console.log('=== Form Submission Started ===');
                console.log('Form data:', {
                    name: this.form.name,
                    email: this.form.email,
                    membership_number: this.form.membership_number,
                    registration_date: this.form.registration_date,
                    expiration_date: this.form.expiration_date,
                    is_active: this.form.is_active,
                    has_avatar: !!this.form.avatar,
                });
                console.log('Family members:', familyMembers);

                // Validate with Zod before submitting
                const validation = validateMemberForm({
                    name: this.form.name,
                    email: this.form.email,
                    phone: this.form.phone,
                    password: '',
                    password_confirmation: '',
                    membership_number: this.form.membership_number,
                    national_id: this.form.national_id,
                    registration_date: this.form.registration_date,
                    expiration_date: this.form.expiration_date,
                    is_active: this.form.is_active,
                    is_visible: this.form.is_visible,
                    is_paid: this.form.is_paid,
                    is_trial: this.form.is_trial,
                    trial_ends_at: this.form.is_trial ? this.form.trial_ends_at : '',
                    payment_type: this.form.payment_type,
                    member_kind: this.form.member_kind,
                    company_id: this.form.company_id,
                    sales_id: this.form.sales_id,
                    governorate_id: this.form.governorate_id,
                    city_id: this.form.city_id,
                    initial_payment_amount: this.form.initial_payment_amount,
                    initial_payment_type: this.form.initial_payment_type,
                    initial_payment_months_paid: this.form.initial_payment_months_paid,
                    initial_payment_from_date: this.form.initial_payment_from_date,
                    initial_payment_to_date: this.form.initial_payment_to_date,
                    initial_payment_notes: this.form.initial_payment_notes,
                },false);

                if (!validation.isValid) {
                    console.error('Validation errors:', validation.errors);
                    this.validationErrors = validation.errors;
                    // Nothing was sent — the client-side check stopped it before a
                    // request existed — but the advanced tab still needs something
                    // to show, so it records the form as it stood and why it never
                    // left the browser.
                    this.debugLog = {
                        request: {
                            method: 'POST',
                            url: route('admin.user.membership.store'),
                            at: new Date().toISOString(),
                            fields: snapshotFormFields(this.form),
                            note: 'Not actually sent — blocked by client-side validation below.',
                        },
                        response: {
                            at: new Date().toISOString(),
                            errors: validation.errors,
                            note: 'Client-side validation failure. The server was never reached.',
                        },
                    };
                    useNotification().error('Please fix the validation errors');
                    this.isLoading = false;
                    return;
                }

                this.validationErrors = null;

                // Prepare form data with family members
                const formData = new FormData();
                formData.append('name', this.form.name);
                formData.append('email', this.form.email);
                if (this.form.phone) formData.append('phone', this.form.phone);
                if (this.form.avatar) {
                    formData.append('avatar', this.form.avatar);
                }
                formData.append('membership_number', this.form.membership_number || '');
                if (this.form.takeover_membership_id) formData.append('takeover_membership_id', this.form.takeover_membership_id);
                formData.append('national_id', this.form.national_id || '');
                formData.append('registration_date', this.form.registration_date || '');
                formData.append('expiration_date', this.form.expiration_date || '');
                formData.append('is_active', this.form.is_active ? '1' : '0');
                formData.append('is_visible', this.form.is_visible ? '1' : '0');
                formData.append('is_paid', this.form.is_paid ? '1' : '0');
                formData.append('is_trial', this.form.is_trial ? '1' : '0');
                if (this.form.is_trial && this.form.trial_ends_at) formData.append('trial_ends_at', this.form.trial_ends_at);
                if (this.form.fixed_code) {
                    formData.append('fixed_code', this.form.fixed_code);
                    if (this.form.fixed_code_expires_at) formData.append('fixed_code_expires_at', this.form.fixed_code_expires_at);
                }
                if (this.form.payment_type) formData.append('payment_type', this.form.payment_type);
                if (this.form.is_paid) {
                    formData.append('initial_payment_amount', this.form.initial_payment_amount ?? '');
                    formData.append('initial_payment_type', this.form.initial_payment_type || 'commission');
                    formData.append('initial_payment_months_paid', this.form.initial_payment_months_paid ?? '');
                    formData.append('initial_payment_from_date', this.form.initial_payment_from_date || '');
                    formData.append('initial_payment_to_date', this.form.initial_payment_to_date || '');
                    if (this.form.initial_payment_notes) formData.append('initial_payment_notes', this.form.initial_payment_notes);
                }
                if (this.form.job_title?.ar) formData.append('job_title[ar]', this.form.job_title.ar);
                if (this.form.job_title?.en) formData.append('job_title[en]', this.form.job_title.en);
                if (this.form.company_id) formData.append('company_id', this.form.company_id);
                if (this.form.partner_id) formData.append('partner_id', this.form.partner_id);
                if (this.form.sales_id) formData.append('sales_id', this.form.sales_id);
                if (this.form.governorate_id) formData.append('governorate_id', this.form.governorate_id);
                if (this.form.city_id) formData.append('city_id', this.form.city_id);
                // Primary address detail — the governorate above is the only
                // required field of the set.
                formData.append('address_type', this.form.address_type || 'home');
                if (this.form.address) formData.append('address', this.form.address);
                if (this.form.street) formData.append('street', this.form.street);
                if (this.form.building_number) formData.append('building_number', this.form.building_number);
                if (this.form.apartment_number) formData.append('apartment_number', this.form.apartment_number);
                if (this.form.floor_number) formData.append('floor_number', this.form.floor_number);
                if (this.form.special_mark) formData.append('special_mark', this.form.special_mark);

                // Contract & gallery images
                if (this.form.contract_image) {
                    formData.append('contract_image', this.form.contract_image);
                }
                if (Array.isArray(this.form.gallery_images)) {
                    this.form.gallery_images.forEach((file) => {
                        formData.append('gallery_images[]', file);
                    });
                }

                // Append family members data
                familyMembers.forEach((member, index) => {
                    formData.append(`family_members[${index}][name]`, member.name);
                    formData.append(`family_members[${index}][relationship]`, member.relationship);
                    if (member.date_of_birth) {
                        formData.append(`family_members[${index}][date_of_birth]`, member.date_of_birth);
                    }
                    if (member.phone) {
                        formData.append(`family_members[${index}][phone]`, member.phone);
                    }
                    if (member.national_id) {
                        formData.append(`family_members[${index}][national_id]`, member.national_id);
                    }
                    if (member.email) {
                        formData.append(`family_members[${index}][email]`, member.email);
                    }
                    formData.append(`family_members[${index}][is_active]`, member.is_active ? '1' : '0');
                    ['membership_number', 'fee_type', 'fee_plan', 'monthly_price', 'year_price'].forEach((key) => {
                        if (member[key]) {
                            formData.append(`family_members[${index}][${key}]`, member[key]);
                        }
                    });
                    if (member.photo_file) {
                        console.log(`Appending photo file for family member ${index}:`, member.photo_file.name, member.photo_file.type);
                        formData.append(`family_members[${index}][photo]`, member.photo_file);
                    }
                });

                console.log('FormData prepared, submitting...');
                console.log('Route:', route('admin.user.membership.store'));
                console.log('FormData entries count:', Array.from(formData.entries()).length);

                const storeRoute = route('admin.user.membership.store');
                console.log('Posting to:', storeRoute);

                // Snapshot of exactly what is going out, before the request is
                // fired — the "sent to server" half of the advanced error track.
                this.debugLog = {
                    request: {
                        method: 'POST',
                        url: storeRoute,
                        at: new Date().toISOString(),
                        fields: formDataToLog(formData),
                    },
                    response: null,
                };

                router.post(storeRoute, formData, {
                    preserveScroll: true,
                    forceFormData: true,
                    onBefore: (visit) => {
                        console.log('=== Request starting ===');
                        console.log('Visit details:', visit);
                        return true;
                    },
                    onStart: (visit) => {
                        console.log('=== Request started ===');
                        console.log('Visit:', visit);
                    },
                    onProgress: (progress) => {
                        console.log('=== Request progress ===', progress);
                    },
                    onSuccess: (page) => {
                        console.log('=== Form Submission Success ===');
                        console.log('Page object:', page);
                        console.log('Page URL:', page.url);
                        console.log('Page props:', page.props);
                        console.log('Page component:', page.component);
                        useNotification().success('Member created successfully');
                        this.debugLog = null;
                        this.initializeForm();
                        afterSave(route('admin.user.membership.list'));
                    },
                    onError: (errors) => {
                        console.error('=== Form Submission Error ===');
                        console.error('Error object:', errors);
                        console.error('Error keys:', Object.keys(errors));
                        console.error('Full error details:', JSON.stringify(errors, null, 2));

                        // Merge server errors with client validation errors
                        this.validationErrors = { ...this.validationErrors, ...errors };
                        if (this.debugLog) {
                            recordResponse(this.debugLog, errors);
                        }
                        useNotification().error('Failed to create member');
                    },
                    onFinish: () => {
                        console.log('=== Form Submission Finished ===');
                    }
                });
            } catch (error) {
                console.error('=== Unexpected Error in submitForm ===');
                console.error('Error:', error);
                console.error('Error message:', error.message);
                console.error('Error stack:', error.stack);
                if (this.debugLog) {
                    this.debugLog.response = {
                        at: new Date().toISOString(),
                        errors: {},
                        clientException: `${error.name}: ${error.message}`,
                    };
                }
                useNotification().error('An unexpected error occurred');
            } finally {
                this.isLoading = false;
            }
        },

        async updateMember() {
            this.isLoading = true;
            try {
                // Validate with Zod before submitting
                const validation = validateMemberForm({
                    name: this.form.name,
                    email: this.form.email,
                    phone: this.form.phone,
                    password: this.form.password,
                    password_confirmation: this.form.password_confirmation,
                    membership_number: this.form.membership_number,
                    national_id: this.form.national_id,
                    registration_date: this.form.registration_date,
                    expiration_date: this.form.expiration_date,
                    is_active: this.form.is_active,
                    is_visible: this.form.is_visible,
                    is_paid: this.form.is_paid,
                    is_trial: this.form.is_trial,
                    trial_ends_at: this.form.is_trial ? this.form.trial_ends_at : '',
                    payment_type: this.form.payment_type,
                    company_id: this.form.company_id,
                    sales_id: this.form.sales_id,
                    governorate_id: this.form.governorate_id,
                    city_id: this.form.city_id,
                    membership_completed_at: this.form.membership_completed_at,
                    has_member_payments: this.form.has_member_payments,
                    initial_payment_amount: this.form.initial_payment_amount,
                    initial_payment_type: this.form.initial_payment_type,
                    initial_payment_months_paid: this.form.initial_payment_months_paid,
                    initial_payment_from_date: this.form.initial_payment_from_date,
                    initial_payment_to_date: this.form.initial_payment_to_date,
                    initial_payment_notes: this.form.initial_payment_notes,
                },true);

                // Use PUT method for update
                // The route expects {user} parameter which is the slug
                const userSlug = this.form.slug || this.form.id;
                const updateUrl = route('admin.user.membership.update', userSlug);

                if (!validation.isValid) {
                    this.validationErrors = validation.errors;
                    // Nothing was sent — the client-side check stopped it before a
                    // request existed — but the advanced tab still needs something
                    // to show, so it records the form as it stood and why it never
                    // left the browser.
                    this.debugLog = {
                        request: {
                            method: 'POST (spoofed PUT)',
                            url: updateUrl,
                            at: new Date().toISOString(),
                            fields: snapshotFormFields(this.form),
                            note: 'Not actually sent — blocked by client-side validation below.',
                        },
                        response: {
                            at: new Date().toISOString(),
                            errors: validation.errors,
                            note: 'Client-side validation failure. The server was never reached.',
                        },
                    };
                    useNotification().error('Please fix the validation errors');
                    this.isLoading = false;
                    return;
                }

                this.validationErrors = null;

                // Snapshot of exactly what is going out, before the request is
                // fired — the "sent to server" half of the advanced error track.
                this.debugLog = {
                    request: {
                        method: 'POST (spoofed PUT)',
                        url: updateUrl,
                        at: new Date().toISOString(),
                        fields: snapshotFormFields(this.form.data()),
                    },
                    response: null,
                };

                // A literal PUT with a multipart body is silently dropped by
                // PHP before Laravel ever sees it — PHP only auto-parses
                // multipart/form-data into $_POST/$_FILES for POST, not for
                // PUT/PATCH. That is why every field here can look present in
                // this snapshot and still come back "required" from the
                // server: the request that actually reaches PHP is empty.
                // The fix Inertia itself recommends is to send a real POST
                // with a spoofed `_method`, exactly like submitForm() above
                // already does for create.
                this.form
                    .transform((data) => ({ ...data, _method: 'put' }))
                    .post(updateUrl, {
                        preserveScroll: true,
                        forceFormData: true,
                        onSuccess: () => {
                            useNotification().success('Member updated successfully');
                            this.debugLog = null;
                            this.initializeForm();
                            afterSave(route('admin.user.membership.list'));
                        },
                        onError: (errors) => {
                            // Merge server errors with client validation errors
                            this.validationErrors = { ...this.validationErrors, ...errors };
                            if (this.debugLog) {
                                recordResponse(this.debugLog, errors);
                            }
                            useNotification().error('Failed to update member');
                        }
                    });
            } catch (error) {
                console.error('Error updating member:', error);
                if (this.debugLog) {
                    this.debugLog.response = {
                        at: new Date().toISOString(),
                        errors: {},
                        clientException: `${error.name}: ${error.message}`,
                    };
                }
                useNotification().error('An unexpected error occurred');
            } finally {
                this.isLoading = false;
            }
        },

        async deleteMember(slug) {
            this.isLoading = true;
            try {
                await router.delete(route('admin.user.membership.destroy', slug), {
                    preserveScroll: true,
                    onSuccess: () => {
                        useNotification().success('Member deleted successfully');
                        router.reload({ only: ['users'] });
                    },
                    onError: (errors) => {
                        console.error('Delete error:', errors);
                        useNotification().error('Failed to delete member');
                    }
                });
            } catch (error) {
                console.error('Error deleting member:', error);
                useNotification().error('An unexpected error occurred');
            } finally {
                this.isLoading = false;
            }
        },

        async confirmDelete(slug) {
            if (confirm('Are you sure you want to delete this member? They will be moved to trash.')) {
                await this.deleteMember(slug);
            }
        }
    }
});
