/**
 * UI Manager Module
 * Enhanced UI feedback rendering, loading states, and UX features
 * Provides comprehensive feedback system with accessibility, performance, and user experience improvements
 */

import { getConfig, getText } from '../config.js';
import * as accessibility from './accessibility.js';
import * as utils from './utils.js';

/**
 * UI manager class for comprehensive user interface management
 */
export class UIManager {
  /**
   * Create a new UIManager instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
    this.activeElements = new Map();
    this.toastQueue = [];
    this.activeToasts = new Set();
    this.loadingStates = new Map();
    this.focusManagement = new accessibility.FocusManager();
    
    // Initialize
    this.setupCleanupHandlers();
  }

  /**
   * Shows user feedback message with enhanced options
   * @param {string} message - Message to display
   * @param {string} type - Message type: 'success', 'error', 'info', 'warning'
   * @param {Object} options - Display options
   * @returns {HTMLElement} Created feedback element
   */
  showFeedback(message, type = 'info', options = {}) {
    const {
      persist = false,
      dismissible = true,
      ariaLive = 'polite',
      role = 'status',
      timeout = 0,
      focus = false,
      className = '',
      container = null,
      maxWidth = 'md'
    } = options;

    // Remove existing feedback if present
    this.removeFeedback();

    // Create feedback element
    const feedbackElement = this.createFeedbackElement(message, type, {
      dismissible,
      ariaLive,
      role,
      className,
      maxWidth
    });

    // Insert into container
    const targetContainer = container || this.getDefaultContainer();
    if (targetContainer) {
      targetContainer.insertBefore(feedbackElement, targetContainer.firstChild);
    }

    // Store reference
    this.activeElements.set('feedback', feedbackElement);

    // Handle focus management
    if (focus) {
      this.focusManagement.trapFocus(feedbackElement);
    }

    // Auto-remove if not persistent
    if (!persist && timeout > 0) {
      setTimeout(() => {
        this.removeFeedback();
      }, timeout);
    } else if (!persist && type === 'success') {
      // Auto-remove success messages after default timeout
      setTimeout(() => {
        this.removeFeedback();
      }, this.config.timeouts.feedbackAutoRemove);
    }

    // Announce to screen readers
    accessibility.announceToScreenReader(message, ariaLive);

    return feedbackElement;
  }

  /**
   * Creates feedback element
   * @param {string} message - Message content
   * @param {string} type - Message type
   * @param {Object} options - Element options
   * @returns {HTMLElement} Feedback element
   */
  createFeedbackElement(message, type, options) {
    const { dismissible, ariaLive, role, className, maxWidth } = options;

    const feedbackDiv = document.createElement('div');
    feedbackDiv.className = `sabway-form-feedback ${this.getFeedbackClasses(type)} ${className}`.trim();
    feedbackDiv.setAttribute('aria-live', ariaLive);
    feedbackDiv.setAttribute('role', role);
    feedbackDiv.style.maxWidth = maxWidth;

    // Create message content
    const messageElement = document.createElement('div');
    messageElement.className = 'flex items-start space-x-3';
    
    // Add icon
    const iconElement = this.createFeedbackIcon(type);
    messageElement.appendChild(iconElement);
    
    // Add message text
    const textElement = document.createElement('p');
    textElement.className = 'flex-1 text-sm font-medium';
    textElement.textContent = message;
    messageElement.appendChild(textElement);
    
    feedbackDiv.appendChild(messageElement);

    // Add dismiss button if dismissible
    if (dismissible) {
      const dismissButton = this.createDismissButton();
      feedbackDiv.appendChild(dismissButton);
    }

    // Add animation
    feedbackDiv.style.opacity = '0';
    feedbackDiv.style.transform = 'translateY(-10px)';
    feedbackDiv.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

    // Animate in
    requestAnimationFrame(() => {
      feedbackDiv.style.opacity = '1';
      feedbackDiv.style.transform = 'translateY(0)';
    });

    return feedbackDiv;
  }

  /**
   * Creates feedback icon based on type
   * @param {string} type - Feedback type
   * @returns {HTMLElement} Icon element
   */
  createFeedbackIcon(type) {
    const iconDiv = document.createElement('div');
    iconDiv.className = `flex-shrink-0 w-5 h-5 ${this.getIconClasses(type)}`;

    // Use SVG icons
    const iconSvg = this.getIconSvg(type);
    iconDiv.innerHTML = iconSvg;

    return iconDiv;
  }

  /**
   * Gets CSS classes for feedback based on type
   * @param {string} type - Feedback type
   * @returns {string} CSS classes
   */
  getFeedbackClasses(type) {
    const baseClasses = 'rounded-lg p-4 mb-4 border shadow-sm';
    
    const typeClasses = {
      success: 'bg-green-50 border-green-200 text-green-800',
      error: 'bg-red-50 border-red-200 text-red-800',
      warning: 'bg-yellow-50 border-yellow-200 text-yellow-800',
      info: 'bg-blue-50 border-blue-200 text-blue-800'
    };

    return `${baseClasses} ${typeClasses[type] || typeClasses.info}`;
  }

  /**
   * Gets CSS classes for icons based on type
   * @param {string} type - Feedback type
   * @returns {string} CSS classes
   */
  getIconClasses(type) {
    const typeClasses = {
      success: 'text-green-400',
      error: 'text-red-400',
      warning: 'text-yellow-400',
      info: 'text-blue-400'
    };

    return typeClasses[type] || typeClasses.info;
  }

  /**
   * Gets SVG icon for feedback type
   * @param {string} type - Feedback type
   * @returns {string} SVG markup
   */
  getIconSvg(type) {
    const icons = {
      success: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>',
      error: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>',
      warning: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path></svg>',
      info: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
    };

    return icons[type] || icons.info;
  }

  /**
   * Creates dismiss button for feedback
   * @returns {HTMLElement} Dismiss button
   */
  createDismissButton() {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'ml-4 inline-flex text-gray-400 hover:text-gray-500 focus:outline-none focus:text-gray-500 transition ease-in-out duration-150';
    button.setAttribute('aria-label', 'Dismiss message');
    button.innerHTML = '<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>';

    button.addEventListener('click', () => {
      this.removeFeedback();
    });

    return button;
  }

  /**
   * Removes active feedback
   */
  removeFeedback() {
    const feedbackElement = this.activeElements.get('feedback');
    if (feedbackElement && feedbackElement.parentNode) {
      // Animate out
      feedbackElement.style.opacity = '0';
      feedbackElement.style.transform = 'translateY(-10px)';
      
      setTimeout(() => {
        feedbackElement.remove();
      }, 300);
    }
    
    this.activeElements.delete('feedback');
    
    // Release focus trap
    this.focusManagement.releaseFocus();
  }

  /**
   * Sets loading state on submit button with enhanced options
   * @param {HTMLElement} submitButton - Submit button element
   * @param {boolean} isLoading - Loading state
   * @param {Object} options - Loading options
   */
  setLoadingState(submitButton, isLoading, options = {}) {
    const {
      label = null,
      iconSvg = null,
      spinnerSize = 16,
      accessibleLabel = null,
      preserveContent = true
    } = options;

    if (!submitButton) return;

    // Store original state if not already stored
    if (isLoading && !this.loadingStates.has(submitButton)) {
      this.loadingStates.set(submitButton, {
        originalDisabled: submitButton.disabled,
        originalContent: preserveContent ? submitButton.innerHTML : '',
        originalClassName: submitButton.className
      });
    }

    if (isLoading) {
      // Set loading state
      submitButton.disabled = true;
      submitButton.classList.add('opacity-50', 'cursor-not-allowed');
      
      // Update content
      const loadingLabel = label || getText('feedback.loading');
      const icon = iconSvg || this.createLoadingIcon(spinnerSize);
      
      submitButton.innerHTML = `
        <span class="flex items-center justify-center">
          ${icon}
          <span class="ml-2">${loadingLabel}</span>
        </span>
      `;
      
      // Update accessibility
      if (accessibleLabel) {
        submitButton.setAttribute('aria-label', accessibleLabel);
      } else {
        submitButton.setAttribute('aria-label', loadingLabel);
      }
      
      // Add loading attribute
      submitButton.setAttribute('aria-busy', 'true');
      
    } else {
      // Restore original state
      const originalState = this.loadingStates.get(submitButton);
      if (originalState) {
        submitButton.disabled = originalState.originalDisabled;
        submitButton.className = originalState.originalClassName;
        submitButton.innerHTML = originalState.originalContent;
        submitButton.removeAttribute('aria-busy');
        submitButton.removeAttribute('aria-label');
        
        this.loadingStates.delete(submitButton);
      }
    }
  }

  /**
   * Creates loading icon
   * @param {number} size - Icon size
   * @returns {string} Loading icon HTML
   */
  createLoadingIcon(size = 16) {
    return `
      <iconify-icon 
        icon="${this.config.ui.loading.icon}" 
        class="animate-spin" 
        width="${size}" 
        height="${size}"
        aria-hidden="true"
      ></iconify-icon>
    `;
  }

  /**
   * Shows field error with accessibility features
   * @param {HTMLElement} field - Form field element
   * @param {string} message - Error message
   * @param {Object} options - Error options
   */
  showFieldError(field, message, options = {}) {
    const {
      scrollTo = false,
      focus = false,
      persistent = false,
      associateId = null
    } = options;

    if (!field) return;

    // Remove existing error
    this.clearFieldError(field);

    // Create error element
    const errorId = associateId || `${field.id || field.name || 'field'}_error`;
    const errorElement = document.createElement('div');
    errorElement.id = errorId;
    errorElement.className = this.config.ui.validation.errorMessageClass;
    errorElement.setAttribute('role', 'alert');
    errorElement.setAttribute('aria-live', 'polite');
    errorElement.textContent = message;

    // Insert after field
    field.parentNode.insertBefore(errorElement, field.nextSibling);

    // Update field attributes
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', errorId);

    // Add error styling
    field.classList.add(this.config.ui.validation.errorClass);

    // Handle focus and scrolling
    if (scrollTo) {
      field.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    if (focus) {
      setTimeout(() => {
        field.focus();
      }, 100);
    }

    // Announce to screen readers
    accessibility.announceToScreenReader(`Error: ${message}`, 'assertive');
  }

  /**
   * Clears field error
   * @param {HTMLElement} field - Form field element
   */
  clearFieldError(field) {
    if (!field) return;

    // Remove error element
    const errorId = field.getAttribute('aria-describedby');
    if (errorId) {
      const errorElement = document.getElementById(errorId);
      if (errorElement) {
        errorElement.remove();
      }
      field.removeAttribute('aria-describedby');
    }

    // Reset field attributes
    field.setAttribute('aria-invalid', 'false');
    field.classList.remove(this.config.ui.validation.errorClass);
  }

  /**
   * Manages step navigation with accessibility
   * @param {number} currentStep - Current step number
   * @param {Object} options - Navigation options
   */
  manageStepNavigation(currentStep, options = {}) {
    const { 
      totalSteps = 5, 
      updateProgress = true,
      updateAria = true 
    } = options;

    // Hide all steps
    const stepElements = document.querySelectorAll(this.config.selectors.stepElements);
    stepElements.forEach((step, index) => {
      const stepNumber = index + 1;
      if (stepNumber === currentStep) {
        step.style.display = 'flex';
        if (updateAria) {
          step.setAttribute('aria-current', 'step');
          step.setAttribute('aria-live', 'polite');
        }
      } else {
        step.style.display = 'none';
        if (updateAria) {
          step.removeAttribute('aria-current');
        }
      }
    });

    // Update progress indicator if enabled
    if (updateProgress) {
      this.updateProgressIndicator(currentStep, totalSteps);
    }
  }

  /**
   * Updates progress indicator
   * @param {number} currentStep - Current step
   * @param {number} totalSteps - Total steps
   */
  updateProgressIndicator(currentStep, totalSteps) {
    const progressElement = document.querySelector('.progress-indicator, .form-progress');
    if (!progressElement) return;

    const progress = (currentStep / totalSteps) * 100;
    
    // Update progress bar
    const progressBar = progressElement.querySelector('.progress-bar, .progress-fill');
    if (progressBar) {
      progressBar.style.width = `${progress}%`;
      progressBar.setAttribute('aria-valuenow', currentStep);
      progressBar.setAttribute('aria-valuemax', totalSteps);
    }

    // Update step indicators
    const stepIndicators = progressElement.querySelectorAll('.step-indicator, [data-step]');
    stepIndicators.forEach((indicator, index) => {
      const stepNumber = index + 1;
      indicator.classList.toggle('active', stepNumber === currentStep);
      indicator.classList.toggle('completed', stepNumber < currentStep);
      indicator.setAttribute('aria-current', stepNumber === currentStep ? 'step' : 'false');
    });
  }

  /**
   * Adds lightweight toast notification
   * @param {string} message - Toast message
   * @param {Object} options - Toast options
   * @returns {string} Toast ID
   */
  addToast(message, options = {}) {
    const {
      type = 'info',
      duration = 5000,
      dismissible = true,
      position = 'top-right',
      actions = []
    } = options;

    const toastId = this.generateToastId();
    
    // Create toast element
    const toastElement = this.createToastElement(message, type, {
      dismissible,
      actions,
      position
    });

    // Add to queue for management
    this.toastQueue.push({
      id: toastId,
      element: toastElement,
      message,
      type,
      duration,
      dismissible,
      actions,
      position,
      timestamp: Date.now()
    });

    // Show toast
    this.showToast(toastElement, position);

    // Auto-dismiss if duration > 0
    if (duration > 0) {
      setTimeout(() => {
        this.removeToast(toastId);
      }, duration);
    }

    return toastId;
  }

  /**
   * Creates toast element
   * @param {string} message - Toast message
   * @param {string} type - Toast type
   * @param {Object} options - Toast options
   * @returns {HTMLElement} Toast element
   */
  createToastElement(message, type, options) {
    const { dismissible, actions, position } = options;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type} toast-${position} transform transition-all duration-300 ease-in-out`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'polite');

    // Create toast content
    const content = document.createElement('div');
    content.className = 'flex items-start space-x-3';

    // Add icon
    const icon = this.createFeedbackIcon(type);
    content.appendChild(icon);

    // Add message
    const messageElement = document.createElement('p');
    messageElement.className = 'flex-1 text-sm font-medium';
    messageElement.textContent = message;
    content.appendChild(messageElement);

    // Add actions if provided
    if (actions.length > 0) {
      const actionsElement = document.createElement('div');
      actionsElement.className = 'flex space-x-2 ml-4';
      
      actions.forEach(action => {
        const button = document.createElement('button');
        button.className = 'text-xs font-medium underline hover:no-underline focus:outline-none focus:underline';
        button.textContent = action.label;
        button.addEventListener('click', () => {
          action.handler();
          this.removeToast(this.getToastIdFromElement(toast));
        });
        actionsElement.appendChild(button);
      });
      
      content.appendChild(actionsElement);
    }

    // Add dismiss button if dismissible
    if (dismissible) {
      const dismissButton = document.createElement('button');
      dismissButton.className = 'ml-2 text-gray-400 hover:text-gray-500 focus:outline-none focus:text-gray-500';
      dismissButton.setAttribute('aria-label', 'Dismiss notification');
      dismissButton.innerHTML = '×';
      dismissButton.addEventListener('click', () => {
        this.removeToast(this.getToastIdFromElement(toast));
      });
      content.appendChild(dismissButton);
    }

    toast.appendChild(content);

    return toast;
  }

  /**
   * Shows toast element
   * @param {HTMLElement} toastElement - Toast element
   * @param {string} position - Toast position
   */
  showToast(toastElement, position) {
    // Add to document
    document.body.appendChild(toastElement);

    // Animate in
    requestAnimationFrame(() => {
      toastElement.classList.add('opacity-100', 'translate-y-0');
      toastElement.classList.remove('opacity-0', '-translate-y-2');
    });

    // Store in active toasts
    this.activeToasts.add(toastElement);

    // Manage queue position
    this.updateToastPositions();
  }

  /**
   * Removes toast by ID
   * @param {string} toastId - Toast ID
   */
  removeToast(toastId) {
    const toastIndex = this.toastQueue.findIndex(toast => toast.id === toastId);
    if (toastIndex === -1) return;

    const toast = this.toastQueue[toastIndex];
    
    // Animate out
    toast.element.classList.add('opacity-0', '-translate-y-2');
    toast.element.classList.remove('opacity-100', 'translate-y-0');

    setTimeout(() => {
      if (toast.element.parentNode) {
        toast.element.remove();
      }
    }, 300);

    // Remove from collections
    this.toastQueue.splice(toastIndex, 1);
    this.activeToasts.delete(toast.element);
    
    // Update remaining toast positions
    this.updateToastPositions();
  }

  /**
   * Updates positions of active toasts
   */
  updateToastPositions() {
    const toastsByPosition = {};
    
    this.toastQueue.forEach(toast => {
      if (!toastsByPosition[toast.position]) {
        toastsByPosition[toast.position] = [];
      }
      toastsByPosition[toast.position].push(toast);
    });

    Object.entries(toastsByPosition).forEach(([position, toasts]) => {
      toasts.forEach((toast, index) => {
        const offset = index * 80; // 80px spacing
        toast.element.style.transform = `translateY(${offset}px)`;
      });
    });
  }

  /**
   * Gets default container for feedback
   * @returns {HTMLElement|null} Default container
   */
  getDefaultContainer() {
    const form = document.querySelector(this.config.selectors.form);
    return form || document.body;
  }

  /**
   * Sets up cleanup handlers
   */
  setupCleanupHandlers() {
    // Clean up on page unload
    window.addEventListener('beforeunload', () => {
      this.cleanup();
    });

    // Clean up on route change (if applicable)
    window.addEventListener('popstate', () => {
      this.removeAllToasts();
    });
  }

  /**
   * Removes all toasts
   */
  removeAllToasts() {
    this.toastQueue.forEach(toast => {
      if (toast.element.parentNode) {
        toast.element.remove();
      }
    });
    
    this.toastQueue = [];
    this.activeToasts.clear();
  }

  /**
   * Cleans up all resources
   */
  cleanup() {
    this.removeFeedback();
    this.removeAllToasts();
    this.loadingStates.clear();
    this.activeElements.clear();
    this.focusManagement.releaseFocus();
  }

  /**
   * Utility methods
   */
  generateToastId() {
    return `toast_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
  }

  getToastIdFromElement(element) {
    const toast = this.toastQueue.find(t => t.element === element);
    return toast ? toast.id : null;
  }

  /**
   * Gets UI manager status
   * @returns {Object} Status information
   */
  getStatus() {
    return {
      activeFeedback: this.activeElements.has('feedback'),
      activeToasts: this.toastQueue.length,
      loadingStates: this.loadingStates.size,
      focusTrapped: this.focusManagement.isActive()
    };
  }
}

// Create default UI manager instance
export const uiManager = new UIManager();

// Export convenience function
export default uiManager;