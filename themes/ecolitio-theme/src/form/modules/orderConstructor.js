/**
 * Order Construction Module
 * Builds the WooCommerce order object with mapping of custom meta, resilient product ID detection
 * Supports multilingual notes and validation on constructed data before submission
 */

import { getConfig, getText } from '../config.js';

/**
 * Order constructor class for building WooCommerce order objects
 */
export class OrderConstructor {
  /**
   * Create a new OrderConstructor instance
   * @param {Object} config - Configuration object
   */
  constructor(config = {}) {
    this.config = { ...getConfig(), ...config };
  }

  /**
   * Constructs comprehensive order object for WooCommerce
   * @param {Object} formData - Collected form data
   * @param {Object} options - Construction options
   * @returns {Object} Order object for WooCommerce
   */
  construct(formData, options = {}) {
    const { validate = true, includeValidation = true } = options;
    
    // Get product information
    const productInfo = this.getProductInfo();
    
    // Get user information
    const userInfo = this.getUserInfo();
    
    // Construct order meta data
    const orderMeta = this.constructOrderMeta(formData);
    
    // Construct order notes
    const orderNotes = this.constructOrderNotes(formData, userInfo);
    
    // Validate constructed data if requested
    const validation = validate ? this.validateOrderData({ formData, productInfo, userInfo, orderMeta }) : { isValid: true };
    
    if (!validation.isValid && includeValidation) {
      throw new Error(`Order construction failed: ${validation.errors.join(', ')}`);
    }

    // Construct the order object
    const orderObject = {
      payment_method: 'bacs',
      payment_method_title: 'Direct Bank Transfer',
      set_paid: false,
      status: 'pending',
      customer_note: this.constructCustomerNote(formData),
      order_note: orderNotes.internal,
      line_items: [
        {
          product_id: productInfo.id,
          quantity: 1,
          meta_data: [
            {
              key: 'battery_specifications',
              value: JSON.stringify(orderMeta)
            }
          ]
        }
      ],
      meta_data: [
        {
          key: '_sabway_battery_specs',
          value: JSON.stringify(orderMeta)
        },
        {
          key: '_company_order',
          value: 'true'
        },
        {
          key: '_wc_order_origin',
          value: 'direct'
        },
        {
          key: '_product_detection_method',
          value: productInfo.method
        }
      ],
      billing: userInfo.billing,
      shipping: userInfo.shipping,
      _meta: {
        constructedAt: new Date().toISOString(),
        validation,
        formDataHash: this.generateDataHash(formData)
      }
    };

    return orderObject;
  }

  /**
   * Gets product information with resilient detection
   * @returns {Object} Product information
   */
  getProductInfo() {
    const selectors = [
      '[id^="product-"]',
      '.product-id',
      '[data-product-id]',
      '.single-product .product_id'
    ];

    for (const selector of selectors) {
      const element = document.querySelector(selector);
      if (element) {
        let productId = null;
        let method = 'unknown';

        // Try different methods to extract product ID
        if (element.id && element.id.startsWith('product-')) {
          productId = parseInt(element.id.replace('product-', ''));
          method = 'id-attribute';
        } else if (element.dataset.productId) {
          productId = parseInt(element.dataset.productId);
          method = 'data-attribute';
        } else if (element.classList.contains('product-id')) {
          productId = parseInt(element.textContent.trim());
          method = 'class-content';
        }

        if (productId && !isNaN(productId)) {
          return { id: productId, method, element };
        }
      }
    }

    // Fallback to global product ID if available
    if (window.productId) {
      return { id: window.productId, method: 'global-variable', element: null };
    }

    // Default fallback
    console.warn('Product ID not detected, using default');
    return { id: 0, method: 'default-fallback', element: null };
  }

  /**
   * Gets current user information from billing fields
   * @returns {Object} User information object
   */
  getUserInfo() {
    const billing = {};
    const shipping = {};
    const defaults = {
      email: 'sabway@company.com',
      firstName: 'Sabway Company',
      lastName: 'Company',
      company: 'Sabway'
    };

    // Get billing information
    const billingFields = this.config.fields.billingFields;
    Object.entries(billingFields).forEach(([key, selector]) => {
      const element = document.querySelector(selector);
      if (element && element.value) {
        const fieldName = this.mapBillingFieldName(key);
        billing[fieldName] = element.value.trim();
      }
    });

    // Apply defaults for required fields
    billing.email = billing.email || defaults.email;
    billing.first_name = billing.first_name || defaults.firstName;
    billing.last_name = billing.last_name || defaults.lastName;
    billing.company = billing.company || defaults.company;

    // Copy billing to shipping
    Object.assign(shipping, billing);

    return { billing, shipping };
  }

  /**
   * Maps billing field names to WooCommerce field names
   * @param {string} key - Field key
   * @returns {string} WooCommerce field name
   */
  mapBillingFieldName(key) {
    const mapping = {
      email: 'email',
      firstName: 'first_name',
      lastName: 'last_name',
      company: 'company',
      phone: 'phone',
      address1: 'address_1',
      address2: 'address_2',
      city: 'city',
      state: 'state',
      postcode: 'postcode',
      country: 'country'
    };
    return mapping[key] || key;
  }

  /**
   * Constructs order meta data with all specifications
   * @param {Object} formData - Form data
   * @returns {Object} Order meta data
   */
  constructOrderMeta(formData) {
    return {
      electrical_specifications: formData.electrical_specifications,
      physical_dimensions: formData.physical_dimensions,
      scooter_model: formData.scooter_model,
      battery_location: formData.battery_location,
      connector_type: formData.connector_type,
      order_type: 'sabway_battery_customization',
      company_order: true,
      construction_version: '2.0.0',
      constructed_at: new Date().toISOString()
    };
  }

  /**
   * Constructs multilingual order notes
   * @param {Object} formData - Form data
   * @param {Object} userInfo - User information
   * @returns {Object} Order notes
   */
  constructOrderNotes(formData, userInfo) {
    const internal = this.constructInternalNote(formData, userInfo);
    const external = this.constructExternalNote(formData);

    return { internal, external };
  }

  /**
   * Constructs internal order note for staff
   * @param {Object} formData - Form data
   * @param {Object} userInfo - User information
   * @returns {string} Internal note
   */
  constructInternalNote(formData, userInfo) {
    const { texts } = this.config;
    
    let note = `${texts.orderNote.title}\n\n`;
    
    note += `${texts.orderNote.sections.electrical}\n`;
    note += `- Voltaje: ${formData.electrical_specifications.voltage}\n`;
    note += `- Amperaje: ${formData.electrical_specifications.amperage}\n`;
    note += `- Rango y distancia: ${formData.electrical_specifications.distance_range_km}km\n\n`;
    
    note += `${texts.orderNote.sections.physical}\n`;
    note += `- Alto: ${formData.physical_dimensions.height_cm}cm\n`;
    note += `- Largo: ${formData.physical_dimensions.width_cm}cm\n`;
    note += `- Ancho: ${formData.physical_dimensions.length_cm}cm\n\n`;
    
    note += `${texts.orderNote.sections.scooter}\n`;
    note += `- Modelo: ${formData.scooter_model}\n`;
    note += `- Ubicacion de batería: ${formData.battery_location}\n`;
    note += `- Tipo de conector: ${formData.connector_type}\n\n`;
    
    note += `Cliente: ${userInfo.billing.first_name} ${userInfo.billing.last_name}\n`;
    note += `Email: ${userInfo.billing.email}\n`;
    note += `Compañía: ${userInfo.billing.company}\n\n`;
    
    note += `${texts.orderNote.sections.origin}`;

    return note;
  }

  /**
   * Constructs external customer note
   * @param {Object} formData - Form data
   * @returns {string} Customer note
   */
  constructExternalNote(formData) {
    let note = 'Sabway Battery Customization Order\n\n';
    note += 'Electrical Specifications:\n';
    note += `- Voltage: ${formData.electrical_specifications.voltage}\n`;
    note += `- Amperage: ${formData.electrical_specifications.amperage}\n`;
    note += `- Distance Range: ${formData.electrical_specifications.distance_range_km}km\n\n`;
    
    note += 'Physical Dimensions:\n';
    note += `- Height: ${formData.physical_dimensions.height_cm}cm\n`;
    note += `- Width: ${formData.physical_dimensions.width_cm}cm\n`;
    note += `- Length: ${formData.physical_dimensions.length_cm}cm\n\n`;
    
    note += `Scooter Model: ${formData.scooter_model}\n`;
    note += `Battery Location: ${formData.battery_location}\n`;
    note += `Connector Type: ${formData.connector_type}`;

    return note;
  }

  /**
   * Constructs customer note for WooCommerce
   * @param {Object} formData - Form data
   * @returns {string} Customer note
   */
  constructCustomerNote(formData) {
    return this.constructExternalNote(formData);
  }

  /**
   * Validates constructed order data
   * @param {Object} data - Order construction data
   * @returns {Object} Validation result
   */
  validateOrderData(data) {
    const errors = [];
    const warnings = [];

    // Validate product ID
    if (!data.productInfo.id || data.productInfo.id === 0) {
      errors.push('Valid product ID is required');
    }

    // Validate required form data
    const requiredFields = [
      'electrical_specifications.voltage',
      'electrical_specifications.amperage',
      'electrical_specifications.distance_range_km',
      'physical_dimensions.height_cm',
      'physical_dimensions.width_cm',
      'physical_dimensions.length_cm',
      'scooter_model',
      'battery_location',
      'connector_type'
    ];

    requiredFields.forEach(field => {
      const value = this.getNestedValue(data.formData, field);
      if (!value || value.toString().trim() === '') {
        errors.push(`Required field missing: ${field}`);
      }
    });

    // Validate numeric ranges
    const physical = data.formData.physical_dimensions;
    if (physical) {
      ['height_cm', 'width_cm', 'length_cm'].forEach(dim => {
        const value = physical[dim];
        if (value && (isNaN(value) || value <= 0 || value > 1000)) {
          errors.push(`Invalid ${dim}: ${value} (must be between 0 and 1000)`);
        }
      });

      // Check volume reasonableness
      if (physical.height_cm && physical.width_cm && physical.length_cm) {
        const volume = physical.height_cm * physical.width_cm * physical.length_cm;
        if (volume > 50000) { // 50 liters seems very large for a scooter battery
          warnings.push(`Large battery volume detected: ${volume}cm³`);
        }
      }
    }

    // Validate user info
    if (!data.userInfo.billing.email) {
      errors.push('User email is required');
    }

    return {
      isValid: errors.length === 0,
      errors,
      warnings,
      validatedAt: new Date().toISOString()
    };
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
   * Generates a hash of the form data for integrity checking
   * @param {Object} formData - Form data
   * @returns {string} Hash string
   */
  generateDataHash(formData) {
    try {
      const dataString = JSON.stringify(formData);
      let hash = 0;
      for (let i = 0; i < dataString.length; i++) {
        const char = dataString.charCodeAt(i);
        hash = ((hash << 5) - hash) + char;
        hash = hash & hash; // Convert to 32-bit integer
      }
      return Math.abs(hash).toString(16);
    } catch (error) {
      console.warn('Failed to generate data hash:', error);
      return 'hash-error';
    }
  }

  /**
   * Enhances order object with additional metadata
   * @param {Object} orderObject - Base order object
   * @param {Object} metadata - Additional metadata
   * @returns {Object} Enhanced order object
   */
  enhanceOrder(orderObject, metadata = {}) {
    return {
      ...orderObject,
      _enhancement: {
        ...orderObject._meta,
        enhancedAt: new Date().toISOString(),
        enhancements: metadata
      }
    };
  }
}

// Create default order constructor instance
export const orderConstructor = new OrderConstructor();

// Export convenience function
export default orderConstructor;