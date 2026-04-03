<script setup>
import { ref, onMounted, onUnmounted, nextTick, computed } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const showDialog = ref(false);
const showIcon = ref(false);
const iconPosition = ref({ top: 0, left: 0 });
const activeTextarea = ref(null);
const searchQuery = ref('');
const templates = ref([]);
const loading = ref(false);
const currentCategory = ref('General');

// Guess context from URL
const guessContext = () => {
    const path = window.location.pathname.toLowerCase();
    if (path.includes('/radiology')) return 'Radiology';
    if (path.includes('/lab')) return 'Laboratory';
    if (path.includes('/pharmacy')) return 'Pharmacy';
    if (path.includes('/emergency')) return 'Emergency';
    if (path.includes('/ipd')) return 'IPD';
    if (path.includes('/consultation')) return 'Consultation';
    return 'General';
};

const fetchTemplates = async () => {
    loading.value = true;
    try {
        const response = await axios.get('/api/system-templates', {
            params: {
                search: searchQuery.value,
                category: currentCategory.value === 'All Categories' ? 'all' : currentCategory.value
            }
        });
        templates.value = response.data.templates;
    } catch (error) {
        console.error('Failed to fetch templates:', error);
    } finally {
        loading.value = false;
    }
};

const handleFocusIn = (e) => {
    if (e.target && e.target.tagName === 'TEXTAREA') {
        // Skip search fields or readonly
        if (e.target.readOnly || e.target.classList.contains('no-template')) {
            showIcon.value = false;
            return;
        }

        activeTextarea.value = e.target;
        
        // Calculate position (top right corner of textarea)
        const rect = e.target.getBoundingClientRect();
        iconPosition.value = {
            top: rect.top + window.scrollY + 8,
            left: rect.right + window.scrollX - 32, // Indent inside
        };
        
        showIcon.value = true;
    }
};

const handleFocusOut = (e) => {
    // We delay hiding the icon slightly so clicks on the icon register
    setTimeout(() => {
        // Only hide if the new focus is not the icon itself or the dialog
        if (
            document.activeElement?.closest('.template-system-ui') == null &&
            document.activeElement !== activeTextarea.value
        ) {
            showIcon.value = false;
        }
    }, 200);
};

const openDialog = () => {
    showDialog.value = true;
    showIcon.value = false;
    if (!activeTextarea.value) {
        // If opened via shortcut, get active element
        if (document.activeElement && document.activeElement.tagName === 'TEXTAREA') {
            activeTextarea.value = document.activeElement;
        }
    }
    currentCategory.value = guessContext();
    fetchTemplates();
    
    // Focus search input after a tick
    nextTick(() => {
        const searchInput = document.getElementById('global-template-search');
        if (searchInput) searchInput.focus();
    });
};

const closeDialog = () => {
    showDialog.value = false;
    searchQuery.value = '';
    
    // Return focus
    if (activeTextarea.value) {
        activeTextarea.value.focus();
    }
};

const insertTemplate = (content) => {
    if (activeTextarea.value) {
        // Insert text at cursor position
        const start = activeTextarea.value.selectionStart;
        const end = activeTextarea.value.selectionEnd;
        const text = activeTextarea.value.value;
        
        const newText = text.substring(0, start) + content + text.substring(end);
        
        // Update value
        activeTextarea.value.value = newText;
        
        // Trigger Vue to see the change
        const event = new Event('input', { bubbles: true });
        activeTextarea.value.dispatchEvent(event);
        
        // Move cursor to end of inserted text
        activeTextarea.value.setSelectionRange(start + content.length, start + content.length);
    }
    closeDialog();
};

const handleKeydown = (e) => {
    // Alt+T
    if (e.altKey && e.key.toLowerCase() === 't' && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        openDialog();
    }
    
    // Escape to close
    if (e.key === 'Escape' && showDialog.value) {
        closeDialog();
    }
};

let scrollTimeout;
const handleScroll = () => {
    if (showIcon.value && activeTextarea.value) {
        // Hide temporarily during scroll
        showIcon.value = false;
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            if (document.activeElement === activeTextarea.value) {
                const rect = activeTextarea.value.getBoundingClientRect();
                iconPosition.value = {
                    top: rect.top + window.scrollY + 8,
                    left: rect.right + window.scrollX - 32,
                };
                showIcon.value = true;
            }
        }, 150);
    }
};

onMounted(() => {
    document.addEventListener('focusin', handleFocusIn);
    document.addEventListener('focusout', handleFocusOut);
    document.addEventListener('keydown', handleKeydown);
    window.addEventListener('scroll', handleScroll, true);
});

onUnmounted(() => {
    document.removeEventListener('focusin', handleFocusIn);
    document.removeEventListener('focusout', handleFocusOut);
    document.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('scroll', handleScroll, true);
});
</script>

<template>
    <div class="template-system-ui">
        <!-- Floating Inject Icon -->
        <button
            v-if="showIcon"
            @click.prevent="openDialog"
            class="fixed z-50 p-1.5 rounded-md bg-indigo-100 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-colors shadow-sm border border-indigo-200"
            :style="{ top: iconPosition.top + 'px', left: iconPosition.left + 'px' }"
            title="Insert Template (Alt+T)"
            tabindex="-1"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
              <path d="M7 3a1 1 0 000 2h6a1 1 0 100-2H7zM4 7a1 1 0 011-1h10a1 1 0 110 2H5a1 1 0 01-1-1zM2 11a2 2 0 012-2h12a2 2 0 012 2v4a2 2 0 01-2 2H4a2 2 0 01-2-2v-4z" />
            </svg>
        </button>

        <!-- Floating Dialog -->
        <div v-if="showDialog" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm" @click="closeDialog"></div>
            
            <!-- Window -->
            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-2xl flex flex-col overflow-hidden max-h-[80vh] animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Header -->
                <div class="flex items-center gap-3 p-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                    <div class="p-2 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M3 5a2 2 0 012-2h10a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm11 1H6v8l4-2 4 2V6z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white leading-tight">Templates Center</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Press Esc to close</p>
                    </div>
                    <button @click="closeDialog" class="ml-auto p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                    </button>
                </div>

                <!-- Search & Filters -->
                <div class="p-4 border-b border-gray-100 dark:border-gray-700 space-y-3">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <input
                            v-model="searchQuery"
                            @input="fetchTemplates"
                            id="global-template-search"
                            type="text"
                            placeholder="Search templates by title, content, or shortcut..."
                            class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg leading-5 bg-white dark:bg-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-shadow dark:text-white"
                        />
                    </div>
                    <div class="flex gap-2 items-center overflow-x-auto pb-1 no-scrollbar">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap uppercase tracking-wider">Category:</span>
                        <button 
                            v-for="cat in ['All Categories', 'General', 'Laboratory', 'Radiology', 'Pharmacy', 'Consultation']" 
                            :key="cat"
                            @click="currentCategory = cat; fetchTemplates()"
                            :class="[
                                currentCategory === cat 
                                    ? 'bg-indigo-600 text-white border-transparent' 
                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700',
                                'px-3 py-1.5 rounded-full text-xs font-medium border transition-colors whitespace-nowrap'
                            ]"
                        >
                            {{ cat }}
                        </button>
                    </div>
                </div>

                <!-- Results List -->
                <div class="flex-1 overflow-y-auto p-2 bg-gray-50/50 dark:bg-gray-900/30 min-h-[200px]">
                    <div v-if="loading" class="flex justify-center items-center h-32">
                        <svg class="animate-spin h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    
                    <div v-else-if="templates.length === 0" class="flex flex-col items-center justify-center text-center h-48 px-4 text-gray-500 dark:text-gray-400">
                        <svg class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <p class="text-sm font-medium">No templates found</p>
                        <p class="text-xs mt-1">Try adjusting your search or category filter.</p>
                    </div>

                    <div v-else class="grid grid-cols-1 gap-2">
                        <button
                            v-for="template in templates"
                            :key="template.id"
                            @click="insertTemplate(template.content)"
                            class="w-full text-left p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-400 dark:hover:border-indigo-500 hover:shadow-md transition-all group focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        >
                            <div class="flex items-start justify-between">
                                <h3 class="font-semibold text-gray-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">{{ template.title }}</h3>
                                <span v-if="template.shortcut" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-mono">
                                    {{ template.shortcut }}
                                </span>
                            </div>
                            <span class="inline-block mt-1 text-[10px] uppercase font-bold tracking-wider text-indigo-500 dark:text-indigo-400">{{ template.category || 'General' }}</span>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 line-clamp-3 leading-relaxed">{{ template.content }}</p>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
