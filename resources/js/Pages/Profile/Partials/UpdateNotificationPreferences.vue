<script setup>
import { useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Checkbox from '@/Components/Checkbox.vue';

const props = defineProps({
    user: Object
});

const form = useForm({
    notifications_lab: props.user.settings?.notifications_lab ?? true,
    notifications_appointment: props.user.settings?.notifications_appointment ?? true,
    notifications_pharmacy: props.user.settings?.notifications_pharmacy ?? true,
});

const submit = () => {
    form.post(route('admin.settings.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">Notification Preferences</h2>
            <p class="mt-1 text-sm text-gray-600">
                Choose which alerts you want to receive.
            </p>
        </header>

        <form @submit.prevent="submit" class="mt-6 space-y-4">
            <div class="block">
                <label class="flex items-center">
                    <Checkbox name="notifications_lab" v-model:checked="form.notifications_lab" />
                    <span class="ml-2 text-sm text-gray-600">Receive Lab Results Alerts</span>
                </label>
            </div>

            <div class="block">
                <label class="flex items-center">
                    <Checkbox name="notifications_appointment" v-model:checked="form.notifications_appointment" />
                    <span class="ml-2 text-sm text-gray-600">Receive New Appointment Alerts</span>
                </label>
            </div>

            <div class="block">
                <label class="flex items-center">
                    <Checkbox name="notifications_pharmacy" v-model:checked="form.notifications_pharmacy" />
                    <span class="ml-2 text-sm text-gray-600">Receive Pharmacy Stock Alerts</span>
                </label>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save Preferences</PrimaryButton>
                <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" class="transition ease-in-out">
                    <p v-if="form.recentlySuccessful" class="text-sm text-gray-600">Saved.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
