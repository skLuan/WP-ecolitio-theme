/**
 * UI Utilities Module
 * Debounce/throttle, className utilities, query helpers, element builders, and safe text/content helpers
 */

import { getConfig } from '../config.js';

/**
 * Debounce utility function
 * @param {Function} func - Function to debounce
 * @param {number} wait - Wait time in milliseconds
 * @param {boolean} immediate - Execute on leading edge instead of trailing
 * @returns {Function} Debounced function
 */
export function debounce(func, wait, immediate = false) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      timeout = null;
      if (!immediate) func.apply(this, args);
    };
    const callNow = immediate && !timeout;
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
    if (callNow) func.apply(this, args);
  };
}

/**
 * Throttle utility function
 * @param {Function} func - Function to throttle
 * @param {number} limit - Time limit in milliseconds
 * @returns {Function} Throttled function
 */
export function throttle(func, limit) {
  let inThrottle;
  return function executedFunction(...args) {
    if (!inThrottle) {
      func.apply(this, args);
      inThrottle = true;
      setTimeout(() => inThrottle = false, limit);
    }
  };
}

/**
 * Throttle with trailing execution
 * @param {Function} func - Function to throttle
 * @param {number} limit - Time limit in milliseconds
 * @returns {Function} Throttled function with trailing
 */
export function throttleWithTrailing(func, limit) {
  let inThrottle;
  let lastFunc;
  let lastRan;
  
  return function executedFunction(...args) {
    if (!inThrottle) {
      func.apply(this, args);
      lastRan = Date.now();
      inThrottle = true;
    } else {
      clearTimeout(lastFunc);
      lastFunc = setTimeout(() => {
        if ((Date.now() - lastRan) >= limit) {
          func.apply(this, args);
          lastRan = Date.now();
        }
      }, limit - (Date.now() - lastRan));
    }
  };
}

/**
 * ClassName utilities
 */
export const classNames = {
  /**
   * Combines class names intelligently
   * @param {...(string|Object|Array)} classes - Classes to combine
   * @returns {string} Combined class names
   */
  combine(...classes) {
    return classes
      .flat()
      .filter(Boolean)
      .map(cls => {
        if (typeof cls === 'object') {
          return Object.entries(cls)
            .filter(([_, value]) => Boolean(value))
            .map(([key]) => key)
            .join(' ');
        }
        return cls;
      })
      .join(' ')
      .trim();
  },

  /**
   * Conditional class names
   * @param {Object} conditions - Object with conditions
   * @returns {string} Conditional class names
   */
  conditional(conditions) {
    return Object.entries(conditions)
      .filter(([_, value]) => Boolean(value))
      .map(([key]) => key)
      .join(' ');
  },

  /**
   * Adds classes to element
   * @param {HTMLElement} element - Target element
   * @param {...(string|Array)} classes - Classes to add
   */
  add(element, ...classes) {
    if (!element) return;
    const classesToAdd = classes.flat().filter(Boolean);
    element.classList.add(...classesToAdd);
  },

  /**
   * Removes classes from element
   * @param {HTMLElement} element - Target element
   * @param {...(string|Array)} classes - Classes to remove
   */
  remove(element, ...classes) {
    if (!element) return;
    const classesToRemove = classes.flat().filter(Boolean);
    element.classList.remove(...classesToRemove);
  },

  /**
   * Toggles classes on element
   * @param {HTMLElement} element - Target element
   * @param {string} className - Class to toggle
   * @param {boolean} force - Force state
   */
  toggle(element, className, force) {
    if (!element) return;
    element.classList.toggle(className, force);
  },

  /**
   * Checks if element has class
   * @param {HTMLElement} element - Target element
   * @param {string} className - Class to check
   * @returns {boolean} Has class
   */
  has(element, className) {
    return element ? element.classList.contains(className) : false;
  }
};

/**
 * Query helpers
 */
export const query = {
  /**
   * Safe element query
   * @param {string} selector - CSS selector
   * @param {HTMLElement} scope - Scope element (default: document)
   * @returns {HTMLElement|null} Found element or null
   */
  one(selector, scope = document) {
    try {
      return scope.querySelector(selector);
    } catch (error) {
      console.warn(`Invalid selector: ${selector}`, error);
      return null;
    }
  },

  /**
   * Safe element query all
   * @param {string} selector - CSS selector
   * @param {HTMLElement} scope - Scope element (default: document)
   * @returns {Array} Found elements
   */
  all(selector, scope = document) {
    try {
      return Array.from(scope.querySelectorAll(selector));
    } catch (error) {
      console.warn(`Invalid selector: ${selector}`, error);
      return [];
    }
  },

  /**
   * Gets element by ID safely
   * @param {string} id - Element ID
   * @returns {HTMLElement|null} Found element or null
   */
  byId(id) {
    const element = document.getElementById(id);
    if (!element) {
      console.warn(`Element with ID '${id}' not found`);
    }
    return element;
  },

  /**
   * Gets elements by data attribute
   * @param {string} attribute - Data attribute name
   * @param {string} value - Data attribute value
   * @param {HTMLElement} scope - Scope element
   * @returns {Array} Found elements
   */
  byData(attribute, value = null, scope = document) {
    const selector = value !== null 
      ? `[data-${attribute}="${value}"]`
      : `[data-${attribute}]`;
    return this.all(selector, scope);
  },

  /**
   * Finds parent element
   * @param {HTMLElement} element - Starting element
   * @param {string} selector - Parent selector
   * @returns {HTMLElement|null} Parent element or null
   */
  parent(element, selector) {
    let current = element.parentElement;
    while (current) {
      if (current.matches(selector)) {
        return current;
      }
      current = current.parentElement;
    }
    return null;
  },

  /**
   * Finds closest element
   * @param {HTMLElement} element - Starting element
   * @param {string} selector - Closest selector
   * @returns {HTMLElement|null} Closest element or null
   */
  closest(element, selector) {
    try {
      return element.closest(selector);
    } catch (error) {
      console.warn(`Invalid selector: ${selector}`, error);
      return null;
    }
  }
};

/**
 * Element builders
 */
export const builder = {
  /**
   * Creates element with attributes and content
   * @param {string} tag - HTML tag name
   * @param {Object} options - Element options
   * @returns {HTMLElement} Created element
   */
  create(tag, options = {}) {
    const { 
      className = '', 
      id = null, 
      attributes = {}, 
      text = null, 
      html = null,
      children = [],
      events = {}
    } = options;

    const element = document.createElement(tag);
    
    // Add classes
    if (className) {
      element.className = className;
    }
    
    // Add ID
    if (id) {
      element.id = id;
    }
    
    // Add attributes
    Object.entries(attributes).forEach(([key, value]) => {
      element.setAttribute(key, value);
    });
    
    // Set content
    if (text !== null) {
      element.textContent = text;
    } else if (html !== null) {
      element.innerHTML = html;
    }
    
    // Add children
    if (Array.isArray(children)) {
      children.forEach(child => {
        if (typeof child === 'string') {
          element.appendChild(document.createTextNode(child));
        } else if (child instanceof Node) {
          element.appendChild(child);
        }
      });
    }
    
    // Add event listeners
    Object.entries(events).forEach(([event, handler]) => {
      element.addEventListener(event, handler);
    });
    
    return element;
  },

  /**
   * Creates button element
   * @param {string} text - Button text
   * @param {Object} options - Button options
   * @returns {HTMLButtonElement} Button element
   */
  button(text, options = {}) {
    return this.create('button', {
      type: 'button',
      text,
      ...options
    });
  },

  /**
   * Creates input element
   * @param {Object} options - Input options
   * @returns {HTMLInputElement} Input element
   */
  input(options = {}) {
    return this.create('input', options);
  },

  /**
   * Creates div with classes
   * @param {string|Array} className - Classes to apply
   * @param {Object} options - Additional options
   * @returns {HTMLDivElement} Div element
   */
  div(className = '', options = {}) {
    return this.create('div', {
      className: Array.isArray(className) ? className.join(' ') : className,
      ...options
    });
  },

  /**
   * Creates span with classes
   * @param {string|Array} className - Classes to apply
   * @param {Object} options - Additional options
   * @returns {HTMLSpanElement} Span element
   */
  span(className = '', options = {}) {
    return this.create('span', {
      className: Array.isArray(className) ? className.join(' ') : className,
      ...options
    });
  },

  /**
   * Creates icon element
   * @param {string} icon - Icon identifier
   * @param {Object} options - Icon options
   * @returns {HTMLElement} Icon element
   */
  icon(icon, options = {}) {
    const { size = 16, className = '' } = options;
    
    const iconElement = document.createElement('iconify-icon');
    iconElement.setAttribute('icon', icon);
    iconElement.setAttribute('width', size.toString());
    iconElement.setAttribute('height', size.toString());
    
    if (className) {
      iconElement.className = className;
    }
    
    return iconElement;
  }
};

/**
 * Safe text/content helpers
 */
export const safe = {
  /**
   * Safely sets text content (prevents XSS)
   * @param {HTMLElement} element - Target element
   * @param {string} text - Text content
   */
  setText(element, text) {
    if (!element) return;
    element.textContent = text || '';
  },

  /**
   * Safely appends text content
   * @param {HTMLElement} element - Target element
   * @param {string} text - Text content to append
   */
  appendText(element, text) {
    if (!element) return;
    element.appendChild(document.createTextNode(text || ''));
  },

  /**
   * Safely sets HTML content (use with caution)
   * @param {HTMLElement} element - Target element
   * @param {string} html - HTML content
   * @param {boolean} allowUnsafe - Allow potentially unsafe HTML
   */
  setHTML(element, html, allowUnsafe = false) {
    if (!element) return;
    
    if (allowUnsafe) {
      console.warn('Using setHTML with potentially unsafe content');
      element.innerHTML = html || '';
    } else {
      // Sanitize HTML or use text content
      this.setText(element, html);
    }
  },

  /**
   * Sanitizes HTML string
   * @param {string} html - HTML to sanitize
   * @returns {string} Sanitized HTML
   */
  sanitizeHTML(html) {
    const div = document.createElement('div');
    div.textContent = html;
    return div.innerHTML;
  },

  /**
   * Escapes HTML characters
   * @param {string} text - Text to escape
   * @returns {string} Escaped text
   */
  escapeHTML(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  },

  /**
   * Creates safe URL
   * @param {string} url - URL string
   * @returns {string} Safe URL
   */
  safeURL(url) {
    try {
      const urlObj = new URL(url, window.location.origin);
      // Only allow http, https, mailto, and tel protocols
      const allowedProtocols = ['http:', 'https:', 'mailto:', 'tel:'];
      if (allowedProtocols.includes(urlObj.protocol)) {
        return urlObj.href;
      }
    } catch (error) {
      console.warn('Invalid URL:', url);
    }
    return '#';
  },

  /**
   * Validates and formats phone number
   * @param {string} phone - Phone number
   * @returns {string} Formatted phone number
   */
  formatPhone(phone) {
    const cleaned = phone.replace(/\D/g, '');
    
    if (cleaned.length === 10) {
      return cleaned.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
    }
    
    return phone; // Return original if not 10 digits
  },

  /**
   * Validates email format
   * @param {string} email - Email address
   * @returns {boolean} Is valid email
   */
  isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }
};

/**
 * DOM manipulation utilities
 */
export const dom = {
  /**
   * Shows element
   * @param {HTMLElement} element - Element to show
   * @param {string} display - Display value (default: 'block')
   */
  show(element, display = 'block') {
    if (element) {
      element.style.display = display;
      element.setAttribute('aria-hidden', 'false');
    }
  },

  /**
   * Hides element
   * @param {HTMLElement} element - Element to hide
   */
  hide(element) {
    if (element) {
      element.style.display = 'none';
      element.setAttribute('aria-hidden', 'true');
    }
  },

  /**
   * Toggles element visibility
   * @param {HTMLElement} element - Element to toggle
   * @param {boolean} show - Show state
   * @param {string} display - Display value
   */
  toggle(element, show, display = 'block') {
    if (show) {
      this.show(element, display);
    } else {
      this.hide(element);
    }
  },

  /**
   * Adds element to container
   * @param {HTMLElement} container - Container element
   * @param {HTMLElement} element - Element to add
   * @param {HTMLElement} before - Element to insert before
   */
  addElement(container, element, before = null) {
    if (!container || !element) return;
    
    if (before) {
      container.insertBefore(element, before);
    } else {
      container.appendChild(element);
    }
  },

  /**
   * Removes element
   * @param {HTMLElement} element - Element to remove
   */
  removeElement(element) {
    if (element && element.parentNode) {
      element.parentNode.removeChild(element);
    }
  },

  /**
   * Replaces element
   * @param {HTMLElement} oldElement - Element to replace
   * @param {HTMLElement} newElement - Replacement element
   */
  replaceElement(oldElement, newElement) {
    if (oldElement && oldElement.parentNode) {
      oldElement.parentNode.replaceChild(newElement, oldElement);
    }
  }
};

/**
 * Animation utilities
 */
export const animation = {
  /**
   * Fade in element
   * @param {HTMLElement} element - Element to animate
   * @param {Object} options - Animation options
   */
  fadeIn(element, options = {}) {
    const { duration = 300, callback = null } = options;
    
    if (!element) return;
    
    element.style.opacity = '0';
    element.style.display = 'block';
    
    const start = performance.now();
    
    const animate = (timestamp) => {
      const elapsed = timestamp - start;
      const progress = Math.min(elapsed / duration, 1);
      
      element.style.opacity = progress.toString();
      
      if (progress < 1) {
        requestAnimationFrame(animate);
      } else if (callback) {
        callback();
      }
    };
    
    requestAnimationFrame(animate);
  },

  /**
   * Fade out element
   * @param {HTMLElement} element - Element to animate
   * @param {Object} options - Animation options
   */
  fadeOut(element, options = {}) {
    const { duration = 300, callback = null } = options;
    
    if (!element) return;
    
    const start = performance.now();
    const initialOpacity = parseFloat(getComputedStyle(element).opacity);
    
    const animate = (timestamp) => {
      const elapsed = timestamp - start;
      const progress = Math.min(elapsed / duration, 1);
      
      element.style.opacity = (initialOpacity * (1 - progress)).toString();
      
      if (progress < 1) {
        requestAnimationFrame(animate);
      } else {
        element.style.display = 'none';
        if (callback) callback();
      }
    };
    
    requestAnimationFrame(animate);
  },

  /**
   * Slide element
   * @param {HTMLElement} element - Element to animate
   * @param {string} direction - Slide direction: 'up', 'down', 'left', 'right'
   * @param {Object} options - Animation options
   */
  slide(element, direction, options = {}) {
    const { duration = 300, callback = null } = options;
    
    if (!element) return;
    
    const start = performance.now();
    const startTransform = getComputedStyle(element).transform;
    const isVisible = element.style.display !== 'none';
    
    const animations = {
      up: { startY: isVisible ? 0 : 20, endY: isVisible ? -20 : 0 },
      down: { startY: isVisible ? 0 : -20, endY: isVisible ? 20 : 0 },
      left: { startX: isVisible ? 0 : 20, endX: isVisible ? -20 : 0 },
      right: { startX: isVisible ? 0 : -20, endX: isVisible ? 20 : 0 }
    };
    
    const anim = animations[direction] || animations.up;
    
    const animate = (timestamp) => {
      const elapsed = timestamp - start;
      const progress = Math.min(elapsed / duration, 1);
      const easedProgress = 1 - Math.pow(1 - progress, 3); // Ease out cubic
      
      const translateX = anim.startX + (anim.endX - anim.startX) * easedProgress;
      const translateY = anim.startY + (anim.endY - anim.startY) * easedProgress;
      
      if (direction === 'up' || direction === 'down') {
        element.style.transform = `translateY(${translateY}px)`;
        element.style.opacity = 1 - Math.abs(translateY) / 20;
      } else {
        element.style.transform = `translateX(${translateX}px)`;
        element.style.opacity = 1 - Math.abs(translateX) / 20;
      }
      
      if (progress < 1) {
        requestAnimationFrame(animate);
      } else {
        element.style.transform = '';
        element.style.opacity = '';
        if (isVisible) {
          element.style.display = 'none';
        } else {
          element.style.display = 'block';
        }
        if (callback) callback();
      }
    };
    
    if (!isVisible) {
      element.style.display = 'block';
      element.style.opacity = '0';
    }
    
    requestAnimationFrame(animate);
  }
};

/**
 * Storage utilities
 */
export const storage = {
  /**
   * Sets local storage item with error handling
   * @param {string} key - Storage key
   * @param {*} value - Value to store
   * @returns {boolean} Success status
   */
  set(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
      return true;
    } catch (error) {
      console.warn('Failed to store data:', error);
      return false;
    }
  },

  /**
   * Gets local storage item with error handling
   * @param {string} key - Storage key
   * @param {*} defaultValue - Default value if not found
   * @returns {*} Stored value or default
   */
  get(key, defaultValue = null) {
    try {
      const item = localStorage.getItem(key);
      return item ? JSON.parse(item) : defaultValue;
    } catch (error) {
      console.warn('Failed to retrieve data:', error);
      return defaultValue;
    }
  },

  /**
   * Removes local storage item
   * @param {string} key - Storage key
   * @returns {boolean} Success status
   */
  remove(key) {
    try {
      localStorage.removeItem(key);
      return true;
    } catch (error) {
      console.warn('Failed to remove data:', error);
      return false;
    }
  }
};

// Export all utilities
export default {
  debounce,
  throttle,
  throttleWithTrailing,
  classNames,
  query,
  builder,
  safe,
  dom,
  animation,
  storage
};