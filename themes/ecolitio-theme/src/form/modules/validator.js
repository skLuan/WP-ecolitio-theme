/**
 * Form Validation Module
 * Encapsulates validation logic with field definitions, robust checks, and i18n-ready error messages
 * Extends to support real-time validation with debounce, aria-invalid and error message bindings
 */

import { getConfig, getText } from '../config.js';

/**
 * Field validation definitions
 * @constant {Object} FIELD_DEFINITIONS
 */
const FIELD_DEFINITIONS = {
  distance_range: {
    selector: '#sab-distance-range',
    required: true,
    type: 'number',
    min: 1,
    messages: {
      required: 'validation.required.distance',
      invalid: 'validation.invalid.distance'
    }
  },
  voltage: {
    selector: 'input[name="voltage"]',
    type: 'radio',
    required: true,
    messages: {
      required: 'validation.required.voltage'
    }
  },
  amperage: {
    selector: 'input[name="amperage"]',
    type: 'radio',
    required: true,
    messages: {
      required: 'validation.required.amperage'
    }
  },
  battery_location: {
    selector: 'input[name="ubicacion-de-bateria"]',
    type: 'radio',
    required: true,
    messages: {
      required: 'validation.required.location'
    }
  },
  height: {
    selector: '#alto-bateria',
    required: true,
    type: 'number',
    min: 0.1,
    step: 0.1,
    messages: {
      required: 'validation.required.height',
      invalid: 'validation.invalid.height'
    }
  },
  width: {
    selector: '#ancho-bateria',
    required: true,
    type: 'number',
    min: 0.1,
    step: 0.1,
    messages: {
      required: 'validation.required.width',
      invalid: 'validation.invalid.width'
    }
  },
  length: {
    selector: '#largo-bateria',
    required: true,
    type: 'number',
    min: 0.1,
    step: 0.1,
    messages: {
      required: 'validation.required.length',
      invalid: 'validation.invalid.length'
    }
  },
  scooter_model: {
    selector: '#modelo-patinete',
    required: true,
    type: 'text',
    minLength: 1,
    maxLength: 100,
    messages: {
      required: 'validation.required.model',
      invalid: 'validation.invalid.model'
    }
  },
  connector_type: {
    selector: 'input[name="tipo-de-conector"]',
    type: 'radio',
    required: true,
    messages: {
      required: 'validation.required.connector'
    }
  }
};

/**
 * Validator class for form field validation
 */
export class FormValidator {
  /**
   * Create a new FormValidator instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
    this.fieldDefinitions = { ...FIELD_DEFINITIONS };
    this.validationCache = new Map();
    this.debounceTimers = new Map();
  }

  /**
   * Validates all form fields
   * @param {Object} options - Validation options
   * @param {boolean} options.realTime - Enable real-time validation with debounce
   * @param {boolean} options.crossField - Enable cross-field validation
   * @returns {Object} Validation result with isValid flag and errors array
   */
  validate(options = {}) {
    const { realTime = false, crossField = false } = options;
    const errors = [];
    const fieldErrors = new Map();

    // Clear previous validation cache if not real-time
    if (!realTime) {
      this.validationCache.clear();
    }

    // Validate individual fields
    Object.entries(this.fieldDefinitions).forEach(([fieldName, definition]) => {
      const fieldError = this.validateField(fieldName, definition);
      if (fieldError) {
        fieldErrors.set(fieldName, fieldError);
        errors.push(fieldError);
      }
    });

    // Cross-field validation if enabled
    if (crossField) {
      const crossFieldErrors = this.validateCrossFields();
      crossFieldErrors.forEach(error => {
        errors.push(error);
      });
    }

    return {
      isValid: errors.length === 0,
      errors,
      fieldErrors,
      timestamp: Date.now()
    };
  }

  /**
   * Validates a single field
   * @param {string} fieldName - Name of the field
   * @param {Object} definition - Field definition object
   * @returns {string|null} Error message or null if valid
   */
  validateField(fieldName, definition) {
    const cacheKey = `${fieldName}_${Date.now()}`;
    
    // Check cache for real-time validation
    if (this.validationCache.has(cacheKey)) {
      return this.validationCache.get(cacheKey);
    }

    const element = document.querySelector(definition.selector);
    if (!element) {
      console.warn(`Field element not found: ${definition.selector}`);
      return definition.required ? 
        getText(definition.messages.required) : null;
    }

    let value = this.getFieldValue(element, definition.type);
    
    // Required field validation
    if (definition.required && (!value || value.toString().trim() === '')) {
      return this.cacheValidation(fieldName, getText(definition.messages.required));
    }

    // Skip further validation if field is empty and not required
    if (!value && !definition.required) {
      return null;
    }

    // Type-specific validation
    const typeError = this.validateFieldType(value, definition);
    if (typeError) {
      return this.cacheValidation(fieldName, typeError);
    }

    // Range validation for numeric fields
    if (definition.type === 'number') {
      const numValue = parseFloat(value);
      if (isNaN(numValue)) {
        return this.cacheValidation(fieldName, getText(definition.messages.invalid));
      }
      
      if (definition.min !== undefined && numValue < definition.min) {
        return this.cacheValidation(fieldName, 
          `Value must be at least ${definition.min}`);
      }
      
      if (definition.max !== undefined && numValue > definition.max) {
        return this.cacheValidation(fieldName, 
          `Value must be at most ${definition.max}`);
      }
    }

    // Length validation for text fields
    if (definition.type === 'text' && value) {
      if (definition.minLength && value.length < definition.minLength) {
        return this.cacheValidation(fieldName, 
          `Must be at least ${definition.minLength} characters long`);
      }
      
      if (definition.maxLength && value.length > definition.maxLength) {
        return this.cacheValidation(fieldName, 
          `Must be at most ${definition.maxLength} characters long`);
      }
    }

    return this.cacheValidation(fieldName, null);
  }

  /**
   * Validates field value based on type
   * @param {*} value - Field value
   * @param {Object} definition - Field definition
   * @returns {string|null} Error message or null
   */
  validateFieldType(value, definition) {
    if (!value) return null;

    switch (definition.type) {
      case 'number':
        if (isNaN(parseFloat(value)) || !isFinite(value)) {
          return 'Must be a valid number';
        }
        break;
        
      case 'email':
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
          return 'Must be a valid email address';
        }
        break;
        
      case 'text':
        if (typeof value !== 'string') {
          return 'Must be valid text';
        }
        break;
        
      case 'radio':
        if (value === '' || value === undefined || value === null) {
          return 'Please select an option';
        }
        break;
    }

    return null;
  }

  /**
   * Gets field value based on element type
   * @param {Element} element - DOM element
   * @param {string} type - Element type
   * @returns {*} Field value
   */
  getFieldValue(element, type) {
    switch (type) {
      case 'radio':
        const checked = document.querySelector(`${element.selector}:checked`);
        return checked ? checked.value : '';
        
      case 'checkbox':
        return element.checked ? element.value : '';
        
      case 'select':
        return element.options[element.selectedIndex]?.value || '';
        
      case 'number':
        return element.value;
        
      default:
        return element.value;
    }
  }

  /**
   * Validates cross-field dependencies
   * @returns {Array} Array of error messages
   */
  validateCrossFields() {
    const errors = [];
    
    // Example: Validate that dimensions make physical sense
    const height = parseFloat(document.querySelector('#alto-bateria')?.value || '0');
    const width = parseFloat(document.querySelector('#ancho-bateria')?.value || '0');
    const length = parseFloat(document.querySelector('#largo-bateria')?.value || '0');
    
    if (height > 0 && width > 0 && length > 0) {
      // Check if the battery dimensions are reasonable for a scooter battery
      const volume = height * width * length;
      if (volume > 10000) { // 10000 cm³ is quite large for a scooter battery
        errors.push('Battery dimensions seem unusually large. Please verify measurements.');
      }
    }

    return errors;
  }

  /**
   * Enables real-time validation for a field
   * @param {string} fieldName - Name of the field
   * @param {Function} callback - Callback function called with validation result
   */
  enableRealTimeValidation(fieldName, callback) {
    const definition = this.fieldDefinitions[fieldName];
    if (!definition) return;

    const element = document.querySelector(definition.selector);
    if (!element) return;

    const debounceKey = `${fieldName}_debounce`;
    
    // Clear existing timer
    if (this.debounceTimers.has(debounceKey)) {
      clearTimeout(this.debounceTimers.get(debounceKey));
    }

    const handler = () => {
      const timer = setTimeout(() => {
        const error = this.validateField(fieldName, definition);
        callback({ fieldName, error, isValid: !error });
        this.updateFieldAriaState(element, error);
      }, this.config.timeouts.debounceDelay);
      
      this.debounceTimers.set(debounceKey, timer);
    };

    element.addEventListener('input', handler);
    element.addEventListener('change', handler);
  }

  /**
   * Updates field's accessibility state
   * @param {Element} element - Form field element
   * @param {string|null} error - Error message or null
   */
  updateFieldAriaState(element, error) {
    // Set aria-invalid attribute
    element.setAttribute('aria-invalid', error ? 'true' : 'false');
    
    // Update or create error message element
    const errorId = `${element.id || element.name}_error`;
    let errorElement = document.getElementById(errorId);
    
    if (error) {
      if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.id = errorId;
        errorElement.className = this.config.ui.validation.errorMessageClass;
        errorElement.setAttribute('role', 'alert');
        errorElement.setAttribute('aria-live', 'polite');
        element.parentNode.insertBefore(errorElement, element.nextSibling);
      }
      errorElement.textContent = error;
      element.setAttribute('aria-describedby', errorId);
    } else {
      if (errorElement) {
        errorElement.remove();
      }
      element.removeAttribute('aria-describedby');
    }
  }

  /**
   * Validates a field and updates UI state
   * @param {string} fieldName - Name of the field
   * @returns {Object} Validation result
   */
  validateFieldWithUI(fieldName) {
    const definition = this.fieldDefinitions[fieldName];
    if (!definition) return { isValid: true, error: null };

    const error = this.validateField(fieldName, definition);
    const element = document.querySelector(definition.selector);
    
    if (element) {
      this.updateFieldAriaState(element, error);
      
      // Update visual state
      element.classList.toggle(this.config.ui.validation.errorClass, !!error);
      element.classList.toggle(this.config.ui.validation.validClass, !error && this.getFieldValue(element, definition.type));
    }

    return { isValid: !error, error };
  }

  /**
   * Caches validation result
   * @param {string} fieldName - Field name
   * @param {string|null} result - Validation result
   * @returns {string|null} The result
   */
  cacheValidation(fieldName, result) {
    this.validationCache.set(fieldName, result);
    return result;
  }

  /**
   * Clears all validation cache and timers
   */
  clearCache() {
    this.validationCache.clear();
    this.debounceTimers.forEach(timer => clearTimeout(timer));
    this.debounceTimers.clear();
  }

  /**
   * Gets validation summary for a form
   * @param {Element} form - Form element
   * @returns {Object} Validation summary
   */
  getValidationSummary(form) {
    const result = this.validate();
    const invalidFields = Array.from(result.fieldErrors.keys());
    
    return {
      isValid: result.isValid,
      errorCount: result.errors.length,
      invalidFields,
      hasErrors: result.errors.length > 0,
      timestamp: result.timestamp
    };
  }
}

// Create default validator instance
export const formValidator = new FormValidator();

// Export convenience function
export default formValidator;