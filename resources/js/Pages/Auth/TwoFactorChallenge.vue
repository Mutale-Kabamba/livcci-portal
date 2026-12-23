<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const useRecovery = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

const toggle = () => {
    useRecovery.value = !useRecovery.value;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.transform((data) => (useRecovery.value ? { recovery_code: data.recovery_code } : { code: data.code }))
        .post(route('two-factor.challenge'), {
            onFinish: () => form.reset(),
        });
};
</script>

<template>
    <GuestLayout>
        <Head title="Two-factor sign-in" />

        <div class="mx-auto w-full max-w-md overflow-hidden rounded-2xl border border-[#dbe5f6] bg-white shadow-2xl shadow-[#1D2A68]/10">
            <div class="bg-gradient-to-r from-[#1D2A68] to-[#1876C3] px-6 py-8 text-white">
                <h1 class="text-2xl font-black tracking-tight">One more step</h1>
                <p class="mt-1 text-sm text-blue-100">
                    {{ useRecovery
                        ? 'Enter one of the recovery codes you saved when you set up two-factor sign-in.'
                        : 'Open your authenticator app and enter the 6-digit code for LiVCCI Admin.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 px-6 py-6">
                <div v-if="!useRecovery">
                    <InputLabel for="code" value="Authentication code" />
                    <TextInput
                        id="code"
                        v-model="form.code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="10"
                        class="mt-1 block w-full rounded-lg border-gray-300 text-center text-2xl tracking-[0.4em] focus:border-[#1876C3] focus:ring-[#1876C3]"
                        autofocus
                        required
                    />
                    <InputError class="mt-2" :message="form.errors.code" />
                </div>

                <div v-else>
                    <InputLabel for="recovery_code" value="Recovery code" />
                    <TextInput
                        id="recovery_code"
                        v-model="form.recovery_code"
                        type="text"
                        autocomplete="off"
                        class="mt-1 block w-full rounded-lg border-gray-300 focus:border-[#1876C3] focus:ring-[#1876C3]"
                        autofocus
                        required
                    />
                    <InputError class="mt-2" :message="form.errors.recovery_code" />
                </div>

                <PrimaryButton
                    class="w-full justify-center rounded-lg bg-[#1D2A68] py-3 text-sm font-bold uppercase tracking-wide hover:bg-[#15204f]"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Verify and sign in
                </PrimaryButton>

                <div class="flex items-center justify-between text-sm">
                    <button type="button" @click="toggle" class="font-semibold text-[#1D2A68] underline decoration-[#1876C3]/60 underline-offset-2 hover:text-[#1876C3]">
                        {{ useRecovery ? 'Use an authenticator code' : 'Use a recovery code' }}
                    </button>
                    <Link :href="route('login')" class="text-gray-500 hover:text-gray-700">Back to sign in</Link>
                </div>
            </form>
        </div>
    </GuestLayout>
</template>
