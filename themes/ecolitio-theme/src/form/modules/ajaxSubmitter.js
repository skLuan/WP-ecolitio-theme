/**
 * AJAX Submission Module
 * Handles secure AJAX submission with nonce management, robust error mapping
 * Supports timeout, retry, and abort controller functionality
 */

import { getAjaxConfig, getText } from '../config.js';

/**
 * AJAX submitter class for secure form submission
 */
export class AjaxSubmitter {
  /**
   * Create a new AjaxSubmitter instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...config };
    this.abortController = null;
    this.retryCount = 0;
    this.maxRetries = 3;
    this.retryDelay = 1000; // 1 second
    this.pendingRequests = new Set();
  }

  /**
   * Submits order to WordPress AJAX endpoint with enhanced security and error handling
   * @param {Object} formData - Form data object
   * @param {Object} orderObject - Order object to submit
   * @param {Object} options - Submission options
   * @returns {Promise} API response
   */
  async submit(formData, orderObject, options = {}) {
    const {
      timeout = 30000,
      retry = true,
      onProgress = null
    } = options;

    const ajaxConfig = getAjaxConfig();
    
    // Validate AJAX configuration
    this.validateAjaxConfig(ajaxConfig);
    
    // Create abort controller for request timeout/cancellation
    this.abortController = new AbortController();
    const signal = this.abortController.signal;
    
    // Set up timeout
    const timeoutId = setTimeout(() => {
      this.abortController.abort();
    }, timeout);

    try {
      // Prepare form data for submission
      const submissionData = this.prepareSubmissionData(formData, orderObject);
      
      // Create FormData for WordPress AJAX
      const formDataSubmit = this.createFormData(ajaxConfig.action, ajaxConfig.nonce, submissionData);
      
      console.log('Using WordPress AJAX submission');
      console.log('AJAX URL:', ajaxConfig.url);
      console.log('Nonce:', ajaxConfig.nonce ? 'Present' : 'Missing');
      console.log('Submission data prepared:', submissionData);

      // Submit to WordPress AJAX endpoint
      const response = await this.makeRequest(ajaxConfig.url, formDataSubmit, signal, onProgress);
      
      clearTimeout(timeoutId);
      
      // Handle response
      return await this.handleResponse(response, submissionData);
      
    } catch (error) {
      clearTimeout(timeoutId);
      
      if (error.name === 'AbortError') {
        throw new Error('Request was cancelled due to timeout or user action');
      }
      
      // Retry logic for network errors
      if (retry && this.isRetryableError(error) && this.retryCount < this.maxRetries) {
        this.retryCount++;
        console.log(`Retrying request (${this.retryCount}/${this.maxRetries}) in ${this.retryDelay}ms`);
        await this.delay(this.retryDelay);
        return this.submit(formData, orderObject, { ...options, retry: false });
      }
      
      // Log and re-throw error
      console.error('AJAX Submission Error:', error);
      throw this.mapError(error, ajaxConfig);
      
    } finally {
      this.cleanup();
    }
  }

  /**
   * Validates AJAX configuration
   * @param {Object} config - AJAX configuration
   */
  validateAjaxConfig(config) {
    if (!config.url) {
      throw new Error('AJAX URL is required');
    }
    
    if (!config.action) {
      throw new Error('AJAX action is required');
    }
    
    if (!config.nonce) {
      console.warn('AJAX nonce is missing - request may fail');
    }
  }

  /**
   * Prepares form data for submission
   * @param {Object} formData - Form data
   * @param {Object} orderObject - Order object
   * @returns {Object} Prepared submission data
   */
  prepareSubmissionData(formData, orderObject) {
    // Get product ID from order object
    const productId = orderObject.line_items?.[0]?.product_id || 0;
    
    return {
      voltage: formData.electrical_specifications?.voltage || '',
      amperage: formData.electrical_specifications?.amperage || '',
      distance_range_km: formData.electrical_specifications?.distance_range_km || 0,
      height_cm: formData.physical_dimensions?.height_cm || 0,
      width_cm: formData.physical_dimensions?.width_cm || 0,
      length_cm: formData.physical_dimensions?.length_cm || 0,
      scooter_model: formData.scooter_model || '',
      battery_location: formData.battery_location || '',
      connector_type: formData.connector_type || '',
      product_id: productId,
      order_hash: orderObject._meta?.formDataHash || '',
      submission_version: '2.0.0'
    };
  }

  /**
   * Creates FormData for WordPress AJAX submission
   * @param {string} action - AJAX action
   * @param {string} nonce - Security nonce
   * @param {Object} data - Submission data
   * @returns {FormData} FormData object
   */
  createFormData(action, nonce, data) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('nonce', nonce);
    
    Object.entries(data).forEach(([key, value]) => {
      formData.append(key, value);
    });
    
    return formData;
  }

  /**
   * Makes HTTP request with progress tracking
   * @param {string} url - Request URL
   * @param {FormData} formData - Form data
   * @param {AbortSignal} signal - Abort signal
   * @param {Function} onProgress - Progress callback
   * @returns {Promise<Response>} Fetch response
   */
  async makeRequest(url, formData, signal, onProgress) {
    const requestId = this.generateRequestId();
    this.pendingRequests.add(requestId);
    
    try {
      if (onProgress) {
        onProgress({ stage: 'starting', requestId });
      }
      
      const response = await fetch(url, {
        method: 'POST',
        credentials: 'include', // Include cookies for authentication
        body: formData,
        signal
      });
      
      if (onProgress) {
        onProgress({ stage: 'response-received', requestId, status: response.status });
      }
      
      return response;
      
    } finally {
      this.pendingRequests.delete(requestId);
    }
  }

  /**
   * Handles HTTP response
   * @param {Response} response - Fetch response
   * @param {Object} submissionData - Submitted data for logging
   * @returns {Promise<Object>} Processed response
   */
  async handleResponse(response, submissionData) {
    if (!response.ok) {
      const errorText = await response.text();
      console.error('AJAX Error Response:', {
        status: response.status,
        statusText: response.statusText,
        body: errorText,
        submissionData
      });
      throw new Error(`Network Error: ${response.status} - ${errorText}`);
    }

    const result = await response.json();
    console.log('AJAX Response:', result);
    
    if (!result.success) {
      return this.handleErrorResponse(result);
    }

    return this.handleSuccessResponse(result);
  }

  /**
   * Handles successful response
   * @param {Object} result - Response result
   * @returns {Object} Success data
   */
  handleSuccessResponse(result) {
    const successData = result.data || {};
    console.log('Order created successfully via AJAX:', successData);
    
    return {
      id: successData.order_id,
      order_key: successData.order_key,
      redirect_url: successData.redirect_url || this.generateRedirectUrl(successData),
      message: successData.message || 'Pedido realizado con éxito',
      data: successData,
      success: true
    };
  }

  /**
   * Handles error response
   * @param {Object} result - Error response
   * @throws {Error} Mapped error
   */
  handleErrorResponse(result) {
    const errorData = result.data || {};
    const errorMessage = errorData.message || getText('ajax.errors.unknown');
    const errorCode = errorData.code || 'unknown_error';
    
    console.error('AJAX Submission Error:', {
      code: errorCode,
      message: errorMessage,
      details: errorData
    });
    
    // Map specific error codes to user-friendly messages
    const userMessage = this.mapErrorCode(errorCode, errorData);
    const error = new Error(userMessage);
    error.code = errorCode;
    error.details = errorData;
    
    throw error;
  }

  /**
   * Maps error code to user-friendly message
   * @param {string} code - Error code
   * @param {Object} details - Error details
   * @returns {string} User-friendly message
   */
  mapErrorCode(code, details) {
    const errorMap = {
      'nonce_failed': getText('ajax.errors.security'),
      'session_failed': getText('ajax.errors.session'),
      'permission_failed': getText('ajax.errors.permission'),
      'validation_failed': {
        message: getText('ajax.errors.validation'),
        replacements: { errors: (details.errors || []).join('\n') }
      },
      'product_unavailable': getText('ajax.errors.product')
    };
    
    const errorConfig = errorMap[code];
    if (!errorConfig) {
      return getText('ajax.errors.unknown');
    }
    
    if (typeof errorConfig === 'string') {
      return errorConfig;
    }
    
    return getText(errorConfig.message, errorConfig.replacements);
  }

  /**
   * Maps network errors to appropriate types
   * @param {Error} error - Original error
   * @param {Object} config - AJAX configuration
   * @returns {Error} Mapped error
   */
  mapError(error, config) {
    if (error.code) {
      // Already a mapped error
      return error;
    }
    
    const errorType = this.determineErrorType(error);
    const message = this.getErrorMessage(errorType, error, config);
    
    const mappedError = new Error(message);
    mappedError.type = errorType;
    mappedError.original = error;
    
    return mappedError;
  }

  /**
   * Determines error type from error object
   * @param {Error} error - Error object
   * @returns {string} Error type
   */
  determineErrorType(error) {
    if (error.name === 'TypeError' && error.message.includes('fetch')) {
      return 'network';
    }
    
    if (error.message.includes('timeout')) {
      return 'timeout';
    }
    
    if (error.message.includes('cancelled')) {
      return 'aborted';
    }
    
    return 'unknown';
  }

  /**
   * Gets error message for error type
   * @param {string} type - Error type
   * @param {Error} error - Original error
   * @param {Object} config - AJAX config
   * @returns {string} Error message
   */
  getErrorMessage(type, error, config) {
    switch (type) {
      case 'network':
        return `Network Error: ${error.message}. Please check your connection and try again.`;
        
      case 'timeout':
        return 'The request timed out. Please try again.';
        
      case 'aborted':
        return 'The request was cancelled.';
        
      default:
        return `An unexpected error occurred: ${error.message}`;
    }
  }

  /**
   * Checks if error is retryable
   * @param {Error} error - Error object
   * @returns {boolean} Whether error is retryable
   */
  isRetryableError(error) {
    // Only retry network errors and timeouts
    return error.name === 'TypeError' || 
           error.message.includes('timeout') ||
           (error.status && error.status >= 500);
  }

  /**
   * Generates redirect URL for order
   * @param {Object} successData - Success response data
   * @returns {string} Redirect URL
   */
  generateRedirectUrl(successData) {
    if (successData.order_id && successData.order_key) {
      return `${window.location.origin}/checkout/order-received/${successData.order_id}/?key=${successData.order_key}`;
    }
    return window.location.origin + '/checkout/';
  }

  /**
   * Cancels current request
   */
  cancel() {
    if (this.abortController) {
      this.abortController.abort();
    }
  }

  /**
   * Cancels all pending requests
   */
  cancelAll() {
    this.pendingRequests.forEach(requestId => {
      // In a real implementation, you'd track individual abort controllers
      console.log(`Cancelling request: ${requestId}`);
    });
    this.pendingRequests.clear();
  }

  /**
   * Generates unique request ID
   * @returns {string} Request ID
   */
  generateRequestId() {
    return `request_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
  }

  /**
   * Delays execution for specified time
   * @param {number} ms - Delay in milliseconds
   * @returns {Promise} Promise that resolves after delay
   */
  delay(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
  }

  /**
   * Cleans up after request
   */
  cleanup() {
    this.abortController = null;
    this.retryCount = 0;
  }

  /**
   * Gets status of pending requests
   * @returns {Object} Status information
   */
  getStatus() {
    return {
      hasPendingRequests: this.pendingRequests.size > 0,
      pendingCount: this.pendingRequests.size,
      currentRetryCount: this.retryCount
    };
  }
}

// Create default AJAX submitter instance
export const ajaxSubmitter = new AjaxSubmitter();

// Export convenience function
export default ajaxSubmitter;