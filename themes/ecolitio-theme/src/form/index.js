/**
 * Form System - Barrel Index
 * Main entry point for the refactored form controller with all modules
 * Provides a clean API for external consumption and initializes the form controller
 */

// Import configuration
export { getConfig, getText, getAjaxConfig, DEFAULT_CONFIG } from './config.js';

// Import all modules
export { FormValidator, formValidator } from './modules/validator.js';
export { DataCollector, dataCollector } from './modules/dataCollector.js';
export { OrderConstructor, orderConstructor } from './modules/orderConstructor.js';
export { AjaxSubmitter, ajaxSubmitter } from './modules/ajaxSubmitter.js';
export { StateManager, stateManager, reactive, createObservable, createComputed, watch } from './modules/stateManager.js';
export { ConfirmationManager, confirmationManager } from './modules/confirmation.js';
export { FieldBinder, fieldBinder } from './modules/fieldBindings.js';

// Import UI components
export { UIManager, uiManager } from './ui/uiManager.js';
export * as accessibility from './ui/accessibility.js';
export * as uiUtils from './ui/utils.js';

/**
 * Form Controller Factory
 * Creates and configures a complete form controller instance
 */
export class FormController {
  /**
   * Create a new FormController instance
   * @param {Object} options - Controller options
   */
  constructor(options = {}) {
    this.config = { ...options };
    this.isInitialized = false;
    this.modules = {};
    this.cleanupFunctions = [];
  }

  /**
   * Initializes the form controller with all modules
   * @param {Object} initOptions - Initialization options
   * @returns {Promise<Object>} Initialization result
   */
  async initialize(initOptions = {}) {
    if (this.isInitialized) {
      console.warn('Form controller is already initialized');
      return { success: true, message: 'Already initialized' };
    }

    try {
      console.log('Initializing form controller...');
      
      // Get configuration
      const config = getConfig(this.config);
      this.config = config;

      // Initialize modules
      await this.initializeModules();
      
      // Set up event handling
      this.setupEventHandling();
      
      // Set up field bindings
      this.setupFieldBindings();
      
      // Set up form submission handling
      this.setupFormSubmission();
      
      // Initialize accessibility features
      this.initializeAccessibility();
      
      // Set up cleanup handlers
      this.setupCleanupHandlers();
      
      this.isInitialized = true;
      
      console.log('Form controller initialized successfully');
      
      // Emit initialization event
      document.dispatchEvent(new CustomEvent('form:initialized', { 
        detail: { controller: this, config } 
      }));
      
      return { 
        success: true, 
        message: 'Form controller initialized',
        modules: Object.keys(this.modules)
      };
      
    } catch (error) {
      console.error('Failed to initialize form controller:', error);
      return { 
        success: false, 
        message: 'Initialization failed',
        error: error.message 
      };
    }
  }

  /**
   * Initializes all form modules
   */
  async initializeModules() {
    // Core modules
    this.modules.stateManager = stateManager;
    this.modules.validator = formValidator;
    this.modules.dataCollector = dataCollector;
    this.modules.orderConstructor = orderConstructor;
    this.modules.ajaxSubmitter = ajaxSubmitter;
    this.modules.confirmation = confirmationManager;
    this.modules.fieldBinder = fieldBinder;
    
    // UI modules
    this.modules.uiManager = uiManager;
    this.modules.accessibility = accessibility;
    this.modules.uiUtils = uiUtils;
    
    console.log('All modules initialized');
  }

  /**
   * Sets up event handling between modules
   */
  setupEventHandling() {
    const { eventBus } = this.modules.stateManager;
    
    // Forward events to document for external listeners
    const forwardEvent = (eventName) => {
      eventBus.on(eventName, (data) => {
        document.dispatchEvent(new CustomEvent(`form:${eventName}`, { detail: data }));
      });
    };
    
    // Forward key events
    [
      'field:change',
      'validation:change',
      'form:submit',
      'form:success',
      'form:error',
      'state:change'
    ].forEach(forwardEvent);
    
    console.log('Event handling configured');
  }

  /**
   * Sets up field bindings
   */
  setupFieldBindings() {
    const { fieldBinder } = this.modules;
    
    // Bind all form fields
    fieldBinder.bindAllFields({
      enableRealTimeValidation: this.config.features.realTimeValidation,
      enableBatchUpdates: true,
      enableAutoSave: this.config.features.draftPersistence
    });
    
    console.log('Field bindings configured');
  }

  /**
   * Sets up form submission handling
   */
  setupFormSubmission() {
    const form = document.querySelector(this.config.selectors.form);
    const submitButton = document.querySelector(this.config.selectors.submitButton);
    
    if (!form || !submitButton) {
      console.warn('Form or submit button not found');
      return;
    }
    
    // Handle form submission
    const handleSubmit = async (event) => {
      event.preventDefault();
      
      if (!this.isInitialized) {
        console.error('Form controller not initialized');
        return;
      }
      
      // Start submission process
      this.modules.stateManager.eventBus.emit('form:submit', {});
      
      try {
        // Set loading state
        this.modules.uiManager.setLoadingState(submitButton, true);
        
        // Validate form
        const validation = this.modules.validator.validate();
        if (!validation.isValid) {
          const errorMessage = getText('feedback.validationError', {
            errors: validation.errors.join('\n')
          });
          this.modules.uiManager.showFeedback(errorMessage, 'error', { 
            focus: true,
            ariaLive: 'assertive' 
          });
          this.modules.stateManager.eventBus.emit('form:error', { message: errorMessage });
          return;
        }
        
        // Collect form data
        const formData = this.modules.dataCollector.collect();
        console.log('Form data collected:', formData);
        
        // Construct order
        const orderObject = this.modules.orderConstructor.construct(formData);
        console.log('Order constructed:', orderObject);
        
        // Submit via AJAX
        const result = await this.modules.ajaxSubmitter.submit(formData, orderObject);
        console.log('Order submitted successfully:', result);
        
        // Show success feedback
        const successMessage = getText('feedback.orderConfirmation', { id: result.id });
        this.modules.uiManager.showFeedback(successMessage, 'success', { 
          persist: false,
          focus: false 
        });
        
        // Populate confirmation
        this.modules.confirmation.populateConfirmation(formData, result.id);
        
        // Emit success event
        this.modules.stateManager.eventBus.emit('form:success', { 
          formData, 
          orderId: result.id, 
          result 
        });
        
        // Reset form after delay
        setTimeout(() => {
          this.resetForm();
        }, this.config.timeouts.formResetDelay);
        
      } catch (error) {
        console.error('Form submission error:', error);
        
        const errorMessage = getText('feedback.error', { message: error.message });
        this.modules.uiManager.showFeedback(errorMessage, 'error', { 
          focus: true,
          ariaLive: 'assertive' 
        });
        
        this.modules.stateManager.eventBus.emit('form:error', { 
          message: error.message,
          error 
        });
        
      } finally {
        // Reset loading state
        this.modules.uiManager.setLoadingState(submitButton, false);
      }
    };
    
    // Add event listeners
    form.addEventListener('submit', handleSubmit);
    submitButton.addEventListener('click', handleSubmit);
    
    // Store cleanup function
    this.cleanupFunctions.push(() => {
      form.removeEventListener('submit', handleSubmit);
      submitButton.removeEventListener('click', handleSubmit);
    });
    
    console.log('Form submission handling configured');
  }

  /**
   * Initializes accessibility features
   */
  initializeAccessibility() {
    // Create skip links
    accessibility.skipLinks.create();
    
    // Set up screen reader announcements for form events
    const { eventBus } = this.modules.stateManager;
    
    eventBus.on('form:error', (data) => {
      accessibility.announceToScreenReader(`Form error: ${data.message}`, 'assertive');
    });
    
    eventBus.on('form:success', (data) => {
      accessibility.announceToScreenReader(`Success! Order ${data.orderId} created`, 'polite');
    });
    
    eventBus.on('field:change', (data) => {
      if (data.error) {
        accessibility.announceToScreenReader(`Error in ${data.fieldName}: ${data.error}`, 'assertive');
      }
    });
    
    console.log('Accessibility features initialized');
  }

  /**
   * Sets up cleanup handlers
   */
  setupCleanupHandlers() {
    // Clean up on page unload
    const cleanup = () => this.destroy();
    window.addEventListener('beforeunload', cleanup);
    this.cleanupFunctions.push(() => {
      window.removeEventListener('beforeunload', cleanup);
    });
    
    // Clean up on route change (if applicable)
    window.addEventListener('popstate', () => {
      // Debounced cleanup to handle SPA navigation
      setTimeout(() => {
        if (window.location.pathname !== this.currentPath) {
          this.destroy();
        }
      }, 100);
    });
    
    this.currentPath = window.location.pathname;
    
    console.log('Cleanup handlers configured');
  }

  /**
   * Resets the form to initial state
   */
  resetForm() {
    const form = document.querySelector(this.config.selectors.form);
    if (form) {
      form.reset();
    }
    
    // Clear all field bindings
    this.modules.fieldBinder.clearAllBindings();
    
    // Rebind fields
    this.modules.fieldBinder.bindAllFields();
    
    // Reset state
    this.modules.stateManager.resetState();
    
    // Clear confirmation
    this.modules.confirmation.resetToFirstStep();
    
    console.log('Form reset completed');
  }

  /**
   * Gets form status
   * @returns {Object} Form status
   */
  getStatus() {
    return {
      isInitialized: this.isInitialized,
      config: this.config,
      modules: Object.keys(this.modules),
      fieldBindings: this.modules.fieldBinder?.getStatus(),
      uiManager: this.modules.uiManager?.getStatus(),
      confirmation: this.modules.confirmation?.getStatus()
    };
  }

  /**
   * Gets a specific module
   * @param {string} moduleName - Module name
   * @returns {*} Module instance
   */
  getModule(moduleName) {
    return this.modules[moduleName];
  }

  /**
   * Destroys the form controller and cleans up resources
   */
  destroy() {
    if (!this.isInitialized) return;
    
    console.log('Destroying form controller...');
    
    // Run cleanup functions
    this.cleanupFunctions.forEach(cleanup => {
      try {
        cleanup();
      } catch (error) {
        console.warn('Error during cleanup:', error);
      }
    });
    
    this.cleanupFunctions = [];
    
    // Clean up modules
    if (this.modules.fieldBinder) {
      this.modules.fieldBinder.clearAllBindings();
    }
    
    if (this.modules.stateManager) {
      this.modules.stateManager.destroy();
    }
    
    if (this.modules.uiManager) {
      this.modules.uiManager.cleanup();
    }
    
    // Clear modules reference
    this.modules = {};
    this.isInitialized = false;
    
    console.log('Form controller destroyed');
  }
}

/**
 * Create and initialize a form controller
 * @param {Object} options - Controller options
 * @returns {Promise<FormController>} Initialized controller
 */
export async function createFormController(options = {}) {
  const controller = new FormController(options);
  const result = await controller.initialize(options);
  
  if (!result.success) {
    throw new Error(result.message);
  }
  
  return controller;
}

/**
 * Default export - creates and returns a singleton form controller
 */
let singletonController = null;

/**
 * Gets or creates the default form controller
 * @param {Object} options - Controller options
 * @returns {Promise<FormController>} Form controller instance
 */
export async function getFormController(options = {}) {
  if (singletonController && singletonController.isInitialized) {
    return singletonController;
  }
  
  singletonController = new FormController(options);
  await singletonController.initialize(options);
  return singletonController;
}

// Export for backwards compatibility
export const formController = getFormController;

/**
 * Auto-initialization helper
 * Waits for DOM to be ready and initializes the form controller
 * @param {Object} options - Initialization options
 * @returns {Promise<FormController>} Initialized controller
 */
export function autoInitialize(options = {}) {
  return new Promise((resolve, reject) => {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', async () => {
        try {
          const controller = await getFormController(options);
          resolve(controller);
        } catch (error) {
          reject(error);
        }
      });
    } else {
      getFormController(options).then(resolve).catch(reject);
    }
  });
}

// Export version info
export const VERSION = '2.0.0';
export const BUILD_DATE = '2025-11-06';

console.log(`Form System v${VERSION} loaded successfully`);

export default {
  FormController,
  createFormController,
  getFormController,
  autoInitialize,
  VERSION,
  BUILD_DATE,
  
  // Re-export all modules for convenience
  ...this
};