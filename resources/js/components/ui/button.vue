<template>
  <component
    :is="tag"
    :class="buttonClasses"
    :type="nativeType"
    :disabled="isDisabled"
    v-bind="linkProps"
    @click="handleClick"
  >
    <!-- Loading spinner -->
    <span v-if="loading" class="inline-flex mr-2">
      <div class="inline-block animate-spin rounded-full h-4 w-4 border-b-2 border-current"></div>
    </span>

    <!-- Left icon -->
    <SvgIcon
      v-if="iconLeft"
      :name="iconLeft"
      :size="iconSize"
    />

    <!-- Button text -->
    <slot v-if="!iconOnly"></slot>

    <!-- Right icon -->
    <SvgIcon
      v-if="iconRight"
      :name="iconRight"
      :size="iconSize"
    />
  </component>
</template>

<script setup>
import { computed } from 'vue'
import SvgIcon from '../SvgIcon.vue'

const props = defineProps({
  // Button variant
  variant: {
    type: String,
    default: 'primary',
    validator: (value) => [
      'primary',
      'secondary',
      'success',
      'danger',
      'warning',
      'info',
      'outline',
      'outline-primary',
      'outline-secondary',
      'outline-success',
      'outline-danger',
      'outline-warning',
      'outline-info',
      'ghost',
      'brand',
      'dark'
    ].includes(value)
  },

  // Button size
  size: {
    type: String,
    default: 'md',
    validator: (value) => ['xs', 'sm', 'md', 'lg'].includes(value)
  },

  // Button type
  type: {
    type: String,
    default: 'button'
  },

  // Disabled state
  disabled: {
    type: Boolean,
    default: false
  },

  // Loading state
  loading: {
    type: Boolean,
    default: false
  },

  // Full width
  block: {
    type: Boolean,
    default: false
  },

  // Link props
  href: {
    type: String,
    default: null
  },

  to: {
    type: [String, Object],
    default: null
  },

  target: {
    type: String,
    default: null
  },

  // Icon props
  iconLeft: {
    type: String,
    default: null
  },

  iconRight: {
    type: String,
    default: null
  },

  iconSize: {
    type: String,
    default: 'sm'
  },

  // Icon only (no text)
  iconOnly: {
    type: Boolean,
    default: false
  },

  // Custom classes
  customClass: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['click'])

const BASE_CLASSES = [
  'inline-flex',
  'items-center',
  'justify-center',
  'gap-2',
  'font-medium',
  'rounded-lg',
  'border',
  'transition-colors',
  'duration-150',
  'no-underline',
  'focus:outline-none',
  'focus:ring-2',
  'disabled:opacity-50',
  'disabled:pointer-events-none',
  'disabled:cursor-not-allowed'
]

const SIZE_CLASSES = {
  xs: 'text-xs px-2 py-1',
  sm: 'text-sm px-2.5 py-1.5',
  md: 'text-sm px-4 py-2',
  lg: 'text-base px-5 py-2.5'
}

const ICON_ONLY_SIZE_CLASSES = {
  xs: 'text-xs p-1',
  sm: 'text-sm p-1.5',
  md: 'text-sm p-2',
  lg: 'text-base p-2.5'
}

const VARIANT_CLASSES = {
  // ── Solid variants ──────────────────────────────────────────────────────────
  primary: [
    'border-transparent',
    'bg-primary-500',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-primary-600',
    'focus:ring-primary-500/30'
  ],
  secondary: [
    'border-gray-200',
    'bg-white',
    'text-gray-700',
    'visited:text-gray-700',
    'shadow-sm',
    'hover:bg-gray-100',
    'hover:border-gray-300',
    'hover:text-gray-900',
    'focus:ring-gray-300/50'
  ],
  dark: [
    'border-transparent',
    'bg-gray-900',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-gray-700',
    'focus:ring-gray-700/40'
  ],
  success: [
    'border-transparent',
    'bg-success-500',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-success-600',
    'focus:ring-success-500/30'
  ],
  danger: [
    'border-transparent',
    'bg-danger-500',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-danger-600',
    'focus:ring-danger-500/30'
  ],
  warning: [
    'border-transparent',
    'bg-warning-500',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-warning-600',
    'focus:ring-warning-500/30'
  ],
  info: [
    'border-transparent',
    'bg-info-500',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-info-600',
    'focus:ring-info-500/30'
  ],
  brand: [
    'border-transparent',
    'bg-brand-500',
    'text-white',
    'visited:text-white',
    'shadow-sm',
    'hover:bg-brand-600',
    'focus:ring-brand-500/30'
  ],
  // ── Outline variants ─────────────────────────────────────────────────────────
  outline: [
    'border-primary-500',
    'bg-transparent',
    'text-primary-600',
    'visited:text-primary-600',
    'hover:bg-primary-50',
    'hover:border-primary-600',
    'hover:text-primary-700',
    'focus:ring-primary-500/30'
  ],
  'outline-primary': [
    'border-primary-500',
    'bg-transparent',
    'text-primary-600',
    'visited:text-primary-600',
    'hover:bg-primary-50',
    'hover:border-primary-600',
    'hover:text-primary-700',
    'focus:ring-primary-500/30'
  ],
  'outline-secondary': [
    'border-gray-200',
    'bg-transparent',
    'text-gray-600',
    'visited:text-gray-600',
    'hover:bg-gray-100',
    'hover:border-gray-300',
    'hover:text-gray-800',
    'focus:ring-gray-300/50'
  ],
  'outline-success': [
    'border-success-500',
    'bg-transparent',
    'text-success-600',
    'visited:text-success-600',
    'hover:bg-success-50',
    'hover:border-success-600',
    'hover:text-success-700',
    'focus:ring-success-500/30'
  ],
  'outline-danger': [
    'border-danger-500',
    'bg-transparent',
    'text-danger-600',
    'visited:text-danger-600',
    'hover:bg-danger-50',
    'hover:border-danger-600',
    'hover:text-danger-700',
    'focus:ring-danger-500/30'
  ],
  'outline-warning': [
    'border-warning-500',
    'bg-transparent',
    'text-warning-600',
    'visited:text-warning-600',
    'hover:bg-warning-50',
    'hover:border-warning-600',
    'hover:text-warning-700',
    'focus:ring-warning-500/30'
  ],
  'outline-info': [
    'border-info-500',
    'bg-transparent',
    'text-info-600',
    'visited:text-info-600',
    'hover:bg-info-50',
    'hover:border-info-600',
    'hover:text-info-700',
    'focus:ring-info-500/30'
  ],
  'outline-dark': [
    'border-gray-900',
    'bg-transparent',
    'text-gray-900',
    'visited:text-gray-900',
    'hover:bg-gray-900',
    'hover:border-gray-900',
    'hover:text-gray-100',
    'focus:ring-gray-900/30'
  ],
  // ── Ghost ────────────────────────────────────────────────────────────────────
  ghost: [
    'border-transparent',
    'bg-transparent',
    'text-gray-600',
    'visited:text-gray-600',
    'hover:bg-gray-100',
    'hover:text-gray-900',
    'focus:ring-gray-300/50'
  ]
}

// Determine tag
const tag = computed(() => {
  if (props.to) return 'router-link'
  if (props.href) return 'a'
  return 'button'
})

// Native type
const nativeType = computed(() => {
  if (props.to || props.href) return undefined
  return props.type
})

// Disabled state
const isDisabled = computed(() => props.disabled || props.loading)

// Link props
const linkProps = computed(() => {
  const attrs = {}
  if (props.href) attrs.href = props.href
  if (props.to) attrs.to = props.to
  if (props.target) {
    attrs.target = props.target
    if (props.target === '_blank') {
      attrs.rel = 'noopener noreferrer'
    }
  }
  return attrs
})

// Button classes
const buttonClasses = computed(() => {
  const classes = [
    ...BASE_CLASSES,
    ...(VARIANT_CLASSES[props.variant] || VARIANT_CLASSES.primary),
    props.iconOnly ? ICON_ONLY_SIZE_CLASSES[props.size] : SIZE_CLASSES[props.size]
  ]

  if (props.block) {
    classes.push('w-full')
  }

  if (props.loading) {
    classes.push('cursor-wait')
  }

  if (props.customClass) {
    classes.push(props.customClass)
  }

  return classes.join(' ')
})

// Handle click
const handleClick = (event) => {
  if (isDisabled.value) {
    event.preventDefault()
    event.stopPropagation()
    return
  }
  emit('click', event)
}
</script>
