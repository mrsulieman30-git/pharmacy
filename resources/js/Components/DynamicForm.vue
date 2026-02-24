<script setup>
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    schema: {
        type: Array,
        required: true,
        // Schema structure:
        // [
        //   { name: 'field_name', label: 'Field Label', type: 'text|select|textarea|date', options: [], required: true, class: 'col-span-1' }
        // ]
    },
    modelValue: {
        type: Object,
        required: true
    },
    errors: {
        type: Object,
        default: () => ({})
    }
});

const emit = defineEmits(['update:modelValue']);

const updateField = (field, value) => {
    emit('update:modelValue', {
        ...props.modelValue,
        [field]: value
    });
};
</script>

<template>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div v-for="field in schema" :key="field.name" :class="field.class || 'col-span-1 md:col-span-2'">
            <InputLabel :for="field.name" :value="field.label" :class="{'text-red-600': errors[field.name]}" />

            <template v-if="field.type === 'select'">
                <select
                    :id="field.name"
                    :value="modelValue[field.name]"
                    @input="updateField(field.name, $event.target.value)"
                    class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"
                    :class="{'border-red-300 focus:border-red-500 focus:ring-red-500': errors[field.name]}"
                >
                    <option value="" disabled>Select {{ field.label }}</option>
                    <option v-for="opt in field.options" :key="opt.value || opt" :value="opt.value || opt">
                        {{ opt.label || opt }}
                    </option>
                </select>
            </template>

            <template v-else-if="field.type === 'textarea'">
                <textarea
                    :id="field.name"
                    :value="modelValue[field.name]"
                    @input="updateField(field.name, $event.target.value)"
                    class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"
                    :class="{'border-red-300 focus:border-red-500 focus:ring-red-500': errors[field.name]}"
                    rows="3"
                ></textarea>
            </template>

            <template v-else>
                <TextInput
                    :id="field.name"
                    :type="field.type || 'text'"
                    :modelValue="modelValue[field.name]"
                    @update:modelValue="updateField(field.name, $event)"
                    class="mt-1 block w-full"
                    :class="{'border-red-300 focus:border-red-500 focus:ring-red-500': errors[field.name]}"
                    :placeholder="field.placeholder"
                />
            </template>

            <InputError :message="errors[field.name]" class="mt-1" />
        </div>
    </div>
</template>
