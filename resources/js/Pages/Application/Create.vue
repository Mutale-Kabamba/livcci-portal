<template>
  <div class="min-h-screen bg-gradient-to-b from-[#f6eed8] to-gray-50 py-12 px-4">
    <div class="max-w-4xl mx-auto">
      <div class="mb-5 text-center">
        <Link
          :href="route('home')"
          class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-500 transition-colors hover:text-[#1876C3]"
        >
          <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
          </svg>
          Back to website
        </Link>
      </div>

      <!-- Header -->
      <div class="bg-gradient-to-r from-[#1D2A68] to-[#1876C3] text-white rounded-t-lg p-8 text-center shadow-lg">
        <h1 class="text-4xl font-bold mb-2">🏛️ LivCCI Membership Application</h1>
        <p class="text-lg text-blue-100">Join the Livingstone Chamber of Commerce and Industry - Your Gateway to Business Excellence</p>
      </div>

      <!-- Flash messages -->
      <div v-if="flash.error" class="mb-4 bg-red-50 border border-red-300 text-red-800 rounded-lg p-4 text-sm">
        <strong>Error:</strong> {{ flash.error }}
      </div>
      <div v-if="flash.success" class="mb-4 bg-green-50 border border-green-300 text-green-800 rounded-lg p-4 text-sm">
        <strong>Success:</strong> {{ flash.success }}
      </div>

      <!-- Form -->
      <form @submit.prevent="submitForm" enctype="multipart/form-data" class="bg-white rounded-b-lg shadow-lg p-8 border-t-4 border-[#F4B223]">
        <!-- 1. Primary Contact (also creates the login account) -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">👤 Primary Contact</h2>
          <p class="-mt-4 mb-6 text-sm text-gray-500">The person the Chamber will deal with. These details also create your login.</p>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Full Name <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.full_name" type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1876C3] focus:border-transparent" placeholder="Your full name" @input="clearError('full_name')" />
              <p v-if="errors.full_name" class="text-[#DC2626] text-sm mt-1">{{ errors.full_name }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Role / Title <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.contact_role" type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1876C3] focus:border-transparent" placeholder="e.g. Managing Director, Owner, Secretary" @input="clearError('contact_role')" />
              <p v-if="errors.contact_role" class="text-[#DC2626] text-sm mt-1">{{ errors.contact_role }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.owner_director_phone" type="tel" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1876C3] focus:border-transparent" placeholder="+260 9XX XXX XXX" @input="clearError('owner_director_phone')" />
              <p v-if="errors.owner_director_phone" class="text-[#DC2626] text-sm mt-1">{{ errors.owner_director_phone }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Email Address <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.email" type="email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1876C3] focus:border-transparent" placeholder="your.email@example.com" @input="clearError('email')" />
              <p v-if="errors.email" class="text-[#DC2626] text-sm mt-1">{{ errors.email }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Password <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.password" type="password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1876C3] focus:border-transparent" placeholder="••••••••" @input="clearError('password')" />
              <p class="text-gray-500 text-xs mt-1">Min 8 chars, uppercase, lowercase, number, symbol</p>
              <p v-if="errors.password" class="text-[#DC2626] text-sm mt-1">{{ errors.password }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.password_confirmation" type="password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1876C3] focus:border-transparent" placeholder="••••••••" @input="clearError('password_confirmation')" />
              <p v-if="errors.password_confirmation" class="text-[#DC2626] text-sm mt-1">{{ errors.password_confirmation }}</p>
            </div>
            <div class="md:col-span-2">
              <DocumentUpload v-bind="docProps('id_document', true)" v-model="form.documents.id_document" @clear-error="clearDocError" />
            </div>
          </div>
        </div>

        <!-- Business Information Section -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">
            🏢 Business Details
          </h2>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Trading / Entity Name <span class="text-[#DC2626]">*</span>
              </label>
              <input
                v-model="form.company_name"
                type="text"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                placeholder="Enter your business name"
                @blur="clearError('company_name')"
              />
              <p v-if="errors.company_name" class="text-[#DC2626] text-sm mt-1">{{ errors.company_name }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Contact Email <span class="text-[#DC2626]">*</span>
              </label>
              <input
                v-model="form.contact_email"
                type="email"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                placeholder="company@example.com"
                @blur="clearError('contact_email')"
              />
              <p v-if="errors.contact_email" class="text-[#DC2626] text-sm mt-1">{{ errors.contact_email }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Physical Address in Livingstone <span class="text-[#DC2626]">*</span>
              </label>
              <input
                v-model="form.address"
                type="text"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                placeholder="Plot / street / market and area, Livingstone"
                @blur="clearError('address')"
              />
              <p v-if="errors.address" class="text-[#DC2626] text-sm mt-1">{{ errors.address }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Business Telephone <span class="text-[#DC2626]">*</span>
              </label>
              <input
                v-model="form.phone"
                type="tel"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                placeholder="+260 XXX XXX XXX"
                @blur="clearError('phone')"
              />
              <p v-if="errors.phone" class="text-[#DC2626] text-sm mt-1">{{ errors.phone }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Website URL
              </label>
              <input
                v-model="form.website_url"
                type="url"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                placeholder="https://example.com"
                @blur="clearError('website_url')"
              />
              <p v-if="errors.website_url" class="text-[#DC2626] text-sm mt-1">{{ errors.website_url }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Company Logo
              </label>
              <input
                type="file"
                accept="image/jpeg,image/jpg,image/png"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                @change="handleLogoUpload"
              />
              <p class="text-gray-500 text-xs mt-1">JPG, PNG, or GIF (Max 2MB)</p>
              <p v-if="errors.logo" class="text-[#DC2626] text-sm mt-1">{{ errors.logo }}</p>
            </div>
          </div>

          <div class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Nature of Business <span class="text-[#DC2626]">*</span>
            </label>
            <textarea
              v-model="form.short_description"
              rows="3"
              class="w-full px-4 py-2 border border-gray-300 rounded-lg"
              placeholder="Describe what your business does"
              @blur="clearError('short_description')"
            ></textarea>
            <p v-if="errors.short_description" class="text-[#DC2626] text-sm mt-1">{{ errors.short_description }}</p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Business Sector <span class="text-[#DC2626]">*</span>
              </label>
              <select
                v-model="form.industry_sector"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                @blur="clearError('industry_sector')"
              >
                <option value="">Select your business sector</option>
                <option v-for="sector in sectors" :key="sector" :value="sector">{{ sector }}</option>
              </select>
              <p v-if="errors.industry_sector" class="text-[#DC2626] text-sm mt-1">{{ errors.industry_sector }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Number of Employees <span class="text-[#DC2626]">*</span>
              </label>
              <input
                v-model.number="form.number_of_employees"
                type="number"
                min="0"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                placeholder="Enter number of employees (0 for solo / individual)"
                @blur="clearError('number_of_employees')"
              />
              <p v-if="errors.number_of_employees" class="text-[#DC2626] text-sm mt-1">{{ errors.number_of_employees }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Annual Turnover <span class="text-[#DC2626]">*</span></label>
              <select v-model="form.turnover_bracket" class="w-full px-4 py-2 border border-gray-300 rounded-lg" @change="clearError('turnover_bracket')">
                <option value="">Select a turnover bracket</option>
                <option v-for="(label, key) in requirements.turnover_brackets" :key="key" :value="key">{{ label }}</option>
              </select>
              <p class="text-gray-500 text-xs mt-1">For our records. Your membership category is set by employee count.</p>
              <p v-if="errors.turnover_bracket" class="text-[#DC2626] text-sm mt-1">{{ errors.turnover_bracket }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Membership Type <span class="text-[#DC2626]">*</span>
              </label>
              <select
                v-model="form.member_type"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                @change="clearError('member_type')"
              >
                <option value="">Select membership type</option>
                <option v-for="(label, key) in membershipTypeOptions" :key="key" :value="label">{{ label }}</option>
              </select>
              <p v-if="errors.member_type" class="text-[#DC2626] text-sm mt-1">{{ errors.member_type }}</p>
            </div>
          </div>

          <!-- Business Activities -->
          <div class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Business Activities <span class="text-[#DC2626]">*</span>
            </label>
            <p class="text-gray-500 text-xs mb-3">Select up to 6 activities that best describe your business (select a sector first).</p>

            <div v-if="!form.industry_sector" class="border border-dashed border-gray-300 rounded-lg p-4 text-center text-gray-400 text-sm">
              Select a business sector above to see available activities.
            </div>

            <div v-else class="flex flex-wrap gap-2">
              <button
                v-for="activity in filteredActivities"
                :key="activity"
                type="button"
                @click="toggleActivity(activity)"
                :class="[
                  'px-3 py-1.5 rounded-full text-sm font-medium border transition-colors',
                  form.selectedActivities.includes(activity)
                    ? 'bg-[#1876C3] text-white border-[#1876C3]'
                    : 'bg-white text-gray-700 border-gray-300 hover:border-[#1876C3]'
                ]"
              >{{ activity }}</button>
            </div>
            <p v-if="activitiesWarning" class="text-yellow-600 text-sm mt-2">{{ activitiesWarning }}</p>
            <p v-if="form.selectedActivities.length > 0" class="text-gray-500 text-xs mt-2">
              Selected ({{ form.selectedActivities.length }}/{{ MAX_ACTIVITIES }}): {{ form.selectedActivities.join(', ') }}
            </p>
            <p v-if="errors.business_activities" class="text-[#DC2626] text-sm mt-1">{{ errors.business_activities }}</p>
          </div>
        </div>

        <!-- Alternative contact (optional) -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">👥 Alternative Contact <span class="ml-2 text-sm font-normal text-gray-500">(optional)</span></h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
              <input v-model="form.contact_person_name" type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Alternative contact person" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Mobile</label>
              <input v-model="form.contact_person_phone" type="tel" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="+260 9XX XXX XXX" @input="clearError('contact_person_phone')" />
              <p v-if="errors.contact_person_phone" class="text-[#DC2626] text-sm mt-1">{{ errors.contact_person_phone }}</p>
            </div>
          </div>
        </div>

        <!-- Registration category -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">📋 How is your business registered? <span class="text-[#DC2626]">*</span></h2>
          <p class="-mt-4 mb-6 text-sm text-gray-500">Your choice decides which documents we ask for below.</p>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Registration category">
            <button v-for="cat in requirements.categories" :key="cat.key" type="button" role="radio" :aria-checked="form.registration_category === cat.key"
                    @click="selectCategory(cat.key)"
                    :class="['rounded-lg border-2 p-4 text-left transition-colors',
                             form.registration_category === cat.key ? 'border-[#1876C3] bg-blue-50' : 'border-gray-200 bg-white hover:border-[#1876C3]/50']">
              <span class="flex items-start gap-3">
                <span :class="['mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2', form.registration_category === cat.key ? 'border-[#1876C3]' : 'border-gray-300']">
                  <span v-if="form.registration_category === cat.key" class="h-2 w-2 rounded-full bg-[#1876C3]"></span>
                </span>
                <span>
                  <span class="block font-semibold text-[#1D2A68]">{{ cat.label }}</span>
                  <span class="block text-sm text-gray-500">{{ cat.description }}</span>
                </span>
              </span>
            </button>
          </div>
          <p v-if="errors.registration_category" class="text-[#DC2626] text-sm mt-2">{{ errors.registration_category }}</p>

          <div v-if="activeCategory?.subtypes" class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">Business type <span class="text-[#DC2626]">*</span></label>
            <div class="flex flex-wrap gap-2">
              <button v-for="(label, key) in activeCategory.subtypes" :key="key" type="button" @click="form.registration_subtype = key; clearError('registration_subtype')"
                      :class="['rounded-full border px-4 py-1.5 text-sm font-medium transition-colors',
                               form.registration_subtype === key ? 'border-[#1876C3] bg-[#1876C3] text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-[#1876C3]']">
                {{ label }}
              </button>
            </div>
            <p v-if="errors.registration_subtype" class="text-[#DC2626] text-sm mt-1">{{ errors.registration_subtype }}</p>
          </div>

          <div v-if="activeCategory?.registration_number" class="mt-6 max-w-md">
            <label class="block text-sm font-medium text-gray-700 mb-2">{{ activeCategory.registration_number.label }} <span class="text-[#DC2626]">*</span></label>
            <input v-model="form[activeCategory.registration_number.field]" type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                   placeholder="As shown on your certificate" @input="clearError(activeCategory.registration_number.field)" />
            <p v-if="errors[activeCategory.registration_number.field]" class="text-[#DC2626] text-sm mt-1">{{ errors[activeCategory.registration_number.field] }}</p>
          </div>

          <label class="mt-6 flex cursor-pointer items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <input v-model="form.is_tourism" type="checkbox" class="mt-1 h-4 w-4 rounded border-gray-300 text-[#1876C3]" />
            <span>
              <span class="block font-semibold text-[#1D2A68]">Does this business operate in Tourism, Hospitality or Travel?</span>
              <span class="block text-sm text-gray-600">If yes, a Zambia Tourism Agency (ZTA) licence is required.</span>
            </span>
          </label>
        </div>

        <!-- Tax compliance -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">🧾 Tax Compliance</h2>
          <div class="bg-yellow-50 border border-yellow-200 rounded p-4 mb-6">
            <p class="text-yellow-800 text-sm">🔒 All particulars are treated as confidential and used only by LivCCI. Sole traders use their individual TPIN.</p>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">ZRA TPIN Number <span class="text-[#DC2626]">*</span></label>
              <input v-model="form.tpin" type="text" inputmode="numeric" maxlength="10" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="10-digit TPIN" @input="clearError('tpin')" />
              <p v-if="errors.tpin" class="text-[#DC2626] text-sm mt-1">{{ errors.tpin }}</p>
            </div>
            <div class="hidden md:block"></div>
            <DocumentUpload v-bind="docProps('tpin_certificate', true)" v-model="form.documents.tpin_certificate" @clear-error="clearDocError" />
            <DocumentUpload v-bind="docProps('zra_tax_clearance', true)" v-model="form.documents.zra_tax_clearance" @clear-error="clearDocError" />
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">NAPSA Registration Number</label>
              <input v-model="form.napsa_reg_number" type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Optional" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">WCFCB Number</label>
              <input v-model="form.wcfcb_number" type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Optional" />
            </div>
          </div>
        </div>

        <!-- Membership Category & Fees -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">
            💰 Membership Category & Fees
          </h2>

          <div class="bg-blue-50 border border-blue-200 rounded p-4 mb-6">
            <p class="text-blue-800 text-sm">
              Your membership tier is linked to your <strong>Membership Type</strong> and automatically suggested from your employee count for Chamber Members.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label
              v-for="tier in availableTiers"
              :key="tier.id"
              class="flex items-center p-4 border rounded cursor-pointer hover:bg-gray-50"
              :class="{ 'border-[#1876C3] bg-blue-50': form.member_category === tier.label }"
            >
              <input v-model="form.member_category" type="radio" :value="tier.label" class="mr-3" />
              <span>{{ tier.label }} - <strong>K{{ formatFee(tier.annual_fee) }}</strong> / year</span>
            </label>
          </div>

          <p v-if="isSecondHalfOfYear" class="text-sm text-gray-600 mt-3">
            You are joining after 1 July, so your first-year invoice will be 50% of the annual fee.
          </p>

          <p v-if="errors.member_category" class="text-[#DC2626] text-sm mt-2">{{ errors.member_category }}</p>

          <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded p-4">
            <p class="text-yellow-800 text-sm">
              <strong>Annual Membership Terms:</strong> I understand that applicants who join the Chamber within the current financial year will be fully invoiced within the first six months (Jan-June) for 12 months and new members after 1st July will be 50% invoiced.
            </p>
            <label class="flex items-center mt-2">
              <input v-model="form.terms_agreed" type="checkbox" class="mr-2" />
              <span class="text-sm">I agree to the annual membership terms</span>
            </label>
            <p v-if="errors.terms_agreed" class="text-[#DC2626] text-sm mt-1">{{ errors.terms_agreed }}</p>
          </div>
        </div>

        <!-- Category documents -->
        <div class="mb-8 pb-8 border-b-2">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">📄 Registration Documents</h2>
          <div v-if="!activeCategory" class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
            Choose how your business is registered (above) to see the documents you need.
          </div>
          <template v-else>
            <p class="-mt-4 mb-6 text-sm text-gray-500">
              For a <strong>{{ activeCategory.label }}</strong>{{ form.registration_subtype && activeCategory.subtypes ? ` (${activeCategory.subtypes[form.registration_subtype]})` : '' }}.
              PDF, JPG or PNG, up to {{ requirements.max_file_mb }} MB per file.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <DocumentUpload v-for="type in categoryRequired" :key="type" v-bind="docProps(type, true)" v-model="form.documents[type]" @clear-error="clearDocError" />
            </div>

            <div v-if="oneOf.length" :class="['mt-6 rounded-lg border-2 p-4', oneOfError ? 'border-red-300' : 'border-[#1876C3]/30']">
              <p class="text-sm font-semibold text-[#1D2A68]">Local authority proof <span class="text-[#DC2626]">*</span></p>
              <p class="mb-4 text-sm text-gray-500">Upload <strong>at least one</strong> of the following.</p>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <DocumentUpload v-for="type in oneOf" :key="type" v-bind="docProps(type, false)" v-model="form.documents[type]" @clear-error="clearDocError" />
              </div>
              <p v-if="oneOfError" class="text-[#DC2626] text-sm mt-3">{{ oneOfError }}</p>
            </div>

            <div v-if="optionalDocs.length" class="mt-6">
              <p class="mb-3 text-sm font-semibold text-gray-700">Optional documents</p>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <DocumentUpload v-for="type in optionalDocs" :key="type" v-bind="docProps(type, false)" v-model="form.documents[type]" @clear-error="clearDocError" />
              </div>
            </div>
          </template>
        </div>

        <!-- Declaration -->
        <div class="mb-8">
          <h2 class="text-2xl font-bold text-[#1D2A68] mb-6 flex items-center">
            ✍️ Declaration
          </h2>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Full Name <span class="text-[#1876C3] font-bold">*</span>
            </label>
            <input
              type="text"
              class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100"
              :value="form.full_name"
              disabled
            />
          </div>

          <div class="mt-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Application Date
            </label>
            <input
              type="text"
              class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100"
              :value="today"
              disabled
            />
          </div>

          <div class="mt-6 bg-gray-50 border border-gray-300 rounded p-4">
            <label class="flex items-start">
              <input v-model="form.declaration_agreed" type="checkbox" class="mt-1 mr-3" />
              <span class="text-sm text-gray-700">
                <strong>Declaration:</strong> I certify that the particulars submitted in this application form are correct and accurate. I agree to abide by the Code of Conduct and the Constitution of the Chamber, its rules, and by-laws, as amended from time to time.
              </span>
            </label>
            <p v-if="errors.declaration_agreed" class="text-[#DC2626] text-sm mt-2">{{ errors.declaration_agreed }}</p>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-center">
          <button
            type="submit"
            :disabled="loading"
            class="bg-[#F4B223] hover:bg-[#E0A11B] disabled:bg-gray-400 text-[#1D2A68] font-bold py-3 px-8 rounded-lg flex items-center transition-colors shadow-lg"
          >
            <span v-if="!loading">🚀 Submit Application</span>
            <span v-else>Processing...</span>
          </button>
        </div>

        <p class="text-center text-gray-600 text-sm mt-4">
          By submitting this application, you agree to the LivCCI Code of Conduct and Constitution
        </p>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import DocumentUpload from '@/Components/Application/DocumentUpload.vue'

const props = defineProps({
  tiers: { type: Array, default: () => [] },
  membershipTypes: { type: Object, default: () => ({ chamber: 'Chamber Member', associate_affiliate: 'Institutional Affiliate' }) },
  registrationFee: { type: Number, default: 0 },
  requirements: { type: Object, required: true },
  sectors: { type: Array, default: () => [] },
})

const membershipTypeOptions = computed(() => props.membershipTypes)
const chamberTiers = computed(() => props.tiers.filter((t) => t.class === 'chamber'))
const availableTiers = computed(() => {
  if (!form.member_type) return props.tiers
  const filtered = props.tiers.filter((t) => t.class_label === form.member_type)
  return filtered.length ? filtered : props.tiers
})
const isSecondHalfOfYear = new Date().getMonth() >= 6
const formatFee = (value) => Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: 0 })

const page = usePage()
const flash = computed(() => page.props.flash ?? {})
import { INDUSTRY_ACTIVITIES } from '@/constants/industryActivities'

const today = new Date().toLocaleDateString('en-US', { 
  year: 'numeric', 
  month: '2-digit', 
  day: '2-digit' 
})

const loading = ref(false)
const errors = ref({})
const activitiesWarning = ref('')
const MAX_ACTIVITIES = 6

const form = useForm({
  // Primary contact (also the login account)
  full_name: '',
  contact_role: '',
  owner_director_phone: '',
  email: '',
  password: '',
  password_confirmation: '',
  // Business details
  company_name: '',
  contact_email: '',
  phone: '',
  address: '',
  website_url: '',
  short_description: '',
  industry_sector: '',
  number_of_employees: '',
  turnover_bracket: '',
  member_type: '',
  member_category: '',
  selectedActivities: [],
  business_activities: '',
  // Alternative contact
  contact_person_name: '',
  contact_person_phone: '',
  // Registration category
  registration_category: '',
  registration_subtype: '',
  is_tourism: false,
  pacra_reg_no: '',
  business_reg_number: '',
  // Tax compliance
  tpin: '',
  napsa_reg_number: '',
  wcfcb_number: '',
  // Files: documents[type] is always an array of File
  logo: null,
  proof_of_payment: null,
  documents: Object.fromEntries(Object.keys(props.requirements.documents).map((type) => [type, []])),
  // Declaration
  declaration_agreed: false,
  terms_agreed: false,

  // Social links
  social_links: {
    linkedin: '',
    facebook: '',
    x: '',
    instagram: '',
    whatsapp: ''
  }
})

// Business activities helpers
const filteredActivities = computed(() => INDUSTRY_ACTIVITIES[form.industry_sector] || [])

const toggleActivity = (activity) => {
  const current = [...form.selectedActivities]
  const exists = current.includes(activity)
  if (exists) {
    form.selectedActivities = current.filter(a => a !== activity)
    activitiesWarning.value = ''
    return
  }
  if (current.length >= MAX_ACTIVITIES) {
    activitiesWarning.value = 'You can select up to 6 activities only.'
    return
  }
  form.selectedActivities = [...current, activity]
  activitiesWarning.value = ''
}

// Keep business_activities in sync as JSON array string
watch(
  () => form.selectedActivities,
  (activities) => {
    form.business_activities = JSON.stringify(activities || [])
  },
  { deep: true, immediate: true }
)

// Reset activities when sector changes
watch(
  () => form.industry_sector,
  () => {
    form.selectedActivities = []
    activitiesWarning.value = ''
  }
)

const suggestChamberTier = (count) => {
  if (count === '' || count === null || count === undefined) return null
  const n = parseInt(count, 10)
  if (Number.isNaN(n) || n < 0) return null
  return chamberTiers.value.find((t) =>
    (t.min_employees === null || n >= t.min_employees) && (t.max_employees === null || n <= t.max_employees)
  ) || null
}

// Keep Membership Type and Membership Tier harmonised
watch(
  () => form.member_type,
  (typeLabel) => {
    if (!typeLabel) return
    const matching = props.tiers.filter((t) => t.class_label === typeLabel)
    if (!matching.length) return
    if (matching.some((t) => t.label === form.member_category)) return
    if (matching.length === 1) {
      form.member_category = matching[0].label
      return
    }
    const byEmployees = suggestChamberTier(form.number_of_employees)
    form.member_category = byEmployees ? byEmployees.label : matching[0].label
  }
)

// Auto-suggest member tier based on employee count (supports 0 for Tier 0)
watch(
  () => form.number_of_employees,
  (count) => {
    if (form.member_type && form.member_type !== membershipTypeOptions.value.chamber) return
    const match = suggestChamberTier(count)
    if (match) {
      form.member_type = match.class_label
      form.member_category = match.label
    }
  }
)

// Keep Membership Type synced when a tier radio card is picked directly
watch(
  () => form.member_category,
  (categoryLabel) => {
    const tier = props.tiers.find((t) => t.label === categoryLabel)
    if (tier && form.member_type !== tier.class_label) {
      form.member_type = tier.class_label
    }
  }
)

const handleLogoUpload = (e) => {
  form.logo = e.target.files[0]
  clearError('logo')
}

// ---- Registration category & documents -------------------------------------------
const req = props.requirements
const activeCategory = computed(() => req.categories.find((c) => c.key === form.registration_category) || null)

// Mirrors App\Support\ApplicationRequirements::for()
const docSet = computed(() => {
  const cat = activeCategory.value
  let required = [...req.universal_required, ...(cat?.required || [])]
  if (cat && form.registration_subtype && cat.required_for_subtype?.[form.registration_subtype]) {
    required = [...required, ...cat.required_for_subtype[form.registration_subtype]]
  }
  if (form.is_tourism) required.push('zta_licence')
  const oneOf = cat?.one_of || []
  let optional = [...(cat?.optional || []), ...req.universal_optional]
  if (cat?.key === 'business_name' && !required.includes('partnership_deed')) optional = ['partnership_deed', ...optional]
  required = [...new Set(required)]
  optional = [...new Set(optional)].filter((t) => !required.includes(t) && !oneOf.includes(t))
  return { required, oneOf, optional }
})
// Shown elsewhere in the form (contact / tax sections), so left out of the documents list.
const SHOWN_ELSEWHERE = ['id_document', 'tpin_certificate', 'zra_tax_clearance']
const categoryRequired = computed(() => docSet.value.required.filter((t) => !SHOWN_ELSEWHERE.includes(t)))
const oneOf = computed(() => docSet.value.oneOf)
const optionalDocs = computed(() => docSet.value.optional.filter((t) => !SHOWN_ELSEWHERE.includes(t)))
const acceptedDocs = computed(() => [...docSet.value.required, ...docSet.value.oneOf, ...docSet.value.optional])

const docError = (type) => errors.value[`documents.${type}`] || Object.entries(errors.value).find(([k]) => k.startsWith(`documents.${type}.`))?.[1] || null
const docProps = (type, required) => ({
  type,
  label: req.documents[type]?.label || type,
  hint: req.documents[type]?.hint || null,
  multiple: !!req.documents[type]?.multiple,
  required,
  error: docError(type),
  maxMb: req.max_file_mb,
  maxFiles: req.max_files,
  context: {
    company_name: form.company_name,
    tpin: form.tpin,
    pacra_reg_no: form.pacra_reg_no,
    business_reg_number: form.business_reg_number,
    napsa_reg_number: form.napsa_reg_number,
    owner_director_name: form.full_name,
  },
})
const clearDocError = (type) => {
  Object.keys(errors.value).forEach((k) => {
    if (k === `documents.${type}` || k.startsWith(`documents.${type}.`) || k === 'documents.one_of') delete errors.value[k]
  })
}
const oneOfError = computed(() => errors.value['documents.one_of'] || null)

const selectCategory = (key) => {
  form.registration_category = key
  const cat = req.categories.find((c) => c.key === key)
  if (!cat?.subtypes || !(form.registration_subtype in cat.subtypes)) form.registration_subtype = ''
  clearError('registration_category')
}

// Same checks as the server, so the applicant sees problems before uploading everything.
const validateClient = () => {
  const e = {}
  const need = (field, message) => { if (!String(form[field] ?? '').trim()) e[field] = message }
  need('full_name', 'Full name is required.')
  need('contact_role', 'Your role / title is required.')
  need('owner_director_phone', 'Phone number is required.')
  need('email', 'Email is required.')
  need('password', 'Password is required.')
  if (form.password && form.password !== form.password_confirmation) e.password_confirmation = 'Passwords do not match.'
  need('company_name', 'Trading / entity name is required.')
  need('address', 'Physical address is required.')
  need('contact_email', 'Business email is required.')
  need('phone', 'Business telephone is required.')
  need('industry_sector', 'Please select a business sector.')
  if (form.number_of_employees === '' || form.number_of_employees === null || form.number_of_employees < 0) {
    e.number_of_employees = 'Number of employees is required.'
  }
  need('turnover_bracket', 'Please select a turnover bracket.')
  need('member_type', 'Please select a membership type.')
  need('member_category', 'Please select a membership category.')
  need('short_description', 'Please describe your business.')
  if (!form.selectedActivities.length) e.business_activities = 'Please select at least one business activity.'
  need('registration_category', 'Please choose how your business is registered.')
  const cat = activeCategory.value
  if (cat?.subtypes && !form.registration_subtype) e.registration_subtype = 'Please choose the business type.'
  if (cat?.registration_number) need(cat.registration_number.field, `${cat.registration_number.label} is required.`)
  if (!/^\d{10}$/.test(String(form.tpin || ''))) e.tpin = 'TPIN must be exactly 10 digits.'
  for (const type of docSet.value.required) {
    if (!form.documents[type]?.length) e[`documents.${type}`] = `Please upload the ${req.documents[type].label}.`
  }
  if (docSet.value.oneOf.length && !docSet.value.oneOf.some((t) => form.documents[t]?.length)) {
    e['documents.one_of'] = 'Upload at least one of: ' + docSet.value.oneOf.map((t) => req.documents[t].label).join(', ') + '.'
  }
  if (!form.terms_agreed) e.terms_agreed = 'You must agree to the membership terms.'
  if (!form.declaration_agreed) e.declaration_agreed = 'You must agree to the declaration.'
  return e
}

const clearError = (field) => {
  if (errors.value[field]) {
    delete errors.value[field]
  }
}

const submitForm = () => {
  const clientErrors = validateClient()
  if (Object.keys(clientErrors).length) {
    errors.value = clientErrors
    window.scrollTo({ top: 0, behavior: 'smooth' })
    return
  }

  loading.value = true
  form
    .transform((data) => ({
      ...data,
      is_tourism: data.is_tourism ? 1 : 0,
      // Only send documents for the chosen category; anything else is dropped.
      documents: Object.fromEntries(
        acceptedDocs.value.filter((t) => data.documents[t]?.length).map((t) => [t, data.documents[t]])
      ),
    }))
    .post(route('application.store'), {
      forceFormData: true,
      onError: (err) => {
        errors.value = err
        loading.value = false
        window.scrollTo({ top: 0, behavior: 'smooth' })
      },
      onSuccess: () => {
        loading.value = false
        window.scrollTo(0, 0)
      }
    })
}
</script>
