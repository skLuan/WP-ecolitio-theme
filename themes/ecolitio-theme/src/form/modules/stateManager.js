/**
 * State Manager Module
 * Integrates reactivity from reactivity.js, manages form state, derived state, and cross-field state constraints
 * Provides observable state, computed properties, watchers, and event bus functionality
 */

import { getConfig } from '../config.js';

/**
 * Minimal reactive system - can be replaced by actual reactivity.js
 * This provides the same interface so consumer modules don't need to change
 */

// Event bus for cross-module communication
class EventBus {
  constructor() {
    this.events = new Map();
  }

  /**
   * Subscribe to an event
   * @param {string} event - Event name
   * @param {Function} callback - Event callback
   * @returns {Function} Unsubscribe function
   */
  on(event, callback) {
    if (!this.events.has(event)) {
      this.events.set(event, new Set());
    }
    
    const callbacks = this.events.get(event);
    callbacks.add(callback);
    
    return () => {
      callbacks.delete(callback);
    };
  }

  /**
   * Emit an event
   * @param {string} event - Event name
   * @param {*} data - Event data
   */
  emit(event, data) {
    if (this.events.has(event)) {
      const callbacks = this.events.get(event);
      callbacks.forEach(callback => {
        try {
          callback(data);
        } catch (error) {
          console.error(`Error in event callback for ${event}:`, error);
        }
      });
    }
  }

  /**
   * Remove all listeners for an event
   * @param {string} event - Event name
   */
  off(event) {
    this.events.delete(event);
  }
}

// Observable state implementation
class Observable {
  constructor(value) {
    this.value = value;
    this.subscribers = new Set();
  }

  /**
   * Get current value
   * @returns {*} Current value
   */
  get() {
    return this.value;
  }

  /**
   * Set new value and notify subscribers
   * @param {*} newValue - New value
   */
  set(newValue) {
    if (this.value !== newValue) {
      const oldValue = this.value;
      this.value = newValue;
      this.notifySubscribers(newValue, oldValue);
    }
  }

  /**
   * Subscribe to value changes
   * @param {Function} callback - Change callback
   * @returns {Function} Unsubscribe function
   */
  subscribe(callback) {
    this.subscribers.add(callback);
    return () => {
      this.subscribers.delete(callback);
    };
  }

  /**
   * Notify all subscribers
   * @param {*} newValue - New value
   * @param {*} oldValue - Old value
   */
  notifySubscribers(newValue, oldValue) {
    this.subscribers.forEach(callback => {
      try {
        callback(newValue, oldValue);
      } catch (error) {
        console.error('Error in observable subscriber:', error);
      }
    });
  }
}

// Computed property implementation
class Computed {
  constructor(calculator, dependencies = []) {
    this.calculator = calculator;
    this.dependencies = dependencies;
    this.value = undefined;
    this.subscribers = new Set();
    this.isDirty = true;
    
    // Subscribe to dependencies
    this.dependencyUnsubscribes = dependencies.map(dep => 
      dep.subscribe(() => {
        this.isDirty = true;
        this.recompute();
      })
    );
  }

  /**
   * Get computed value
   * @returns {*} Computed value
   */
  get() {
    if (this.isDirty) {
      this.recompute();
    }
    return this.value;
  }

  /**
   * Recompute the value
   */
  recompute() {
    try {
      this.value = this.calculator();
      this.isDirty = false;
      this.notifySubscribers();
    } catch (error) {
      console.error('Error computing value:', error);
      this.value = undefined;
    }
  }

  /**
   * Subscribe to value changes
   * @param {Function} callback - Change callback
   * @returns {Function} Unsubscribe function
   */
  subscribe(callback) {
    this.subscribers.add(callback);
    return () => {
      this.subscribers.delete(callback);
    };
  }

  /**
   * Notify all subscribers
   */
  notifySubscribers() {
    this.subscribers.forEach(callback => {
      try {
        callback(this.value);
      } catch (error) {
        console.error('Error in computed subscriber:', error);
      }
    });
  }

  /**
   * Cleanup subscriptions
   */
  destroy() {
    this.dependencyUnsubscribes?.forEach(unsubscribe => unsubscribe());
    this.subscribers.clear();
  }
}

// Watcher implementation
class Watcher {
  constructor(source, callback, options = {}) {
    this.source = source;
    this.callback = callback;
    this.options = {
      immediate: false,
      deep: false,
      ...options
    };
    this.unsubcribe = null;
    this.isActive = true;
  }

  /**
   * Start watching
   */
  start() {
    if (this.unsubcribe) {
      this.unsubcribe();
    }

    this.unsubcribe = this.source.subscribe((newValue, oldValue) => {
      if (this.isActive) {
        try {
          this.callback(newValue, oldValue);
        } catch (error) {
          console.error('Error in watcher callback:', error);
        }
      }
    });

    if (this.options.immediate) {
      this.callback(this.source.get(), undefined);
    }
  }

  /**
   * Stop watching
   */
  stop() {
    this.isActive = false;
    if (this.unsubcribe) {
      this.unsubcribe();
      this.unsubcribe = null;
    }
  }
}

/**
 * State Manager class for reactive form state management
 */
export class StateManager {
  /**
   * Create a new StateManager instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
    this.eventBus = new EventBus();
    this.observables = new Map();
    this.computed = new Map();
    this.watchers = new Map();
    this.fieldConstraints = new Map();
    
    // Initialize form state
    this.initializeFormState();
    this.setupEventHandlers();
  }

  /**
   * Initialize form state observables
   */
  initializeFormState() {
    // Form-level state
    this.createObservable('form.isValid', false);
    this.createObservable('form.isDirty', false);
    this.createObservable('form.isSubmitting', false);
    this.createObservable('form.currentStep', 1);
    this.createObservable('form.errors', []);
    this.createObservable('form.warnings', []);

    // Field state
    const fieldRegistry = this.getFieldRegistry();
    Object.keys(fieldRegistry).forEach(fieldName => {
      this.createObservable(`fields.${fieldName}.value`, null);
      this.createObservable(`fields.${fieldName}.isValid`, null);
      this.createObservable(`fields.${fieldName}.error`, null);
      this.createObservable(`fields.${fieldName}.isDirty`, false);
      this.createObservable(`fields.${fieldName}.isFocused`, false);
    });

    // Derived state
    this.createComputed('form.validationSummary', () => {
      const isValid = this.get('form.isValid');
      const errors = this.get('form.errors');
      return {
        isValid,
        errorCount: errors.length,
        hasErrors: errors.length > 0
      };
    });

    this.createComputed('form.progress', () => {
      const currentStep = this.get('form.currentStep');
      return {
        current: currentStep,
        total: 5,
        percentage: (currentStep / 5) * 100
      };
    });
  }

  /**
   * Creates an observable state
   * @param {string} key - State key
   * @param {*} initialValue - Initial value
   * @returns {Observable} Observable instance
   */
  createObservable(key, initialValue) {
    const observable = new Observable(initialValue);
    this.observables.set(key, observable);
    return observable;
  }

  /**
   * Gets an observable state
   * @param {string} key - State key
   * @returns {Observable|null} Observable instance or null
   */
  getObservable(key) {
    return this.observables.get(key) || null;
  }

  /**
   * Sets state value
   * @param {string} key - State key
   * @param {*} value - New value
   */
  set(key, value) {
    const observable = this.getObservable(key);
    if (observable) {
      observable.set(value);
      this.eventBus.emit('state:change', { key, value, oldValue: observable.get() });
    } else {
      // Create observable if it doesn't exist
      this.createObservable(key, value);
    }
  }

  /**
   * Gets state value
   * @param {string} key - State key
   * @returns {*} State value
   */
  get(key) {
    const observable = this.getObservable(key);
    return observable ? observable.get() : undefined;
  }

  /**
   * Creates a computed property
   * @param {string} key - Computed key
   * @param {Function} calculator - Value calculator function
   * @param {Array} dependencies - Dependency observables
   * @returns {Computed} Computed instance
   */
  createComputed(key, calculator, dependencies = []) {
    const computed = new Computed(calculator, dependencies);
    this.computed.set(key, computed);
    return computed;
  }

  /**
   * Gets computed value
   * @param {string} key - Computed key
   * @returns {*} Computed value
   */
  getComputed(key) {
    const computed = this.computed.get(key);
    return computed ? computed.get() : undefined;
  }

  /**
   * Watches state changes
   * @param {string|Function} source - State key or observable
   * @param {Function} callback - Change callback
   * @param {Object} options - Watch options
   * @returns {Watcher} Watcher instance
   */
  watch(source, callback, options = {}) {
    let observable;
    
    if (typeof source === 'string') {
      observable = this.getObservable(source);
      if (!observable) {
        throw new Error(`Observable not found for key: ${source}`);
      }
    } else {
      observable = source;
    }

    const watcher = new Watcher(observable, callback, options);
    const watcherId = this.generateWatcherId();
    this.watchers.set(watcherId, watcher);
    
    watcher.start();
    
    return {
      stop: () => {
        watcher.stop();
        this.watchers.delete(watcherId);
      },
      id: watcherId
    };
  }

  /**
   * Sets up event handlers for cross-module communication
   */
  setupEventHandlers() {
    // Listen for field changes and update derived state
    this.eventBus.on('field:change', (data) => {
      this.handleFieldChange(data);
    });

    // Listen for validation changes
    this.eventBus.on('validation:change', (data) => {
      this.handleValidationChange(data);
    });

    // Listen for form submission
    this.eventBus.on('form:submit', (data) => {
      this.handleFormSubmit(data);
    });

    // Listen for successful submission
    this.eventBus.on('form:success', (data) => {
      this.handleFormSuccess(data);
    });

    // Listen for form errors
    this.eventBus.on('form:error', (data) => {
      this.handleFormError(data);
    });
  }

  /**
   * Handles field change events
   * @param {Object} data - Field change data
   */
  handleFieldChange(data) {
    const { fieldName, value, isValid, error } = data;
    
    // Update field state
    this.set(`fields.${fieldName}.value`, value);
    this.set(`fields.${fieldName}.isValid`, isValid);
    this.set(`fields.${fieldName}.error`, error);
    
    // Check field constraints
    this.checkFieldConstraints(fieldName, value);
    
    // Update form dirty state
    this.updateFormDirtyState();
  }

  /**
   * Handles validation change events
   * @param {Object} data - Validation data
   */
  handleValidationChange(data) {
    const { isValid, errors, fieldErrors } = data;
    
    this.set('form.isValid', isValid);
    this.set('form.errors', errors);
    
    // Update individual field validation state
    Object.entries(fieldErrors || {}).forEach(([fieldName, error]) => {
      this.set(`fields.${fieldName}.error`, error);
      this.set(`fields.${fieldName}.isValid`, !error);
    });
  }

  /**
   * Handles form submission
   * @param {Object} data - Submission data
   */
  handleFormSubmit(data) {
    this.set('form.isSubmitting', true);
    this.set('form.errors', []);
  }

  /**
   * Handles successful form submission
   * @param {Object} data - Success data
   */
  handleFormSuccess(data) {
    this.set('form.isSubmitting', false);
    this.set('form.isDirty', false);
    this.set('form.currentStep', 5); // Move to confirmation step
  }

  /**
   * Handles form error
   * @param {Object} data - Error data
   */
  handleFormError(data) {
    this.set('form.isSubmitting', false);
    this.set('form.errors', [data.message]);
  }

  /**
   * Updates form dirty state based on field changes
   */
  updateFormDirtyState() {
    const fieldRegistry = this.getFieldRegistry();
    let isDirty = false;
    
    Object.keys(fieldRegistry).forEach(fieldName => {
      const isFieldDirty = this.get(`fields.${fieldName}.isDirty`);
      if (isFieldDirty) {
        isDirty = true;
      }
    });
    
    this.set('form.isDirty', isDirty);
  }

  /**
   * Checks field constraints and cross-field dependencies
   * @param {string} fieldName - Name of the field
   * @param {*} value - Field value
   */
  checkFieldConstraints(fieldName, value) {
    const constraints = this.fieldConstraints.get(fieldName);
    if (!constraints) return;

    constraints.forEach(constraint => {
      try {
        const isValid = constraint.validate(value, this);
        if (!isValid) {
          this.eventBus.emit('constraint:violation', {
            fieldName,
            constraint: constraint.name,
            message: constraint.message
          });
        }
      } catch (error) {
        console.error(`Error checking constraint for ${fieldName}:`, error);
      }
    });
  }

  /**
   * Adds a field constraint
   * @param {string} fieldName - Field name
   * @param {Object} constraint - Constraint object
   */
  addFieldConstraint(fieldName, constraint) {
    if (!this.fieldConstraints.has(fieldName)) {
      this.fieldConstraints.set(fieldName, []);
    }
    this.fieldConstraints.get(fieldName).push(constraint);
  }

  /**
   * Removes all constraints for a field
   * @param {string} fieldName - Field name
   */
  removeFieldConstraints(fieldName) {
    this.fieldConstraints.delete(fieldName);
  }

  /**
   * Gets current state snapshot
   * @returns {Object} State snapshot
   */
  getStateSnapshot() {
    const snapshot = {};
    
    this.observables.forEach((observable, key) => {
      this.setNestedValue(snapshot, key, observable.get());
    });
    
    return snapshot;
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
   * Gets field registry (would be injected from dataCollector)
   * @returns {Object} Field registry
   */
  getFieldRegistry() {
    // This would be provided by dataCollector
    // For now, return a basic registry structure
    return {
      distance_range: { key: 'distance_range_km' },
      voltage: { key: 'voltage' },
      amperage: { key: 'amperage' },
      battery_location: { key: 'battery_location' },
      height: { key: 'height_cm' },
      width: { key: 'width_cm' },
      length: { key: 'length_cm' },
      scooter_model: { key: 'scooter_model' },
      connector_type: { key: 'connector_type' }
    };
  }

  /**
   * Generates unique watcher ID
   * @returns {string} Watcher ID
   */
  generateWatcherId() {
    return `watcher_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
  }

  /**
   * Resets state to initial values
   * @param {Array} fields - Fields to reset
   */
  resetState(fields = null) {
    const fieldsToReset = fields || Object.keys(this.getFieldRegistry());
    
    fieldsToReset.forEach(fieldName => {
      this.set(`fields.${fieldName}.value`, null);
      this.set(`fields.${fieldName}.isValid`, null);
      this.set(`fields.${fieldName}.error`, null);
      this.set(`fields.${fieldName}.isDirty`, false);
      this.set(`fields.${fieldName}.isFocused`, false);
    });
    
    this.set('form.isValid', false);
    this.set('form.isDirty', false);
    this.set('form.isSubmitting', false);
    this.set('form.currentStep', 1);
    this.set('form.errors', []);
    this.set('form.warnings', []);
  }

  /**
   * Cleans up all watchers and subscriptions
   */
  destroy() {
    // Stop all watchers
    this.watchers.forEach(watcher => watcher.stop());
    this.watchers.clear();
    
    // Clean up computed properties
    this.computed.forEach(computed => computed.destroy());
    this.computed.clear();
    
    // Clear event bus
    this.eventBus.events.clear();
  }
}

// Create default state manager instance
export const stateManager = new StateManager();

// Export reactive utilities for external use
export const reactive = {
  observable: (value) => new Observable(value),
  computed: (calculator, dependencies = []) => new Computed(calculator, dependencies),
  watch: (source, callback, options = {}) => stateManager.watch(source, callback, options),
  eventBus: stateManager.eventBus
};

// Export convenience functions
export const createObservable = reactive.observable;
export const createComputed = reactive.computed;
export const watch = reactive.watch;

export default stateManager;