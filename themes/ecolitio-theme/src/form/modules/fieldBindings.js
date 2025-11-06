/**
 * Field Bindings Module
 * Binds form fields to the state manager with event listeners, real-time validation,
 * and UI updates. Supports lazy/batched updates and accessible error associations.
 */

import { stateManager, reactive } from './stateManager.js';
import { formValidator } from './validator.js';
import { dataCollector } from './dataCollector.js';
import { getConfig } from '../config.js';

/**
 * Field binding configuration
 * @constant {Object} BINDING_CONFIG
 */
const BINDING_CONFIG = {
  debounceDelay: 300,
  batchUpdateDelay: 100,
  focusEvents: ['focus', 'blur'],
  inputEvents: ['input', 'change'],
  validationEvents: ['blur', 'change']
};

/**
 * Field binder class for managing form field bindings
 */
export class FieldBinder {
  /**
   * Create a new FieldBinder instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
    this.stateManager = stateManager;
    this.validator = formValidator;
    this.dataCollector = dataCollector;
    
    this.fieldBindings = new Map();
    this.eventListeners = new Map();
    this.batchUpdateQueue = new Set();
    this.batchUpdateTimer = null;
    this.fieldRegistry = this.dataCollector.getFieldRegistry();
  }

  /**
   * Binds all form fields to the state manager
   * @param {Object} options - Binding options
   */
  bindAllFields(options = {}) {
    const { 
      enableRealTimeValidation = true, 
      enableBatchUpdates = true,
      enableAutoSave = false 
    } = options;

    // Clear existing bindings
    this.clearAllBindings();

    // Bind each field
    Object.keys(this.fieldRegistry).forEach(fieldName => {
      this.bindField(fieldName, {
        realTimeValidation: enableRealTimeValidation,
        batchUpdates: enableBatchUpdates,
        autoSave: enableAutoSave
      });
    });

    // Set up global event handlers
    this.setupGlobalHandlers();
    
    console.log('All form fields bound successfully');
  }

  /**
   * Binds a single field to the state manager
   * @param {string} fieldName - Name of the field
   * @param {Object} options - Binding options
   */
  bindField(fieldName, options = {}) {
    const { 
      realTimeValidation = true, 
      batchUpdates = true,
      autoSave = false 
    } = options;

    const fieldInfo = this.fieldRegistry[fieldName];
    if (!fieldInfo) {
      console.warn(`Field not found in registry: ${fieldName}`);
      return;
    }

    const element = document.querySelector(fieldInfo.selector);
    if (!element) {
      console.warn(`Field element not found: ${fieldInfo.selector}`);
      return;
    }

    // Create field binding
    const binding = {
      fieldName,
      element,
      fieldInfo,
      options: { realTimeValidation, batchUpdates, autoSave },
      lastValue: null,
      isDirty: false,
      validationState: {
        isValid: null,
        error: null,
        lastValidated: null
      }
    };

    this.fieldBindings.set(fieldName, binding);
    
    // Set up event listeners
    this.setupFieldListeners(binding);
    
    // Initialize field state
    this.initializeFieldState(binding);
    
    console.log(`Field bound: ${fieldName}`);
  }

  /**
   * Sets up event listeners for a field binding
   * @param {Object} binding - Field binding object
   */
  setupFieldListeners(binding) {
    const { element, fieldName, options } = binding;
    const listeners = [];

    // Input/change events
    if (options.realTimeValidation) {
      const inputListener = (event) => {
        this.handleFieldInput(binding, event);
      };
      element.addEventListener('input', inputListener);
      element.addEventListener('change', inputListener);
      listeners.push({ type: 'input', listener: inputListener });
      listeners.push({ type: 'change', listener: inputListener });
    }

    // Focus/blur events for validation
    const focusListener = (event) => {
      this.handleFieldFocus(binding, event);
    };
    const blurListener = (event) => {
      this.handleFieldBlur(binding, event);
    };
    
    element.addEventListener('focus', focusListener);
    element.addEventListener('blur', blurListener);
    listeners.push({ type: 'focus', listener: focusListener });
    listeners.push({ type: 'blur', listener: blurListener });

    // Store listeners for cleanup
    this.eventListeners.set(fieldName, listeners);
  }

  /**
   * Handles field input events
   * @param {Object} binding - Field binding
   * @param {Event} event - Input event
   */
  handleFieldInput(binding, event) {
    const { fieldName, options } = binding;
    const value = this.getFieldValue(binding);
    
    // Update dirty state
    this.updateFieldDirtyState(binding, value);
    
    // Queue for batch update if enabled
    if (options.batchUpdates) {
      this.queueForBatchUpdate(fieldName);
    } else {
      // Immediate update
      this.updateFieldState(fieldName, value);
    }
    
    // Trigger real-time validation if enabled
    if (options.realTimeValidation) {
      this.scheduleValidation(fieldName);
    }
    
    // Auto-save if enabled
    if (options.autoSave) {
      this.scheduleAutoSave(fieldName);
    }
  }

  /**
   * Handles field focus events
   * @param {Object} binding - Field binding
   * @param {Event} event - Focus event
   */
  handleFieldFocus(binding, event) {
    const { fieldName } = binding;
    
    // Update focus state
    this.stateManager.set(`fields.${fieldName}.isFocused`, true);
    
    // Clear any existing errors
    this.clearFieldError(fieldName);
  }

  /**
   * Handles field blur events
   * @param {Object} binding - Field binding
   * @param {Event} event - Blur event
   */
  handleFieldBlur(binding, event) {
    const { fieldName } = binding;
    
    // Update focus state
    this.stateManager.set(`fields.${fieldName}.isFocused`, false);
    
    // Trigger validation on blur
    this.validateField(fieldName);
  }

  /**
   * Gets current value of bound field
   * @param {Object} binding - Field binding
   * @returns {*} Field value
   */
  getFieldValue(binding) {
    const { element, fieldInfo } = binding;
    
    try {
      return this.dataCollector.getFieldValue(fieldName, fieldInfo);
    } catch (error) {
      console.warn(`Error getting field value for ${binding.fieldName}:`, error);
      return null;
    }
  }

  /**
   * Updates field dirty state
   * @param {Object} binding - Field binding
   * @param {*} value - Current value
   */
  updateFieldDirtyState(binding, value) {
    const { fieldName, lastValue } = binding;
    const isDirty = value !== lastValue;
    
    if (isDirty !== binding.isDirty) {
      binding.isDirty = isDirty;
      this.stateManager.set(`fields.${fieldName}.isDirty`, isDirty);
    }
  }

  /**
   * Updates field state in state manager
   * @param {string} fieldName - Field name
   * @param {*} value - Field value
   */
  updateFieldState(fieldName, value) {
    const binding = this.fieldBindings.get(fieldName);
    if (!binding) return;

    // Update binding state
    binding.lastValue = value;
    
    // Update state manager
    this.stateManager.set(`fields.${fieldName}.value`, value);
    
    // Emit field change event
    this.stateManager.eventBus.emit('field:change', {
      fieldName,
      value,
      isValid: binding.validationState.isValid,
      error: binding.validationState.error
    });
  }

  /**
   * Queues field for batch update
   * @param {string} fieldName - Field name
   */
  queueForBatchUpdate(fieldName) {
    this.batchUpdateQueue.add(fieldName);
    
    if (!this.batchUpdateTimer) {
      this.batchUpdateTimer = setTimeout(() => {
        this.processBatchUpdates();
      }, BINDING_CONFIG.batchUpdateDelay);
    }
  }

  /**
   * Processes queued batch updates
   */
  processBatchUpdates() {
    this.batchUpdateQueue.forEach(fieldName => {
      const binding = this.fieldBindings.get(fieldName);
      if (binding) {
        const value = this.getFieldValue(binding);
        this.updateFieldState(fieldName, value);
      }
    });
    
    this.batchUpdateQueue.clear();
    this.batchUpdateTimer = null;
  }

  /**
   * Schedules field validation
   * @param {string} fieldName - Field name
   */
  scheduleValidation(fieldName) {
    setTimeout(() => {
      this.validateField(fieldName);
    }, BINDING_CONFIG.debounceDelay);
  }

  /**
   * Validates a specific field
   * @param {string} fieldName - Field name
   */
  validateField(fieldName) {
    const binding = this.fieldBindings.get(fieldName);
    if (!binding) return;

    const { fieldInfo } = binding;
    const error = this.validator.validateField(fieldName, fieldInfo);
    const isValid = !error;
    
    // Update binding validation state
    binding.validationState = {
      isValid,
      error,
      lastValidated: Date.now()
    };
    
    // Update UI
    this.updateFieldValidationUI(fieldName, error);
    
    // Update state manager
    this.stateManager.set(`fields.${fieldName}.isValid`, isValid);
    this.stateManager.set(`fields.${fieldName}.error`, error);
  }

  /**
   * Updates field validation UI
   * @param {string} fieldName - Field name
   * @param {string|null} error - Validation error
   */
  updateFieldValidationUI(fieldName, error) {
    const binding = this.fieldBindings.get(fieldName);
    if (!binding) return;

    const { element } = binding;
    
    // Update aria-invalid
    element.setAttribute('aria-invalid', error ? 'true' : 'false');
    
    // Update visual state
    element.classList.toggle(this.config.ui.validation.errorClass, !!error);
    element.classList.toggle(this.config.ui.validation.validClass, !error && element.value);
    
    // Update or create error message
    this.updateFieldErrorMessage(fieldName, error);
  }

  /**
   * Updates field error message element
   * @param {string} fieldName - Field name
   * @param {string|null} error - Error message
   */
  updateFieldErrorMessage(fieldName, error) {
    const binding = this.fieldBindings.get(fieldName);
    if (!binding) return;

    const { element } = binding;
    const errorId = `${element.id || fieldName}_error`;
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
   * Clears field error
   * @param {string} fieldName - Field name
   */
  clearFieldError(fieldName) {
    const binding = this.fieldBindings.get(fieldName);
    if (!binding) return;

    const { element } = binding;
    
    // Clear validation state
    binding.validationState = {
      isValid: null,
      error: null,
      lastValidated: null
    };
    
    // Update UI
    element.removeAttribute('aria-invalid');
    element.classList.remove(this.config.ui.validation.errorClass);
    element.classList.remove(this.config.ui.validation.validClass);
    
    // Remove error message
    this.updateFieldErrorMessage(fieldName, null);
    
    // Update state manager
    this.stateManager.set(`fields.${fieldName}.isValid`, null);
    this.stateManager.set(`fields.${fieldName}.error`, null);
  }

  /**
   * Schedules auto-save for field
   * @param {string} fieldName - Field name
   */
  scheduleAutoSave(fieldName) {
    // Implementation for auto-save functionality
    // This would integrate with the dataCollector's draft persistence
    console.log(`Auto-save scheduled for field: ${fieldName}`);
  }

  /**
   * Initializes field state
   * @param {Object} binding - Field binding
   */
  initializeFieldState(binding) {
    const { fieldName } = binding;
    const value = this.getFieldValue(binding);
    
    // Set initial state
    this.stateManager.set(`fields.${fieldName}.value`, value);
    this.stateManager.set(`fields.${fieldName}.isDirty`, false);
    this.stateManager.set(`fields.${fieldName}.isFocused`, false);
    this.stateManager.set(`fields.${fieldName}.isValid`, null);
    this.stateManager.set(`fields.${fieldName}.error`, null);
    
    // Update binding
    binding.lastValue = value;
  }

  /**
   * Sets up global event handlers
   */
  setupGlobalHandlers() {
    // Listen for form validation changes
    this.stateManager.eventBus.on('validation:change', (data) => {
      this.handleFormValidationChange(data);
    });

    // Listen for form submission
    this.stateManager.eventBus.on('form:submit', (data) => {
      this.handleFormSubmission(data);
    });
  }

  /**
   * Handles form validation changes
   * @param {Object} data - Validation data
   */
  handleFormValidationChange(data) {
    // Update all bound fields with validation state
    this.fieldBindings.forEach((binding, fieldName) => {
      const fieldError = data.fieldErrors?.[fieldName];
      this.updateFieldValidationUI(fieldName, fieldError);
    });
  }

  /**
   * Handles form submission
   * @param {Object} data - Submission data
   */
  handleFormSubmission(data) {
    // Validate all fields before submission
    this.validateAllFields();
  }

  /**
   * Validates all bound fields
   */
  validateAllFields() {
    this.fieldBindings.forEach((binding, fieldName) => {
      this.validateField(fieldName);
    });
  }

  /**
   * Gets all field bindings
   * @returns {Map} Field bindings map
   */
  getFieldBindings() {
    return new Map(this.fieldBindings);
  }

  /**
   * Gets binding for specific field
   * @param {string} fieldName - Field name
   * @returns {Object|null} Field binding or null
   */
  getFieldBinding(fieldName) {
    return this.fieldBindings.get(fieldName) || null;
  }

  /**
   * Unbinds a specific field
   * @param {string} fieldName - Field name
   */
  unbindField(fieldName) {
    const binding = this.fieldBindings.get(fieldName);
    if (!binding) return;

    // Remove event listeners
    const listeners = this.eventListeners.get(fieldName) || [];
    listeners.forEach(({ type, listener }) => {
      binding.element.removeEventListener(type, listener);
    });
    
    // Clear field error
    this.clearFieldError(fieldName);
    
    // Remove from collections
    this.fieldBindings.delete(fieldName);
    this.eventListeners.delete(fieldName);
    this.batchUpdateQueue.delete(fieldName);
    
    console.log(`Field unbound: ${fieldName}`);
  }

  /**
   * Clears all field bindings
   */
  clearAllBindings() {
    // Clear batch update timer
    if (this.batchUpdateTimer) {
      clearTimeout(this.batchUpdateTimer);
      this.batchUpdateTimer = null;
    }
    
    // Unbind all fields
    Array.from(this.fieldBindings.keys()).forEach(fieldName => {
      this.unbindField(fieldName);
    });
    
    // Clear queues
    this.batchUpdateQueue.clear();
  }

  /**
   * Gets binding status
   * @returns {Object} Status information
   */
  getStatus() {
    return {
      boundFieldCount: this.fieldBindings.size,
      activeEventListeners: this.eventListeners.size,
      queuedUpdates: this.batchUpdateQueue.size,
      hasPendingBatchUpdate: this.batchUpdateTimer !== null
    };
  }
}

// Create default field binder instance
export const fieldBinder = new FieldBinder();

// Export convenience function
export default fieldBinder;