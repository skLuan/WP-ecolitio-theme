/**
 * Data Collection Module
 * Extracts field data with sanitization and type coercion
 * Supports programmatic get/set for fields, includes field registry, and optionally persists draft state
 */

import { getConfig } from '../config.js';

/**
 * Field registry with metadata for programmatic access
 * @constant {Object} FIELD_REGISTRY
 */
const FIELD_REGISTRY = {
  distance_range: {
    id: 'sab-distance-range',
    name: 'sab-distance-range',
    selector: '#sab-distance-range',
    type: 'range',
    group: 'electrical_specifications',
    key: 'distance_range_km',
    sanitizer: (value) => {
      const num = parseInt(value);
      return isNaN(num) || num < 0 ? null : num;
    }
  },
  voltage: {
    name: 'voltage',
    selector: 'input[name="voltage"]',
    type: 'radio',
    group: 'electrical_specifications',
    key: 'voltage',
    multiple: false
  },
  amperage: {
    name: 'amperage',
    selector: 'input[name="amperage"]',
    type: 'radio',
    group: 'electrical_specifications',
    key: 'amperage',
    multiple: false
  },
  battery_location: {
    name: 'ubicacion-de-bateria',
    selector: 'input[name="ubicacion-de-bateria"]',
    type: 'radio',
    group: 'general',
    key: 'battery_location',
    multiple: false
  },
  height: {
    id: 'alto-bateria',
    name: 'alto-bateria',
    selector: '#alto-bateria',
    type: 'number',
    group: 'physical_dimensions',
    key: 'height_cm',
    sanitizer: (value) => {
      const num = parseFloat(value);
      return isNaN(num) || num <= 0 ? null : num;
    }
  },
  width: {
    id: 'ancho-bateria',
    name: 'ancho-bateria',
    selector: '#ancho-bateria',
    type: 'number',
    group: 'physical_dimensions',
    key: 'width_cm',
    sanitizer: (value) => {
      const num = parseFloat(value);
      return isNaN(num) || num <= 0 ? null : num;
    }
  },
  length: {
    id: 'largo-bateria',
    name: 'largo-bateria',
    selector: '#largo-bateria',
    type: 'number',
    group: 'physical_dimensions',
    key: 'length_cm',
    sanitizer: (value) => {
      const num = parseFloat(value);
      return isNaN(num) || num <= 0 ? null : num;
    }
  },
  scooter_model: {
    id: 'modelo-patinete',
    name: 'modelo-patinete',
    selector: '#modelo-patinete',
    type: 'text',
    group: 'general',
    key: 'scooter_model',
    sanitizer: (value) => {
      if (typeof value !== 'string') return null;
      return value.trim();
    }
  },
  connector_type: {
    name: 'tipo-de-conector',
    selector: 'input[name="tipo-de-conector"]',
    type: 'radio',
    group: 'general',
    key: 'connector_type',
    multiple: false
  }
};

/**
 * Data collector class for form field management
 */
export class DataCollector {
  /**
   * Create a new DataCollector instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
    this.fieldRegistry = { ...FIELD_REGISTRY };
    this.draftStorageKey = 'sabway_form_draft';
    this.isDraftLoaded = false;
  }

  /**
   * Collects all form field values with sanitization
   * @param {Object} options - Collection options
   * @param {boolean} options.includeDrafts - Include saved draft data
   * @param {boolean} options.validateEmpty - Include empty fields in result
   * @returns {Object} Form data object
   */
  collect(options = {}) {
    const { includeDrafts = false, validateEmpty = false } = options;
    const data = {};
    const errors = [];

    // Collect field data
    Object.entries(this.fieldRegistry).forEach(([fieldName, fieldInfo]) => {
      try {
        const value = this.getFieldValue(fieldName, fieldInfo);
        const sanitizedValue = this.sanitizeFieldValue(value, fieldInfo);
        
        if (sanitizedValue !== null || validateEmpty) {
          this.setNestedValue(data, fieldInfo.key, sanitizedValue);
        }
      } catch (error) {
        console.warn(`Error collecting field ${fieldName}:`, error);
        errors.push({ field: fieldName, error: error.message });
      }
    });

    return {
      electrical_specifications: data.electrical_specifications || {},
      physical_dimensions: data.physical_dimensions || {},
      scooter_model: data.scooter_model || null,
      battery_location: data.battery_location || null,
      connector_type: data.connector_type || null,
      _meta: {
        collectedAt: new Date().toISOString(),
        errors,
        draftLoaded: this.isDraftLoaded
      }
    };
  }

  /**
   * Gets value for a specific field
   * @param {string} fieldName - Name of the field
   * @param {Object} fieldInfo - Field information object
   * @returns {*} Raw field value
   */
  getFieldValue(fieldName, fieldInfo) {
    const element = document.querySelector(fieldInfo.selector);
    if (!element) {
      throw new Error(`Field element not found: ${fieldInfo.selector}`);
    }

    switch (fieldInfo.type) {
      case 'radio':
        const checked = document.querySelector(`${fieldInfo.selector}:checked`);
        return checked ? checked.value : '';
        
      case 'checkbox':
        return element.checked ? element.value : '';
        
      case 'select':
        return element.options[element.selectedIndex]?.value || '';
        
      case 'number':
        return element.value;
        
      case 'text':
      default:
        return element.value;
    }
  }

  /**
   * Sanitizes field value based on field type
   * @param {*} value - Raw field value
   * @param {Object} fieldInfo - Field information
   * @returns {*} Sanitized value
   */
  sanitizeFieldValue(value, fieldInfo) {
    if (value === '' || value === null || value === undefined) {
      return null;
    }

    // Use custom sanitizer if provided
    if (fieldInfo.sanitizer) {
      return fieldInfo.sanitizer(value);
    }

    // Default sanitization
    switch (fieldInfo.type) {
      case 'number':
        const num = parseFloat(value);
        return isNaN(num) ? null : num;
        
      case 'text':
        return typeof value === 'string' ? value.trim() : null;
        
      default:
        return value;
    }
  }

  /**
   * Sets nested object value using dot notation
   * @param {Object} obj - Target object
   * @param {string} path - Dot-separated path
   * @param {*} value - Value to set
   */
  setNestedValue(obj, path, value) {
    const keys = path.split('.');
    let current = obj;
    
    for (let i = 0; i < keys.length - 1; i++) {
      if (!current[keys[i]] || typeof current[keys[i]] !== 'object') {
        current[keys[i]] = {};
      }
      current = current[keys[i]];
    }
    
    current[keys[keys.length - 1]] = value;
  }

  /**
   * Sets value for a specific field programmatically
   * @param {string} fieldName - Name of the field
   * @param {*} value - Value to set
   * @returns {boolean} Success status
   */
  setFieldValue(fieldName, value) {
    const fieldInfo = this.fieldRegistry[fieldName];
    if (!fieldInfo) {
      throw new Error(`Unknown field: ${fieldName}`);
    }

    const element = document.querySelector(fieldInfo.selector);
    if (!element) {
      throw new Error(`Field element not found: ${fieldInfo.selector}`);
    }

    try {
      switch (fieldInfo.type) {
        case 'radio':
          // Clear all radio options first
          document.querySelectorAll(fieldInfo.selector).forEach(radio => {
            radio.checked = radio.value === value;
          });
          break;
          
        case 'checkbox':
          element.checked = Boolean(value);
          break;
          
        case 'select':
          [...element.options].forEach(option => {
            option.selected = option.value === value;
          });
          break;
          
        case 'number':
        case 'text':
        default:
          element.value = value;
          break;
      }

      // Trigger change event for reactive updates
      element.dispatchEvent(new Event('change', { bubbles: true }));
      element.dispatchEvent(new Event('input', { bubbles: true }));
      
      return true;
    } catch (error) {
      console.error(`Error setting field ${fieldName}:`, error);
      return false;
    }
  }

  /**
   * Gets current value of a specific field
   * @param {string} fieldName - Name of the field
   * @returns {*} Current field value
   */
  getField(fieldName) {
    const fieldInfo = this.fieldRegistry[fieldName];
    if (!fieldInfo) {
      throw new Error(`Unknown field: ${fieldName}`);
    }

    const value = this.getFieldValue(fieldName, fieldInfo);
    return this.sanitizeFieldValue(value, fieldInfo);
  }

  /**
   * Saves current form data as draft
   * @param {Object} data - Form data to save
   * @returns {boolean} Success status
   */
  saveDraft(data = null) {
    if (!this.config.features.draftPersistence) {
      return false;
    }

    try {
      const draftData = data || this.collect({ validateEmpty: true });
      localStorage.setItem(this.draftStorageKey, JSON.stringify(draftData));
      return true;
    } catch (error) {
      console.warn('Failed to save draft:', error);
      return false;
    }
  }

  /**
   * Loads saved draft data
   * @returns {Object|null} Draft data or null if not found
   */
  loadDraft() {
    if (!this.config.features.draftPersistence) {
      return null;
    }

    try {
      const draftData = localStorage.getItem(this.draftStorageKey);
      if (draftData) {
        const parsed = JSON.parse(draftData);
        this.isDraftLoaded = true;
        return parsed;
      }
    } catch (error) {
      console.warn('Failed to load draft:', error);
    }

    return null;
  }

  /**
   * Clears saved draft data
   * @returns {boolean} Success status
   */
  clearDraft() {
    if (!this.config.features.draftPersistence) {
      return false;
    }

    try {
      localStorage.removeItem(this.draftStorageKey);
      this.isDraftLoaded = false;
      return true;
    } catch (error) {
      console.warn('Failed to clear draft:', error);
      return false;
    }
  }

  /**
   * Applies draft data to form fields
   * @param {Object} draftData - Draft data to apply
   * @returns {boolean} Success status
   */
  applyDraft(draftData = null) {
    const data = draftData || this.loadDraft();
    if (!data) {
      return false;
    }

    let success = true;

    try {
      Object.entries(this.fieldRegistry).forEach(([fieldName, fieldInfo]) => {
        const value = this.getNestedValue(data, fieldInfo.key);
        if (value !== null && value !== undefined) {
          if (!this.setFieldValue(fieldName, value)) {
            success = false;
          }
        }
      });
    } catch (error) {
      console.error('Error applying draft:', error);
      success = false;
    }

    return success;
  }

  /**
   * Gets nested object value using dot notation
   * @param {Object} obj - Source object
   * @param {string} path - Dot-separated path
   * @returns {*} Value or null if not found
   */
  getNestedValue(obj, path) {
    return path.split('.').reduce((current, key) => {
      return current && current[key] !== undefined ? current[key] : null;
    }, obj);
  }

  /**
   * Gets field registry for external use
   * @returns {Object} Field registry
   */
  getFieldRegistry() {
    return { ...this.fieldRegistry };
  }

  /**
   * Gets all field values as flat key-value pairs
   * @returns {Object} Flat field data
   */
  getFlatData() {
    const data = this.collect();
    const flat = {};

    Object.entries(this.fieldRegistry).forEach(([fieldName, fieldInfo]) => {
      const value = this.getNestedValue(data, fieldInfo.key);
      flat[fieldName] = value;
    });

    return flat;
  }

  /**
   * Resets all form fields to default state
   * @param {Element} form - Form element to reset
   */
  resetForm(form) {
    if (form) {
      form.reset();
    }

    // Clear any saved drafts
    this.clearDraft();
  }
}

// Create default data collector instance
export const dataCollector = new DataCollector();

// Export convenience function
export default dataCollector;