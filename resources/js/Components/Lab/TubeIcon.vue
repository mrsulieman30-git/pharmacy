<script setup>
import { computed } from 'vue';

const props = defineProps({
  type: { type: String, default: 'tube' },
  color: { type: String, default: 'purple' },
  size: { type: [Number, String], default: 120 }, // Default size tweaked for UI fit
  label: { type: String, default: '' }
});

const uid = `g${Math.random().toString(36).slice(2, 9)}`;

const colorKey = computed(() => (String(props.color || '').toLowerCase()));

// --- RESEARCHED CLINICAL TUBE STANDARDS ---
const colorMap = {
  // Hematology
  purple:   { hex: '#8B5CF6', name: 'EDTA', text: 'K2 EDTA' },
  lavender: { hex: '#A78BFA', name: 'EDTA', text: 'K3 EDTA' },
  pink:     { hex: '#EC4899', name: 'Blood Bank', text: 'K2 EDTA' },

  // Coagulation
  blue:     { hex: '#3B82F6', name: 'Citrate', text: 'Na Citrate' },
  lightblue:{ hex: '#60A5FA', name: 'Citrate', text: '3.2% Citrate' },
  black:    { hex: '#1F2937', name: 'ESR', text: 'Na Citrate' },

  // Chemistry / Serology
  gold:     { hex: '#F59E0B', name: 'SST Gel', text: 'SST Gel' },
  yellow:   { hex: '#FCD34D', name: 'ACD/SPS', text: 'Solution A' },
  red:      { hex: '#EF4444', name: 'Serum', text: 'Clot Activator' },
  orange:   { hex: '#F97316', name: 'Rapid Serum', text: 'Thrombin' },
  green:    { hex: '#22C55E', name: 'Heparin', text: 'Li Heparin' },
  lightgreen:{hex: '#86EFAC', name: 'PST Gel', text: 'Li Heparin' },
  gray:     { hex: '#9CA3AF', name: 'Glucose', text: 'Na Fluoride' },

  // Trace
  royalblue:{ hex: '#1E3A8A', name: 'Trace', text: 'K2 EDTA' },
  white:    { hex: '#FFFFFF', name: 'PPT', text: 'K2 EDTA' },
};

const capInfo = computed(() => {
  const key = colorKey.value.replace(/\s/g, '');

  // Exact match
  if (colorMap[key]) return colorMap[key];

  // Partial match search
  for (const k of Object.keys(colorMap)) {
    if (key.includes(k)) return colorMap[k];
  }

  // Fallback
  return { hex: props.color || '#8B5CF6', name: 'Custom', text: 'Sample' };
});

const labelText = computed(() => {
  if (props.label && props.label.trim().length) return props.label.trim();
  return capInfo.value.text; // Use the scientific additive name by default
});

const isCup = computed(() => {
  const t = String(props.type || '').toLowerCase();
  return t.includes('cup') || t.includes('urine') || t.includes('stool') || t.includes('swab');
});

const svgStyle = computed(() => {
  const w = Number(props.size) || 120;
  return isCup.value
    ? { width: `${w}px`, height: `${Math.round(w * 0.9)}px` }
    : { width: `${Math.round(w * 0.45)}px`, height: `${Math.round(w * 1.3)}px` }; // Slimmer tubes
});

const labelTextColor = computed(() => '#1e293b');
</script>

<template>
  <svg
    v-if="!isCup"
    :style="svgStyle"
    viewBox="0 0 60 200"
    xmlns="http://www.w3.org/2000/svg"
    class="drop-shadow-xl transition-transform hover:scale-105 duration-300"
    role="img"
    :aria-label="'Lab tube ' + capInfo.name"
  >
    <defs>
      <linearGradient :id="'glass-'+uid" x1="0" x2="1" y1="0" y2="0">
        <stop offset="0%" stop-color="white" stop-opacity="0.4"/>
        <stop offset="20%" stop-color="white" stop-opacity="0.1"/>
        <stop offset="50%" stop-color="white" stop-opacity="0"/>
        <stop offset="80%" stop-color="white" stop-opacity="0.1"/>
        <stop offset="100%" stop-color="white" stop-opacity="0.4"/>
      </linearGradient>

      <linearGradient :id="'liquid-'+uid" x1="0" x2="1" y1="0" y2="0">
        <stop offset="0%" :stop-color="capInfo.hex" stop-opacity="0.8"/>
        <stop offset="50%" :stop-color="capInfo.hex" stop-opacity="0.5"/>
        <stop offset="100%" :stop-color="capInfo.hex" stop-opacity="0.8"/>
      </linearGradient>
    </defs>

    <path d="M10,40 L10,170 Q10,190 30,190 Q50,190 50,170 L50,40"
          fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1"/>

    <path d="M12,100 L12,168 Q12,186 30,186 Q48,186 48,168 L48,100 Q30,110 12,100 Z"
          :fill="'url(#liquid-'+uid+')'" opacity="0.6"/>

    <path d="M10,40 L10,170 Q10,190 30,190 Q50,190 50,170 L50,40"
          :fill="'url(#glass-'+uid+')'"/>

    <g transform="translate(11, 55)">
        <rect width="38" height="40" rx="1" fill="#ffffff" stroke="#e2e8f0" stroke-width="0.5"/>
        <g transform="translate(4, 5)" opacity="0.7">
            <rect width="2" height="30" fill="#334155"/>
            <rect x="4" width="1" height="30" fill="#334155"/>
            <rect x="7" width="3" height="30" fill="#334155"/>
            <rect x="12" width="1" height="30" fill="#334155"/>
        </g>
        <text x="25" y="25" font-family="sans-serif" font-size="5" font-weight="bold"
              fill="#0f172a" transform="rotate(-90, 25, 25)">
            {{ labelText }}
        </text>
    </g>

    <g transform="translate(8, 5)">
        <rect width="44" height="30" rx="4" :fill="capInfo.hex" stroke="rgba(0,0,0,0.2)" stroke-width="1"/>
        <line x1="2" y1="8" x2="42" y2="8" stroke="rgba(0,0,0,0.1)" stroke-width="1"/>
        <line x1="2" y1="15" x2="42" y2="15" stroke="rgba(0,0,0,0.1)" stroke-width="1"/>
        <line x1="2" y1="22" x2="42" y2="22" stroke="rgba(0,0,0,0.1)" stroke-width="1"/>
        <rect x="10" y="5" width="24" height="20" rx="2" fill="white" fill-opacity="0.15"/>
    </g>
  </svg>

  <svg
    v-else
    :style="svgStyle"
    viewBox="0 0 120 120"
    xmlns="http://www.w3.org/2000/svg"
    class="drop-shadow-lg"
    role="img"
  >
    <defs>
        <linearGradient :id="'cupLiq-'+uid" x1="0" x2="1" y1="0" y2="0">
            <stop offset="0%" :stop-color="capInfo.hex" stop-opacity="0.3"/>
            <stop offset="50%" :stop-color="capInfo.hex" stop-opacity="0.1"/>
            <stop offset="100%" :stop-color="capInfo.hex" stop-opacity="0.3"/>
        </linearGradient>
    </defs>

    <path d="M20,30 L30,100 Q32,110 60,110 Q88,110 90,100 L100,30"
          fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>

    <path d="M25,60 L31,100 Q32,108 60,108 Q88,108 89,100 L95,60 Q60,65 25,60 Z"
          :fill="'url(#cupLiq-'+uid+')'"/>

    <rect x="10" y="10" width="100" height="20" rx="4" :fill="capInfo.hex"/>
    <rect x="15" y="30" width="90" height="4" fill="rgba(0,0,0,0.1)"/>

    <rect x="35" y="45" width="50" height="40" fill="white" stroke="#cbd5e1" stroke-width="0.5"/>
    <text x="60" y="65" font-size="8" text-anchor="middle" font-weight="bold" fill="#334155">{{ labelText }}</text>
  </svg>
</template>
