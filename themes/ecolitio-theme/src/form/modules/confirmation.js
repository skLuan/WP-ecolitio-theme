/**
 * Confirmation Module
 * Populates and manages the confirmation step (step 5) with templating helpers,
 * safe textContent usage, and dynamic order summary rendering
 */

import { getConfig, getText } from '../config.js';

/**
 * Confirmation manager class for handling order confirmation display
 */
export class ConfirmationManager {
  /**
   * Create a new ConfirmationManager instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
    this.confirmationElements = new Map();
    this.templates = new Map();
    this.orderId = null;
  }

  /**
   * Populates confirmation step with order details
   * @param {Object} formData - Form data
   * @param {number} orderId - Created order ID
   * @param {Object} options - Display options
   */
  populateConfirmation(formData, orderId, options = {}) {
    this.orderId = orderId;
    const { showOrderId = true, showTimestamp = false, animate = true } = options;

    try {
      // Populate field values
      this.populateFieldValues(formData);
      
      // Add order ID if requested
      if (showOrderId) {
        this.addOrderId(orderId);
      }
      
      // Add timestamp if requested
      if (showTimestamp) {
        this.addTimestamp();
      }
      
      // Update step navigation
      this.updateStepNavigation();
      
      // Apply animations if enabled
      if (animate) {
        this.applyAnimations();
      }
      
      // Trigger confirmation event
      this.onConfirmationPopulated({ formData, orderId });
      
    } catch (error) {
      console.error('Error populating confirmation:', error);
      this.showError('Failed to display order confirmation. Please contact support.');
    }
  }

  /**
   * Populates field values in the confirmation step
   * @param {Object} formData - Form data
   */
  populateFieldValues(formData) {
    const confirmationFields = this.config.fields.confirmationFields;
    
    confirmationFields.forEach(field => {
      try {
        const value = this.getNestedValue(formData, field.key);
        if (value !== null && value !== undefined) {
          const formattedValue = this.formatFieldValue(value, field.suffix);
          this.updateConfirmationField(field.id, formattedValue);
        }
      } catch (error) {
        console.warn(`Error updating confirmation field ${field.id}:`, error);
      }
    });
  }

  /**
   * Updates a specific confirmation field
   * @param {string} fieldId - Field ID
   * @param {string} value - Formatted field value
   */
  updateConfirmationField(fieldId, value) {
    const element = document.getElementById(fieldId);
    if (!element) {
      console.warn(`Confirmation field not found: ${fieldId}`);
      return;
    }

    // Find the p element within the field
    const pElement = element.querySelector('p') || element;
    
    // Use textContent for safety instead of innerHTML
    if (pElement) {
      pElement.textContent = value;
      this.confirmationElements.set(fieldId, element);
    }
  }

  /**
   * Adds order ID to confirmation display
   * @param {number} orderId - Order ID
   */
  addOrderId(orderId) {
    const confirmationList = document.querySelector(this.config.selectors.confirmationList);
    if (!confirmationList) {
      console.warn('Confirmation list not found');
      return;
    }

    // Remove existing order ID if present
    const existingOrderIdElement = confirmationList.querySelector('[data-order-id]');
    if (existingOrderIdElement) {
      existingOrderIdElement.remove();
    }

    // Create new order ID element
    const orderIdElement = document.createElement('li');
    orderIdElement.setAttribute('data-order-id', orderId);
    orderIdElement.className = 'block p-4 border-l-4 border-green-eco bg-green-eco/10 rounded-r-lg';
    
    // Use safe textContent
    const strongElement = document.createElement('strong');
    strongElement.textContent = 'Order ID:';
    
    const pElement = document.createElement('p');
    pElement.textContent = orderId.toString();
    
    orderIdElement.appendChild(strongElement);
    orderIdElement.appendChild(pElement);
    
    confirmationList.appendChild(orderIdElement);
    this.confirmationElements.set('order-id', orderIdElement);
  }

  /**
   * Adds timestamp to confirmation display
   */
  addTimestamp() {
    const confirmationList = document.querySelector(this.config.selectors.confirmationList);
    if (!confirmationList) return;

    const timestamp = new Date().toLocaleString();
    
    const timestampElement = document.createElement('li');
    timestampElement.setAttribute('data-timestamp', timestamp);
    timestampElement.className = 'block text-sm text-gray-600 mt-2';
    
    const strongElement = document.createElement('strong');
    strongElement.textContent = 'Placed:';
    
    const timeElement = document.createElement('time');
    timeElement.setAttribute('datetime', new Date().toISOString());
    timeElement.textContent = timestamp;
    
    timestampElement.appendChild(strongElement);
    timestampElement.appendChild(document.createTextNode(' '));
    timestampElement.appendChild(timeElement);
    
    confirmationList.appendChild(timestampElement);
  }

  /**
   * Updates step navigation to show confirmation step
   */
  updateStepNavigation() {
    // Hide all steps
    const stepElements = document.querySelectorAll(this.config.selectors.stepElements);
    stepElements.forEach(step => {
      step.style.display = 'none';
    });
    
    // Show confirmation step
    const step5 = document.querySelector(this.config.selectors.step5);
    if (step5) {
      step5.style.display = 'flex';
      
      // Update aria-current for accessibility
      step5.setAttribute('aria-current', 'step');
      step5.setAttribute('aria-live', 'polite');
    }
  }

  /**
   * Applies animations to confirmation elements
   */
  applyAnimations() {
    const confirmationList = document.querySelector(this.config.selectors.confirmationList);
    if (!confirmationList) return;

    const listItems = confirmationList.querySelectorAll('li');
    
    listItems.forEach((item, index) => {
      item.style.opacity = '0';
      item.style.transform = 'translateY(20px)';
      item.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
      
      setTimeout(() => {
        item.style.opacity = '1';
        item.style.transform = 'translateY(0)';
      }, index * 100);
    });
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
   * Formats field value with optional suffix
   * @param {*} value - Raw value
   * @param {string} suffix - Optional suffix
   * @returns {string} Formatted value
   */
  formatFieldValue(value, suffix = '') {
    if (value === null || value === undefined) {
      return 'Not specified';
    }
    
    const stringValue = value.toString();
    return suffix ? `${stringValue}${suffix}` : stringValue;
  }

  /**
   * Shows error message in confirmation step
   * @param {string} message - Error message
   */
  showError(message) {
    const step5 = document.querySelector(this.config.selectors.step5);
    if (!step5) return;

    // Remove existing error
    const existingError = step5.querySelector('.confirmation-error');
    if (existingError) {
      existingError.remove();
    }

    // Create error element
    const errorElement = document.createElement('div');
    errorElement.className = 'confirmation-error bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4';
    errorElement.setAttribute('role', 'alert');
    errorElement.textContent = message;

    // Insert at the top of the step
    step5.insertBefore(errorElement, step5.firstChild);
  }

  /**
   * Clears confirmation display
   */
  clearConfirmation() {
    // Clear confirmation elements
    this.confirmationElements.forEach((element, key) => {
      if (element && element.parentNode) {
        if (key === 'order-id') {
          element.remove();
        } else {
          const pElement = element.querySelector('p');
          if (pElement) {
            pElement.textContent = '';
          }
        }
      }
    });
    
    this.confirmationElements.clear();
    this.orderId = null;
  }

  /**
   * Resets to first step
   * @param {boolean} clearData - Whether to clear form data
   */
  resetToFirstStep(clearData = false) {
    // Hide confirmation step
    const step5 = document.querySelector(this.config.selectors.step5);
    if (step5) {
      step5.style.display = 'none';
      step5.removeAttribute('aria-current');
    }

    // Show first step
    const firstStep = document.querySelector('#sab-step-1') || document.querySelector('.step:first-child');
    if (firstStep) {
      firstStep.style.display = 'flex';
    }

    // Clear data if requested
    if (clearData) {
      this.clearConfirmation();
    }
  }

  /**
   * Event handlers
   */
  onConfirmationPopulated(data) {
    // Emit event for other modules
    const event = new CustomEvent('confirmation:populated', { detail: data });
    document.dispatchEvent(event);
  }

  /**
   * Gets confirmation status
   * @returns {Object} Status information
   */
  getStatus() {
    return {
      isPopulated: this.orderId !== null,
      orderId: this.orderId,
      elementCount: this.confirmationElements.size
    };
  }
}

// Create default confirmation manager instance
export const confirmationManager = new ConfirmationManager();

// Export convenience function
export default confirmationManager;