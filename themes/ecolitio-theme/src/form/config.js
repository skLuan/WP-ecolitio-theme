/**
 * Form Configuration Module
 * Centralizes selectors, default texts, timeouts, and feature flags
 * Supports runtime overrides via data attributes and localized script config
 */

/**
 * Default configuration object
 * @constant {Object} DEFAULT_CONFIG
 */
export const DEFAULT_CONFIG = {
  // DOM Selectors
  selectors: {
    form: '.sabway-form',
    submitButton: '#sab-submit-button',
    productElement: '[id^="product-"]',
    confirmationList: '#sab-step-5 ul',
    stepElements: '.step',
    step5: '#sab-step-5'
  },

  // Field IDs and selectors
  fields: {
    distanceRange: '#sab-distance-range',
    voltage: 'input[name="voltage"]',
    amperage: 'input[name="amperage"]',
    batteryLocation: 'input[name="ubicacion-de-bateria"]',
    height: '#alto-bateria',
    width: '#ancho-bateria',
    length: '#largo-bateria',
    scooterModel: '#modelo-patinete',
    connectorType: 'input[name="tipo-de-conector"]',
    billingFields: {
      email: 'input[name="billing_email"]',
      firstName: 'input[name="billing_first_name"]',
      lastName: 'input[name="billing_last_name"]',
      company: 'input[name="billing_company"]',
      phone: 'input[name="billing_phone"]',
      address1: 'input[name="billing_address_1"]',
      address2: 'input[name="billing_address_2"]',
      city: 'input[name="billing_city"]',
      state: 'input[name="billing_state"]',
      postcode: 'input[name="billing_postcode"]',
      country: 'input[name="billing_country"]'
    },
    confirmationFields: [
      { id: 'final-check-voltios', key: 'electrical_specifications.voltage' },
      { id: 'final-check-amperios', key: 'electrical_specifications.amperage' },
      { id: 'final-check-autonomía', key: 'electrical_specifications.distance_range_km', suffix: 'km' },
      { id: 'final-check-alto', key: 'physical_dimensions.height_cm', suffix: 'cm' },
      { id: 'final-check-ancho', key: 'physical_dimensions.width_cm', suffix: 'cm' },
      { id: 'final-check-largo', key: 'physical_dimensions.length_cm', suffix: 'cm' },
      { id: 'final-check-modelo', key: 'scooter_model' },
      { id: 'final-check-ubicación', key: 'battery_location' },
      { id: 'final-check-conector', key: 'connector_type' }
    ]
  },

  // Default texts (i18n-ready)
  texts: {
    validation: {
      required: {
        distance: 'Distance range is required',
        voltage: 'Voltage specification is required',
        amperage: 'Amperage specification is required',
        location: 'Battery location is required',
        height: 'Valid height (cm) is required',
        width: 'Valid width (cm) is required',
        length: 'Valid length (cm) is required',
        model: 'Scooter model is required',
        connector: 'Connector type is required'
      }
    },
    feedback: {
      success: '¡Pedido realizado con éxito!',
      error: 'Error al enviar el pedido: {message}. Por favor, intente de nuevo.',
      validationError: 'Please fix the following errors:\n{errors}',
      loading: 'Enviando...',
      submitText: 'Finalizar Pedido',
      orderConfirmation: 'Order ID: {id}'
    },
    ajax: {
      errors: {
        network: 'Network Error: {status} - {message}',
        security: 'Verificación de seguridad fallida. Por favor, recarga la página e intenta de nuevo.',
        session: 'Sesión inválida o expirada. Por favor, inicia sesión nuevamente.',
        permission: 'No tienes permisos para realizar esta acción.',
        validation: 'Datos del formulario inválidos:\n{errors}',
        product: 'El producto seleccionado no está disponible.',
        unknown: 'Error desconocido'
      }
    },
    orderNote: {
      title: 'SABWAY BATTERY CUSTOMIZATION ORDER RESUME',
      sections: {
        electrical: 'ELECTRICAL SPECIFICATIONS:',
        physical: 'DIMENCIONES FÍSICAS:',
        scooter: 'ESPECIFICACIONES DEL PATINETE:',
        origin: 'Origen: Sabway Space (sabway-space)'
      }
    }
  },

  // Timeouts and limits
  timeouts: {
    feedbackAutoRemove: 5000, // 5 seconds for success messages
    formResetDelay: 2000, // 2 seconds after successful submission
    ajaxRequest: 30000, // 30 seconds AJAX timeout
    debounceDelay: 300 // 300ms debounce for real-time validation
  },

  // Feature flags
  features: {
    realTimeValidation: true,
    accessibilityEnhancements: true,
    darkModeSupport: true,
    toastNotifications: true,
    draftPersistence: false, // localStorage for draft state
    crossFieldValidation: true,
    internationalization: true
  },

  // Reactive state configuration
  reactive: {
    enableComputedFields: true,
    enableWatchers: true,
    enableEventBus: true
  },

  // UI configuration
  ui: {
    feedback: {
      classes: {
        container: 'sabway-form-feedback',
        base: '!p-4 !rounded-lg !mb-4 !text-white-eco',
        success: '!bg-green-eco !text-black-eco',
        error: '!bg-red-500',
        info: '!bg-blue-eco'
      }
    },
    loading: {
      icon: 'eos-icons:loading',
      size: 16,
      classes: {
        disabled: ['opacity-50', 'cursor-not-allowed']
      }
    },
    validation: {
      errorClass: 'border-red-500',
      errorMessageClass: 'text-red-500 text-sm mt-1',
      validClass: 'border-green-500'
    }
  }
};

/**
 * Get configuration with runtime overrides
 * @param {Object} overrides - Configuration overrides
 * @returns {Object} Final configuration object
 */
export function getConfig(overrides = {}) {
  // Start with default config
  const config = { ...DEFAULT_CONFIG };

  // Apply data attribute overrides
  const formElement = document.querySelector(config.selectors.form);
  if (formElement) {
    // Parse data attributes
    const dataConfig = {};
    [...formElement.dataset].forEach(([key, value]) => {
      try {
        dataConfig[key] = JSON.parse(value);
      } catch {
        dataConfig[key] = value;
      }
    });
    Object.assign(config, dataConfig);
  }

  // Apply script config overrides (e.g., window.taller_sabway_ajax)
  const scriptConfig = window.taller_sabway_ajax || window.ecolitio_ajax || {};
  if (scriptConfig.formConfig) {
    Object.assign(config, scriptConfig.formConfig);
  }

  // Apply runtime overrides
  Object.assign(config, overrides);

  return config;
}

/**
 * Get localized text with fallback
 * @param {string} path - Dot-separated path to text (e.g., 'feedback.success')
 * @param {Object} replacements - Object with replacement values
 * @returns {string} Localized text
 */
export function getText(path, replacements = {}) {
  const config = getConfig();
  const keys = path.split('.');
  let text = config.texts;

  for (const key of keys) {
    text = text?.[key];
    if (text === undefined) {
      return path; // Return path if text not found
    }
  }

  // Apply replacements
  let result = text;
  Object.entries(replacements).forEach(([key, value]) => {
    result = result.replace(`{${key}}`, value);
  });

  return result;
}

/**
 * Get AJAX configuration
 * @returns {Object} AJAX configuration object
 */
export function getAjaxConfig() {
  const config = getConfig();
  const ajaxConfig = window.taller_sabway_ajax || window.ecolitio_ajax || {};
  
  return {
    url: ajaxConfig.ajax_url || `${window.location.origin}/wp-admin/admin-ajax.php`,
    action: 'sabway_submit_form',
    nonce: ajaxConfig.sabway_form_nonce || ajaxConfig.nonce || '',
    timeout: config.timeouts.ajaxRequest,
    ...ajaxConfig.formAjax || {}
  };
}

export default {
  DEFAULT_CONFIG,
  getConfig,
  getText,
  getAjaxConfig
};